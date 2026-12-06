<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Asset;
use App\Models\Client;
use App\Models\ClientRequest;
use App\Models\Inquiry;
use App\Models\Shoot;
use App\Models\Task;
use App\Models\User;
use App\Services\DeliverableCounter;
use App\Services\PeriodManager;
use App\Support\Present;
use Inertia\Inertia;

class OverviewController extends Controller
{
    public function index(DeliverableCounter $counter, PeriodManager $periods)
    {
        $clients = Client::where('status', 'active')->with('team:id,name')->orderBy('name')->get()->map(function (Client $c) use ($counter, $periods) {
            $period = $periods->periodFor($c);
            $progress = $period ? $counter->progress($period) : [];

            return [
                'id' => $c->id,
                'name' => $c->name,
                'team' => $c->team->pluck('name'),
                'period' => $period?->label,
                'health' => collect($progress)->contains('at_risk', true) ? 'attention' : 'on_track',
                'progress' => $progress,
            ];
        });

        $alerts = collect();
        foreach ($clients as $c) {
            foreach ($c['progress'] as $row) {
                if ($row['nearly_used']) {
                    $alerts->push(['level' => 'warning', 'text' => "{$c['name']}: shooting allowance nearly used ({$row['used']} / {$row['max']} h)", 'href' => route('admin.clients.show', $c['id'])]);
                }
                if ($row['at_risk']) {
                    $alerts->push(['level' => 'danger', 'text' => "{$c['name']}: {$row['label']} is behind ({$row['used']} of {$row['min']})", 'href' => route('admin.clients.show', $c['id'])]);
                }
            }
        }

        $overdue = Task::with(['client', 'assignee'])->where('status', '!=', 'completed')->where('due_at', '<', now())->orderBy('due_at')->limit(20)->get();
        foreach ($overdue as $t) {
            $alerts->push(['level' => 'danger', 'text' => "Overdue: {$t->title} ({$t->assignee?->name})", 'href' => route('work.tasks.index', ['assignee' => $t->assigned_user_id])]);
        }
        Asset::with('client')->where('status', 'changes_requested')->get()->each(fn ($a) => $alerts->push(['level' => 'warning', 'text' => "{$a->client->name} requested changes on “{$a->title}”", 'href' => route('admin.reviews.index')]));
        Asset::with('client')->where('status', 'awaiting_client')->where('updated_at', '<', now()->subDays(3))->get()->each(fn ($a) => $alerts->push(['level' => 'info', 'text' => "Client approval delayed 3+ days: “{$a->title}” ({$a->client->name})", 'href' => route('admin.reviews.index')]));

        $workload = User::where('role', 'employee')->withCount(['tasks as open_tasks' => fn ($q) => $q->where('status', '!=', 'completed')->where('due_at', '<=', now()->addWeek())])->get();
        foreach ($workload->where('open_tasks', '>', 12) as $u) {
            $alerts->push(['level' => 'warning', 'text' => "{$u->name} has {$u->open_tasks} open tasks due this week", 'href' => route('work.tasks.index', ['assignee' => $u->id])]);
        }

        $newRequests = ClientRequest::where('classification', 'new')->count();
        if ($newRequests) {
            $alerts->push(['level' => 'info', 'text' => "$newRequests additional request(s) need scope and pricing approval", 'href' => route('admin.requests.index')]);
        }

        $pendingReviews = Shoot::where('status', 'logged')->count() + Asset::where('status', 'internal_review')->count();

        return Inertia::render('admin/Overview', [
            'stats' => [
                'clients' => $clients->count(),
                'employees' => User::where('role', 'employee')->count(),
                'pendingReviews' => $pendingReviews,
                'awaitingClient' => Asset::where('status', 'awaiting_client')->count(),
                'overdue' => $overdue->count(),
                'newLeads' => Inquiry::where('status', 'new')->count(),
            ],
            'clients' => $clients,
            'alerts' => $alerts->values(),
            'upcoming' => Shoot::with(['client', 'creator'])->where('status', 'scheduled')->whereDate('shoot_date', '>=', today())->orderBy('shoot_date')->limit(8)->get()->map(fn ($s) => Present::shoot($s, true)),
            'deadlines' => Task::with(['client', 'assignee', 'shoot'])->where('status', '!=', 'completed')->whereBetween('due_at', [now(), now()->addDays(7)])->orderBy('due_at')->limit(10)->get()->map(fn ($t) => Present::task($t)),
            'workload' => $workload->map(fn ($u) => ['id' => $u->id, 'name' => $u->name, 'open' => $u->open_tasks, 'job_roles' => $u->job_roles]),
        ]);
    }

    public function activity()
    {
        return Inertia::render('admin/Activity', [
            'logs' => ActivityLog::with('user:id,name')->latest()->paginate(50)->through(fn ($l) => [
                'id' => $l->id, 'user' => $l->user?->name, 'action' => $l->action, 'subject' => class_basename($l->subject_type ?? '').($l->subject_id ? " #$l->subject_id" : ''),
                'changes' => $l->changes, 'at' => $l->created_at->toIso8601String(),
            ]),
        ]);
    }
}
