<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\ClientRequest;
use App\Models\Task;
use App\Support\Present;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class RequestController extends Controller
{
    public function index()
    {
        return Inertia::render('admin/Requests', [
            'requests' => ClientRequest::with(['client:id,name', 'submitter:id,name', 'task:id,title,status'])->latest()->get()->map(fn ($r) => [
                'id' => $r->id, 'client' => $r->client->name, 'client_id' => $r->client_id, 'by' => $r->submitter?->name, 'type' => $r->type,
                'description' => $r->description, 'desired_date' => $r->desired_date?->toDateString(), 'classification' => $r->classification,
                'founder_note' => $r->founder_note, 'task' => $r->task?->only('id', 'title', 'status'), 'created_at' => $r->created_at->toIso8601String(),
            ]),
            'staff' => \App\Models\User::whereIn('role', ['employee', 'founder'])->orderBy('name')->get(['id', 'name']),
            'options' => Present::options(),
        ]);
    }

    /** Out-of-scope work only becomes a task once the founder approves it for execution (or marks it included). */
    public function update(Request $request, ClientRequest $clientRequest)
    {
        $data = $request->validate([
            'classification' => ['required', Rule::in(ClientRequest::CLASSIFICATIONS)],
            'founder_note' => 'nullable|string|max:2000',
            'assigned_user_id' => 'nullable|exists:users,id',
        ]);
        $clientRequest->update(collect($data)->only('classification', 'founder_note')->all());

        if (in_array($data['classification'], ['approved', 'included']) && ! $clientRequest->task_id) {
            $task = Task::create([
                'title' => 'Client request: '.str_replace('_', ' ', $clientRequest->type),
                'description' => $clientRequest->description,
                'client_id' => $clientRequest->client_id,
                'assigned_user_id' => $data['assigned_user_id'] ?? null,
                'created_by' => auth()->id(),
                'due_at' => $clientRequest->desired_date,
                'priority' => $clientRequest->type === 'urgent_post' ? 'urgent' : 'normal',
            ]);
            $clientRequest->update(['task_id' => $task->id]);
        }
        ActivityLog::record('request.classified', $clientRequest, ['classification' => $data['classification']]);

        return back();
    }
}
