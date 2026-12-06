<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ActivityLog extends Model
{
    protected $fillable = ['user_id', 'client_id', 'subject_type', 'subject_id', 'action', 'changes'];

    protected $casts = ['changes' => 'array'];

    public static function record(string $action, ?Model $subject = null, array $changes = [], ?int $clientId = null): self
    {
        return static::create([
            'user_id' => auth()->id(),
            'client_id' => $clientId ?? $subject?->client_id ?? null,
            'subject_type' => $subject ? $subject->getMorphClass() : null,
            'subject_id' => $subject?->getKey(),
            'action' => $action,
            'changes' => $changes ?: null,
        ]);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }
}
