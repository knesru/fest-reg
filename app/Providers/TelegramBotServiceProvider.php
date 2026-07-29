<?php

namespace App\Providers;

use App\Services\TelegramBotService;
use Illuminate\Support\ServiceProvider;

class TelegramBotServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->app->singleton(TelegramBotService::class, function ($app) {
            return new TelegramBotService(config('services.telegram.bot_token'));
        });
    }

    public function boot()
    {
        //
    }
} 