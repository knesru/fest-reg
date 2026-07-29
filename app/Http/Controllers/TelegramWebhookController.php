<?php

namespace App\Http\Controllers;

use App\Services\TelegramBotService;
use App\Models\Auto;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Request;

class TelegramWebhookController extends Controller
{
    protected $telegramBot;
    protected $baseUrl;

    public function __construct(TelegramBotService $telegramBot)
    {
        $this->telegramBot = $telegramBot;
        $this->baseUrl = config('app.url');
    }

    public function handle(Request $request)
    {
        //$this->telegramBot->setWebhook('https://lh-reg-2026.golosoff.su/api/telegram/webhook');
        try {
            $update = $this->telegramBot->getWebhookUpdate();
            
            if (empty($update) || !isset($update['message'])) {
                Log::warning('Invalid webhook update received', ['update' => $update]);
                return response()->json(['status' => 'error', 'message' => 'Invalid update']);
            }

            $message = $update['message'];
            $chatId = $message['chat']['id'];
            $userId = $message['from']['id'];
            $username = isset($message['from']['username']) ? $message['from']['username'] : null;

            $this->processMessage($chatId, $userId, $username);

            return response()->json(['status' => 'success']);
        } catch (\Exception $e) {
            Log::error('Error processing webhook', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json(['status' => 'error', 'message' => 'Internal server error'], 500);
        }
    }

    protected function processMessage($chatId, $userId, $username)
    {
        $autoRecords = Auto::where('telegram_id', $userId)->get();

        if ($autoRecords->isEmpty()) {
            $this->sendRegistrationMessage($chatId, $userId, $username);
        } else {
            $this->sendAutoList($chatId, $autoRecords, $userId, $username);
        }
    }



    protected function sendRegistrationMessage($chatId, $userId, $username)
    {
        $registrationUrl = $this->getRegistrationUrl($userId, $username);

        $message = "Здравствуйте! Для регистрации на Фестиваль «Спутник» пройдите по ссылке:\n" . $registrationUrl;
        
        $this->telegramBot->sendMessage($chatId, $message);
    }

    protected function sendAutoList($chatId, $autoRecords, $userId, $username)
    {
        $message = "Ваши зарегистрированные автомобили:\n\n";
        
        foreach ($autoRecords as $auto) {
            $message .= sprintf(
                "Госномер: %s %s\n",
                $auto->znak_auto,
                $this->getStatusText($auto->status)
            );
        }

        $registrationUrl = $this->getRegistrationUrl($userId, $username);
        $message .= "\n\nДля регистрации еще одного автомобиля на Фестиваль «Спутник» пройдите по ссылке:\n" . $registrationUrl;

        $this->telegramBot->sendMessage($chatId, $message);
    }

    protected function getStatusText($status)
    {
        //'REG','REG22','OK','CANCEL','OPOZDUN','PRIBYL'
        $statusMap = array(
            'REG' => 'На рассмотрении',
            'REG22' => 'На рассмотрении',
            'OK' => 'Одобрен',
            'PRIBYL' => 'Отклонен',
            'OPOZDUN' => 'Не явился',
        );

        return isset($statusMap[$status]) ? $statusMap[$status] : $status;
    }

    /**
     * @param $userId
     * @param $username
     * @return string
     */
    protected function getRegistrationUrl($userId, $username)
    {
        $data = array(
            'id' => $userId,
            'username' => $username
        );

        $encodedData = base64_encode(json_encode($data));
        $registrationUrl = $this->baseUrl . '/?data=' . $encodedData;
        return $registrationUrl;
    }

    public function info(){
        //return 'xxx';
        return $this->telegramBot->getWebhook();
    }
} 