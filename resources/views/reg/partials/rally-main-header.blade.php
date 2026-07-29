<div class="form-header-row">
    <div class="form-header-main">
        <h3>Регистрация на ралли</h3>
        <p><a href="{{ e(config('zhiguli_mail.rally.info_url') ?: config('zhiguli_mail.rally.anketa_url')) }}" target="_blank" rel="noopener noreferrer">Информация о ралли</a></p>
    </div>
    @include('reg.partials.form-sticker', ['contactsVariant' => 'rally'])
</div>
