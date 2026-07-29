<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

class TelegramBotService
{
    private $token;

    public function __construct($token)
    {
        $this->token = $token;
    }

    public function getApiUrl($path, $params = array())
    {
        $getQuery = '';
        if (count($params) > 0) {
            $getQuery = '?' . http_build_query($params);
        }
        return sprintf('https://api.telegram.org/bot%s/%s%s', $this->token, $path, $getQuery);
    }

    public function sendMessage($chatId, $text, $markup = '')
    {
        $data = array(
            'chat_id' => $chatId,
            'text' => $text
        );

        if (!empty($markup)) {
            $data['reply_markup'] = $markup;
        }

        $httpOptions = array(
            'http' => array(
                'method' => 'POST',
                'content' => json_encode($data),
                'header' => 'Content-Type: application/json\r\n' .
                    'Accept: application/json\r\n'
            )
        );

        $context = stream_context_create($httpOptions);
        if (preg_match('/^f\d+$/', $chatId)) {
            Log::info('Fake message: ' . $text);
            return (object)array('success' => 'ok for fake message');
        }

        $result = file_get_contents($this->getApiUrl('sendMessage'), false, $context);
        return json_decode($result);
    }

    public function getWebhookUpdate()
    {
        $data = file_get_contents('php://input');
        Log::info('Webhook update received', array('data' => $data));
        
        try {
            $decoded = json_decode($data, true);
            return $decoded ?: array();
        } catch (\Exception $e) {
            Log::error('Failed to decode webhook update', array('error' => $e->getMessage()));
            return array();
        }
    }

    public function setWebhook($url)
    {
        $data = array(
            'url' => $url,
            'allowed_updates' => array('message', 'callback_query')
        );

        $httpOptions = array(
            'http' => array(
                'method' => 'POST',
                'content' => json_encode($data),
                'header' => 'Content-Type: application/json\r\n' .
                    'Accept: application/json\r\n'
            )
        );

        $context = stream_context_create($httpOptions);
        $result = file_get_contents($this->getApiUrl('setWebhook'), false, $context);
        return json_decode($result);
    }

    public function getWebhook()
    {
        $httpOptions = array(
            'http' => array(
                'method' => 'POST',
                'header' => 'Content-Type: application/json\r\n' .
                    'Accept: application/json\r\n'
            )
        );

        $context = stream_context_create($httpOptions);
        $result = file_get_contents($this->getApiUrl('getWebhookInfo'), false, $context);
        return json_decode($result);
    }

    public function deleteWebhook()
    {
        $httpOptions = array(
            'http' => array(
                'method' => 'POST',
                'header' => 'Content-Type: application/json\r\n' .
                    'Accept: application/json\r\n'
            )
        );

        $context = stream_context_create($httpOptions);
        $result = file_get_contents($this->getApiUrl('deleteWebhook'), false, $context);
        return json_decode($result);
    }

    public function createInlineKeyboard($buttons)
    {
        return json_encode(array(
            'inline_keyboard' => $buttons
        ));
    }

    public function answerCallbackQuery($callbackQueryId, $text = '')
    {
        $data = array(
            'callback_query_id' => $callbackQueryId
        );
        
        if (!empty($text)) {
            $data['text'] = $text;
        }

        $httpOptions = array(
            'http' => array(
                'method' => 'POST',
                'content' => json_encode($data),
                'header' => 'Content-Type: application/json\r\n' .
                    'Accept: application/json\r\n'
            )
        );

        $context = stream_context_create($httpOptions);
        $result = file_get_contents($this->getApiUrl('answerCallbackQuery'), false, $context);
        return json_decode($result);
    }
} 