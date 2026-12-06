<?php

namespace App\Http\Controllers\Work;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Asset;
use App\Models\Publication;
use App\Models\Shoot;
use App\Models\Task;
use App\Services\PeriodManager;
use App\Support\Present;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class ContentController extends Controller
{
    use Concerns;

    public function index(Request $request)
    {
        $user = $request->user();
        $clientIds = $this->myClients($user)->pluck('id');
        $client = $request->integer('client') ?: null;
        $ids = $client ? collect([$client])->intersect($clientIds) : $clientIds;

        return Inertia::render('work/Content', [
            'assets' => Asset::with(['client', 'shoot', 'creator'])->withCount('publications')->whereIn('client_id', $ids)->latest()->limit(200)->get()->map(fn ($a) => Present::asset($a, true)),
            'publications' => Publication::with(['client', 'socialAccount', 'asset'])->whereIn('client_id', $ids)
                ->orderByRaw('coalesce(published_at, scheduled_at) desc')->limit(300)->get()->map(fn ($p) => Present::publication($p)),
            'shoots' => Shoot::whereIn('client_id', $ids)->orderByDesc('shoot_date')->limit(100)->get(['id', 'reference', 'topic', 'client_id']),
            'clients' => $this->clientOptions($user),
            'filters' => ['client' => $client, 'tab' => $request->input('tab', 'publications')],
            'options' => Present::options(),
        ]);
    }

    public function storeAsset(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'client_id' => 'required|exists:clients,id',
            'shoot_id' => ['nullable', Rule::exists('shoots', 'id')->where('client_id', $request->input('client_id'))],
            'parent_asset_id' => ['nullable', Rule::exists('assets', 'id')->where('client_id', $request->input('client_id'))],
            'kind' => ['required', Rule::in(Asset::KINDS)],
            'title' => 'required|string|max:200',
            'url' => 'nullable|url|max:500',
            'preview_url' => 'nullable|url|max:500',
            'internal_notes' => 'nullable|string|max:5000',
            'submit' => 'boolean',
            'task_id' => 'nullable|exists:tasks,id',
        ]);
        $this->authorizeClient($user, $data['client_id']);
        $asset = Asset::create([...collect($data)->except('submit', 'task_id')->all(), 'created_by' => $user->id, 'status' => $request->boolean('submit') ? 'internal_review' : 'draft']);
        // Link the asset to the task it fulfils (e.g. "Edit video 1 from SH-…") so the task follows the review stages.
        if (! empty($data['task_id'])) {
            $task = Task::find($data['task_id']);
            if ($task && $task->client_id === $asset->client_id && ($user->isFounder() || $task->assigned_user_id === $user->id)) {
                $task->update(['asset_id' => $asset->id, 'shoot_id' => $task->shoot_id ?? $asset->shoot_id]);
            }
        } elseif ($asset->parent_asset_id) {
            Task::where('asset_id', $asset->parent_asset_id)->where('status', '!=', 'completed')->update(['asset_id' => $asset->id]);
        }
        app(\App\Services\Workflow::class)->assetStageChanged($asset);
        ActivityLog::record('asset.created', $asset);

        return back();
    }

    public function updateAsset(Request $request, Asset $asset)
    {
        $user = $request->user();
        $this->authorizeClient($user, $asset->client_id);
        $data = $request->validate([
            'title' => 'sometimes|string|max:200',
            'url' => 'nullable|url|max:500',
            'preview_url' => 'nullable|url|max:500',
            'internal_notes' => 'nullable|string|max:5000',
            'status' => ['sometimes', Rule::in(['draft', 'internal_review'])], // further stages go through review
        ]);
        abort_if($asset->status === 'approved', 422, 'Approved assets are locked. Upload a revision instead.');
        $asset->update($data);
        if (($data['status'] ?? null) === 'internal_review') {
            $asset->feedback()->create(['user_id' => $user->id, 'action' => 'submitted', 'is_internal' => true]);
            app(\App\Services\Workflow::class)->assetStageChanged($asset);
        }
        ActivityLog::record('asset.updated', $asset, $asset->getChanges());

        return back();
    }

    private function publicationRules(Request $request): array
    {
        return [
            'client_id' => 'required|exists:clients,id',
            'social_account_id' => ['required', Rule::exists('social_accounts', 'id')->where('client_id', $request->input('client_id'))],
            'asset_id' => ['nullable', Rule::exists('assets', 'id')->where('client_id', $request->input('client_id'))],
            'format' => ['required', Rule::in(\App\Models\AgreementItem::FORMATS)],
            'caption' => 'nullable|string|max:5000',
            'preview_url' => 'nullable|url|max:500',
            'work_performed' => 'nullable|string|max:2000',
            'campaign' => 'nullable|string|max:200',
            'scheduled_at' => 'nullable|date',
            'published_at' => 'nullable|date',
            'status' => ['required', Rule::in(Publication::STATUSES)],
            'live_link' => 'nullable|url|max:500',
            'cross_post_account_ids' => 'array',
            'cross_post_account_ids.*' => Rule::exists('social_accounts', 'id')->where('client_id', $request->input('client_id')),
        ];
    }

    /** Publications count in the period of their publication date (or schedule date while not yet live). */
    private function assignPeriod(Publication $p, PeriodManager $periods): void
    {
        $date = $p->published_at ?? $p->scheduled_at ?? now();
        $p->billing_period_id = $periods->periodFor($p->client, Carbon::parse($date))?->id;
    }

    public function storePublication(Request $request, PeriodManager $periods)
    {
        $user = $request->user();
        $data = $request->validate($this->publicationRules($request));
        $this->authorizeClient($user, $data['client_id']);
        if ($data['status'] === 'published' && empty($data['published_at'])) {
            $data['published_at'] = now();
        }

        // Cross-posting: one record per account, all linked to the same asset (counts per account, never as extra edits).
        $accountIds = collect([$data['social_account_id']])->merge($data['cross_post_account_ids'] ?? [])->unique();
        foreach ($accountIds as $accountId) {
            $p = new Publication([...collect($data)->except('cross_post_account_ids')->all(), 'social_account_id' => $accountId, 'created_by' => $user->id]);
            $this->assignPeriod($p, $periods);
            $p->save();
            ActivityLog::record('publication.'.$p->status, $p);
        }

        return back();
    }

    public function updatePublication(Request $request, Publication $publication, PeriodManager $periods)
    {
        $user = $request->user();
        $this->authorizeClient($user, $publication->client_id);
        $request->merge(['client_id' => $publication->client_id]);
        $data = collect($request->validate($this->publicationRules($request)))->except('cross_post_account_ids', 'client_id')->all();
        if ($data['status'] === 'published' && empty($data['published_at'])) {
            $data['published_at'] = now();
        }
        $publication->fill($data);
        $this->assignPeriod($publication, $periods);
        $publication->save();
        ActivityLog::record('publication.updated', $publication, $publication->getChanges());

        return back();
    }
}
