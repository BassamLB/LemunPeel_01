<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Inquiry extends Model
{
    public const STATUSES = ['new', 'contacted', 'proposal', 'won', 'lost'];

    protected $fillable = ['name', 'email', 'company', 'phone', 'services', 'message', 'status', 'internal_notes'];

    protected $casts = ['services' => 'array'];
}
