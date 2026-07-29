@php
    $hasFestReg = isset($autos) && $autos->contains(function ($a) {
        return in_array($a->status, ['REG', 'REG22', 'OK', 'PRIBYL', 'CANCEL', 'OPOZDUN'], true);
    });
    $hasRallyReg = isset($autos) && $autos->contains(function ($a) {
        return $a->status === 'ONLYRALLY' || trim((string) $a->name_pilot) !== '';
    });
    $showFestContacts = $hasFestReg || !$hasRallyReg;
    $showRallyContacts = (bool) $hasRallyReg;
    $showBothContacts = $showFestContacts && $showRallyContacts;
@endphp
<div class="form-header-row">
    <div class="form-header-main">
        <h3 style="margin-top: 10px; text-transform: uppercase" class="mb-3">Памятка участника</h3>
        @php
            $eventLine = trim(preg_replace('/\s+/', ' ', trim((string) config('app.event_3form')).' '.trim((string) config('app.event_name'))));
            $festInfoUrl = config('zhiguli_mail.fest.website_url', 'https://ladahistory.com/sputnik2026');
        @endphp
        @if($eventLine !== '')
            <p class="mb-4"><a href="{{ e($festInfoUrl) }}" target="_blank" rel="noopener noreferrer" class="welcome-event-line">{{ $eventLine }}</a></p>
        @endif
    </div>
    <div class="welcome-contacts-stack{{ $showBothContacts ? ' welcome-contacts-stack--dual' : '' }}">
        @if($showFestContacts)
            @include('reg.partials.form-sticker', [
                'contactsVariant' => 'fest',
                'contactsLabel' => $showBothContacts ? 'Фестиваль' : null,
            ])
        @endif
        @if($showRallyContacts)
            @include('reg.partials.form-sticker', [
                'contactsVariant' => 'rally',
                'contactsLabel' => $showBothContacts ? 'РетроРалли' : null,
            ])
        @endif
    </div>
</div>
