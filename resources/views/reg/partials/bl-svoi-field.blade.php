@if(\App\Support\RegistrationBypass::active(request()))
    <input type="hidden" name="bl" value="svoi">
@endif
