<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AutoWelcome extends Model
{
    protected $table = 'zhiguli_auto_welcome';

    protected $primaryKey = 'id_auto';

    public $incrementing = false;

    protected $fillable = [
        'id_auto',
        'welcome_key',
        'show_org_phone',
        'show_fest_telegram_invite',
        'show_fest_max_invite',
        'show_venue_block',
        'show_yandex_maps',
        'show_fest_website',
        'show_contacts_telegram',
        'show_contacts_max',
        'show_rally_anketa_url',
        'show_rally_max_chat',
        'show_rally_private_telegram',
    ];

    protected $casts = [
        'show_org_phone' => 'boolean',
        'show_fest_telegram_invite' => 'boolean',
        'show_fest_max_invite' => 'boolean',
        'show_venue_block' => 'boolean',
        'show_yandex_maps' => 'boolean',
        'show_fest_website' => 'boolean',
        'show_contacts_telegram' => 'boolean',
        'show_contacts_max' => 'boolean',
        'show_rally_anketa_url' => 'boolean',
        'show_rally_max_chat' => 'boolean',
        'show_rally_private_telegram' => 'boolean',
    ];

    public function auto()
    {
        return $this->belongsTo(Auto::class, 'id_auto', 'id_auto');
    }
}
