<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Publication extends Model
{
    public const STATUSES = ['planned', 'scheduled', 'published'];

    protected $fillable = [
        'client_id', 'social_account_id', 'billing_period_id', 'asset_id', 'created_by', 'format', 'caption',
        'preview_url', 'work_performed', 'campaign', 'scheduled_at', 'published_at', 'status', 'live_link',
    ];

    protected $casts = ['scheduled_at' => 'datetime', 'published_at' => 'datetime'];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function socialAccount(): BelongsTo
    {
        return $this->belongsTo(SocialAccount::class);
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
