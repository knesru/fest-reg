@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">Регистрация на ретроралли</div>

                <div class="card-body">
                    <div class="alert alert-info">
                        <p>О начале регистрации на ретроралли будет объявлено дополнительно.</p>
                    </div>

                    @include('reg.partials.rally-contacts-list')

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
