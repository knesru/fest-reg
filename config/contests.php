<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Верхнее изображение на страницах конкурсов (путь относительно public/)
    |--------------------------------------------------------------------------
    */
    'karaoke_header_image' => env('CONTEST_KARAOKE_HEADER', 'images/LogoZhiguli.svg'),
    'costume_header_image' => env('CONTEST_COSTUME_HEADER', 'images/LogoZhiguli.svg'),

    'mail' => [
        'karaoke_subject' => 'Регистрация в конкурсе караоке',
        'costume_subject' => 'Регистрация в конкурсе костюмов',
    ],
];
