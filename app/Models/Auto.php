<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Auto extends Model
{
    protected $table = 'auto';
    protected $primaryKey = 'id_auto';

    protected $fillable = [
        'name_mark_auto',
        'name_model_auto',
        'condition_auto',
        'year_auto',
        'znak_auto',
        'url_auto',
        'name_club',
        'name_owner',
        'phone_owner',
        'email_owner',
        'rallye',
        'town_auto',
        'status',
        'name_pilot',
        'name_shturman',
        'phone_pilot',
        'town',
        'reg_rally_date',
        'town_shturman',
        'phone_shturman',
        'number_prava',
        'opyt_rally',
        'pay_rally_date',
        'ban',
        'ban_reason',
        'telegram_sent_status',
        'email_sent_status',
        'about',
        'color_auto',
        'novice',
        'email_crew',
        'birthdate_pilot',
        'birthdate_shturman',
        'pilot_has_sport_license',
        'pilot_sport_license_number',
        'pilot_sport_license_birthdate',
        'pilot_sport_license_region',
        'shturman_has_sport_license',
        'shturman_sport_license_number',
        'shturman_sport_license_region',
    ];

    protected $casts = [
        'year_auto' => 'integer',
        'reg_rally_date' => 'date',
        'pay_rally_date' => 'date',
        'birthdate_pilot' => 'date',
        'birthdate_shturman' => 'date',
        'pilot_sport_license_birthdate' => 'date',
        'pilot_has_sport_license' => 'boolean',
        'shturman_has_sport_license' => 'boolean',
        'opyt_rally' => 'string',
        'rallye' => 'string',
        'status' => 'string'
    ];

    public function welcome()
    {
        return $this->hasOne(WelcomePageSetting::class, 'foreign_id', 'id_auto')
            ->where('foreign_type', WelcomePageSetting::FOREIGN_AUTO);
    }

    public function welcomeVisits()
    {
        return $this->hasMany(WelcomePageVisit::class, 'foreign_id', 'id_auto')
            ->where('foreign_type', WelcomePageSetting::FOREIGN_AUTO);
    }

    public function mailQueueEntries()
    {
        return $this->hasMany(MailQueue::class, 'id_auto', 'id_auto');
    }

    public function scopeFromLegacyTable($query)
    {
        return $query->from('auto_2022')
//            ->where('status', 'PRIBYL')
//            ->where('ban', 0)
            ->select([
                'id_auto',
                'znak_auto',
                'name_mark_auto',
                'name_model_auto',
                'year_auto',
                'name_owner',
                'phone_owner',
                'email_owner',
                'town_auto',
                'name_club',
                'ban',
                'ban_reason',
            ]);
    }
}
