@extends('layouts.app')

@php
    use App\Contest\ParticipantType;
    use App\Models\WelcomePageSetting;
    $welcome_page_title = \App\Http\Controllers\WelcomePageController::PAGE_TITLE;
@endphp

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-body p-5 welcome-section-head-welcome">
                    @include('welcome.partials.welcome-header')

                    <h4 class="mt-2 mb-3">{{ $contestHeading }}</h4>
                    <p class="text-muted small mb-4">Сохраните персональную ссылку:</p>
                    <ul class="small mb-4">
                        <li><a href="{{ route('welcome', ['key' => $welcomeKey]) }}">{{ route('welcome', ['key' => $welcomeKey]) }}</a></li>
                        <li><a href="{{ route('sorry', ['key' => $welcomeKey]) }}">{{ route('sorry', ['key' => $welcomeKey]) }}</a></li>
                    </ul>

                    <div class="welcome-section-body">
                        <p class="mb-2 text-muted"><strong>Данные заявки</strong></p>
                        <ul class="list-unstyled mb-0">
                            <li class="mb-2"><strong>Участник:</strong>
                                {{ $application->participation_type === ParticipantType::BAND ? 'Коллектив' : 'Человек' }}
                            </li>
                            <li class="mb-2">
                                <strong>{{ $application->participation_type === ParticipantType::BAND ? 'Название коллектива' : 'ФИО' }}:</strong>
                                {{ $application->name }}
                            </li>
                            @if($application->participation_type === ParticipantType::BAND && trim((string) $application->name_director) !== '')
                                <li class="mb-2"><strong>ФИО руководителя:</strong> {{ $application->name_director }}</li>
                            @endif
                            <li class="mb-2"><strong>Телефон:</strong> {{ $application->phone }}</li>
                            <li class="mb-2"><strong>Email:</strong> {{ $application->email }}</li>
                            <li class="mb-2"><strong>Город:</strong> {{ $application->city }}</li>
                            @if($foreignType === WelcomePageSetting::FOREIGN_APPLICATIONS_KARAOKE)
                                <li class="mb-2"><strong>Песня:</strong> {{ $application->song_name }}</li>
                            @else
                                <li class="mb-2"><strong>Описание костюма:</strong> {{ $application->costume_name }}</li>
                                <li class="mb-2"><strong>Эпоха:</strong> {{ $application->epoch }}</li>
                                <li class="mb-2"><strong>Стиль:</strong> {{ $application->style }}</li>
                            @endif
                            <li class="mb-0"><strong>О себе:</strong><br>{!! nl2br(e($application->description)) !!}</li>
                        </ul>
                    </div>

                    <p class="mt-4 mb-0 small">
                        <a href="{{ e($zhiguli['fest']['website_url'] ?? '#') }}" target="_blank" rel="noopener noreferrer">Информация о Фестивале.</a><br>
                        <a href="{{ e(($zhiguli['rally']['info_url'] ?? $zhiguli['rally']['anketa_url']) ?? '#') }}" target="_blank" rel="noopener noreferrer">Информация о ралли.</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
