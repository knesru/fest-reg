@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">Страница не найдена</div>
                <div class="card-body text-center">
                    <p>Ссылка недействительна или устарела.</p>
                    <p>Вы можете <a href="{{ route('reg.step1') }}">подать заявку на участие</a> в Фестивале «Спутник».</p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
