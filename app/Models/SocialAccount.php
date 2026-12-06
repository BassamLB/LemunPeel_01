<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SocialAccount extends Model
{
    public const PLATFORMS = ['instagram', 'tiktok', 'facebook', 'linkedin', 'youtube', 'x', 'other'];

    protected $fillable = ['client_id', 'platform', 'handle', 'label'];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function getDisplayNameAttribute(): string
    {
        return ($this->label ?: ucfirst($this->platform)).' · @'.ltrim($this->handle, '@');
    }
}
