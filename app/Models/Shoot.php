<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Shoot extends Model
{
    public const STATUSES = ['scheduled', 'logged', 'approved', 'cancelled'];

    protected $fillable = [
        'reference', 'client_id', 'billing_period_id', 'creator_id', 'shoot_date', 'location', 'topic', 'objective',
        'scheduled_start', 'scheduled_end', 'actual_start', 'actual_end', 'actual_minutes', 'status', 'approved_by',
        'approved_at', 'content_description', 'photos_delivered', 'remaining_editing', 'media_link', 'internal_notes',
        'google_event_id',
    ];

    protected $casts = [
        'shoot_date' => 'date', 'scheduled_start' => 'datetime', 'scheduled_end' => 'datetime',
        'actual_start' => 'datetime', 'actual_end' => 'datetime', 'approved_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (Shoot $shoot) {
            if (! $shoot->reference) {
                $prefix = 'SH-'.\Illuminate\Support\Carbon::parse($shoot->shoot_date)->format('Ym').'-';
                $n = static::where('reference', 'like', $prefix.'%')->count() + 1;
                do {
                    $ref = $prefix.str_pad((string) $n++, 3, '0', STR_PAD_LEFT);
                } while (static::where('reference', $ref)->exists());
                $shoot->reference = $ref;
            }
        });
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(BillingPeriod::class, 'billing_period_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    public function assets(): HasMany
    {
        return $this->hasMany(Asset::class);
    }

    public function feedback(): MorphMany
    {
        return $this->morphMany(Feedback::class, 'subject');
    }

    public function actualHours(): float
    {
        return round(($this->actual_minutes ?? 0) / 60, 2);
    }

    public function scheduledHours(): ?float
    {
        if (! $this->scheduled_start || ! $this->scheduled_end) {
            return null;
        }

        return round($this->scheduled_start->diffInMinutes($this->scheduled_end) / 60, 2);
    }
}
