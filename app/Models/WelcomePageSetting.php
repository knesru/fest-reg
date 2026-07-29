<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WelcomePageSetting extends Model
{
    protected $table = 'welcome_page_settings';

    /** @var string Заявка на участие авто (таблица auto, ключ id_auto) */
    public const FOREIGN_AUTO = 'auto';

    /** @var string Префикс «как в БД» для конкурсных заявок — легко искать */
    public const FOREIGN_APPLICATIONS_KARAOKE = 'applications_karaoke';

    public const FOREIGN_APPLICATIONS_COSTUME = 'applications_costume';

    protected $fillable = [
        'foreign_type',
        'foreign_id',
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
        'foreign_id' => 'integer',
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

    /**
     * Конкурсные заявки: префикс в БД, как у таблиц applications_*.
     */
    public static function isContestApplicationsForeignType(string $type): bool
    {
        return strpos($type, 'applications_') === 0;
    }
}
