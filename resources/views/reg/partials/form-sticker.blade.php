@php
    $contactsVariant = $contactsVariant ?? 'fest';
    if ($contactsVariant === 'rally') {
        $rc = config('zhiguli_mail.rally.contacts', []);
        $tgUrl = $rc['telegram_url'] ?? 'https://t.me/offman69';
        $maxUrl = $rc['max_url'] ?? '';
        $maxLabel = $rc['max_label'] ?? 'Макс';
        $email = $rc['email'] ?? 'President@pro-x.pro';
        $phoneTel = $rc['phone_e164'] ?? '+79779974679';
        $phoneDisplay = $rc['phone_display'] ?? '+7 977 997-46-79';
        $timeLabel = '12:00 - 20:00 msk';
    } else {
        $tgUrl = config('zhiguli_mail.contacts.telegram_org_url', 'https://t.me/golosoff381');
        $maxUrl = 'https://max.ru/u/f9LHodD0cOJBgcn2HQHYrhrPjtiVzvHEc_4zgwt55yNaOfq1IWhzfbnzX7E';
        $maxLabel = 'Макс';
        $email = config('zhiguli_mail.from_email', 'anketa@zuz.ru');
        $phoneTel = config('zhiguli_mail.org_support_phone_e164', '+79859915414');
        $phoneDisplay = '+7 985 991-54-14';
        $timeLabel = '12:00 - 20:00 msk';
    }
    $stickerHeading = $contactsHeading ?? 'По всем вопросам обращайтесь:';
@endphp
<div class="form-header-sticker">
    <div class="sticker-shadow"></div>
    <div class="sticker">
        <div class="sticker-content">
            @if(!empty($contactsLabel))
                <div class="welcome-contacts-label">{{ $contactsLabel }}</div>
            @endif
            <strong>{{ $stickerHeading }}</strong><br>
            <div class="contact-item contact-item-messengers">
                <span class="contact-pair">
                    <img src="{{ asset('images/icons/tg.svg') }}" alt="" class="contact-icon">
                    <a href="{{ e($tgUrl) }}" target="_blank" rel="noopener noreferrer">Telegram</a>
                </span>
                <span class="contact-pair">
                    <img src="{{ asset('images/icons/maks.svg') }}" alt="" class="contact-icon">
                    <a href="{{ e($maxUrl) }}" target="_blank" rel="noopener noreferrer">{{ $maxLabel }}</a>
                </span>
            </div>
            <div class="contact-item">
                <img src="{{ asset('images/icons/mail.svg') }}" alt="Email" class="contact-icon">
                <a href="mailto:{{ e($email) }}"@if($contactsVariant === 'rally') class="contact-email-rally"@endif>{{ e($email) }}</a>
            </div>
            <div class="contact-item">
                <img src="{{ asset('images/icons/phone.svg') }}" alt="Phone" class="contact-icon">
                <a href="tel:{{ e($phoneTel) }}">{{ e($phoneDisplay) }}</a>
            </div>
            <div class="contact-time">{{ $timeLabel }}</div>
        </div>
    </div>
</div>
