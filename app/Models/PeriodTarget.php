<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PeriodTarget extends Model
{
    protected $fillable = [
        'billing_period_id', 'agreement_item_id', 'service_type', 'label', 'unit', 'min_quantity', 'max_quantity',
        'social_account_id', 'content_format', 'rollover_quantity', 'adjustment', 'adjustment_note', 'sort',
    ];

    protected $casts = [
        'min_quantity' => 'float', 'max_quantity' => 'float', 'rollover_quantity' => 'float', 'adjustment' => 'float',
    ];

    public function period(): BelongsTo
    {
        return $this->belongsTo(BillingPeriod::class, 'billing_period_id');
    }

    public function agreementItem(): BelongsTo
    {
        return $this->belongsTo(AgreementItem::class);
    }

    public function socialAccount(): BelongsTo
    {
        return $this->belongsTo(SocialAccount::class);
    }

    public function isUnlimited(): bool
    {
        return $this->min_quantity === null && $this->max_quantity === null;
    }

    /** Effective minimum including rollover and founder adjustment. */
    public function effectiveMin(): ?float
    {
        $base = $this->min_quantity ?? $this->max_quantity;

        return $base === null ? null : $base + $this->rollover_quantity + $this->adjustment;
    }

    public function effectiveMax(): ?float
    {
        $base = $this->max_quantity ?? $this->min_quantity;

        return $base === null ? null : $base + $this->rollover_quantity + $this->adjustment;
    }
}
