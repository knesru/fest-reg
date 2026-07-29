@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">Что-то пошло не так, хотя должно было так</div>

                <div class="card-body">
                    <div class="alert alert-info">
                        <p>К сожалению, произошла ошибка. Мы уже работаем над её устранением.</p>
                        @if (!empty($error_ref))
                            <p><strong>Номер ошибки: {{ $error_ref }}</strong></p>
                            <p>При обращении в поддержку сообщите этот номер — по нему мы найдём детали в логах.</p>
                        @endif
                        <p>По всем вопросам обращайтесь:</p>
                        <ul>
                            <li>Телефон: <a href="tel:+79859915414">+7 985 991-54-14</a></li>
                            <li>Telegram: <a href="https://t.me/golosoff381" target="_blank">@golosoff381</a></li>
                            <li>Макс: <a href="https://max.ru/u/f9LHodD0cOJBgcn2HQHYrhrPjtiVzvHEc_4zgwt55yNaOfq1IWhzfbnzX7E" target="_blank" rel="noopener noreferrer">Алексей Голосов</a></li>
                            <li>Email: <a href="mailto:anketa@zuz.ru">anketa@zuz.ru</a></li>
                        </ul>
                    </div>

                    <div class="text-center mt-4">
                        <a href="{{ route('reg.step1') }}" class="btn btn-primary">
                            Вернуться на главную
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection 