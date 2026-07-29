@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">Автомобиль уже зарегистрирован</div>

                <div class="card-body">
                    <div class="alert alert-info">
                        <p>Здравствуйте!</p>
                        <p> &mdash; Автомобиль с номером <strong>{{ $auto->znak_auto }}</strong>
                            уже есть в базе участников.</p>
                        <p><strong>Скорей всего, вы уже зарегистрированы.</strong></p>
                        <p>Если сомневаетесь, свяжитесь с нами по указанным ниже контактам, разберёмся.</p>
                        <ul>
                            <li>Телефон: <a href="tel:+79859915414">+7 985 991-54-14</a></li>
                            <li>Telegram: <a href="https://t.me/golosoff381" target="_blank">@golosoff381</a></li>
                            <li>Макс: <a href="https://max.ru/u/f9LHodD0cOJBgcn2HQHYrhrPjtiVzvHEc_4zgwt55yNaOfq1IWhzfbnzX7E" target="_blank" rel="noopener noreferrer">Алексей Голосов</a></li>
                        </ul>
                    </div>

                    <div class="text-center mt-4">
                        <a href="{{ route('reg.step1') }}" class="btn btn-primary">
                            Зарегистрировать другой номер
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection 