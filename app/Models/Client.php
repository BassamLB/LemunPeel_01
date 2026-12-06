<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Client extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'slug', 'contact_name', 'contact_email', 'billing_day', 'status', 'internal_notes'];

    public function team(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }

    public function portalUsers(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function socialAccounts(): HasMany
    {
        return $this->hasMany(SocialAccount::class);
    }

    public function agreements(): HasMany
    {
        return $this->hasMany(Agreement::class)->orderByDesc('version');
    }

    public function activeAgreement(): HasOne
    {
        return $this->hasOne(Agreement::class)->where('is_active', true)->latestOfMany('version');
    }

    public function periods(): HasMany
    {
        return $this->hasMany(BillingPeriod::class)->orderByDesc('starts_on');
    }

    public function currentPeriod(): ?BillingPeriod
    {
        $today = now()->toDateString();

        return $this->periods()->whereDate('starts_on', '<=', $today)->whereDate('ends_on', '>=', $today)->first()
            ?? $this->periods()->first();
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

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    public function requests(): HasMany
    {
        return $this->hasMany(ClientRequest::class);
    }
}
