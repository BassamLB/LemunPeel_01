<?php

namespace App\Http\Controllers\Work;

use App\Http\Controllers\Controller;
use App\Models\Feedback;
use App\Models\Shoot;
use App\Models\Task;
use App\Services\DeliverableCounter;
use App\Services\PeriodManager;
use App\Support\Present;
use Illuminate\Http\Request;
use Inertia\Inertia;

class TodayController extends Controller
{
    use Concerns;

    public function index(Request $request, DeliverableCounter $counter, PeriodManager $periods)
    {
        $user = $request->user();
        $base = Task::with(['client', 'assignee', 'shoot'])->where('assigned_user_id', $user->id);

        $today = (clone $base)->where('status', '!=', 'completed')
            ->where(fn ($q) => $q->whereDate('start_at', today())->orWhereDate('due_at', today()))
            ->orderByRaw('coalesce(start_at, due_at)')->get();

        $targets = $this->myClients($user)->map(function ($c) use ($counter, $periods) {
            $p = $periods->periodFor($c);

            return ['client' => $c->name, 'progress' => $p ? $counter->progress($p) : []];
        });

        return Inertia::render('work/Today', [
            'today' => $today->map(fn ($t) => Present::task($t)),
            'overdue' => (clone $base)->where('status', '!=', 'completed')->where('due_at', '<', now()->startOfDay())->orderBy('due_at')->get()->map(fn ($t) => Present::task($t)),
            'revisions' => (clone $base)->where('status', 'revisions')->get()->map(fn ($t) => Present::task($t)),
            'week' => (clone $base)->where('status', '!=', 'completed')->whereBetween('due_at', [now()->startOfDay(), now()->addDays(7)->endOfDay()])->orderBy('due_at')->get()->map(fn ($t) => Present::task($t)),
            'completedToday' => (clone $base)->where('status', 'completed')->whereDate('completed_at', today())->count(),
            'shoots' => Shoot::with('client')->where('creator_id', $user->id)->where('status', 'scheduled')->whereDate('shoot_date', '>=', today())->orderBy('shoot_date')->limit(5)->get()->map(fn ($s) => Present::shoot($s, true)),
            'targets' => $targets,
            'feedback' => Feedback::with('user:id,name')->where('is_internal', true)->where('user_id', '!=', $user->id)
                ->whereHasMorph('subject', [Task::class], fn ($q) => $q->where('assigned_user_id', $user->id))
                ->latest()->limit(5)->get()->map(fn ($f) => ['by' => $f->user?->name, 'body' => $f->body, 'at' => $f->created_at->toIso8601String()]),
        ]);
    }
}
