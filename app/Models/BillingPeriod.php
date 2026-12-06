<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BillingPeriod extends Model
{
    protected $fillable = ['client_id', 'agreement_id', 'starts_on', 'ends_on', 'status'];

    protected $casts = ['starts_on' => 'date', 'ends_on' => 'date'];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function agreement(): BelongsTo
    {
        return $this->belongsTo(Agreement::class);
    }

    public function targets(): HasMany
    {
        return $this->hasMany(PeriodTarget::class)->orderBy('sort');
    }

    public function shoots(): HasMany
    {
        return $this->hasMany(Shoot::class);
    }

    public function publications(): HasMany
    {
        return $this->hasMany(Publication::class);
    }

    public function assets(): HasMany
    {
        return $this->hasMany(Asset::class);
    }

    public function getLabelAttribute(): string
    {
        return $this->starts_on->format('M j').' – '.$this->ends_on->format('M j, Y');
    }
}
