@extends('layouts.app')

@section('content')
@php
    $rc = config('zhiguli_mail.rally.contacts', []);
    $email = $rc['email'] ?? 'President@pro-x.pro';
    $phoneTel = $rc['phone_e164'] ?? '+79779974679';
    $phoneDisplay = $rc['phone_display'] ?? '+7 977 997-46-79';
@endphp
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">Регистрация завершена</div>

                <div class="card-body">
                    <div class="text-center">

                        <h2>Поздравляем!</h2>
                        <p>Вы успешно зарегистрировались на ретроралли</p>
                        <p>Подробности и персональная страница — в письме на электронную почту.</p>
                        <p>По всем вопросам обращайтесь:<br>
                        <a href="mailto:{{ e($email) }}">{{ e($email) }}</a><br>
                        Телефон: <a href="tel:{{ e($phoneTel) }}">{{ e($phoneDisplay) }}</a> (12:00-20:00 msk)</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
