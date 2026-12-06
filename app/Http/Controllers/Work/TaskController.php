<?php

namespace App\Http\Controllers\Work;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\AgreementItem;
use App\Models\Task;
use App\Models\User;
use App\Services\CalendarSync;
use App\Support\Present;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class TaskController extends Controller
{
    use Concerns;

    public function index(Request $request)
    {
        $user = $request->user();
        $q = Task::with(['client', 'assignee', 'shoot'])->latest('updated_at');

        if ($user->isFounder()) {
            if ($request->filled('assignee')) {
                $q->where('assigned_user_id', $request->integer('assignee'));
            }
        } else {
            $q->where('assigned_user_id', $user->id);
        }
        if ($request->filled('client')) {
            $q->where('client_id', $request->integer('client'));
        }
        if ($request->filled('search')) {
            $q->where('title', 'like', '%'.$request->string('search').'%');
        }
        if (! $request->boolean('show_completed')) {
            $q->where(fn ($w) => $w->where('status', '!=', 'completed')->orWhere('completed_at', '>=', now()->subDays(7)));
        }

        return Inertia::render('work/Tasks', [
            'tasks' => $q->limit(300)->get()->map(fn ($t) => Present::task($t)),
            'filters' => $request->only('assignee', 'client', 'search', 'show_completed', 'view'),
            'clients' => $this->clientOptions($user),
            'staff' => User::whereIn('role', ['employee', 'founder'])->orderBy('name')->get(['id', 'name']),
            'options' => Present::options(),
        ]);
    }

    private function rules(): array
    {
        return [
            'title' => 'required|string|max:200',
            'description' => 'nullable|string|max:5000',
            'client_id' => 'nullable|exists:clients,id',
            'service_type' => ['nullable', Rule::in(AgreementItem::SERVICE_TYPES)],
            'assigned_user_id' => 'nullable|exists:users,id',
            'priority' => ['required', Rule::in(Task::PRIORITIES)],
            'start_at' => 'nullable|date',
            'due_at' => 'nullable|date',
            'estimated_minutes' => 'nullable|integer|min:0|max:10000',
            'status' => ['sometimes', Rule::in(array_keys(Task::STATUSES))],
            'internal_notes' => 'nullable|string|max:5000',
            'reference_link' => 'nullable|url|max:500',
        ];
    }

    public function store(Request $request, CalendarSync $calendar)
    {
        $user = $request->user();
        $data = $request->validate($this->rules());
        $this->authorizeClient($user, $data['client_id'] ?? null);
        // Employees can create tasks for themselves; the founder can assign anyone.
        if (! $user->isFounder()) {
            $data['assigned_user_id'] = $user->id;
        }
        $task = Task::create([...$data, 'created_by' => $user->id, 'assigned_user_id' => $data['assigned_user_id'] ?? $user->id]);
        $calendar->syncTask($task);
        ActivityLog::record('task.created', $task);

        return back();
    }

    public function update(Request $request, Task $task, CalendarSync $calendar)
    {
        $user = $request->user();
        abort_unless($user->isFounder() || $task->assigned_user_id === $user->id, 403);

        $rules = $request->has('title') ? $this->rules() : ['status' => ['required', Rule::in(array_keys(Task::STATUSES))]];
        $data = $request->validate($rules);
        if (! $user->isFounder()) {
            unset($data['assigned_user_id']);
        }
        if (isset($data['status'])) {
            $data['completed_at'] = $data['status'] === 'completed' ? ($task->completed_at ?? now()) : null;
        }
        $task->update($data);
        $calendar->syncTask($task);
        ActivityLog::record('task.updated', $task, $task->getChanges());

        return back();
    }
}
