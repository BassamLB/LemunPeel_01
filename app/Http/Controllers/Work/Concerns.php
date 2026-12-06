<?php

namespace App\Http\Controllers\Work;

use App\Models\Client;
use App\Models\User;

trait Concerns
{
    /** Clients the current staff member may work on. */
    protected function myClients(User $user)
    {
        return $user->isFounder()
            ? Client::where('status', 'active')->with('socialAccounts')->orderBy('name')->get()
            : $user->assignedClients()->where('status', 'active')->with('socialAccounts')->orderBy('name')->get();
    }

    protected function clientOptions(User $user): array
    {
        return $this->myClients($user)->map(fn ($c) => [
            'id' => $c->id, 'name' => $c->name,
            'accounts' => $c->socialAccounts->map(fn ($a) => ['id' => $a->id, 'display' => $a->display_name, 'platform' => $a->platform]),
        ])->all();
    }

    protected function authorizeClient(User $user, ?int $clientId): void
    {
        abort_if($clientId && ! $user->canAccessClient($clientId), 403);
    }
}
