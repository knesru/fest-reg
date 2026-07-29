@php
    $pt = old('participation_type', \App\Contest\ParticipantType::SOLO);
    $isBand = $pt === \App\Contest\ParticipantType::BAND;
    $placeholder_collective = $placeholder_collective ?? 'Например: Ансамбль «…»';
@endphp
<div class="form-group row mb-3">
    <label class="col-md-4 col-form-label text-md-right">Участник</label>
    <div class="col-md-6">
        <div class="form-check form-check-inline">
            <input class="form-check-input" type="radio" name="participation_type" id="pt_solo"
                   value="{{ \App\Contest\ParticipantType::SOLO }}" {{ $pt === \App\Contest\ParticipantType::SOLO ? 'checked' : '' }}>
            <label class="form-check-label" for="pt_solo">Человек</label>
        </div>
        <div class="form-check form-check-inline">
            <input class="form-check-input" type="radio" name="participation_type" id="pt_band"
                   value="{{ \App\Contest\ParticipantType::BAND }}" {{ $pt === \App\Contest\ParticipantType::BAND ? 'checked' : '' }}>
            <label class="form-check-label" for="pt_band">Коллектив</label>
        </div>
        @if ($errors->has('participation_type'))
            <span class="invalid-feedback d-block" role="alert">
                <strong>{{ $errors->first('participation_type') }}</strong>
            </span>
        @endif
    </div>
</div>

<div class="form-group row mb-3">
    <label for="contest_name" class="col-md-4 col-form-label text-md-right" id="contest-name-label">{{ $isBand ? 'Название коллектива' : 'ФИО' }}</label>
    <div class="col-md-6">
        <input id="contest_name" type="text" class="form-control @error('name') is-invalid @enderror"
               name="name" value="{{ old('name') }}" autocomplete="name"
               data-placeholder-solo="Иванов Иван Иванович"
               data-placeholder-band="{{ e($placeholder_collective) }}"
               placeholder="{{ $isBand ? $placeholder_collective : 'Иванов Иван Иванович' }}">
        @if ($errors->has('name'))
            <span class="invalid-feedback" role="alert">
                <strong>{{ $errors->first('name') }}</strong>
            </span>
        @endif
    </div>
</div>

<div class="form-group row mb-3" id="contest-director-row" style="{{ $isBand ? 'display:flex' : 'display:none' }}">
    <label for="name_director" class="col-md-4 col-form-label text-md-right">ФИО руководителя</label>
    <div class="col-md-6">
        <input id="name_director" type="text" class="form-control @error('name_director') is-invalid @enderror"
               name="name_director" value="{{ old('name_director') }}" autocomplete="name">
        @if ($errors->has('name_director'))
            <span class="invalid-feedback" role="alert">
                <strong>{{ $errors->first('name_director') }}</strong>
            </span>
        @endif
    </div>
</div>

<div class="form-group row mb-3">
    <label for="phone" class="col-md-4 col-form-label text-md-right">Телефон</label>
    <div class="col-md-6">
        <input id="phone" type="tel" class="form-control @error('phone') is-invalid @enderror"
               name="phone" value="{{ old('phone') }}" placeholder="+79031234567" autocomplete="tel">
        @if ($errors->has('phone'))
            <span class="invalid-feedback" role="alert">
                <strong>{{ $errors->first('phone') }}</strong>
            </span>
        @endif
    </div>
</div>

<div class="form-group row mb-3">
    <label for="email" class="col-md-4 col-form-label text-md-right">Email</label>
    <div class="col-md-6">
        <input id="email" type="email" class="form-control @error('email') is-invalid @enderror"
               name="email" value="{{ old('email') }}" autocomplete="email">
        @if ($errors->has('email'))
            <span class="invalid-feedback" role="alert">
                <strong>{{ $errors->first('email') }}</strong>
            </span>
        @endif
    </div>
</div>

<div class="form-group row mb-3">
    <label for="city" class="col-md-4 col-form-label text-md-right">Город</label>
    <div class="col-md-6">
        <input id="city" type="text" class="form-control @error('city') is-invalid @enderror"
               name="city" value="{{ old('city') }}" placeholder="Владивосток" autocomplete="address-level2">
        @if ($errors->has('city'))
            <span class="invalid-feedback" role="alert">
                <strong>{{ $errors->first('city') }}</strong>
            </span>
        @endif
    </div>
</div>

{{-- Скрипт вне шаблона Vue (#app): иначе Vue при монтировании не выполняет <script> из разметки --}}
@push('scripts')
<script>
(function () {
    function contestParticipantSync() {
        var solo = document.getElementById('pt_solo');
        var band = document.getElementById('pt_band');
        var dirRow = document.getElementById('contest-director-row');
        var nameLabel = document.getElementById('contest-name-label');
        var nameInput = document.getElementById('contest_name');
        if (!solo || !band) {
            return;
        }
        var isBand = band.checked;
        if (dirRow) {
            dirRow.style.display = isBand ? 'flex' : 'none';
        }
        if (nameLabel) {
            nameLabel.textContent = isBand ? 'Название коллектива' : 'ФИО';
        }
        if (nameInput) {
            var phSolo = nameInput.getAttribute('data-placeholder-solo') || 'Иванов Иван Иванович';
            var phBand = nameInput.getAttribute('data-placeholder-band') || 'Например: Ансамбль «…»';
            nameInput.placeholder = isBand ? phBand : phSolo;
        }
    }
    document.addEventListener('change', function (e) {
        var t = e.target;
        if (t && t.name === 'participation_type') {
            contestParticipantSync();
        }
    });
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', contestParticipantSync);
    } else {
        contestParticipantSync();
    }
})();
</script>
@endpush
