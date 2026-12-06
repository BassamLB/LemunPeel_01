<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Feedback extends Model
{
    protected $table = 'feedback';

    protected $fillable = ['subject_type', 'subject_id', 'user_id', 'action', 'body', 'is_internal'];

    protected $casts = ['is_internal' => 'boolean'];

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
