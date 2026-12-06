<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgreementItem extends Model
{
    public const SERVICE_TYPES = [
        'social_media_management', 'content_creation', 'content_editing', 'creative_direction',
        'campaign_production', 'marketing_management', 'pr_outreach', 'email_marketing', 'custom',
    ];

    public const UNITS = ['hours', 'videos', 'photos', 'posts', 'stories', 'calendars', 'other'];

    public const FORMATS = ['feed_post', 'carousel', 'reel', 'tiktok', 'story'];

    protected $fillable = [
        'agreement_id', 'service_type', 'label', 'unit', 'min_quantity', 'max_quantity', 'frequency',
        'social_account_id', 'content_format', 'assigned_user_id', 'counting_rule', 'requires_approval',
        'revision_policy', 'rollover_allowed', 'sort',
    ];

    protected $casts = [
        'min_quantity' => 'float', 'max_quantity' => 'float',
        'requires_approval' => 'boolean', 'rollover_allowed' => 'boolean',
    ];

    public function agreement(): BelongsTo
    {
        return $this->belongsTo(Agreement::class);
    }

    public function socialAccount(): BelongsTo
    {
        return $this->belongsTo(SocialAccount::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }
}
