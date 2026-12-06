<?php

namespace App\Http\Controllers\Work;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Shoot;
use App\Models\Task;
use App\Models\User;
use App\Services\CalendarSync;
use App\Services\DeliverableCounter;
use App\Services\PeriodManager;
use App\Support\Present;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;

class ShootController extends Controller
{
    use Concerns;

    public function index(Request $request, DeliverableCounter $counter, PeriodManager $periods)
    {
        $user = $request->user();
        $clientIds = $this->myClients($user)->pluck('id');

        $allowances = $this->myClients($user)->map(function ($c) use ($counter, $periods) {
            $p = $periods->periodFor($c);
            $hours = $p ? collect($counter->progress($p))->firstWhere('unit', 'hours') : null;

            return $hours ? ['client' => $c->name, 'used' => $hours['used'], 'max' => $hours['max'], 'remaining' => $hours['remaining'], 'scheduled' => $counter->scheduledHours($p)] : null;
        })->filter()->values();

        return Inertia::render('work/Shoots', [
            'shoots' => Shoot::with(['client', 'creator'])->whereIn('client_id', $clientIds)->orderByDesc('shoot_date')->limit(100)->get()->map(fn ($s) => Present::shoot($s, true)),
            'allowances' => $allowances,
            'clients' => $this->clientOptions($user),
            'creators' => User::whereIn('role', ['employee', 'founder'])->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function show(Request $request, Shoot $shoot)
    {
        $this->authorizeClient($request->user(), $shoot->client_id);
        $shoot->load(['client', 'creator', 'assets.publications.socialAccount', 'feedback.user']);

        return Inertia::render('work/ShootShow', [
            'shoot' => Present::shoot($shoot, true),
            'assets' => $shoot->assets->map(fn ($a) => [...Present::asset($a, true), 'publications' => $a->publications->map(fn ($p) => Present::publication($p))]),
            'feedback' => $shoot->feedback->map(fn ($f) => ['by' => $f->user?->name, 'body' => $f->body, 'internal' => $f->is_internal, 'at' => $f->created_at->toIso8601String()]),
            'options' => Present::options(),
        ]);
    }

    private function rules(): array
    {
        return [
            'client_id' => 'required|exists:clients,id',
            'creator_id' => 'nullable|exists:users,id',
            'shoot_date' => 'required|date',
            'location' => 'nullable|string|max:200',
            'topic' => 'required|string|max:200',
            'objective' => 'nullable|string|max:2000',
            'scheduled_start' => 'nullable|date_format:H:i',
            'scheduled_end' => 'nullable|date_format:H:i|after:scheduled_start',
            'actual_start' => 'nullable|date_format:H:i',
            'actual_end' => 'nullable|date_format:H:i|after:actual_start',
            'content_description' => 'nullable|string|max:5000',
            'photos_delivered' => 'nullable|integer|min:0',
            'remaining_editing' => 'nullable|string|max:2000',
            'media_link' => 'nullable|url|max:500',
            'internal_notes' => 'nullable|string|max:5000',
            'planned_edits' => 'nullable|integer|min:0|max:20',
            'log' => 'boolean',
        ];
    }

    /** Turn H:i fields into datetimes on the shoot date and compute the actual duration. */
    private function normalize(array $data): array
    {
        $date = Carbon::parse($data['shoot_date'])->toDateString();
        foreach (['scheduled_start', 'scheduled_end', 'actual_start', 'actual_end'] as $f) {
            $data[$f] = ! empty($data[$f]) ? Carbon::parse("$date {$data[$f]}") : null;
        }
        $data['actual_minutes'] = $data['actual_start'] && $data['actual_end'] ? $data['actual_start']->diffInMinutes($data['actual_end']) : null;

        return $data;
    }

    public function store(Request $request, CalendarSync $calendar, PeriodManager $periods)
    {
        $user = $request->user();
        $data = $this->normalize($request->validate($this->rules()));
        $this->authorizeClient($user, $data['client_id']);

        $shoot = new Shoot(collect($data)->except('planned_edits', 'log')->all());
        $shoot->creator_id ??= $user->id;
        $shoot->status = $request->boolean('log') && $shoot->actual_minutes ? 'logged' : 'scheduled';
        $shoot->billing_period_id = $periods->periodFor($shoot->client, $shoot->shoot_date)?->id;
        $shoot->save();
        $calendar->syncShoot($shoot);
        $this->createEditTasks($shoot, (int) ($data['planned_edits'] ?? 0), $user);
        ActivityLog::record('shoot.'.$shoot->status, $shoot);

        return redirect()->route('work.shoots.show', $shoot);
    }

    public function update(Request $request, Shoot $shoot, CalendarSync $calendar)
    {
        $user = $request->user();
        $this->authorizeClient($user, $shoot->client_id);
        // Approved records are locked for employees; corrections go through the founder with an audit trail.
        abort_if($shoot->status === 'approved' && ! $user->isFounder(), 403, 'Approved shoots can only be corrected by the founder.');

        $data = $this->normalize($request->validate($this->rules()));
        $before = $shoot->only('actual_minutes', 'photos_delivered', 'status');
        $shoot->fill(collect($data)->except('planned_edits', 'log', 'client_id')->all());
        if ($request->boolean('log') && $shoot->actual_minutes && $shoot->status === 'scheduled') {
            $shoot->status = 'logged';
        }
        $shoot->save();
        $calendar->syncShoot($shoot);
        $this->createEditTasks($shoot, (int) ($data['planned_edits'] ?? 0), $user);
        ActivityLog::record($before['status'] === 'approved' ? 'shoot.corrected' : 'shoot.updated', $shoot, ['before' => $before, 'after' => $shoot->only('actual_minutes', 'photos_delivered', 'status')]);

        return back();
    }

    private function createEditTasks(Shoot $shoot, int $count, User $user): void
    {
        for ($i = 1; $i <= $count; $i++) {
            Task::create([
                'title' => "Edit video $i from {$shoot->reference} ({$shoot->topic})",
                'client_id' => $shoot->client_id,
                'service_type' => 'content_editing',
                'assigned_user_id' => $shoot->creator_id ?? $user->id,
                'created_by' => $user->id,
                'due_at' => $shoot->shoot_date->copy()->addDays(3)->setTime(18, 0),
                'shoot_id' => $shoot->id,
                'reference_link' => $shoot->media_link,
            ]);
        }
    }
}
