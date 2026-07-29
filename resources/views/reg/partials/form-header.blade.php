<div class="form-header-row">
    <div class="form-header-main">
        <h3 style="margin-top: 10px; text-transform: uppercase" @if(isset($step) && $step == 2) class="mb-4" @endif>Анкета участника</h3>
        <p @if(isset($step) && $step == 2) class="mb-4" @endif><a href="{{ e(config('zhiguli_mail.fest.website_url', 'https://ladahistory.com/sputnik2026')) }}">Информация о Фестивале <br/> и требования к автомобилям</a></p>
    </div>
    @include('reg.partials.form-sticker')
</div> 