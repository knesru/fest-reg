@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-body">
                    @include('reg.partials.form-header', ['step' => 1])
                    @include('reg.partials.form-step', ['step' => 1])
                    
                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul>
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('reg.step2') }}">
                        {{ csrf_field() }}
                        @include('reg.partials.bl-svoi-field')
                        
                        <div class="form-group row mb-3">
                            <label for="znak_auto" class="col-md-4 col-form-label text-md-right">Гос. номер автомобиля</label>
                            <div class="col-md-6">
                                <input id="znak_auto" type="text" class="form-control @error('znak_auto') is-invalid @enderror" 
                                    name="znak_auto" value="{{ old('znak_auto') }}" required placeholder="A123AA77">
                                @if ($errors->has('znak_auto'))
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $errors->first('znak_auto') }}</strong>
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="form-group row mb-3">
                            <label class="col-md-4 col-form-label text-md-right">Номер необычный</label>
                            <div class="col-md-6">
                                <div class="form-check">
                                    <input class="form-check-input @if ($errors->has('znak_check')) is-invalid @endif" type="checkbox"
                                        name="znak_check" id="znak_check" value="1" {{ old('znak_check') ? 'checked' : '' }} >
                                    <label class="form-check-label" for="znak_check">
                                        (иностранный, чёрный и т. п.)
                                    </label>
                                    @if ($errors->has('znak_check'))
                                        <span class="invalid-feedback" role="alert">
                                            <strong>{{ $errors->first('znak_check') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="form-group row mb-3">
                            <label for="town_auto" class="col-md-4 col-form-label text-md-right">Город</label>
                            <div class="col-md-6">
                                <input id="town_auto" type="text" class="form-control @error('town_auto') is-invalid @enderror" 
                                    name="town_auto" value="{{ old('town_auto') }}" required placeholder="Владивосток">
                                @if ($errors->has('town_auto'))
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $errors->first('town_auto') }}</strong>
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="form-group row mb-0">
                            <div class="col-md-4"></div>
                            <div class="col-md-6">
                                <button type="submit" class="btn btn-primary">
                                    Продолжить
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

@push('scripts')
<script src="{{ asset('js/fest-reg-contact-draft.js') }}"></script>
<script>
    FestRegContactDraft.boot({ apply: true });
</script>
@endpush