<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MailQueue extends Model
{
    protected $table = 'mail_queue';

    const SCENARIO_WELCOME_PAGE_REMINDER = 'welcome_page_reminder';

    const RECIPIENT_OWNER = 'owner';
    const RECIPIENT_CREW = 'crew';

    const STATUS_QUEUED = 'queued';
    const STATUS_SENT = 'sent';
    const STATUS_FAILED = 'failed';

    protected $fillable = [
        'id_auto',
        'recipient_type',
        'scenario',
        'email',
        'status',
        'sent_at',
    ];

    protected $dates = [
        'sent_at',
    ];

    public function auto()
    {
        return $this->belongsTo(Auto::class, 'id_auto', 'id_auto');
    }

    public function scopeSentWithin($query, $since)
    {
        return $query->where('status', self::STATUS_SENT)
            ->where('sent_at', '>=', $since);
    }
}
