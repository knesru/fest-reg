@php
    $rc = config('zhiguli_mail.rally.contacts', []);
    $phoneTel = $rc['phone_e164'] ?? '+79779974679';
    $phoneDisplay = $rc['phone_display'] ?? '+7 977 997-46-79';
    $tgUrl = $rc['telegram_url'] ?? 'https://t.me/offman69';
    $maxUrl = $rc['max_url'] ?? '';
    $maxLabel = $rc['max_label'] ?? 'Макс';
    $email = $rc['email'] ?? 'President@pro-x.pro';
@endphp
<ul>
    <li>Телефон: <a href="tel:{{ e($phoneTel) }}">{{ e($phoneDisplay) }}</a> (12:00-20:00 msk)</li>
    <li>Telegram: <a href="{{ e($tgUrl) }}" target="_blank" rel="noopener noreferrer">@offman69</a></li>
    <li>Max: <a href="{{ e($maxUrl) }}" target="_blank" rel="noopener noreferrer">{{ e($maxLabel) }}</a></li>
    <li>Почта: <a href="mailto:{{ e($email) }}">{{ e($email) }}</a></li>
</ul>
