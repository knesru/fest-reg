@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-body" style="padding-bottom: 6rem">
                    @include('reg.partials.rally-main-header')
                    @include('reg.partials.form-step', ['step' => 2])
                    
                    <div class="form-header-row mb-6">
                        <div class="form-header-main">
                            @if ($already_registered==='YES')
                                <h4>Найден автомобиль <b>{{$name_mark_auto}} {{$name_model_auto}} {{$year_auto}} г.в.</b></h4>
                                <h4><b>Данная машина уже зарегистрирована<br/> для участия в ралли.</b></h4>
                                <p>Если это не ваша машина, <a href="{{ route('reg.rally', \App\Support\RegistrationBypass::routeParams()) }}">попробуйте еще раз</a></p>
                                <p></p>
                            @else
                            <h4>Найден автомобиль <b>{{$name_mark_auto}} {{$name_model_auto}} {{$year_auto}} г.в.</b></h4>
                            <p>Владелец <b>{{$name_pilot}}</b></p>
                            <p>Если это не ваша машина, <a href="{{ route('reg.rally', \App\Support\RegistrationBypass::routeParams()) }}">попробуйте еще раз</a></p>
                            @endif
                        </div>
                    </div>
                    @if ($errors->any())
                        <div class="alert alert-danger" style="margin-top: 6rem">
                            <ul>
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    @if ($already_registered!=='YES')
                    <form method="POST" action="{{ route('reg.rally.store') }}" style="margin-top: 2rem;" autocomplete="off">
                        {{ csrf_field() }}
                        @include('reg.partials.bl-svoi-field')
                        
                        <div class="form-group row mb-5" style="margin-top: 4rem;">
                            <h3 class="razbivka-formy">Автомобиль</h3>
                            <label for="znak_auto" class="col-md-4 col-form-label text-md-right">Номер автомобиля</label>
                            <div class="col-md-6">
                                <input id="znak_auto" type="text" class="form-control" 
                                    name="znak_auto" value="{{ old('znak_auto', isset($znak_auto) ? $znak_auto : '') }}" readonly>
                            </div>
                        </div>

                        <div class="form-group row mb-3">
                            <label for="color_auto" class="col-md-4 col-form-label text-md-right">Цвет автомобиля</label>
                            <div class="col-md-6">
                                <input id="color_auto" type="text" class="form-control" placeholder="белый"
                                       name="color_auto" value="{{ old('color_auto') }}">
                                @if ($errors->has('color_auto'))
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $errors->first('color_auto') }}</strong>
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="form-group row mb-3">
                            <h3 class="razbivka-formy">Пилот</h3>
                            <label for="name_pilot" class="col-md-4 col-form-label text-md-right">ФИО пилота</label>
                            <div class="col-md-6">
                                <input id="name_pilot" type="text" class="form-control @error('name_pilot') is-invalid @enderror"
                                    name="name_pilot" value="{{ old('name_pilot', isset($name_pilot)?$name_pilot:'') }}"  placeholder="Иванов Иван Иванович">
                                @if ($errors->has('name_pilot'))
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $errors->first('name_pilot') }}</strong>
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="form-group row mb-3">
                            <label for="birthdate_pilot" class="col-md-4 col-form-label text-md-right">Дата рождения пилота</label>
                            <div class="col-md-6">
                                <input id="birthdate_pilot" type="date" class="form-control @error('birthdate_pilot') is-invalid @enderror"
                                       name="birthdate_pilot" value="{{ old('birthdate_pilot', isset($birthdate_pilot)?$birthdate_pilot:'') }}"  placeholder="1970-04-19">
                                @if ($errors->has('birthdate_pilot'))
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $errors->first('birthdate_pilot') }}</strong>
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="form-group row mb-3">
                            <label for="phone_pilot" class="col-md-4 col-form-label text-md-right">Телефон пилота</label>
                            <div class="col-md-6">
                                <input id="phone_pilot" type="tel" class="form-control @error('phone_pilot') is-invalid @enderror" 
                                       name="phone_pilot" value="{{ old('phone_pilot', isset($phone_pilot) ? $phone_pilot : '') }}"  placeholder="+79031234567">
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
                                       name="town" value="{{ old('town', isset($town) ? $town : '') }}"  placeholder="Владивосток">
                                @if ($errors->has('town'))
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $errors->first('town') }}</strong>
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="form-group row mb-3">
                            <label class="col-md-4 col-form-label text-md-right"></label>
                            <div class="col-md-6">
                                <input type="hidden" name="pilot_has_sport_license" value="0">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="pilot_has_sport_license" id="pilot_has_sport_license" value="1"
                                           @if(old('pilot_has_sport_license', !empty($pilot_has_sport_license) ? 1 : 0) == '1') checked @endif>
                                    <label class="form-check-label" for="pilot_has_sport_license">Есть спортивная лицензия (пилот)</label>
                                </div>
                            </div>
                        </div>
                        <div id="pilot-sport-license-fields" class="pilot-sport-license-fields" style="display: none;">
                            <div class="form-group row mb-3">
                                <label for="pilot_sport_license_number" class="col-md-4 col-form-label text-md-right">Номер лицензии (пилот)</label>
                                <div class="col-md-6">
                                    <input id="pilot_sport_license_number" type="text" class="form-control @error('pilot_sport_license_number') is-invalid @enderror"
                                           name="pilot_sport_license_number" maxlength="100"
                                           value="{{ old('pilot_sport_license_number', $pilot_sport_license_number ?? '') }}">
                                    @if ($errors->has('pilot_sport_license_number'))
                                        <span class="invalid-feedback" role="alert"><strong>{{ $errors->first('pilot_sport_license_number') }}</strong></span>
                                    @endif
                                </div>
                            </div>
                            <div class="form-group row mb-3">
                                <label for="pilot_sport_license_region" class="col-md-4 col-form-label text-md-right">Субъект РФ</label>
                                <div class="col-md-6">
                                    <select id="pilot_sport_license_region" class="form-control @error('pilot_sport_license_region') is-invalid @enderror" name="pilot_sport_license_region">
                                        <option value="">— Выберите —</option>
                                        @foreach(config('rf_subjects') as $region)
                                            <option value="{{ $region }}" @if(old('pilot_sport_license_region', $pilot_sport_license_region ?? '') == $region) selected @endif>{{ $region }}</option>
                                        @endforeach
                                    </select>
                                    @if ($errors->has('pilot_sport_license_region'))
                                        <span class="invalid-feedback" role="alert"><strong>{{ $errors->first('pilot_sport_license_region') }}</strong></span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="form-group row mb-3">
                            <h3 class="razbivka-formy">Штурман</h3>
                            <label for="name_shturman" class="col-md-4 col-form-label text-md-right">ФИО штурмана</label>
                            <div class="col-md-6">
                                <input id="name_shturman" type="text" class="form-control @error('name_shturman') is-invalid @enderror"
                                    name="name_shturman" value="{{ old('name_shturman', isset($name_shturman) ? $name_shturman : '') }}"  placeholder="Петров Петр Петрович">
                                @if ($errors->has('name_shturman'))
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $errors->first('name_shturman') }}</strong>
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="form-group row mb-3">
                            <label for="birthdate_shturman" class="col-md-4 col-form-label text-md-right">Дата рождения штурмана</label>
                            <div class="col-md-6">
                                <input id="birthdate_shturman" type="date" class="form-control @error('birthdate_shturman') is-invalid @enderror"
                                       name="birthdate_shturman" value="{{ old('birthdate_shturman', isset($birthdate_shturman)?$birthdate_shturman:'') }}"  placeholder="1970-04-19">
                                @if ($errors->has('birthdate_shturman'))
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $errors->first('birthdate_shturman') }}</strong>
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="form-group row mb-3">
                            <label for="phone_shturman" class="col-md-4 col-form-label text-md-right">Телефон штурмана</label>
                            <div class="col-md-6">
                                <input id="phone_shturman" type="tel" class="form-control @error('phone_shturman') is-invalid @enderror"
                                       name="phone_shturman" value="{{ old('phone_shturman', isset($phone_shturman) ? $phone_shturman : '') }}"  placeholder="+79007654321">
                                @if ($errors->has('phone_shturman'))
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $errors->first('phone_shturman') }}</strong>
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="form-group row mb-3">
                            <label for="town_shturman" class="col-md-4 col-form-label text-md-right">Город штурмана</label>
                            <div class="col-md-6">
                                <input id="town_shturman" type="text" class="form-control @error('town_shturman') is-invalid @enderror" 
                                       name="town_shturman" value="{{ old('town_shturman', isset($town_shturman) ? $town_shturman : '') }}"  placeholder="Новосибирск">
                                @if ($errors->has('town_shturman'))
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $errors->first('town_shturman') }}</strong>
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="form-group row mb-3">
                            <label class="col-md-4 col-form-label text-md-right"></label>
                            <div class="col-md-6">
                                <input type="hidden" name="shturman_has_sport_license" value="0">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="shturman_has_sport_license" id="shturman_has_sport_license" value="1"
                                           @if(old('shturman_has_sport_license', !empty($shturman_has_sport_license) ? 1 : 0) == '1') checked @endif>
                                    <label class="form-check-label" for="shturman_has_sport_license">Есть спортивная лицензия (штурман)</label>
                                </div>
                            </div>
                        </div>
                        <div id="shturman-sport-license-fields" class="shturman-sport-license-fields" style="display: none;">
                            <div class="form-group row mb-3">
                                <label for="shturman_sport_license_number" class="col-md-4 col-form-label text-md-right">Номер лицензии (штурман)</label>
                                <div class="col-md-6">
                                    <input id="shturman_sport_license_number" type="text" class="form-control @error('shturman_sport_license_number') is-invalid @enderror"
                                           name="shturman_sport_license_number" maxlength="100"
                                           value="{{ old('shturman_sport_license_number', $shturman_sport_license_number ?? '') }}">
                                    @if ($errors->has('shturman_sport_license_number'))
                                        <span class="invalid-feedback" role="alert"><strong>{{ $errors->first('shturman_sport_license_number') }}</strong></span>
                                    @endif
                                </div>
                            </div>
                            <div class="form-group row mb-3">
                                <label for="shturman_sport_license_region" class="col-md-4 col-form-label text-md-right">Субъект РФ</label>
                                <div class="col-md-6">
                                    <select id="shturman_sport_license_region" class="form-control @error('shturman_sport_license_region') is-invalid @enderror" name="shturman_sport_license_region">
                                        <option value="">— Выберите —</option>
                                        @foreach(config('rf_subjects') as $region)
                                            <option value="{{ $region }}" @if(old('shturman_sport_license_region', $shturman_sport_license_region ?? '') == $region) selected @endif>{{ $region }}</option>
                                        @endforeach
                                    </select>
                                    @if ($errors->has('shturman_sport_license_region'))
                                        <span class="invalid-feedback" role="alert"><strong>{{ $errors->first('shturman_sport_license_region') }}</strong></span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="form-group row mb-3">
                            <h3 class="razbivka-formy">Пассажиры</h3>
                            <label for="number_prava" class="col-md-4 col-form-label text-md-right">ФИО, дата рождения</label>
                            <div class="col-md-6">
                                <textarea id="number_prava" rows="3" class="form-control @error('number_prava') is-invalid @enderror"
                                          name="number_prava"  placeholder="Константин Константинович Константинопольский 22.04.1870">{{ old('number_prava', isset($number_prava) ? $number_prava : '') }}</textarea>
                                @if ($errors->has('number_prava'))
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $errors->first('number_prava') }}</strong>
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="form-group row mb-3">
                            <h3 class="razbivka-formy">Об экипаже</h3>
                            <label for="email_crew" class="col-md-4 col-form-label text-md-right">Email экипажа</label>
                            <div class="col-md-6">
                                <input id="email_crew" type="email" class="form-control @error('email_crew') is-invalid @enderror"
                                       name="email_crew" value="{{ old('email_crew', isset($email_crew)?$email_crew:'') }}"  placeholder="your@email.ru">
                                @if ($errors->has('email_crew'))
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $errors->first('email_crew') }}</strong>
                                    </span>
                                @endif
                            </div>
                        </div>
                        <div class="form-group row mb-3">
                            <label class="col-md-4 col-form-label text-md-right"></label>
                            <div class="col-md-6">
                                <div class="form-check">
                                    <input class="form-check-input @if ($errors->has('novice')) is-invalid @endif"
                                           type="checkbox" name="novice" id="novice" @if (old('novice', !empty($novice))) checked @endif>
                                    <label class="form-check-label" for="novice">
                                        Экипаж участвует в ралли впервые
                                    </label>
                                    @if ($errors->has('novice'))
                                        <span class="invalid-feedback" role="alert">
                                            <strong>{{ $errors->first('novice') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>
                        <div class="form-group row mb-3">
                            <label for="opyt_rally" class="col-md-4 col-form-label text-md-right">Желаемый зачёт</label>
                            <div class="col-md-6">
                                <select id="opyt_rally" class="form-control @error('opyt_rally') is-invalid @enderror" name="opyt_rally" >
                                    <option value="NONE" {{ old('opyt_rally') == 'NONE' ? 'selected' : '' }}>Выберите</option>
                                    <option value="AMATEUR" {{ old('opyt_rally') == 'AMATEUR' ? 'selected' : '' }}>Любитель</option>
                                    <option value="MASTER" {{ old('opyt_rally') == 'MASTER' ? 'selected' : '' }}>Мастер</option>
                                    <option value="LADA" {{ old('opyt_rally') == 'LADA' ? 'selected' : '' }}>Спутник</option>
                                </select>
                                @if ($errors->has('opyt_rally'))
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $errors->first('opyt_rally') }}</strong>
                                    </span>
                                @endif
                            </div>
                        </div>
                        <div class="form-group row mb-3">


                            <div class="">
                                <label for="number_prava" class=""></label>
                                <textarea rows="5" style="width: 90%; margin: 0 auto" id="about" class="form-control @error('about') is-invalid @enderror"
                                          name="about" placeholder="(опционально) Информация для ведущего о вашем экипаже, вашей машине">{{ old('about', isset($about) ? $about : '') }}</textarea>
                                @if ($errors->has('about'))
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $errors->first('about') }}</strong>
                                    </span>
                                @endif

                            </div>
                        </div>




                        <div class="form-group row mb-0">
                            <div class="col-md-4"></div>
                            <div class="col-md-6">
                                <button type="submit" class="btn btn-primary">
                                    Зарегистрироваться на ралли
                                </button>
                            </div>
                        </div>
                    </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
<script>
(function () {
    function toggleBlock(checkbox, block) {
        if (!checkbox || !block) return;
        block.style.display = checkbox.checked ? 'block' : 'none';
    }
    document.addEventListener('DOMContentLoaded', function () {
        var pCb = document.getElementById('pilot_has_sport_license');
        var pBlock = document.getElementById('pilot-sport-license-fields');
        var sCb = document.getElementById('shturman_has_sport_license');
        var sBlock = document.getElementById('shturman-sport-license-fields');
        if (pCb && pBlock) {
            pCb.addEventListener('change', function () { toggleBlock(pCb, pBlock); });
            toggleBlock(pCb, pBlock);
        }
        if (sCb && sBlock) {
            sCb.addEventListener('change', function () { toggleBlock(sCb, sBlock); });
            toggleBlock(sCb, sBlock);
        }
    });
})();
</script>
@endsection 
