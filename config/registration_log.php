<?php

return [

    'path' => storage_path('logs/registration.log'),

    // Сколько дней хранить registration-YYYY-MM-DD.log (Monolog RotatingFileHandler).
    'days' => (int) env('REGISTRATION_LOG_DAYS', 30),

    'level' => env('REGISTRATION_LOG_LEVEL', 'debug'),

];
