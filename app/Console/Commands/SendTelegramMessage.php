<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\TelegramBotService;

class SendTelegramMessage extends Command
{
    protected $signature = 'telegram:send-message {telegram_id}';
    protected $description = 'Send a custom message to a Telegram user by telegram_id';

    protected $telegramBot;

    public function __construct(TelegramBotService $telegramBot)
    {
        parent::__construct();
        $this->telegramBot = $telegramBot;
    }

    public function handle()
    {
        $telegramId = $this->argument('telegram_id');
        $text = "Здравствуйте. Мы заметили, что вы не завершили регистрацию. 
        Если это произошло по причине ошибки формы регистрации, попробуйте, пожалуйста, еще раз или напишите
        в техподдержку @unomi";

        try {
            $result = $this->telegramBot->sendMessage($telegramId, $text);
            $this->info('Message sent successfully.');
            $this->line('Telegram API response: ' . json_encode($result));
        } catch (\Exception $e) {
            $this->error('Failed to send message: ' . $e->getMessage());
        }
    }
} 