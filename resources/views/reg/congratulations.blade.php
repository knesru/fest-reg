@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">Регистрация завершена</div>

                <div class="card-body">
                    <div class="text-center">

                        @if($status==='OK')
                        <h2>Всё получилось!<br>
                            Ваша заявка на участие в Фестивале «Спутник 2026» принята и одобрена. Ждём вас!</h2><br><br>
                        <p>Сайт фестиваля, схема проезда и чаты для участников — в письме на ваш email.</p>

                                @else
                        <h2>Поздравляем!</h2>
                        <p>Вы успешно зарегистрировались на Фестиваль «Спутник 2026»</p>
                        
{{--                            @if(session('rally_registered'))--}}
{{--                                <p>Вы также зарегистрировались на участие в ралли.</p>--}}
{{--                            @endif--}}
                        @endif



                        <p>Мы отправили подтверждение на ваш email.</p>
                            @if(isset($rally) && $rally=='YES' && isset($znak_auto) && isset($name_pilot))
                                <p>Вы можете <a href="/rally/step2?znak_auto={{$znak_auto}}&name_pilot={{$name_pilot}}"><b>зарегистрироваться на ретроралли прямо сейчас!</b></a></p>
                            @endif
                            <br><b><a href="/" id="fest-reg-another-car">Зарегистрировать ещё один автомобиль</a></b><br><br>
                        
                        <p>По всем вопросам обращайтесь:<br>
                        <a href="mailto:{{ config('zhiguli_mail.from_email') }}">{{ config('zhiguli_mail.from_email') }}</a><br>
                        Телефон: <a href="tel:{{ e(config('zhiguli_mail.org_support_phone_e164')) }}">{{ e(config('zhiguli_mail.org_support_phone_e164')) }}</a> (12:00-20:00 msk)</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/fest-reg-contact-draft.js') }}"></script>
<script>
    FestRegContactDraft.boot({
        extend: true,
        anotherCarLink: '#fest-reg-another-car'
    });
</script>
@endpush 