<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WelcomePageVisit extends Model
{
    protected $fillable = [
        'welcome_key',
        'entry_route',
        'foreign_type',
        'foreign_id',
        'ip_address',
        'user_agent',
        'referer',
    ];

    protected $casts = [
        'foreign_id' => 'integer',
    ];
}
