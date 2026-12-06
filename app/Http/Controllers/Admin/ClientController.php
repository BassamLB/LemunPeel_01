<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\AgreementItem;
use App\Models\Client;
use App\Models\PeriodTarget;
use App\Models\SocialAccount;
use App\Models\User;
use App\Services\AgreementManager;
use App\Services\DeliverableCounter;
use App\Services\PeriodManager;
use App\Support\Present;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class ClientController extends Controller
{
    public function index()
    {
        return Inertia::render('admin/Clients', [
            'clients' => Client::withCount(['socialAccounts', 'team', 'portalUsers'])->with('activeAgreement')->orderBy('status')->orderBy('name')->get()->map(fn ($c) => [
                'id' => $c->id, 'name' => $c->name, 'status' => $c->status, 'contact_name' => $c->contact_name,
                'accounts' => $c->social_accounts_count, 'team' => $c->team_count, 'portal_users' => $c->portal_users_count,
                'agreement_version' => $c->activeAgreement?->version,
            ]),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'contact_name' => 'nullable|string|max:120',
            'contact_email' => 'nullable|email',
            'billing_day' => 'required|integer|min:1|max:28',
        ]);
        $data['slug'] = Str::slug($data['name']).'-'.Str::lower(Str::random(4));
        $client = Client::create($data);
        ActivityLog::record('client.created', $client, [], $client->id);

        return redirect()->route('admin.clients.show', $client);
    }

    public function show(Client $client, DeliverableCounter $counter, PeriodManager $periods)
    {
        $client->load(['socialAccounts', 'team:id,name', 'portalUsers:id,name,email,client_id', 'agreements.items.socialAccount', 'agreements.items.assignee:id,name']);
        $period = request('period') ? $client->periods()->findOrFail(request('period')) : $periods->periodFor($client);

        return Inertia::render('admin/ClientShow', [
            'client' => $client->only('id', 'name', 'slug', 'contact_name', 'contact_email', 'billing_day', 'status', 'internal_notes'),
            'accounts' => $client->socialAccounts->map(fn ($a) => ['id' => $a->id, 'platform' => $a->platform, 'handle' => $a->handle, 'label' => $a->label, 'display' => $a->display_name]),
            'team' => $client->team->pluck('id'),
            'portalUsers' => $client->portalUsers,
            'agreements' => $client->agreements->map(fn ($a) => [
                'id' => $a->id, 'version' => $a->version, 'is_active' => $a->is_active, 'notes' => $a->notes,
                'effective_from' => $a->effective_from->toDateString(), 'effective_to' => $a->effective_to?->toDateString(),
                'items' => $a->items->map(fn ($i) => [...$i->only('service_type', 'label', 'unit', 'min_quantity', 'max_quantity', 'social_account_id', 'content_format', 'assigned_user_id', 'counting_rule', 'requires_approval', 'revision_policy', 'rollover_allowed'), 'account' => $i->socialAccount?->display_name, 'assignee' => $i->assignee?->name]),
            ]),
            'periods' => $client->periods()->get()->map(fn ($p) => ['id' => $p->id, 'label' => $p->label, 'status' => $p->status]),
            'period' => $period ? ['id' => $period->id, 'label' => $period->label, 'status' => $period->status, 'scheduled_hours' => $counter->scheduledHours($period)] : null,
            'progress' => $period ? $counter->progress($period) : [],
            'shoots' => $period ? $period->shoots()->with('creator')->orderByDesc('shoot_date')->get()->map(fn ($s) => Present::shoot($s, true)) : [],
            'staff' => User::whereIn('role', ['employee', 'founder'])->orderBy('name')->get(['id', 'name', 'job_roles']),
            'options' => Present::options(),
        ]);
    }

    public function update(Request $request, Client $client)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'contact_name' => 'nullable|string|max:120',
            'contact_email' => 'nullable|email',
            'billing_day' => 'required|integer|min:1|max:28',
            'status' => 'required|in:active,archived',
            'internal_notes' => 'nullable|string',
        ]);
        $client->update($data);
        ActivityLog::record('client.updated', $client, $client->getChanges(), $client->id);

        return back();
    }

    public function saveAgreement(Request $request, Client $client, AgreementManager $manager)
    {
        $data = $request->validate([
            'effective_from' => 'required|date',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.service_type' => ['required', Rule::in(AgreementItem::SERVICE_TYPES)],
            'items.*.label' => 'required|string|max:120',
            'items.*.unit' => ['required', Rule::in(AgreementItem::UNITS)],
            'items.*.min_quantity' => 'nullable|numeric|min:0',
            'items.*.max_quantity' => 'nullable|numeric|min:0|gte:items.*.min_quantity',
            'items.*.social_account_id' => ['nullable', Rule::exists('social_accounts', 'id')->where('client_id', $client->id)],
            'items.*.content_format' => ['nullable', Rule::in(AgreementItem::FORMATS)],
            'items.*.assigned_user_id' => 'nullable|exists:users,id',
            'items.*.counting_rule' => 'nullable|string|max:255',
            'items.*.requires_approval' => 'boolean',
            'items.*.revision_policy' => 'nullable|string|max:255',
            'items.*.rollover_allowed' => 'boolean',
        ]);
        $manager->saveVersion($client, $data['items'], $data['effective_from'], $data['notes'] ?? null);

        return back()->with('success', 'New agreement version saved. Past months are unchanged.');
    }

    public function addAccount(Request $request, Client $client)
    {
        $data = $request->validate([
            'platform' => ['required', Rule::in(SocialAccount::PLATFORMS)],
            'handle' => 'required|string|max:120',
            'label' => 'nullable|string|max:120',
        ]);
        $client->socialAccounts()->create($data);

        return back();
    }

    public function removeAccount(Client $client, SocialAccount $account)
    {
        abort_unless($account->client_id === $client->id, 404);
        $account->delete();

        return back();
    }

    public function syncTeam(Request $request, Client $client)
    {
        $data = $request->validate(['user_ids' => 'array', 'user_ids.*' => 'exists:users,id']);
        $ids = User::whereIn('id', $data['user_ids'] ?? [])->whereIn('role', ['employee', 'founder'])->pluck('id');
        $client->team()->sync($ids);
        ActivityLog::record('client.team', $client, ['user_ids' => $ids], $client->id);

        return back();
    }

    public function openPeriod(Client $client, PeriodManager $periods)
    {
        abort_unless($periods->periodFor($client), 422, 'Configure an agreement first.');

        return back();
    }

    public function adjustTarget(Request $request, PeriodTarget $target)
    {
        $data = $request->validate([
            'adjustment' => 'required|numeric',
            'adjustment_note' => 'required|string|max:255',
            'rollover_quantity' => 'nullable|numeric|min:0',
        ]);
        $before = $target->only('adjustment', 'rollover_quantity');
        $target->update(array_filter($data, fn ($v) => $v !== null));
        ActivityLog::record('target.adjusted', $target, ['before' => $before, 'after' => $target->only('adjustment', 'rollover_quantity'), 'note' => $data['adjustment_note']], $target->period->client_id);

        return back();
    }
}
