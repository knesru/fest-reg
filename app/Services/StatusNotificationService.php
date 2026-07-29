<?php

namespace App\Services;

use App\Models\Auto;
use App\Services\TelegramBotService;
use Illuminate\Support\Facades\Log;

class StatusNotificationService
{
    protected $telegramBot;
    protected $zhiguliMail;
    protected $batchSize = 1;
    protected $sleepTime = 5;
    protected $fromEmail = 'anketa@zuz.ru';

    public function __construct(TelegramBotService $telegramBot, ZhiguliMailService $zhiguliMail)
    {
        $this->telegramBot = $telegramBot;
        $this->zhiguliMail = $zhiguliMail;
    }

    // Telegram рассылка
    public function sendTelegramStatusUpdates(&$stats = null)
    {
        $stats = $stats ? $stats : [
            'processed' => 0,
            'sent' => 0,
            'errors' => 0,
            'updated' => 0
        ];
        Auto::whereNotNull('telegram_id')
            ->where('telegram_id', '<>', '')
            ->whereRaw('(telegram_sent_status != status or telegram_sent_status is null)')
            ->orderBy('telegram_id')
            ->chunk(100, function ($records) use (&$stats) {
                $this->processTelegramBatch($records, $stats);
            });
    }

    // Email рассылка
    /**
     * @param array|null $stats
     * @param \Illuminate\Console\Command|null $console вывод в консоль (line)
     * @param bool $debugOkNull тест: только status=OK и email_sent_status IS NULL + дамп письма
     */
    public function sendEmailStatusUpdates(&$stats = null, $console = null, $debugOkNull = false)
    {
        $stats = $stats ? $stats : [
            'processed' => 0,
            'sent' => 0,
            'errors' => 0,
            'updated' => 0
        ];

        $query = Auto::whereNotNull('email_owner')
            ->where('email_owner', '<>', '');

        if ($debugOkNull) {
            $query->where('status', 'OK')->whereNull('email_sent_status');
        } else {
            $query->whereRaw('(email_sent_status != status or email_sent_status is null)');
        }

        $query->orderBy('email_owner')
            ->chunk(5, function ($records) use (&$stats, $console, $debugOkNull) {
                $this->processEmailBatch($records, $stats, $console, $debugOkNull);
            });
    }

    protected function processTelegramBatch($records, &$stats)
    {
        $messagesByUser = array();
        foreach ($records as $record) {
            $stats['processed']++;
            if (!isset($messagesByUser[$record->telegram_id])) {
                $messagesByUser[$record->telegram_id] = array();
            }
            $messagesByUser[$record->telegram_id][] = array(
                'znak_auto' => $record->znak_auto,
                'status' => $record->status,
                'status_text' => $this->getStatusText($record->status),
                'id' => $record->id,
                'record' => $record
            );
        }
        $batch = array();
        foreach ($messagesByUser as $telegramId => $updates) {
            $message = $this->formatTelegramMessage($updates);
            $batch[] = array(
                'telegram_id' => $telegramId,
                'message' => $message,
                'records' => $updates
            );
            if (count($batch) >= $this->batchSize) {
                $this->sendTelegramBatch($batch, $stats);
                $batch = array();
                sleep($this->sleepTime);
            }
        }
        if (!empty($batch)) {
            $this->sendTelegramBatch($batch, $stats);
        }
    }

    protected function processEmailBatch($records, &$stats, $console = null, $debugOkNull = false)
    {
        foreach ($records as $auto) {
            $stats['processed']++;
            try {
                if ($debugOkNull) {
                    $this->dumpCronStatusMailPreview($auto, $console);

                    continue;
                }

                $sent = $this->zhiguliMail->sendCronStatusMissed($auto);
                if ($sent) {
                    $stats['sent']++;
                    $auto->email_sent_status = $auto->status;
                    $auto->save();
                    $stats['updated']++;
                } else {
                    $stats['errors']++;
                }
            } catch (\Exception $e) {
                $stats['errors']++;
                Log::error('Error sending status email', [
                    'error' => $e->getMessage(),
                    'auto' => $auto->znak_auto
                ]);
            }
        }
    }

