@extends('layouts.app')

@php
    use App\Contest\ContestApplicationStatus;
    $fest = $zhiguli['fest'] ?? [];
    $rally = $zhiguli['rally'] ?? [];
    $privTg = trim((string) env('PRIVATE_TELEGRAM_CHAT', ''));
    $eventLine = trim(preg_replace('/\s+/', ' ', trim((string) config('app.event_3form')).' '.trim((string) config('app.event_name'))));
    $festWebsiteUrl = trim((string) config('zhiguli_mail.fest.website_url', 'https://ladahistory.com/sputnik2026'));

    $showFestMega = !empty($flags['show_fest_website'])
        || !empty($flags['show_fest_telegram_invite'])
        || !empty($flags['show_fest_max_invite'])
        || !empty($flags['show_venue_block'])
        || !empty($flags['show_yandex_maps']);

    $showFestLinks = !empty($flags['show_fest_website'])
        || !empty($flags['show_fest_telegram_invite'])
        || !empty($flags['show_fest_max_invite']);

    $showRallyMega = !empty($flags['show_rally_anketa_url'])
        || !empty($flags['show_rally_max_chat'])
        || (!empty($flags['show_rally_private_telegram']) && $privTg !== '');
@endphp

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-body p-5 welcome-section-head-welcome">
                    @if(!empty($previewMode))
                        <div class="alert alert-warning mb-4" role="status">
                            <strong>Превью</strong>
                            — status={{ e($previewStatus ?? '') }},
                            pilot={{ !empty($previewPilot) ? '1' : '0' }},
                            rallye={{ e($previewRallye ?? '') }}.
                            Без записи visit/флагов в БД.
                        </div>
                    @endif
                    @include('welcome.partials.welcome-header')

                    @if($autos->isNotEmpty())
                    <p class="welcome-application-section-title mb-2"><strong>Ваши автомобили по телефону и email:</strong></p>
                    <ul class="welcome-application-bullets mb-0 pl-3">
                        @foreach($autos as $auto)
                            @php
                                $line = e($auto->name_mark_auto).' '.e($auto->name_model_auto).' '.$auto->year_auto.' г.';
                                $st = $auto->status;
                                if (in_array($st, ['REG', 'REG22'], true)) {
                                    $statusLabel = 'Заявка на рассмотрении';
                                    $statusClass = 'welcome-auto-status--pending';
                                } elseif ($st === 'OK') {
                                    $statusLabel = 'Заявка одобрена';
                                    $statusClass = 'welcome-auto-status--ok';
                                } elseif ($st === 'ONLYRALLY') {
                                    $statusLabel = 'Заявка на ралли одобрена';
                                    $statusClass = 'welcome-auto-status--rally';
                                } elseif ($st === 'PRIBYL') {
                                    $statusLabel = 'Автомобиль прибыл';
                                    $statusClass = 'welcome-auto-status--arrived';
                                } elseif ($st === 'OPOZDUN') {
                                    $statusLabel = 'Отказ от участия';
                                    $statusClass = 'welcome-auto-status--opozdun';
                                } else {
                                    $statusLabel = 'Заявка отклонена';
                                    $statusClass = 'welcome-auto-status--rejected';
                                }
                            @endphp
                            <li class="mb-2">
                                <span class="welcome-auto-znak">{{ e($auto->znak_auto) }}</span>&nbsp;&mdash; {{ $line }}<br>
                                <span class="{{ $statusClass }}">{{ $statusLabel }}</span>
                                @if(trim((string) $auto->name_pilot) !== '')
                                    @if($statusClass === 'welcome-auto-status--rejected')
                                        <br><span class="welcome-auto-status--rejected">Заявка на ралли отклонена</span>
                                    @else
                                        <br><span class="welcome-auto-status--ok">Заявка на ралли принята</span>
                                    @endif
                                @endif
                            </li>
                        @endforeach
                    </ul>
                    @endif

                    @if($karaokeApplications->isNotEmpty())
                    <p class="welcome-application-section-title mb-2"><strong>Ваши заявки на караоке:</strong></p>
                    <ul class="welcome-application-bullets mb-0 pl-3">
                        @foreach($karaokeApplications as $appK)
                            @php $_kst = ContestApplicationStatus::welcomePresentation((string) $appK->status); @endphp
                            <li class="mb-2">
                                <span class="welcome-auto-znak">{{ e($appK->song_name) }}</span><br>
                                <span class="{{ $_kst['class'] }}">{{ $_kst['label'] }}</span>
                            </li>
                        @endforeach
                    </ul>
                    @endif

                    @if($costumeApplications->isNotEmpty())
                    <p class="welcome-application-section-title mb-2"><strong>Ваши заявки на конкурс костюмов:</strong></p>
                    <ul class="welcome-application-bullets mb-0 pl-3">
                        @foreach($costumeApplications as $appC)
                            @php $_cst = ContestApplicationStatus::welcomePresentation((string) $appC->status); @endphp
                            <li class="mb-2">
                                <span class="welcome-auto-znak">{{ e($appC->costume_name) }}</span><br>
                                <span class="{{ $_cst['class'] }}">{{ $_cst['label'] }}</span>
                            </li>
                        @endforeach
                    </ul>
                    @endif

                    @if($showFestMega)
                    <div class="welcome-section-head">
                        <span class="welcome-section-tab">Фестиваль</span>
                        <span class="welcome-section-line" aria-hidden="true"></span>
                    </div>
                    <div class="welcome-section-body">

                        @if($showFestLinks)
                        <div class="welcome-subblock">
                            <div class="welcome-subblock-title">
                                <span class="welcome-inline-icon"><img src="{{ asset('images/icons/world.svg') }}" alt=""></span>
                                <span class="welcome-subblock-label">ССЫЛКИ:</span>
                            </div>
                            <ul>
                                @if(!empty($flags['show_fest_website']))
                                    <li><a href="{{ e($festWebsiteUrl) }}" target="_blank" rel="noopener noreferrer">Информация о Фестивале.</a></li>
                                    <li><a href="{{ e($rally['info_url'] ?? $rally['anketa_url'] ?? '#') }}" target="_blank" rel="noopener noreferrer">Информация о ралли.</a></li>
                                @endif
                                @if(!empty($flags['show_fest_telegram_invite']) || !empty($flags['show_fest_max_invite']))
                                    <li class="mb-1"><strong>Канал для участников Фестиваля</strong></li>
                                    @if(!empty($flags['show_fest_telegram_invite']))
                                        <li><a href="{{ e($fest['telegram_invite_url'] ?? '#') }}" target="_blank" rel="noopener noreferrer">Telegram</a></li>
                                    @endif
                                    @if(!empty($flags['show_fest_max_invite']))
                                        <li><a href="{{ e(trim($fest['max_invite_url'] ?? '')) }}" target="_blank" rel="noopener noreferrer">Max</a></li>
                                    @endif
                                @endif
                            </ul>
                        </div>
                        @endif

                        @if(!empty($flags['show_venue_block']))
                        <div class="welcome-subblock">
                            <div class="welcome-subblock-title">
                                <span class="welcome-inline-icon"><img src="{{ asset('images/icons/pin-address.svg') }}" alt=""></span>
                                <span class="welcome-subblock-label">АДРЕС:</span>
                            </div>
                            <p class="mb-2"><strong>Площадка фестиваля:</strong></p>
                            <div class="mb-3">{!! $fest['address_lines'] ?? '' !!}</div>
                            <p class="mb-2"><strong>Регистрация прибывающих участников</strong> <span class="text-muted">(для допуска на площадку)</span>:</p>
                            <ul class="mb-0">
                                @if(!empty($fest['coords_text']))
                                    <li>Координаты: {{ e($fest['coords_text']) }}</li>
                                @endif
                                @if(!empty($flags['show_yandex_maps']))
                                    <li><a href="{{ e($fest['yandex_maps_nav_url'] ?? '#') }}" target="_blank" rel="noopener noreferrer">Ссылка для навигатора</a></li>
                                @endif
                            </ul>
                        </div>
                        @endif

                        @if(!empty($flags['show_venue_block']))
                        <div class="welcome-subblock">
                            <div class="welcome-subblock-title">
                                <span class="welcome-inline-icon"><img src="{{ asset('images/icons/clock-v1.svg') }}" alt=""></span>
                                <span class="welcome-subblock-label">ВРЕМЯ:</span>
                            </div>
                            <p class="mb-2"><strong>Время заезда автомобилей на экспозицию</strong></p>
                            <p class="mb-1">21 августа 2026 г. — с 16:00 до 19:00.</p>
                            <p class="mb-2">22 августа 2026 г. — с 8:00 до 9:30.</p>
                            <p class="mb-2">Пожалуйста, выезжайте с запасом. <strong>В 9:30 22 августа</strong> въезд на территорию экспозиции для автомобилей будет прекращён по требованиям безопасности.</p>
                            {{-- Время московское и так очевидно; живые часы не нужны.
                            <p id="welcome-kaluga-clock" class="welcome-samara-clock" aria-live="polite">Сейчас в Калуге …</p>
                            --}}
                        </div>
                        @endif
                    </div>
                    @endif

                    @if($showRallyMega)
                    <div class="welcome-section-head">
                        <span class="welcome-section-tab">РетроРалли</span>
                        <span class="welcome-section-line" aria-hidden="true"></span>
                    </div>
                    <div class="welcome-section-body">
                        <p class="mb-3">Участие в ралли платное. Размер стартового взноса, а также регламентирующие документы находятся на странице сайта с описанием ралли.</p>
                        @if(!empty($flags['show_rally_anketa_url']))
                            <ul class="mb-3">
                                <li><a href="{{ e($rally['info_url'] ?? $rally['anketa_url'] ?? '#') }}" target="_blank" rel="noopener noreferrer">Информация о ралли.</a></li>
                            </ul>
                        @endif
                        @if(!empty($flags['show_rally_max_chat']) || (!empty($flags['show_rally_private_telegram']) && $privTg !== ''))
                        <div class="welcome-subblock">
                            <div class="welcome-subblock-title">
                                <span class="welcome-inline-icon"><img src="{{ asset('images/icons/world.svg') }}" alt=""></span>
                                <span class="welcome-subblock-label">ДЛЯ УЧАСТНИКОВ:</span>
                            </div>
                            <ul class="mb-0">
                                <li class="mb-1"><strong>Чат для участников ралли</strong></li>
                                @if(!empty($flags['show_rally_max_chat']) && trim((string)($rally['telegram_rally_invite_url'] ?? '')) !== '')
                                    <li><a href="{{ e(trim((string)$rally['telegram_rally_invite_url'])) }}" target="_blank" rel="noopener noreferrer">Telegram</a></li>
                                @endif
                                @if(!empty($flags['show_rally_max_chat']) && trim((string)($rally['max_chat_url'] ?? '')) !== '')
                                    <li><a href="{{ e(trim($rally['max_chat_url'])) }}" target="_blank" rel="noopener noreferrer">Max</a></li>
                                @endif
                                @if(!empty($flags['show_rally_private_telegram']) && $privTg !== '')
                                    <li><a href="{{ e($privTg) }}" target="_blank" rel="noopener noreferrer">Telegram — доп. чат</a></li>
                                @endif
                            </ul>
                        </div>
                        @endif
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

{{-- Часы «Сейчас в Калуге» отключены — время московское и так понятно.
@push('scripts')
<script>
(function () {
    function startWelcomeKalugaClock() {
        var el = document.getElementById('welcome-kaluga-clock');
        if (!el) {
            return;
        }
        function tick() {
            try {
                var s = new Date().toLocaleTimeString('ru-RU', {
                    timeZone: 'Europe/Moscow',
                    hour: '2-digit',
                    minute: '2-digit',
                    hour12: false
                });
                el.textContent = 'Сейчас в Калуге ' + s;
            } catch (err) {
                el.textContent = 'Сейчас в Калуге — уточните время в браузере';
            }
        }
        tick();
        setInterval(tick, 10000);
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', startWelcomeKalugaClock);
    } else {
        startWelcomeKalugaClock();
    }
})();
</script>
@endpush
--}}
