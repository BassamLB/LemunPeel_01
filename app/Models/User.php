<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    public const FOUNDER = 'founder';
    public const EMPLOYEE = 'employee';
    public const CLIENT = 'client';

    public const JOB_ROLES = ['content_creator', 'social_media_manager', 'editor', 'designer', 'pr', 'marketing'];

    protected $fillable = ['name', 'email', 'password', 'role', 'job_roles', 'client_id', 'timezone'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'job_roles' => 'array',
        ];
    }

    public function isFounder(): bool
    {
        return $this->role === self::FOUNDER;
    }

    public function isEmployee(): bool
    {
        return $this->role === self::EMPLOYEE;
    }

    public function isClient(): bool
    {
        return $this->role === self::CLIENT;
    }

    /** Staff = founder or employee. */
    public function isStaff(): bool
    {
        return $this->isFounder() || $this->isEmployee();
    }

    public function hasJobRole(string $role): bool
    {
        return in_array($role, $this->job_roles ?? [], true);
    }

    /** The client a client-user belongs to. */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /** Clients an employee is assigned to. */
    public function assignedClients(): BelongsToMany
    {
        return $this->belongsToMany(Client::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'assigned_user_id');
    }

    /** Whether this user may see the given client's workspace. Enforced server-side everywhere. */
    public function canAccessClient(Client|int $client): bool
    {
        $id = $client instanceof Client ? $client->id : $client;

        return match ($this->role) {
            self::FOUNDER => true,
            self::CLIENT => $this->client_id === $id,
            self::EMPLOYEE => $this->assignedClients()->whereKey($id)->exists(),
            default => false,
        };
    }

    public function homeRoute(): string
    {
        return match ($this->role) {
            self::FOUNDER => 'admin.overview',
            self::CLIENT => 'portal.overview',
            default => 'work.today',
        };
    }
}
