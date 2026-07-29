<?php

namespace App\Services;

use App\Models\Auto;
use App\Models\MailQueue;
use App\Models\WelcomePageSetting;
use App\Support\MailAddressHelper;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class WelcomePageReminderService
{
    protected $mail;

    public function __construct(ZhiguliMailService $mail)
    {
        $this->mail = $mail;
    }

    /**
     * @return array sent, skipped_rate_limit, skipped_no_candidates, errors, candidates_considered
     */
    public function processRun()
    {
        $stats = [
            'sent' => 0,
            'errors' => 0,
            'skipped_rate_limit' => false,
            'skipped_no_candidates' => false,
            'candidates_considered' => 0,
        ];

        if (!$this->rateLimitsAllowSending()) {
            $stats['skipped_rate_limit'] = true;

            return $stats;
        }

        $candidates = $this->buildCandidateList();
        $stats['candidates_considered'] = count($candidates);

        if (empty($candidates)) {
            $stats['skipped_no_candidates'] = true;

            return $stats;
        }

        $perRun = (int) $this->cfg('mail_rate_limits.per_run', 5);
        $toSend = array_slice($candidates, 0, $perRun);

        foreach ($toSend as $item) {
            $sent = $this->dispatchOne($item['auto'], $item['recipient_type'], $item['email'], $item['is_rally_only'], $item['greeting']);
            if ($sent) {
                $stats['sent']++;
            } else {
                $stats['errors']++;
            }
        }

        return $stats;
    }

    protected function dispatchOne(Auto $auto, $recipientType, $email, $isRallyOnly, $greetingHtmlEscaped)
    {
        $queue = MailQueue::create([
            'id_auto' => $auto->id_auto,
            'recipient_type' => $recipientType,
            'scenario' => MailQueue::SCENARIO_WELCOME_PAGE_REMINDER,
            'email' => $email,
            'status' => MailQueue::STATUS_QUEUED,
        ]);

        $auto->load('welcome');
        $ok = $this->mail->sendWelcomePageReminder($auto, $email, $greetingHtmlEscaped, $isRallyOnly);

        if ($ok) {
            $queue->status = MailQueue::STATUS_SENT;
            $queue->sent_at = Carbon::now();
            $queue->save();
        } else {
            $queue->status = MailQueue::STATUS_FAILED;
            $queue->save();
            Log::warning('Welcome page reminder failed', [
                'id_auto' => $auto->id_auto,
                'recipient_type' => $recipientType,
                'email' => $email,
            ]);
        }

        return $ok;
    }

    protected function rateLimitsAllowSending()
    {
        $limits = $this->cfg('mail_rate_limits', []);
        $now = Carbon::now();

        $perMinute = (int) array_get($limits, 'per_minute', 10);
        $perHour = (int) array_get($limits, 'per_hour', 1000);
        $perDay = (int) array_get($limits, 'per_day', 6000);

        $sentLastMinute = MailQueue::sentWithin($now->copy()->subMinute())->count();
        if ($sentLastMinute >= $perMinute) {
            return false;
        }

        $sentLastHour = MailQueue::sentWithin($now->copy()->subHour())->count();
        if ($sentLastHour >= $perHour) {
            return false;
        }

        $sentLastDay = MailQueue::sentWithin($now->copy()->subDay())->count();
        if ($sentLastDay >= $perDay) {
            return false;
        }

        return true;
    }

    /**
     * @return array<int, array{auto: Auto, recipient_type: string, email: string, is_rally_only: bool, greeting: string, never_notified: bool}>
     */
    protected function buildCandidateList()
    {
        $cooldownDays = (int) $this->cfg('mail_rate_limits.reminder_cooldown_days', 3);
        $cooldownSince = Carbon::now()->subDays($cooldownDays);
        $scenario = MailQueue::SCENARIO_WELCOME_PAGE_REMINDER;

        $autos = Auto::query()
            ->whereIn('status', ['OK', 'ONLYRALLY'])
            ->whereColumn('email_sent_status', 'status')
            ->whereHas('welcome', function ($q) {
                $q->where('foreign_type', WelcomePageSetting::FOREIGN_AUTO)
                    ->whereNotNull('welcome_key')
                    ->where('welcome_key', '<>', '');
            })
            ->whereDoesntHave('welcomeVisits')
            ->with('welcome')
            ->orderBy('id_auto')
            ->get();

        $slots = [];

        foreach ($autos as $auto) {
            $isRallyOnly = $auto->status === 'ONLYRALLY';

            if (!$this->autoEmailsAreDeliverable($auto, $isRallyOnly)) {
                continue;
            }

            $ownerEmail = MailAddressHelper::singleEmailOrNull($auto->email_owner);
            $crewEmail = $isRallyOnly ? MailAddressHelper::singleEmailOrNull($auto->email_crew) : null;

            $recipientTypes = $isRallyOnly
                ? [MailQueue::RECIPIENT_OWNER, MailQueue::RECIPIENT_CREW]
                : [MailQueue::RECIPIENT_OWNER];

            foreach ($recipientTypes as $recipientType) {
                if ($recipientType === MailQueue::RECIPIENT_OWNER) {
                    if ($ownerEmail === null) {
                        continue;
                    }
                    $email = $ownerEmail;
                    $greeting = $this->ownerGreeting($auto);
                } else {
                    if ($crewEmail === null) {
                        continue;
                    }
                    if ($ownerEmail !== null && $crewEmail === $ownerEmail) {
                        continue;
                    }
                    $email = $crewEmail;
                    $greeting = $this->crewGreeting($auto);
                }

                if ($greeting === null) {
                    continue;
                }

                if ($this->mail->welcomePageUrlForAuto($auto) === null) {
                    continue 2;
                }

                $queueHistory = MailQueue::query()
                    ->where('id_auto', $auto->id_auto)
                    ->where('recipient_type', $recipientType)
                    ->where('scenario', $scenario)
                    ->get();

                if ($queueHistory->where('created_at', '>=', $cooldownSince)->isNotEmpty()) {
                    continue;
                }

                $neverNotified = $queueHistory->isEmpty();

                $slots[] = [
                    'auto' => $auto,
                    'recipient_type' => $recipientType,
                    'email' => $email,
                    'is_rally_only' => $isRallyOnly,
                    'greeting' => $greeting,
                    'never_notified' => $neverNotified,
                    'id_auto' => $auto->id_auto,
                ];
            }
        }

        $never = array_values(array_filter($slots, function ($s) {
            return $s['never_notified'];
        }));

        if (!empty($never)) {
            return $never;
        }

        return array_values(array_filter($slots, function ($s) {
            return !$s['never_notified'];
        }));
    }

    protected function ownerGreeting(Auto $auto)
    {
        $tail = trim($this->mail->greetingTailName($auto->name_owner));
        if ($tail === '') {
            return null;
        }

        return htmlspecialchars($tail, ENT_QUOTES, 'UTF-8');
    }

    /**
     * Несколько адресов в поле или невалидный ввод — не слать этому авто ничего.
     */
    protected function autoEmailsAreDeliverable(Auto $auto, $isRallyOnly)
    {
        $ownerRaw = trim((string) $auto->email_owner);
        if ($ownerRaw !== '' && MailAddressHelper::singleEmailOrNull($auto->email_owner) === null) {
            return false;
        }

        if ($isRallyOnly) {
            $crewRaw = trim((string) $auto->email_crew);
            if ($crewRaw !== '' && MailAddressHelper::singleEmailOrNull($auto->email_crew) === null) {
                return false;
            }
            if ($ownerRaw === '' && $crewRaw === '') {
                return false;
            }
        } elseif ($ownerRaw === '') {
            return false;
        }

        return true;
    }

    protected function crewGreeting(Auto $auto)
    {
        $parts = [];
        foreach (['name_pilot', 'name_shturman'] as $field) {
            $tail = trim($this->mail->greetingTailName((string) $auto->$field));
            if ($tail !== '') {
                $parts[] = htmlspecialchars($tail, ENT_QUOTES, 'UTF-8');
            }
        }

        if (empty($parts)) {
            return null;
        }

        return implode(' и ', $parts);
    }

    protected function cfg($path = null, $default = null)
    {
        $c = config('zhiguli_mail');
        if ($path === null) {
            return $c;
        }

        return array_get($c, $path, $default);
    }
}
