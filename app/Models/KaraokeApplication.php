<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KaraokeApplication extends Model
{
    protected $table = 'applications_karaoke';

    protected $fillable = [
        'status',
        'participation_type',
        'name',
        'name_director',
        'phone',
        'email',
        'city',
        'song_name',
        'description',
    ];

    protected $casts = [
        'status' => 'string',
    ];
}
