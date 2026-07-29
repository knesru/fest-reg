<?php

namespace App\Console\Commands;

use App\Services\WelcomePageReminderService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SendWelcomePageReminders extends Command
{
    protected $signature = 'email:send-welcome-page-reminders';

    protected $description = 'Напоминания одобренным участникам зайти на персональную страницу (с лимитами mail_queue)';

    protected $reminderService;

    public function __construct(WelcomePageReminderService $reminderService)
    {
        parent::__construct();
        $this->reminderService = $reminderService;
    }

    public function handle()
    {
        $this->info('Welcome page reminders: starting...');
        $startTime = microtime(true);

        try {
            $stats = $this->reminderService->processRun();
            $executionTime = round(microtime(true) - $startTime, 2);

            if ($stats['skipped_rate_limit']) {
                $this->warn('Пропуск: достигнут лимит отправки (минута / час / день).');
            }
            if ($stats['skipped_no_candidates']) {
                $this->line('Нет подходящих получателей.');
            }

            $logMessage = sprintf(
                'Welcome page reminders done. Candidates: %d, Sent: %d, Errors: %d, Time: %ds',
                $stats['candidates_considered'],
                $stats['sent'],
                $stats['errors'],
                $executionTime
            );
            Log::info($logMessage);
            $this->info($logMessage);
        } catch (\Exception $e) {
            $errorMessage = sprintf(
                'Welcome page reminders failed: %s',
                $e->getMessage()
            );
            Log::error($errorMessage, ['trace' => $e->getTraceAsString()]);
            $this->error($errorMessage);
        }
    }
}
