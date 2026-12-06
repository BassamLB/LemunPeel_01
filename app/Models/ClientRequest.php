<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClientRequest extends Model
{
    public const TYPES = ['extra_shoot', 'event_coverage', 'urgent_post', 'extra_edit', 'other'];

    public const CLASSIFICATIONS = ['new', 'included', 'additional_charge', 'pending_discussion', 'approved', 'declined'];

    protected $fillable = ['client_id', 'submitted_by', 'type', 'description', 'desired_date', 'classification', 'founder_note', 'task_id'];

    protected $casts = ['desired_date' => 'date'];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }
}
