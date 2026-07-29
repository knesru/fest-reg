@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-body p-5">
                    @include('reg.partials.form-header', ['step' => 2])
                    @include('reg.partials.form-step', ['step' => 2])

                    @if ($errors->any())
                        <div class="alert alert-danger mb-4">
                            <ul>
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if(session('is_legacy_auto'))
                        <div class="alert alert-info" role="alert" style="background-color: #e3f2fd; border-color: #90caf9; color: #1976d2;">
                            <i class="fas fa-info-circle"></i> Вы регистрировались на наши мероприятия раньше, поэтому ваша заявка будет одобрена автоматически. Проверьте актуальность данных. При необходимости их можно исправить.
                        </div>
                    @endif

                    <form id="fest-reg-step2-form" method="POST" action="{{ route('reg.store') }}" enctype="multipart/form-data" autocomplete="off">
                        {{ csrf_field() }}
                        @include('reg.partials.bl-svoi-field')
                        <h3 class="razbivka-formy"><b>Автомобиль</b></h3>
                        <div class="form-group row mb-3">
                            <label for="znak_auto" class="col-md-4 col-form-label text-md-right">Гос. номер автомобиля @if ($znak_check) (необычный) @endif </label>
                            <div class="col-md-6">
                                <input id="znak_auto" type="text" class="form-control" 
                                    name="znak_auto" value="{{ $auto->znak_auto }}" readonly>
                            </div>
                        </div>

                        <div class="form-group row mb-3">
                            <label for="town_auto" class="col-md-4 col-form-label text-md-right">Город</label>
                            <div class="col-md-6">
                                <input id="town_auto" type="text" class="form-control" 
                                    name="town_auto" value="{{ $auto->town_auto }}" placeholder="Владивосток">
                            </div>
                        </div>

                        <input type="hidden" name="znak_check" value="{{ $znak_check }}">
                        
                        <div class="form-group row mb-3">
                            <label for="name_mark_auto" class="col-md-4 col-form-label text-md-right">Марка автомобиля</label>
                            <div class="col-md-6">
                                <input id="name_mark_auto" type="text" class="form-control @if ($errors->has('name_mark_auto')) is-invalid @endif" 
                                    name="name_mark_auto" value="{{ old('name_mark_auto', $auto->name_mark_auto) }}" placeholder="Например: ВАЗ"  title="Пожалуйста, укажите марку автомобиля">
                                @if ($errors->has('name_mark_auto'))
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $errors->first('name_mark_auto') }}</strong>
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="form-group row mb-3">
                            <label for="name_model_auto" class="col-md-4 col-form-label text-md-right">Модель автомобиля</label>
                            <div class="col-md-6">
                                <input id="name_model_auto" type="text" class="form-control @if ($errors->has('name_model_auto')) is-invalid @endif" 
                                    name="name_model_auto" value="{{ old('name_model_auto', $auto->name_model_auto) }}" placeholder="Например: 2101"  title="Пожалуйста, укажите модель автомобиля">
                                @if ($errors->has('name_model_auto'))
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $errors->first('name_model_auto') }}</strong>
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="form-group row mb-3">
                            <label for="condition_auto" class="col-md-4 col-form-label text-md-right">Ваш автомобиль</label>
                            <div class="col-md-6">
                                <select id="condition_auto" class="form-control @if ($errors->has('condition_auto')) is-invalid @endif"
                                        name="condition_auto" title="Пожалуйста, выберите: сохранённый или восстановленный">
                                    <option value="">Выбрать</option>
                                    <option value="PRESERVED" {{ old('condition_auto', $auto->condition_auto) == 'PRESERVED' ? 'selected' : '' }}>сохранённый</option>
                                    <option value="RESTORED" {{ old('condition_auto', $auto->condition_auto) == 'RESTORED' ? 'selected' : '' }}>восстановленный</option>
                                </select>
                                @if ($errors->has('condition_auto'))
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $errors->first('condition_auto') }}</strong>
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="form-group row mb-3">
                            <label for="year_auto" class="col-md-4 col-form-label text-md-right">Год выпуска</label>
                            <div class="col-md-6">
                                <input id="year_auto" type="number" class="form-control @if ($errors->has('year_auto')) is-invalid @endif" 
                                    name="year_auto" value="{{ old('year_auto', $auto->year_auto) }}" placeholder="Например: 1975"  title="Пожалуйста, укажите год выпуска автомобиля">
                                @if ($errors->has('year_auto'))
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $errors->first('year_auto') }}</strong>
                                    </span>
                                @endif
                            </div>
                        </div>

                        @if(!$auto->exists)
                        <div class="form-group row mb-3">
                            <label class="col-md-4 col-form-label text-md-right">Фотографии автомобиля</label>
                            <div class="col-md-6">
                                <label for="photos" class="custom-file-upload">
                                    <input type="file" class="d-none @if ($errors->has('photos')) is-invalid @endif" 
                                        id="photos" name="photos[]" multiple accept="image/*">
                                    Выбрать фотографии
                                </label>
                                <div id="file-names" class="mt-2 small text-muted"></div>
                                @if ($errors->has('photos'))
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $errors->first('photos') }}</strong>
                                    </span>
                                @endif
                                <small class="form-text text-muted">
                                    Можно загрузить от 2 до 10 фотографий. Минимальный размер: 800x600 пикселей.
                                    Максимальный размер файла: 10MB. Поддерживаемые форматы: JPG, PNG, GIF.<br/><br />
                                    <b><a href="faq" target="_blank">Не получается загрузить фото?</a></b>
                                </small>
                            </div>
                        </div>
                        @endif
                        <h3 class="razbivka-formy"><b>Принадлежность к ретроклубу (если есть)</b></h3>
                        <div class="form-group row mb-3">
                            <label for="name_club" class="col-md-4 col-form-label text-md-right">Название клуба</label>
                            <div class="col-md-6">
                                <input id="name_club" type="text" class="form-control @if ($errors->has('name_club')) is-invalid @endif" 
                                    name="name_club" value="{{ old('name_club', $auto->name_club) }}" placeholder="Например: Lada History">
                                @if ($errors->has('name_club'))
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $errors->first('name_club') }}</strong>
                                    </span>
                                @endif
                            </div>
                        </div>
                        <h3 class="razbivka-formy"><b>Владелец автомобиля</b></h3>
                        <div class="form-group row mb-3">
                            <label for="name_owner" class="col-md-4 col-form-label text-md-right">ФИО владельца</label>
                            <div class="col-md-6">
                                <input id="name_owner" type="text" class="form-control @if ($errors->has('name_owner')) is-invalid @endif" 
                                    name="name_owner" value="{{ old('name_owner', $auto->name_owner) }}" placeholder="Например: Иванов Пётр Сидорович"  title="Пожалуйста, укажите ФИО владельца">
                                @if ($errors->has('name_owner'))
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $errors->first('name_owner') }}</strong>
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="form-group row mb-3">
                            <label for="phone_owner" class="col-md-4 col-form-label text-md-right">Телефон</label>
                            <div class="col-md-6">
                                <input id="phone_owner" type="tel" class="form-control @if ($errors->has('phone_owner')) is-invalid @endif" 
                                    name="phone_owner" value="{{ old('phone_owner', $auto->phone_owner) }}" placeholder="Например: +7 (999) 123-45-67"  title="Пожалуйста, укажите номер телефона">
                                @if ($errors->has('phone_owner'))
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $errors->first('phone_owner') }}</strong>
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="form-group row mb-3">
                            <label for="email_owner" class="col-md-4 col-form-label text-md-right">Email</label>
                            <div class="col-md-6">
                                <input id="email_owner" type="email" class="form-control @if ($errors->has('email_owner')) is-invalid @endif" 
                                    name="email_owner" value="{{ old('email_owner', $auto->email_owner) }}" placeholder="Например: ivanov@example.com"  title="Пожалуйста, укажите email">
                                @if ($errors->has('email_owner'))
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $errors->first('email_owner') }}</strong>
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="form-group row mb-3">
                            <label for="rallye" class="col-md-4 col-form-label text-md-right">Участие в ретроралли (платное)</label>
                            <div class="col-md-6">
                                <select id="rallye" class="form-control @if ($errors->has('rallye')) is-invalid @endif" name="rallye"  title="Пожалуйста, выберите вариант участия в ретроралли">
                                    <option value="NO" {{ old('rallye', $auto->rallye) == 'NO' ? 'selected' : '' }}>Нет</option>
                                    <option value="YES" {{ old('rallye', $auto->rallye) == 'YES' ? 'selected' : '' }}>Да</option>
                                </select>
                                @if ($errors->has('rallye'))
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $errors->first('rallye') }}</strong>
                                    </span>
                                @endif
                            </div>
                        </div>
                        <h3 class="razbivka-formy"><b>Небольшие формальности</b></h3>
                        <div class="form-group row mb-3">
                            <label class="col-md-4 col-form-label text-md-right">Я даю согласие на <a href="https://ladahistory.com/privacy" target="_blank">обработку персональных данных</a></label>
                            <div class="col-md-6">
                                <div class="form-check" style="margin-top: 42px;">
                                    <input class="form-check-input @if ($errors->has('agreement')) is-invalid @endif" type="checkbox" name="agreement" id="agreement"  title="Необходимо согласиться с условиями">
                                    <label class="form-check-label" for="agreement">

                                    </label>
                                    @if ($errors->has('agreement'))
                                        <span class="invalid-feedback" role="alert">
                                            <strong>{{ $errors->first('agreement') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="form-group row mb-3">
                            <label for="captcha" class="col-md-4 col-form-label text-md-right">{{ $captchaText }} = ?</label>
                            <div class="col-md-6">
                                <input id="captcha"  class="form-control @if ($errors->has('captcha')) is-invalid @endif"
                                    name="captcha" value=""  title="Пожалуйста, введите результат вычисления">
                                @if ($errors->has('captcha'))
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $errors->first('captcha') }}</strong>
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="form-group row mb-0">
                            <div class="col-md-4"></div>
                            <div class="col-md-6">
                                <button type="submit" class="btn btn-primary">
                                    Отправить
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
    FestRegContactDraft.boot({
        apply: true,
        saveForm: '#fest-reg-step2-form'
    });
</script>
@endpush 