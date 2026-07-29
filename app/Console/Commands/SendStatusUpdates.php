<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\TelegramBotService;
use App\Models\Auto;
use Illuminate\Support\Facades\Log;
use App\Services\StatusNotificationService;

class SendStatusUpdates extends Command
{
    protected $signature = 'telegram:send-status-updates';
    protected $description = 'Send status updates to Telegram users';
    
    protected $telegramBot;
    protected $batchSize = 30; // Количество сообщений в одном пакете
    protected $sleepTime = 2; // Задержка между пакетами в секундах
    protected $statusNotificationService;
    
    public function __construct(TelegramBotService $telegramBot, StatusNotificationService $statusNotificationService)
    {
        parent::__construct();
        $this->telegramBot = $telegramBot;
        $this->statusNotificationService = $statusNotificationService;
    }

    public function handle()
    {
        $this->info('Starting status updates sending...');
        $startTime = microtime(true);
        
        $stats = array(
            'processed' => 0,
            'sent' => 0,
            'errors' => 0,
            'updated' => 0
        );

        try {
            $this->statusNotificationService->sendTelegramStatusUpdates($stats);
            $executionTime = round(microtime(true) - $startTime, 2);
            
            // Логируем итоговую статистику
            $logMessage = sprintf(
                "Status updates completed. Processed: %d, Sent: %d, Errors: %d, Updated: %d, Time: %ds",
                $stats['processed'],
                $stats['sent'],
                $stats['errors'],
                $stats['updated'],
                $executionTime
            );
            
            Log::info($logMessage);
            $this->info($logMessage);

        } catch (\Exception $e) {
            $errorMessage = sprintf(
                "Error in status updates: %s\nTrace: %s",
                $e->getMessage(),
                $e->getTraceAsString()
            );
            
            Log::error($errorMessage);
            $this->error($errorMessage);
        }
    }

    protected function processBatch($records, &$stats)
    {
        $messagesByUser = array();

        // Группируем сообщения по пользователям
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
                'record' => $record // Сохраняем всю запись для обновления
            );
        }

        // Отправляем сообщения пакетами
        $batch = array();
        foreach ($messagesByUser as $telegramId => $updates) {
            $message = $this->formatMessage($updates);
            $batch[] = array(
                'telegram_id' => $telegramId,
                'message' => $message,
                'records' => $updates
            );

            // Если накопили пакет, отправляем
            if (count($batch) >= $this->batchSize) {
                $this->sendBatch($batch, $stats);
                $batch = array();
                sleep($this->sleepTime);
            }
        }

        // Отправляем оставшиеся сообщения
        if (!empty($batch)) {
            $this->sendBatch($batch, $stats);
        }
    }

    protected function sendBatch($batch, &$stats)
    {
        foreach ($batch as $item) {
            try {
                $this->telegramBot->sendMessage($item['telegram_id'], $item['message']);
                $stats['sent']++;

                // Обновляем статусы в базе через модель
                foreach ($item['records'] as $record) {
                    try {
                        // Используем сохраненную запись напрямую
                        if (isset($record['record'])) {
                            $auto = $record['record'];
                            Log::info('Updating status', [
                                'id' => $auto->id,
                                'old_status' => $auto->telegram_sent_status,
                                'new_status' => $record['status']
                            ]);
                            
                            $auto->telegram_sent_status = $record['status'];
                            $saved = $auto->save();
                            
                            if ($saved) {
                                $stats['updated']++;
                                Log::info('Status updated successfully', [
                                    'id' => $auto->id,
                                    'status' => $record['status']
                                ]);
                            } else {
                                Log::error('Failed to save status', [
                                    'id' => $auto->id,
                                    'status' => $record['status']
                                ]);
                            }
                        } else {
                            Log::error('Record not found in update array', ['record' => $record]);
                        }
                    } catch (\Exception $e) {
                        Log::error('Error updating status', [
                            'error' => $e->getMessage(),
                            'record' => $record
                        ]);
                    }
                }

            } catch (\Exception $e) {
                $stats['errors']++;
                Log::error('Error sending message', array(
                    'telegram_id' => $item['telegram_id'],
                    'error' => $e->getMessage()
                ));
            }
        }
    }

    protected function formatMessage($updates)
    {

        $message = "Изменен статус вашего авто:\n\n";
        if(count($updates)>1){
            $message = "Изменен статус ваших авто:\n\n";
        }

        $show_link = false;
        $show_fail = false;

        foreach ($updates as $update) {
            $message .= sprintf(
                "Госномер: %s, Новый статус: %s\n",
                $update['znak_auto'],
                $update['status_text']
            );
            if($update['status']=='OK'){
                $show_link = true;
            }
            if($update['status']=='CANCEL'){
                $show_fail = true;
            }
        }

        if($show_fail){
            $message .= "\n\n
            Узнать о причинах можно, связавшись с нами:\n
            Telegram @golosoff381\n
            Почта anketa@zuz.ru\n";
        }

        if($show_link){
            $inviteUrl = trim((string) config('zhiguli_mail.fest.telegram_invite_url', ''));
            if ($inviteUrl !== '') {
                $message .= "\n\nПодпишитесь на канал для участников, в нём самая актуальная информация {$inviteUrl}.";
            }
        }


        
        return $message;
    }

    protected function getStatusText($status)
    {
        $statusMap = array(
            'REG' => 'На рассмотрении',
            'REG22' => 'На рассмотрении',
            'OK' => 'Одобрен',
            'PRIBYL' => 'Одобрен',
            'OPOZDUN' => 'Не явился',
            'CANCEL' => 'К сожалению, отклонен',
            'ONLYRALLY' => 'Одобрен на ралли',
        );

        return isset($statusMap[$status]) ? $statusMap[$status] : $status;
    }
} 