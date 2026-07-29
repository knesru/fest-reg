@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-body">
                    @include('reg.partials.rally-main-header')
                    @include('reg.partials.form-step', ['step' => 1])
                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul>
                                @foreach ($errors->all() as $name=>$error)
                                    <li>{{ $error }}@if($error=='Автомобиль не найден.')
                                            Возможно, вы опечатались в номере или фамилии, либо пока не зарегистированы как участник Фестиваля.
                                            <a href="/"><b>Подать заявку на участие в Фестивале.</b></a>
                                            <br/>
                                            По всем вопросам обращайтесь:<br>
                                                <a href="{{ e(config('zhiguli_mail.rally.contacts.telegram_url')) }}">Telegram</a><br>
                                                <a href="mailto:{{ e(config('zhiguli_mail.rally.contacts.email')) }}">{{ e(config('zhiguli_mail.rally.contacts.email')) }}</a><br>
                                                <a href="tel:{{ e(config('zhiguli_mail.rally.contacts.phone_e164')) }}">{{ e(config('zhiguli_mail.rally.contacts.phone_display')) }}</a><br />(с 12:00 до 20:00 МСК)<br/>
                                        @endif</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    <form method="POST" action="{{ route('reg.rally.step2') }}">
                        {{ csrf_field() }}
                        @include('reg.partials.bl-svoi-field')
                        
                        <div class="form-group row mb-3">
                            <label for="znak_auto" class="col-md-4 col-form-label text-md-right">Гос. номер</label>
                            <div class="col-md-6">
                                <input id="znak_auto" type="text" class="form-control @error('znak_auto') is-invalid @enderror" 
                                    name="znak_auto" value="{{ old('znak_auto') }}">
                                @if ($errors->has('znak_auto'))
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $errors->first('znak_auto') }}</strong>
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="form-group row mb-3">
                            <label for="name_pilot" class="col-md-4 col-form-label text-md-right">Фамилия</label>
                            <div class="col-md-6">
                                <input id="name_pilot" type="text" class="form-control @error('name_pilot') is-invalid @enderror" 
                                    name="name_pilot" value="{{ old('name_pilot') }}">
                                @if ($errors->has('name_pilot'))
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $errors->first('name_pilot') }}</strong>
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="form-group row mb-0">
                            <div class="col-md-4"></div>
                            <div class="col-md-6">
                                <button type="submit" class="btn btn-primary">
                                    Далее
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection 