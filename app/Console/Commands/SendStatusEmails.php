<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\StatusNotificationService;
use Illuminate\Support\Facades\Log;

class SendStatusEmails extends Command
{
    protected $signature = 'email:send-status-updates
                            {--debug-ok-null : Тест: только OK и email_sent_status=null, дамп заголовков и тела в консоль}';

    protected $description = 'Send status updates to users via email';
    protected $statusNotificationService;

    public function __construct(StatusNotificationService $statusNotificationService)
    {
        parent::__construct();
        $this->statusNotificationService = $statusNotificationService;
    }

    public function handle()
    {
        $this->info('Starting email status updates sending...');
        $startTime = microtime(true);
        $stats = array(
            'processed' => 0,
            'sent' => 0,
            'errors' => 0,
            'updated' => 0
        );
        $debugOkNull = (bool) $this->option('debug-ok-null');
        if ($debugOkNull) {
            $this->warn('Режим теста: только status=OK и email_sent_status IS NULL — дамп письма в консоль, отправки нет.');
        }

        try {
            $this->statusNotificationService->sendEmailStatusUpdates($stats, $this, $debugOkNull);
            $executionTime = round(microtime(true) - $startTime, 2);
            $logMessage = sprintf(
                "Email status updates completed. Processed: %d, Sent: %d, Errors: %d, Updated: %d, Time: %ds",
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
                "Error in email status updates: %s\nTrace: %s",
                $e->getMessage(),
                $e->getTraceAsString()
            );
            Log::error($errorMessage);
            $this->error($errorMessage);
        }
    }
} 