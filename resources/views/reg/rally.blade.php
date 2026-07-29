@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">Регистрация на ралли</div>

                <div class="card-body">
                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul>
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    <form method="POST" action="{{ route('reg.rally.store') }}">
                        {{ csrf_field() }}
                        @include('reg.partials.bl-svoi-field')
                        
                        <div class="form-group row mb-3">
                            <label for="name_pilot" class="col-md-4 col-form-label text-md-right">ФИО пилота</label>
                            <div class="col-md-6">
                                <input id="name_pilot" type="text" class="form-control @error('name_pilot') is-invalid @enderror" 
                                    name="name_pilot" value="{{ old('name_pilot') }}" required>
                                @if ($errors->has('name_pilot'))
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $errors->first('name_pilot') }}</strong>
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="form-group row mb-3">
                            <label for="name_shturman" class="col-md-4 col-form-label text-md-right">ФИО штурмана</label>
                            <div class="col-md-6">
                                <input id="name_shturman" type="text" class="form-control @error('name_shturman') is-invalid @enderror" 
                                    name="name_shturman" value="{{ old('name_shturman') }}" required>
                                @if ($errors->has('name_shturman'))
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $errors->first('name_shturman') }}</strong>
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="form-group row mb-3">
                            <label for="phone_pilot" class="col-md-4 col-form-label text-md-right">Телефон пилота</label>
                            <div class="col-md-6">
                                <input id="phone_pilot" type="tel" class="form-control @error('phone_pilot') is-invalid @enderror" 
                                    name="phone_pilot" value="{{ old('phone_pilot') }}" required>
                                @if ($errors->has('phone_pilot'))
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $errors->first('phone_pilot') }}</strong>
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="form-group row mb-3">
                            <label for="town" class="col-md-4 col-form-label text-md-right">Город пилота</label>
                            <div class="col-md-6">
                                <input id="town" type="text" class="form-control @error('town') is-invalid @enderror" 
                                    name="town" value="{{ old('town') }}" required>
                                @if ($errors->has('town'))
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $errors->first('town') }}</strong>
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="form-group row mb-3">
                            <label for="town_shturman" class="col-md-4 col-form-label text-md-right">Город штурмана</label>
                            <div class="col-md-6">
                                <input id="town_shturman" type="text" class="form-control @error('town_shturman') is-invalid @enderror" 
                                    name="town_shturman" value="{{ old('town_shturman') }}" required>
                                @if ($errors->has('town_shturman'))
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $errors->first('town_shturman') }}</strong>
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="form-group row mb-3">
                            <label for="number_prava" class="col-md-4 col-form-label text-md-right">Номер прав</label>
                            <div class="col-md-6">
                                <input id="number_prava" type="text" class="form-control @error('number_prava') is-invalid @enderror" 
                                    name="number_prava" value="{{ old('number_prava') }}" required>
                                @if ($errors->has('number_prava'))
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $errors->first('number_prava') }}</strong>
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="form-group row mb-3">
                            <label for="opyt_rally" class="col-md-4 col-form-label text-md-right">Опыт участия в ралли</label>
                            <div class="col-md-6">
                                <select id="opyt_rally" class="form-control @error('opyt_rally') is-invalid @enderror" name="opyt_rally" required>
                                    <option value="NO" {{ old('opyt_rally') == 'NO' ? 'selected' : '' }}>Нет</option>
                                    <option value="YES" {{ old('opyt_rally') == 'YES' ? 'selected' : '' }}>Да</option>
                                </select>
                                @if ($errors->has('opyt_rally'))
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $errors->first('opyt_rally') }}</strong>
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="form-group row mb-0">
                            <div class="col-md-6 offset-md-4">
                                <button type="submit" class="btn btn-primary">
                                    Зарегистрироваться на ралли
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