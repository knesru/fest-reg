<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">


    @if(isset($welcome_page_title))
        <title>{{ $welcome_page_title }}</title>
    @elseif(!empty($fest_contest_header_image))
        <title>{{ $fest_contest_page_title ?? config('app.name', 'Laravel') }}</title>
    @elseif(isset($rally_header) && $rally_header=='YES')
        <title>Анкета участника ретроралли Спутник 2026</title>
    @else
    <title>{{ config('app.name', 'Laravel') }}</title>
    @endif
    <!-- Styles -->
    <link href="{{ asset('css/app.css') }}" rel="stylesheet">
    <style>
        body {
            font-size: 17px;
            background-color: #f5f5f5;
            font-family: Arial, sans-serif;
        }
        .container {
            margin-bottom: 30px;
        }
        .card {
            border: none;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
        }
        .card-body {
            padding: 2rem 3rem;
        }
        .card-header {
            background-color: #465898;
            color: white;
            border: none;
            font-weight: bold;
            margin-bottom: 4rem;
            padding: 0 1rem;
        }
        .btn-primary {
            background-color: #465898;
            border-color: #465898;
            min-width: 200px;
        }
        .btn-primary:hover {
            background-color: #5a6dad;
            border-color: #5a6dad;
        }
        .btn-primary:active,
        .btn-primary:focus,
        .btn-primary:active:focus,
        .btn-primary:active:hover,
        .btn-primary.active {
            background-color: #3a4a7d;
            border-color: #3a4a7d;
            box-shadow: 0 0 0 0.2rem rgba(70, 88, 152, 0.35);
        }
        .form-control:focus {
            border-color: #465898;
            box-shadow: 0 0 0 0.2rem rgba(0, 150, 210, 0.2);
        }

        .form-check {
            display: flex;
            align-items: center;
            gap: 8px; /* Отступ между чекбоксом и текстом */
        }

        /* Скрываем нативный чекбокс */
        .form-check .form-check-input {
            position: absolute;
            opacity: 0;
            width: 0;
            height: 0;
        }

        /* Кастомный чекбокс */
        .form-check .form-check-label {
            position: relative;
            padding-left: 35px; /* Отступ для текста */
            cursor: pointer;
        }

        /* Белый квадрат с border */
        .form-check .form-check-label::before {
            content: "";
            position: absolute;
            left: 0;
            top: 50%;
            transform: translateY(-50%);
            width: 27px;
            height: 27px;
            border: 1px solid #dfe0e4;
            border-radius: 3px;
            background: white;
            transition: all 0.2s;
        }

        /* Галочка (если чекбокс отмечен) */
        .form-check .form-check-input:checked + .form-check-label::after {
            content: "";
            position: absolute;
            left: 0;
            top: 50%;
            transform: translateY(-50%);
            width: 27px;
            height: 27px;
            background-image: url('/images/icons/checkmark.svg');
            background-repeat: no-repeat;
            background-position: center;
            background-size: 60%; /* Можно регулировать размер галочки */
        }

        .form-check .form-check-input.is-invalid + .form-check-label::before {
            border-color: #dc3545; /* Красная рамка при ошибке */
        }

        .form-check-input:checked {
            background-color: #223169;
            border-color: #223169;
        }
        .form-check-input:focus {
            border-color: #465898;
            box-shadow: 0 0 0 0.2rem rgba(0, 150, 210, 0.2);
        }
        a {
            color: #465898;
        }
        a:hover {
            color: #5a6dad;
        }
        .alert-danger {
            font-size: 1.2em;
            background-color: #fff5f5;
            border-color: #b91e0f;
            color: #b91e0f;
        }
        .alert-danger li {
            list-style:none;
        }
        .custom-file-upload {
            display: inline-block;
            padding: 10px 20px;
            background-color: #465898;
            color: white;
            border-radius: 4px;
            cursor: pointer;
            transition: background-color 0.3s ease;
            text-align: center;
            width: 100%;
            border: 1px solid #465898;
        }
        .custom-file-upload:hover {
            background-color: #465898;
            border-color: #465898;
        }
        .custom-file-upload input[type="file"] {
            display: none;
        }
        #file-names {
            color: #333333;
            font-weight: 500;
            margin-top: 8px;
        }
        #file-names br {
            margin-bottom: 4px;
        }
        .lada-history-copy {
            margin-top: -8rem;
        }
        @media screen and (max-width: 768px) {
            .lada-history-copy {
                margin-top: -5rem;
                font-size: 13px;
            }
            body {
                font-size: 20px;
            }
            input {
                font-size: 1.5rem;
            }
        }
        @media screen and (min-width: 769px) {
            .lada-history-copy {
                margin-top: -8rem;
                font-size: 13px;
            }
            input {
                font-size: 1.5rem;
            }
        }
        .form-header-main h3 {
            color: #b91e0f;
        }
        .razbivka-formy {
            text-align: center;
            margin-top: 2em;
            margin-bottom: 1em;
            color: #465898;
        }
        .reg-heading-accent {
            color: #b91e0f;
        }
        .btn-del-danger {
            background-color: #b91e0f;
            border-color: #c01929;
            font-weight: bold;
            font-size: 1.2em;
            color: #ddd;
            padding: 0.2em 0.4em;
            line-height: 1em;
        }
        .btn-del-danger:hover {
            color: white;
        }
        
        /* Стили для стикера */
        .form-header-row {
            display: flex;
            flex-direction: row;
            align-items: flex-start;
            gap: 32px;
            margin-bottom: -56px;
        }
        .form-header-main {
            flex: 1 1 0;
        }
        .form-header-sticker {
            position: relative;
            min-width: 188px;
            max-width: 204px;
            top: -26px;
        }
        .welcome-contacts-stack {
            display: flex;
            flex-direction: column;
            gap: 18px;
            align-items: flex-end;
        }
        .welcome-contacts-stack .form-header-sticker {
            top: 0;
        }
        .welcome-contacts-label {
            font-weight: 700;
            margin-bottom: 4px;
            color: #465898;
            text-transform: uppercase;
            font-size: 0.85em;
            letter-spacing: 0.02em;
        }
        .sticker-shadow {
            position: absolute;
            left: -7px;
            top: -12px;
            width: 0;
            height: 0;
            border-left: 8px solid transparent;
            border-bottom: 18px solid #c8c5a6;
            z-index: 1;
            filter: blur(2px);
        }
        .sticker {
            background: #fefedc;
            box-shadow: -4px 5px 5px rgba(200,180,0,0.10);
            padding: 18px 18px 14px 18px;
            margin-top: -12px;
            position: relative;
            z-index: 2;
        }
        .sticker-content {
            color: #465898;
            font-size: 1em;
            line-height: 1.5;
        }
        .sticker-content a {
            color: #465898;
            text-decoration: none;
        }
        .sticker-content a:hover {
            color: #5a6dad;
            text-decoration: underline;
        }
        .contact-item {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 4px;
        }
        .contact-item.contact-item-messengers {
            flex-wrap: nowrap;
            column-gap: 10px;
            row-gap: 4px;
        }
        .contact-pair {
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .contact-icon {
            width: 16px;
            height: 16px;
            flex-shrink: 0;
        }
        .sticker-content .contact-email-rally {
            font-size: 0.8em;
            word-break: break-all;
        }
        .contact-time {
            font-size: 0.9em;
            color: #666;
            text-align: right;
        }
        
        .welcome-event-line {
            color: #465898;
            font-weight: bold;
            font-size: 1em;
            line-height: 1.5;
        }
        /* Как текст в стикере («По всем вопросам обращайтесь»): .sticker-content */
        .welcome-event-line--application {
            font-size: 1em;
            line-height: 1.5;
        }
        .welcome-application-section-title {
            color: #666;
        }
        .welcome-application-section-title strong {
            color: #666;
            font-weight: bold;
        }
        .welcome-application-bullets {
            list-style-type: disc;
        }
        .welcome-application-intro {
            margin-top: 1.5rem;
        }
        .welcome-section-head-welcome > .form-header-row + .welcome-application-intro {
            margin-top: 0.5rem;
        }
        .welcome-application-bullets + .welcome-application-intro {
            margin-top: 1.5rem;
        }
        .welcome-auto-znak {
            color: #666;
            font-weight: bold;
            font-size: 1em;
            line-height: 1.5;
        }
        .welcome-auto-status--pending,
        .welcome-auto-status--rally {
            color: #666;
        }
        .welcome-auto-status--ok {
            color: #465898;
        }
        .welcome-auto-status--arrived {
            color: #465898;
            font-weight: bold;
            text-decoration: underline;
        }
        .welcome-auto-status--rejected {
            color: #b91e0f;
        }
        .welcome-auto-status--opozdun {
            color: #666;
        }
        .welcome-subblock {
            margin-top: 1.25rem;
        }
        .welcome-subblock > ul {
            padding-left: 55px;
        }
        .welcome-subblock > p,
        .welcome-subblock > div:not(.welcome-subblock-title) {
            margin-left: 38px;
        }
        .welcome-subblock-title {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
        }
        .welcome-subblock-label {
            color: #b91e0f;
        }
        .welcome-inline-icon {
            width: 20px;
            height: 20px;
            flex-shrink: 0;
        }
        .welcome-inline-icon img {
            width: 100%;
            height: 100%;
            display: block;
        }
        .welcome-samara-clock {
            text-align: center;
            color: #b91e0f;
            font-weight: bold;
            margin-top: 1rem;
            margin-bottom: 0.25rem;
        }
        @keyframes fest-contact-prefill-flash {
            0% {
                background-color: rgba(70, 88, 152, 0.28);
                border-color: #465898;
                box-shadow: 0 0 0 0.15rem rgba(70, 88, 152, 0.22);
            }
            100% {
                background-color: #fff;
                border-color: #ced4da;
                box-shadow: none;
            }
        }
        .form-control.fest-contact-prefill-flash {
            animation: fest-contact-prefill-flash 0.75s ease-out 1;
        }
        .welcome-section-head {
            display: flex;
            align-items: flex-end;
            margin-top: 1.75rem;
            margin-bottom: 0.35rem;
        }
        .welcome-section-head-welcome > .welcome-section-head:first-child {
            margin-top: 0.35rem;
        }
        .welcome-section-tab {
            padding: 5px 17px;
            background-color: #465898;
            color: #fff;
            font-weight: bold;
            flex-shrink: 0;
            line-height: 1.3;
        }
        .welcome-section-line {
            flex: 1;
            height: 3px;
            background-color: #465898;
            min-width: 12px;
        }
        .welcome-section-body {
            padding-top: 0.35rem;
            padding-bottom: 0.25rem;
        }

        /* Стили для табов шагов */
        .form-steps-tabs {
            position: relative;
            display: flex;
            margin-bottom: 2rem;
        }
        .step-tab {
            padding: 5px 17px;
            background-color: #cecece;
            color: #666;
            border: none;
            margin-right: 4px;
            font-weight: bold;
            cursor: default;
            position: relative;
        }
        .step-tab.active {
            background-color: #465898;
            color: white;
            height: calc(100% - 2px);
        }
        .step-tabs-line {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 3px;
            background-color: #465898;
            z-index: 1;
        }
        
        /* Адаптивность для мобильных устройств */
        @media screen and (max-width: 768px) {
            .form-header-row {
                flex-direction: column;
                gap: 16px;
                margin-bottom: 0;
            }
            .form-header-sticker {
                order: -1;
                top: 0;
                min-width: auto;
                max-width: none;
                width: 100%;
            }
            .sticker-shadow {
                display: none;
            }
            .sticker {
                margin-top: 0px;
                margin-bottom: -15px;
            }
            .step-tab {
                padding: 10px 16px;
                font-size: 14px;
            }
            .welcome-section-tab {
                padding: 10px 16px;
                font-size: 14px;
            }
        }
    </style>
</head>
<body>
    <div id="app">
        <main class="py-4  mt-4">
            <div class="container mt-4">
                <div class="row justify-content-center">
                    <div class="col-md-8">
                        <div class="text-center mb-4" style="margin-top: 0">
                            <a href="https://ladahistory.com">
                            @if (!empty($fest_contest_header_image))
                                    <img src="{{ asset($fest_contest_header_image) }}" alt="Lada History" title="Lada History" class="img-fluid">
                            @elseif (isset($rally_header))
                                    <img src="{{ asset('images/rally_header.svg') }}" alt="Lada History" title="Lada History" class="img-fluid">
                                @else
                                <img src="{{ asset('images/LogoZhiguli.svg') }}" alt="Lada History" title="Lada History" class="img-fluid">
                                @endif
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            @yield('content')
            <div class="container">
                <div class="row justify-content-center">
                    <div class="col-md-8">
                        <div class="text-center mt-1">
                            <img src="{{ asset('images/LadaHistory.svg') }}" alt="Lada History" title="Lada History" class="img-fluid" style="max-width: 700px;">
                            <p class="lada-history-copy">&copy; <a href="https://ladahistory.com">LadaHistory</a> 2026</p>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Scripts -->
    <script src="{{ asset('js/app.js') }}"></script>
    <script src="{{ asset('js/photos.js') }}"></script>
    @stack('scripts')
</body>
</html> 