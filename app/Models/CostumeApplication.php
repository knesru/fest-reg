<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CostumeApplication extends Model
{
    protected $table = 'applications_costume';

    protected $fillable = [
        'status',
        'participation_type',
        'name',
        'name_director',
        'phone',
        'email',
        'city',
        'costume_name',
        'epoch',
        'style',
        'description',
    ];

    protected $casts = [
        'status' => 'string',
    ];
}
