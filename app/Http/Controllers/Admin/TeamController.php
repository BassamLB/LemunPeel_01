<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Client;
use App\Models\User;
use App\Support\Present;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class TeamController extends Controller
{
    public function index()
    {
        return Inertia::render('admin/Team', [
            'users' => User::with(['client:id,name', 'assignedClients:id,name'])
                ->withCount(['tasks as open_tasks' => fn ($q) => $q->where('status', '!=', 'completed')])
                ->withCount(['tasks as completed_month' => fn ($q) => $q->where('status', 'completed')->where('completed_at', '>=', now()->startOfMonth())])
                ->orderByRaw("case role when 'founder' then 0 when 'employee' then 1 else 2 end")->orderBy('name')->get()
                ->map(fn ($u) => [
                    'id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'role' => $u->role, 'job_roles' => $u->job_roles ?? [],
                    'client' => $u->client?->name, 'client_id' => $u->client_id, 'clients' => $u->assignedClients->pluck('name'),
                    'open_tasks' => $u->open_tasks, 'completed_month' => $u->completed_month,
                ]),
            'clients' => Client::orderBy('name')->get(['id', 'name']),
            'options' => Present::options(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|unique:users,email',
            'role' => 'required|in:employee,client,founder',
            'job_roles' => 'array',
            'job_roles.*' => Rule::in(User::JOB_ROLES),
            'client_id' => 'required_if:role,client|nullable|exists:clients,id',
            'password' => 'nullable|string|min:8',
        ]);
        $password = $data['password'] ?? Str::password(12);
        $user = User::create([...$data, 'password' => $password, 'client_id' => $data['role'] === 'client' ? $data['client_id'] : null]);
        $user->forceFill(['email_verified_at' => now()])->save();
        ActivityLog::record('user.created', $user, ['role' => $user->role], $user->client_id);

        return back()->with('success', "Account created for {$user->email}. Temporary password: {$password}");
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'job_roles' => 'array',
            'job_roles.*' => Rule::in(User::JOB_ROLES),
        ]);
        $user->update($data);

        return back();
    }
}
