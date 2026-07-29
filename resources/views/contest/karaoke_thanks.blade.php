@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-body p-5">
                    @include('reg.partials.form-header', ['step' => 1])
                    <h4 class="mt-3 mb-4">{{ $fest_contest_heading }}</h4>
                    <p class="mb-0">Спасибо! Заявка принята. Мы отправили письмо на указанный email.</p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