    protected function sendTelegramBatch($batch, &$stats)
    {
        foreach ($batch as $item) {
            try {
                $this->telegramBot->sendMessage($item['telegram_id'], $item['message']);
                $stats['sent']++;
                foreach ($item['records'] as $record) {
                    if (isset($record['record'])) {
                        $auto = $record['record'];
                        $auto->telegram_sent_status = $record['status'];
                        $saved = $auto->save();
                        if ($saved) {
                            $stats['updated']++;
                        }
                    }
                }
            } catch (\Exception $e) {
                $stats['errors']++;
                Log::error('Error sending telegram message', [
                    'telegram_id' => $item['telegram_id'],
                    'error' => $e->getMessage()
                ]);
            }
        }
    }

    protected function formatTelegramMessage($updates)
    {
        $message = count($updates) > 1 ? "Изменен статус ваших авто:\n\n" : "Изменен статус вашего авто:\n\n";
        $show_link = false;
        $show_fail = false;
        foreach ($updates as $update) {
            $message .= sprintf(
                "Госномер: %s, Новый статус: %s\n",
                $update['znak_auto'],
                $update['status_text']
            );
            if ($update['status'] == 'OK') {
                $show_link = true;
            }
            if ($update['status'] == 'CANCEL') {
                $show_fail = true;
            }
        }
        if ($show_fail) {
            $message .= "\n\nУзнать о причинах можно, связавшись с нами:\nTelegram @golosoff381\nПочта anketa@zuz.ru\n";
        }
        if ($show_link) {
            $inviteUrl = trim((string) config('zhiguli_mail.fest.telegram_invite_url', ''));
            if ($inviteUrl !== '') {
                $message .= "\n\nПодпишитесь на канал для участников, в нём самая актуальная информация {$inviteUrl}.";
            }
        }
        return $message;
    }

    protected function dumpCronStatusMailPreview(Auto $auto, $console = null)
    {
        $payload = $this->zhiguliMail->buildCronStatusMissedPayload($auto);
        if (!$payload) {
            $line = "====\nНет превью для id_auto={$auto->id_auto}, status={$auto->status}\n=====\n";
            $this->writeConsoleLine($console, $line);

            return;
        }

        $preview = $this->zhiguliMail->previewOutgoingHtmlMail(
            $payload['to'],
            $payload['subject'],
            $payload['html']
        );

        $sentLabel = $auto->email_sent_status === null ? 'NULL' : $auto->email_sent_status;
        $block = "====\n";
        $block .= "id_auto: {$auto->id_auto}  znak: {$auto->znak_auto}\n";
        $block .= "status: {$auto->status}  email_sent_status: {$sentLabel}\n";
        $block .= "To: {$preview['to']}\n";
        $block .= "Subject: {$preview['subject']}\n";
        $block .= "--- HEADERS ---\n{$preview['headers']}\n";
        $block .= "--- BODY ---\n{$preview['body']}\n";
        $block .= "=====\n";

        $this->writeConsoleLine($console, $block);
    }

    protected function writeConsoleLine($console, $text)
    {
        if ($console && method_exists($console, 'line')) {
            $console->line($text);
        } else {
            echo $text;
        }
    }

    protected function getStatusText($status)
    {
        $statusMap = [
            'REG' => 'На рассмотрении',
            'REG22' => 'На рассмотрении',
            'OK' => 'Одобрен',
            'ONLYRALLY' => 'Одобрен в ралли',
            'PRIBYL' => 'Одобрен',
            'OPOZDUN' => 'Не явился',
            'CANCEL' => 'К сожалению, отклонен',
        ];
        return isset($statusMap[$status]) ? $statusMap[$status] : $status;
    }

} 