<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Asset extends Model
{
    public const KINDS = ['raw_clip', 'photo_set', 'edited_video', 'design', 'story_visual', 'other'];

    public const STATUSES = ['draft', 'internal_review', 'awaiting_client', 'changes_requested', 'approved'];

    protected $fillable = [
        'client_id', 'billing_period_id', 'shoot_id', 'parent_asset_id', 'created_by', 'kind', 'title', 'url',
        'preview_url', 'status', 'visibility', 'approved_at', 'internal_notes',
    ];

    protected $casts = ['approved_at' => 'datetime'];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function shoot(): BelongsTo
    {
        return $this->belongsTo(Shoot::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Asset::class, 'parent_asset_id');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(Asset::class, 'parent_asset_id');
    }

    public function publications(): HasMany
    {
        return $this->hasMany(Publication::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function feedback(): MorphMany
    {
        return $this->morphMany(Feedback::class, 'subject');
    }

    public function isRevision(): bool
    {
        return $this->parent_asset_id !== null;
    }
}
