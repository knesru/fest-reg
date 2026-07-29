@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-body" style="padding-bottom: 6rem">
                    @include('reg.partials.form-header', ['step' => 1])
                    <h4 class="mt-3 mb-4">{{ $fest_contest_heading }}</h4>

                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('contest.costume.store') }}" style="margin-top: 2rem;" autocomplete="off">
                        {{ csrf_field() }}
                        @include('reg.partials.bl-svoi-field')
                        @include('contest.partials.participant-and-contact', [
                            'placeholder_collective' => 'Например: Братство поролона и блесток',
                        ])

                        <div class="form-group row mb-3">
                            <label for="costume_name" class="col-md-4 col-form-label text-md-right">Краткое описание костюма</label>
                            <div class="col-md-6">
                                <input id="costume_name" type="text" class="form-control @error('costume_name') is-invalid @enderror"
                                       name="costume_name" value="{{ old('costume_name') }}">
                                @if ($errors->has('costume_name'))
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $errors->first('costume_name') }}</strong>
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="form-group row mb-3">
                            <label for="epoch" class="col-md-4 col-form-label text-md-right">Эпоха</label>
                            <div class="col-md-6">
                                <input id="epoch" type="text" class="form-control @error('epoch') is-invalid @enderror"
                                       name="epoch" value="{{ old('epoch') }}">
                                @if ($errors->has('epoch'))
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $errors->first('epoch') }}</strong>
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="form-group row mb-3">
                            <label for="style" class="col-md-4 col-form-label text-md-right">Стиль</label>
                            <div class="col-md-6">
                                <input id="style" type="text" class="form-control @error('style') is-invalid @enderror"
                                       name="style" value="{{ old('style') }}">
                                @if ($errors->has('style'))
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $errors->first('style') }}</strong>
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="form-group row mb-3">
                            <label for="description" class="col-md-4 col-form-label text-md-right">О себе</label>
                            <div class="col-md-6">
                                <textarea rows="5" class="form-control @error('description') is-invalid @enderror" id="description"
                                          name="description" placeholder="Информация для организаторов (до 2048 символов)">{{ old('description') }}</textarea>
                                @if ($errors->has('description'))
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $errors->first('description') }}</strong>
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="form-group row mb-0">
                            <div class="col-md-4"></div>
                            <div class="col-md-6">
                                <button type="submit" class="btn btn-primary">Отправить заявку</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
