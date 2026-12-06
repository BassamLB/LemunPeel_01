<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Task extends Model
{
    public const STATUSES = [
        'todo' => 'To do',
        'in_progress' => 'In progress',
        'internal_review' => 'Internal review',
        'awaiting_client' => 'Awaiting client approval',
        'revisions' => 'Revisions required',
        'scheduled' => 'Scheduled',
        'completed' => 'Completed',
        'blocked' => 'Blocked',
    ];

    public const PRIORITIES = ['low', 'normal', 'high', 'urgent'];

    protected $fillable = [
        'title', 'description', 'client_id', 'service_type', 'assigned_user_id', 'created_by', 'priority', 'start_at',
        'due_at', 'estimated_minutes', 'status', 'internal_notes', 'reference_link', 'shoot_id', 'asset_id',
        'publication_id', 'agreement_item_id', 'completed_at', 'google_event_id',
    ];

    protected $casts = ['start_at' => 'datetime', 'due_at' => 'datetime', 'completed_at' => 'datetime'];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function shoot(): BelongsTo
    {
        return $this->belongsTo(Shoot::class);
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function feedback(): MorphMany
    {
        return $this->morphMany(Feedback::class, 'subject');
    }

    public function isOverdue(): bool
    {
        return $this->due_at && $this->due_at->isPast() && $this->status !== 'completed';
    }
}
