<?php

/**
 * Контент писем и ссылки для регистрации Фестиваля Спутник / ралли — менять здесь без правок тел шаблонов в коде.
 */
return [

    'api_token' => env('ZHIGULI_MAIL_API_TOKEN', ''),
    'from_email' => env('ZHIGULI_MAIL_FROM', 'anketa@zuz.ru'),
    /** Reply-To для ответов на письма (по умолчанию тот же ящик, что From). */
    'reply_to_email' => env('MAIL_REPLY_TO', env('ZHIGULI_MAIL_FROM', 'anketa@zuz.ru')),
    /** Телефон организаторов (E.164) для писем и welcome — как на страницах ошибок. */
    'org_support_phone_e164' => env('ZHIGULI_ORG_PHONE', '+79859915414'),

    'fest' => [
        'year_public' => '2026',
        'title_laquo' => 'Спутник 2026',
        'retro_title' => 'Спутник',
        'website_url' => env('FEST_WEBSITE_URL', 'https://ladahistory.com/sputnik2026'),
        'telegram_invite_url' => env('FEST_TELEGRAM_INVITE_URL', 'https://t.me/+itrQvjDQiw45YTJi'),
        'max_invite_url' => env('FEST_MAX_INVITE_URL', 'https://max.ru/join/YUfeT9XqKyEJiIqf8W5QYz_2u-bWbwQn9Be2ZHWTGK4'),
        'yandex_maps_nav_url' => 'https://yandex.ru/maps/?pt=36.221194,54.511128&z=17&l=map',
        'coords_text' => '54.511128, 36.221194',
        'address_lines' => 'Адрес: г. Калуга, Яченская набережная<br>',
        'arrival_intro' => 'Регистрация прибывающих участников:<br>',
        'load_dates_html' =>
            'Время заезда автомобилей на экспозицию:<br>'
            . '21 августа 2026 г. 16:00-19:00.<br>'
            . '22 августа 2026 г. 8:00-9:30.<br><br>'
            . 'Планируйте время прибытия, в 9:30 въезд на площадку будет закрыт по соображениям безопасности.<br><br>',
    ],

    'rally' => [
        'anketa_url' => env('RALLY_INFO_URL', 'https://ladahistory.com/rally_sputnik_2026'),
        /** Информация о ралли (тот же URL, отдельный ключ для подписей на welcome). */
        'info_url' => env('RALLY_INFO_URL', 'https://ladahistory.com/rally_sputnik_2026'),
        /* Telegram-чат участников ралли (не путать с орг. контактами). */
        'telegram_rally_invite_url' => env('RALLY_TELEGRAM_INVITE_URL', 'https://t.me/+DkrJ1kB4H2wwYjky'),
        /* Max-чат участников ралли (не путать с орг. контактами). */
        'max_chat_url' => env('RALLY_MAX_CHAT_URL', 'https://max.ru/join/tla-bG5vBhDY9Iobs_mtmTmR0A9fo90LYcH0b8l26Vg'),
        /** Reply-To для писем про ралли (From остаётся from_email). */
        'reply_to_email' => env('RALLY_MAIL_REPLY_TO', 'President@pro-x.pro'),
        'contacts' => [
            'phone_e164' => env('RALLY_ORG_PHONE', '+79779974679'),
            'phone_display' => env('RALLY_ORG_PHONE_DISPLAY', '+7 977 997-46-79'),
            'telegram_url' => env('RALLY_ORG_TELEGRAM', 'https://t.me/offman69'),
            'max_url' => env('RALLY_ORG_MAX', 'https://max.ru/u/f9LHodD0cOLaiju_yh-GO5A2rIK_ELPPre_pVwcLatTszeCOM_SQwYYmwCw'),
            'max_label' => env('RALLY_ORG_MAX_LABEL', 'Макс'),
            'email' => env('RALLY_ORG_EMAIL', 'President@pro-x.pro'),
        ],
    ],

    'contacts' => [
        'telegram_org_url' => 'https://t.me/golosoff381',
        'max_org_url' => 'https://max.ru/u/f9LHodD0cOJyPIJHTWyZGPorcFFfq1ApnPcB-FIOkfm5ukLQV2UBsG_dIyo',
    ],

    /*
    |--------------------------------------------------------------------------
    | Тексты заголовков (subject)
    |--------------------------------------------------------------------------
    */
    'subjects' => [
        'fest_anketa' => 'Спасибо за регистрацию на Фестиваль «Спутник»!',
        'admin_fest_ok' => 'Ваш автомобиль одобрен для участия в Фестивале «Спутник»!',
        'admin_fest_cancel' => 'Ваша заявка для участия в Фестивале «Спутник» отклонена',
        'admin_fest_arrived' => 'С прибытием на Фестиваль «Спутник»!',
        'rally_anketa_after_fest_ok' => 'Регистрация на ретроралли «Спутник»',
        'admin_rally_ok' => 'Регистрация на ретроралли «Спутник»!',
        'cron_ok_reminder' => 'Телеграм-канал Фестиваля «Спутник»',
        'cron_cancel' => 'Фестиваль «Спутник». Статус автомобиля — отклонён!',
        'cron_onlyrally' => 'Чат участников ретроралли «Спутник»',
        'rally_payment' => 'Ваш стартовый взнос принят!',
        'welcome_page_reminder_fest' => 'Спутник 2026: загляните на персональную страницу',
        'welcome_page_reminder_rally' => 'Ретроралли «Спутник»: ваша персональная страница',
    ],

    /*
    |--------------------------------------------------------------------------
    | Обязательный призыв в письмах одобрения (фест OK / ONLYRALLY)
    |--------------------------------------------------------------------------
    */
    /** Текст без ссылки; ссылка на «Персональную страницу» собирается в ZhiguliMailService. */
    'must_visit_welcome_subscribe' =>
        '<strong>ОБЯЗАТЕЛЬНО</strong> зайдите на :welcome_page: и <strong>ПОДПИШИТЕСЬ</strong> '
        .'на информационный канал для участников в Telegram или Максе.<br><br>',

    /*
    |--------------------------------------------------------------------------
    | Лимиты исходящей почты (mail_queue, статус sent)
    |--------------------------------------------------------------------------
    */
    'mail_rate_limits' => [
        'per_minute' => 10,
        'per_hour' => 1000,
        'per_day' => 6000,
        'per_run' => 5,
        'reminder_cooldown_days' => 3,
    ],

    /*
    |--------------------------------------------------------------------------
    | Старое письмо об оплате стартового взноса (раньше отправлялось из adm-reg)
    |--------------------------------------------------------------------------
    */
    'rally_payment' => [
        'retro_ralli_title' => 'Спутник 2026',
        'site_url' => env('FEST_WEBSITE_URL', 'https://ladahistory.com/sputnik2026'),
    ],
];
