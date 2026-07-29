<?php

namespace App\Services;

use App\Models\Auto;
use Illuminate\Support\Facades\Log;

class ZhiguliMailService
{
    /** @internal сценарий для webhook */
    const SCENARIO_ADMIN_FEST_OK = 'admin_fest_ok';
    const SCENARIO_ADMIN_FEST_CANCEL = 'admin_fest_cancel';
    const SCENARIO_ADMIN_FEST_ARRIVED = 'admin_fest_arrived';
    const SCENARIO_ADMIN_RALLY_OK = 'admin_rally_ok';
    const SCENARIO_RALLY_PAYMENT = 'rally_payment_received';

    protected function cfg($path = null, $default = null)
    {
        $c = config('zhiguli_mail');
        if ($path === null) {
            return $c;
        }
        return array_get($c, $path, $default);
    }

    protected function welcomeFlags(): WelcomePageFlagService
    {
        return app(WelcomePageFlagService::class);
    }

    /**
     * Полный URL персональной страницы для письма (welcome / sorry) или null, если ключа нет.
     *
     * @return string|null
     */
    protected function welcomeMailPageUrl(Auto $auto, bool $sorry)
    {
        $row = $auto->welcome;
        if (!$row || trim((string) $row->welcome_key) === '') {
            return null;
        }
        $path = $sorry ? '/sorry' : '/welcome';
        $base = rtrim((string) config('app.url'), '/');

        return $base.$path.'?key='.rawurlencode($row->welcome_key);
    }

    /**
     * Общий футер: абзац о персональной странице (со ссылкой при наличии ключа), затем подпись,
     * затем «Связаться с нами». Текст абзаца и подписи — как в рассылке, без перефразирования.
     *
     * @param bool $includeWelcomeVisit false — без абзаца «Посетите вашу персональную страницу…» (письмо REG после анкеты)
     */
    protected function footerContactsFest(Auto $auto, bool $sorry = false, bool $includeWelcomeVisit = true): string
    {
        $url = $this->welcomeMailPageUrl($auto, $sorry);
        $urlEsc = $url !== null ? htmlspecialchars($url, ENT_QUOTES, 'UTF-8') : '';

        $out = '';
        if ($includeWelcomeVisit) {
        if ($url !== null) {
            $paragraph = 'Посетите вашу <a href="'.$urlEsc.'">Персональную страницу</a>, на ней ссылки на информационные каналы для участников и другая полезная информация';
        } else {
            $paragraph = 'Посетите вашу Персональную страницу, на ней ссылки на информационные каналы для участников и другая полезная информация';
        }
            $out .= $paragraph.'<br><br>';
        }

        $out .= 'С уважением, команда организаторов Фестиваля<br><br>';

        if ($url !== null) {
            $out .= '<a href="'.$urlEsc.'">Связаться с нами</a>';
        }

        return $out;
    }

    /**
     * Подпись и контакты организаторов ралли (для ралли-писем).
     * «Связаться с нами» ведёт на анкету ралли (/rally).
     *
     * @param bool $includeWelcomeVisit false — без абзаца «Посетите вашу Персональную страницу…»
     */
    protected function footerContactsRally(Auto $auto, bool $sorry = false, bool $includeWelcomeVisit = true): string
    {
        $url = $this->welcomeMailPageUrl($auto, $sorry);
        $urlEsc = $url !== null ? htmlspecialchars($url, ENT_QUOTES, 'UTF-8') : '';

        $out = '';
        if ($includeWelcomeVisit) {
            if ($url !== null) {
                $paragraph = 'Посетите вашу <a href="'.$urlEsc.'">Персональную страницу</a>, на ней ссылки для участников ралли и другая полезная информация';
            } else {
                $paragraph = 'Посетите вашу Персональную страницу, на ней ссылки для участников ралли и другая полезная информация';
            }
            $out .= $paragraph.'<br><br>';
        }

        $out .= $this->rallyOrgContactsHtml();
        $out .= 'С уважением, команда организаторов ралли<br><br>';

        $contactUrl = htmlspecialchars(url('/rally'), ENT_QUOTES, 'UTF-8');
        $out .= '<a href="'.$contactUrl.'">Связаться с нами</a>';

        return $out;
    }

    protected function rallyOrgContactsHtml(): string
    {
        $c = $this->cfg('rally.contacts', []);
        $phoneTel = htmlspecialchars((string) array_get($c, 'phone_e164', '+79779974679'), ENT_QUOTES, 'UTF-8');
        $phoneDisp = htmlspecialchars((string) array_get($c, 'phone_display', '+7 977 997-46-79'), ENT_QUOTES, 'UTF-8');
        $tg = htmlspecialchars((string) array_get($c, 'telegram_url', 'https://t.me/offman69'), ENT_QUOTES, 'UTF-8');
        $max = htmlspecialchars((string) array_get($c, 'max_url', ''), ENT_QUOTES, 'UTF-8');
        $maxLabel = htmlspecialchars((string) array_get($c, 'max_label', 'Макс'), ENT_QUOTES, 'UTF-8');
        $email = htmlspecialchars((string) array_get($c, 'email', 'President@pro-x.pro'), ENT_QUOTES, 'UTF-8');

        $out = 'Контакты по вопросам ралли:<br>';
        $out .= 'Телефон: <a href="tel:'.$phoneTel.'">'.$phoneDisp.'</a> (12:00-20:00 msk)<br>';
        $out .= 'Telegram: <a href="'.$tg.'">@offman69</a><br>';
        if ($max !== '') {
            $out .= 'Max: <a href="'.$max.'">'.$maxLabel.'</a><br>';
        }
        $out .= 'Почта: <a href="mailto:'.$email.'">'.$email.'</a><br><br>';

        return $out;
    }

    protected function rallyReplyTo()
    {
        return trim((string) $this->cfg('rally.reply_to_email', 'President@pro-x.pro'));
    }

    protected function fromEmail()
    {
        return $this->cfg('from_email');
    }

    /**
     * Как в наследуемых письмах: без первого «служебного» слова в ФИО.
     */
    public function greetingTailName($fullName)
    {
        $a = preg_split('/\s+/u', trim($fullName), -1, PREG_SPLIT_NO_EMPTY);
        $c = count($a);
        if ($c <= 1) {
            return trim($fullName);
        }
        if ($c === 2) {
            return $a[1];
        }
        $t = '';
        for ($i = 1; $i < $c; $i++) {
            $t .= ($i > 1 ? ' ' : '').$a[$i];
        }

        return trim($t);
    }

    protected function autoDescriptionLine(Auto $auto)
    {
        return htmlspecialchars($auto->name_mark_auto, ENT_QUOTES, 'UTF-8')
            .' '.htmlspecialchars($auto->name_model_auto, ENT_QUOTES, 'UTF-8').' '
            .$auto->year_auto.' года выпуска';
    }

    protected function hasRallyIntention(Auto $auto)
    {
        return in_array($auto->rallye, ['YES', 'MAYBE'], true);
    }

    protected function hasRallyRegistration(Auto $auto)
    {
        return trim((string) $auto->name_pilot) !== '';
    }

    protected function greetingHello($guestTailHtmlEscaped)
    {
        return 'Здравствуйте, '.$guestTailHtmlEscaped.'!<br><br>';
    }

    /**
     * «Персональная страница» с заглавной; ссылка при наличии ключа.
     *
     * @param string $label нужная словоформа, напр. «Персональной странице»
     * @param bool $strong обернуть в &lt;strong&gt;
     */
    protected function welcomePagePhraseHtml(Auto $auto, string $label, bool $sorry = false, bool $strong = false): string
    {
        $url = $this->welcomeMailPageUrl($auto, $sorry);
        $text = htmlspecialchars($label, ENT_QUOTES, 'UTF-8');
        if ($strong) {
            $text = '<strong>'.$text.'</strong>';
        }
        if ($url !== null) {
            return '<a href="'.htmlspecialchars($url, ENT_QUOTES, 'UTF-8').'">'.$text.'</a>';
        }

        return $text;
    }

    /**
     * ОБЯЗАТЕЛЬНО… с ссылкой на Персональную страницу (плейсхолдер :welcome_page: в конфиге).
     */
    protected function mustVisitWelcomeSubscribeHtml(Auto $auto): string
    {
        $page = $this->welcomePagePhraseHtml($auto, 'Персональную страницу', false, true);

        return str_replace(':welcome_page:', $page, (string) $this->cfg('must_visit_welcome_subscribe'));
    }

    /** Текст одобрения феста: после приветствия (призыв подписаться, адрес, даты). */
    protected function coreFestApprovedAfterHello(Auto $auto)
    {
        $retro = htmlspecialchars($this->cfg('fest.retro_title'), ENT_QUOTES, 'UTF-8');
        $line = $this->autoDescriptionLine($auto);
        $ft = $this->cfg('fest');

        $m = '';
        $m .= "Ваша заявка на участие в Фестивале &laquo;{$retro}&raquo; c автомобилем {$line} принята и одобрена.<br><br>";
        $m .= $this->mustVisitWelcomeSubscribeHtml($auto);
        $m .= $ft['address_lines'];
        $m .= 'Ссылка для навигатора и координаты на '.$this->welcomePagePhraseHtml($auto, 'Персональной странице').'.<br><br>';
        $m .= $ft['load_dates_html'];

        return $m;
    }

    /**
     * Намерение на ралли (галка), регистрации по пилоту ещё нет.
     */
    protected function blockInviteToRallyAnketa(Auto $auto)
    {
        $retro = htmlspecialchars($this->cfg('fest.retro_title'), ENT_QUOTES, 'UTF-8');
        $page = $this->welcomePagePhraseHtml($auto, 'Персональной странице');

        return 'Вы указали желание участвовать в ретроралли &laquo;'.$retro.'&raquo;. '
            .'Заполнить анкету на участие можно по ссылке на '.$page.' ниже.<br><br>';
    }

    /**
     * Анкета ралли уже заполнена — чаты участников ралли (после феста / из админки).
     */
    protected function blockRegisteredRallyChats(Auto $auto)
    {
        $retro = htmlspecialchars($this->cfg('fest.retro_title'), ENT_QUOTES, 'UTF-8');
        $page = $this->welcomePagePhraseHtml($auto, 'Персональной странице');

        return 'Вы зарегистрировались в качестве участника ретроралли &laquo;'.$retro.'&raquo;. '
            .'Чаты для участников ралли &mdash; на '.$page.' ниже.<br><br>';
    }

    /**
     * После отправки анкеты ралли при уже одобренном фесте.
     */
    protected function blockAfterRallyAnketaWhenFestOk(Auto $auto)
    {
        $page = $this->welcomePagePhraseHtml($auto, 'Персональную страницу', false, true);

        return '<strong>ОБЯЗАТЕЛЬНО</strong> зайдите на '.$page
            .' и <strong>ПОДПИШИТЕСЬ</strong> на чат для участников Ралли в Telegram или Максе.<br><br>';
    }

    /**
     * Тело письма «фест одобрен» (админка и превью догоняющего OK).
     */
    protected function innerAdminFestOkLetterBody(Auto $auto): string
    {
        $guest = htmlspecialchars(trim($this->greetingTailName($auto->name_owner)), ENT_QUOTES, 'UTF-8');
        $m = $this->greetingHello($guest);
        $m .= $this->coreFestApprovedAfterHello($auto);
        if ($this->hasRallyRegistration($auto)) {
            $m .= $this->blockRegisteredRallyChats($auto);
        } elseif ($this->hasRallyIntention($auto)) {
            $m .= $this->blockInviteToRallyAnketa($auto);
        }
        $m .= $this->footerContactsFest($auto, false, false);

        return $m;
    }

    protected function innerAdminRallyOkLetterBody(Auto $auto): string
    {
        $guest = htmlspecialchars(trim($this->greetingTailName($auto->name_owner)), ENT_QUOTES, 'UTF-8');
        $retro = htmlspecialchars($this->cfg('fest.retro_title'), ENT_QUOTES, 'UTF-8');
        $line = $this->autoDescriptionLine($auto);
        $m = "Здравствуйте, {$guest}!<br><br>";
        $m .= "Ваша заявка с автомобилем {$line} на участие в ретроралли &laquo;{$retro}&raquo; одобрена.<br><br>";
        $m .= $this->mustVisitWelcomeSubscribeHtml($auto);
        $m .= 'Контакты и ссылки для участников ралли &mdash; на '.$this->welcomePagePhraseHtml($auto, 'Персональной странице').' ниже.<br><br>';
        $m .= $this->footerContactsRally($auto, false);

        return $m;
    }

    protected function innerCronCancelMissedBody(Auto $auto): string
    {
        $guest = htmlspecialchars(trim($this->greetingTailName($auto->name_owner)), ENT_QUOTES, 'UTF-8');
        $retro = htmlspecialchars($this->cfg('fest.retro_title'), ENT_QUOTES, 'UTF-8');
        $line = $this->autoDescriptionLine($auto);
        $m = "Здравствуйте, {$guest}!<br><br>";
        $m .= 'Спасибо за интерес к Фестивале &laquo;'.$retro.'&raquo;, автомобиль '.$line.'.<br><br>';
        $m .= 'Ваша заявка на участие, к сожалению, отклонена!<br><br>';
        $m .= 'О причинах вы можете узнать, ответив на это письмо.<br><br>';
        $m .= $this->footerContactsFest($auto, true, false);

        return $m;
    }

    /**
     * После отправки анкеты на фест (RegController::store).
     */
    public function sendAfterFestAnketa(Auto $auto)
    {
        $this->welcomeFlags()->syncForFestAnketa($auto);
        $auto->load('welcome');

        $guest = htmlspecialchars(trim($this->greetingTailName($auto->name_owner)), ENT_QUOTES, 'UTF-8');
        $retro = htmlspecialchars($this->cfg('fest.retro_title'), ENT_QUOTES, 'UTF-8');
        $line = $this->autoDescriptionLine($auto);

        $subject = $this->cfg('subjects.fest_anketa');

        $m = '';
        $m .= $this->greetingHello($guest);

        if ($auto->status === 'OK') {
            $m .= $this->coreFestApprovedAfterHello($auto);
        } else {
            $m .= "Спасибо за регистрацию на участие в Фестивале &laquo;{$retro}&raquo; c автомобилем {$line}!<br><br>";
            $m .= 'Ваша заявка на участие в Фестивале «Спутник» принята! Об одобрении пришлём письмо.<br><br>';
        }

        // Намерение / регистрация на ралли — отдельные смыслы
        if ($this->hasRallyRegistration($auto)) {
            $m .= $this->blockRegisteredRallyChats($auto);
        } elseif ($this->hasRallyIntention($auto)) {
            $m .= $this->blockInviteToRallyAnketa($auto);
        }

        // Без абзаца «Посетите вашу персональную страницу…» (для OK он уже выше со ссылкой)
        $m .= $this->footerContactsFest($auto, false, false);

        return $this->sendHtml($auto->email_owner, $subject, $this->wrapHtml($m), $auto->znak_auto);
    }

    /**
     * Админка: статус Одобрен (фест).
     */
    public function sendAdminFestApproved(Auto $auto)
    {
        $this->welcomeFlags()->syncForAdminFestOk($auto);
        $auto->load('welcome');

        $subject = $this->cfg('subjects.admin_fest_ok');

        return $this->sendHtml($auto->email_owner, $subject, $this->wrapHtml($this->innerAdminFestOkLetterBody($auto)), $auto->znak_auto);
    }

    public function sendAdminFestCanceled(Auto $auto)
    {
        $this->welcomeFlags()->syncForAdminFestCancel($auto);
        $auto->load('welcome');

        $guest = htmlspecialchars(trim($this->greetingTailName($auto->name_owner)), ENT_QUOTES, 'UTF-8');
        $title = htmlspecialchars($this->cfg('fest.title_laquo'), ENT_QUOTES, 'UTF-8');
        $line = $this->autoDescriptionLine($auto);
        $subject = $this->cfg('subjects.admin_fest_cancel');

        $m = "Здравствуйте, {$guest}!<br><br>";
        $m .= 'К сожалению, Ваша заявка на участие в Фестивале &laquo;'.$title
            ."&raquo; с автомобилем {$line} отклонена.<br>"
            ."Задать вопрос организаторам Вы можете, ответив на это письмо.<br><br>";
        $m .= $this->footerContactsFest($auto, true, false);

        return $this->sendHtml($auto->email_owner, $subject, $this->wrapHtml($m), $auto->znak_auto);
    }

    public function sendAdminFestArrived(Auto $auto)
    {
        $this->welcomeFlags()->syncForAdminFestArrived($auto);
        $auto->load('welcome');

        $guest = htmlspecialchars(trim($this->greetingTailName($auto->name_owner)), ENT_QUOTES, 'UTF-8');
        $title = htmlspecialchars($this->cfg('fest.title_laquo'), ENT_QUOTES, 'UTF-8');
        $line = $this->autoDescriptionLine($auto);
        $subject = $this->cfg('subjects.admin_fest_arrived');

        $m = "Здравствуйте, {$guest}!<br><br>";
        $m .= "С прибытием на Фестиваль &laquo;{$title}&raquo;!<br>";
        $m .= "Рады видеть Вас и Ваш автомобиль {$line}!<br><br>";
        $m .= 'Надеемся, Вам понравится, мы старались.<br><br>';
        $m .= $this->footerContactsFest($auto, false);

        return $this->sendHtml($auto->email_owner, $subject, $this->wrapHtml($m), $auto->znak_auto);
    }

    /**
     * Анкета ралли на сайте, фест уже одобрен (status OK).
     */
    public function sendAfterRallyAnketaIfFestOk(Auto $auto)
    {
        if ($auto->status !== 'OK') {
            return false;
        }
        $this->welcomeFlags()->syncForRallyAnketaAfterFestOk($auto);
        $auto->load('welcome');

        $guest = htmlspecialchars(trim($this->greetingTailName($auto->name_owner)), ENT_QUOTES, 'UTF-8');
        $retro = htmlspecialchars($this->cfg('fest.retro_title'), ENT_QUOTES, 'UTF-8');
        $line = $this->autoDescriptionLine($auto);

        $subject = $this->cfg('subjects.rally_anketa_after_fest_ok');

        $m = "Здравствуйте, {$guest}!<br><br>";
        $m .= "Ваша заявка с автомобилем {$line} на участие в ретроралли &laquo;{$retro}&raquo; принята.<br><br>";

        $m .= $this->blockAfterRallyAnketaWhenFestOk($auto);

        $m .= $this->footerContactsRally($auto, false, false);

        return $this->sendHtml(
            $auto->email_crew ?: $auto->email_owner,
            $subject,
            $this->wrapHtml($m),
            $auto->znak_auto,
            $this->rallyReplyTo()
        );
    }

    /** Админка: статус «Одобрен в ралли» (ONLYRALLY). */
    public function sendAdminRallyApproved(Auto $auto)
    {
        $this->welcomeFlags()->syncForAdminRallyOk($auto);
        $auto->load('welcome');

        $subject = $this->cfg('subjects.admin_rally_ok');

        return $this->sendHtml(
            $auto->email_owner,
            $subject,
            $this->wrapHtml($this->innerAdminRallyOkLetterBody($auto)),
            $auto->znak_auto,
            $this->rallyReplyTo()
        );
    }

    /** Оплата стартового взноса (раньше в adm-reg). */
    public function sendRallyPaymentReceived(Auto $auto)
    {
        $this->welcomeFlags()->syncForRallyPayment($auto);
        $auto->load('welcome');

        $guest = htmlspecialchars(trim($this->greetingTailName($auto->name_owner)), ENT_QUOTES, 'UTF-8');
        $title = htmlspecialchars($this->cfg('fest.title_laquo'), ENT_QUOTES, 'UTF-8');

        $subject = $this->cfg('subjects.rally_payment');

        $m = "Здравствуйте, {$guest}!<br><br>";
        $m .= 'Стартовый взнос на участие в ретроралли &laquo;'.$title.'&raquo; принят!<br><br>';
        $m .= $this->footerContactsRally($auto, false, false);

        return $this->sendHtml(
            $auto->email_owner,
            $subject,
            $this->wrapHtml($m),
            $auto->znak_auto,
            $this->rallyReplyTo()
        );
    }

    /**
     * Публичный URL персональной страницы (/welcome) или null.
     *
     * @return string|null
     */
    public function welcomePageUrlForAuto(Auto $auto)
    {
        return $this->welcomeMailPageUrl($auto, false);
    }

    /**
     * Напоминание зайти на персональную страницу (cron welcome-page-reminders).
     *
     * @param string $to нормализованный email
     * @param string $greetingHtmlEscaped имя(я) для приветствия, уже экранированные
     */
    public function sendWelcomePageReminder(Auto $auto, $to, $greetingHtmlEscaped, $isRallyOnly)
    {
        $url = $this->welcomePageUrlForAuto($auto);
        if ($url === null) {
            return false;
        }

        $retro = htmlspecialchars($this->cfg('fest.retro_title'), ENT_QUOTES, 'UTF-8');
        $page = $this->welcomePagePhraseHtml($auto, 'Персональной странице');

        if ($isRallyOnly) {
            $subject = $this->cfg('subjects.welcome_page_reminder_rally');
            $m = "Здравствуйте, {$greetingHtmlEscaped}!<br><br>";
            $m .= "Вы одобрены для участия в ретроралли &laquo;{$retro}&raquo;. "
                .'На вашей '.$page.' &mdash; контакты и ссылки для участников ралли.<br><br>';
            $m .= $this->footerContactsRally($auto, false, false);

            return $this->sendHtml($to, $subject, $this->wrapHtml($m), $auto->znak_auto, $this->rallyReplyTo());
        }

        $subject = $this->cfg('subjects.welcome_page_reminder_fest');
        $m = "Здравствуйте, {$greetingHtmlEscaped}!<br><br>";
        $m .= "Вы одобрены для участия в Фестивале &laquo;{$retro}&raquo;. "
            .'На вашей '.$page.' &mdash; адрес площадки, ссылки на каналы для участников и другая полезная информация.<br><br>';
        $m .= 'С уважением,<br>команда организаторов Фестиваля';

        return $this->sendHtml($to, $subject, $this->wrapHtml($m), $auto->znak_auto);
    }

    /**
     * Содержимое догоняющего письма cron (без отправки).
     *
     * @return array|null to, subject, html
     */
    public function buildCronStatusMissedPayload(Auto $auto)
    {
        if (!in_array($auto->status, ['OK', 'CANCEL', 'ONLYRALLY'], true)) {
            return null;
        }

        if ($auto->status === 'OK') {
            $this->welcomeFlags()->syncForAdminFestOk($auto);
            $auto->load('welcome');
            $subject = $this->cfg('subjects.admin_fest_ok');
            $m = $this->innerAdminFestOkLetterBody($auto);

            return [
                'to' => $auto->email_owner,
                'subject' => $subject,
                'html' => $this->wrapHtml($m),
            ];
        }

        if ($auto->status === 'CANCEL') {
            $this->welcomeFlags()->syncForCronCancel($auto);
            $auto->load('welcome');
            $subject = $this->cfg('subjects.cron_cancel');
            $m = $this->innerCronCancelMissedBody($auto);

            return [
                'to' => $auto->email_owner,
                'subject' => $subject,
                'html' => $this->wrapHtml($m),
            ];
        }

        if ($auto->status === 'ONLYRALLY') {
            $this->welcomeFlags()->syncForCronOnlyRally($auto);
            $auto->load('welcome');
            $subject = $this->cfg('subjects.admin_rally_ok');
            $m = $this->innerAdminRallyOkLetterBody($auto);

            return [
                'to' => $auto->email_owner,
                'subject' => $subject,
                'html' => $this->wrapHtml($m),
            ];
        }

        return null;
    }

    /**
     * Собирает Swift-сообщение как при sendHtml и возвращает заголовки и тело для отладки.
     *
     * @return array to, subject, headers, body
     */
    public function previewOutgoingHtmlMail($to, $subject, $htmlBody)
    {
        $from = $this->fromEmail();
        $subjectPlain = html_entity_decode(strip_tags($subject), ENT_QUOTES, 'UTF-8');
        $fromName = config('mail.from.name');
        $replyTo = trim((string) $this->cfg('reply_to_email', ''));

        $swift = $this->buildOutgoingSwiftMessage($to, $from, $fromName, $replyTo, $subjectPlain, $htmlBody);

        $raw = $swift->toString();
        $headers = '';
        $body = $raw;
        if (preg_match('/\A(.*?)\r\n\r\n/s', $raw, $m)) {
            $headers = $m[1];
            $body = substr($raw, strlen($m[0]));
        } elseif (preg_match('/\A(.*?)\n\n/s', $raw, $m)) {
            $headers = $m[1];
            $body = substr($raw, strlen($m[0]));
        }

        return [
            'to' => $to,
            'subject' => $subjectPlain,
            'headers' => $headers,
            'body' => $body,
        ];
    }

    /**
     * Догоняющая отправка cron (пропуски email_sent_status).
     */
    public function sendCronStatusMissed(Auto $auto)
    {
        if (!in_array($auto->status, ['OK', 'CANCEL', 'ONLYRALLY'], true)) {
            return true;
        }

        if ($auto->status === 'OK') {
            $payload = $this->buildCronStatusMissedPayload($auto);
            if (!$payload) {
                return false;
            }

            return $this->sendHtml(
                $payload['to'],
                $payload['subject'],
                $payload['html'],
                $auto->znak_auto
            );
        }

        if ($auto->status === 'CANCEL') {
            $this->welcomeFlags()->syncForCronCancel($auto);
            $auto->load('welcome');
            $subject = $this->cfg('subjects.cron_cancel');

            return $this->sendHtml(
                $auto->email_owner,
                $subject,
                $this->wrapHtml($this->innerCronCancelMissedBody($auto)),
                $auto->znak_auto
            );
        }

        if ($auto->status === 'ONLYRALLY') {
            return $this->sendAdminRallyApproved($auto);
        }
    }


    public function runWebhookScenario($scenario, Auto $auto)
    {
        switch ($scenario) {
            case self::SCENARIO_ADMIN_FEST_OK:
                return $this->sendAdminFestApproved($auto);
            case self::SCENARIO_ADMIN_FEST_CANCEL:
                return $this->sendAdminFestCanceled($auto);
            case self::SCENARIO_ADMIN_FEST_ARRIVED:
                return $this->sendAdminFestArrived($auto);
            case self::SCENARIO_ADMIN_RALLY_OK:
                return $this->sendAdminRallyApproved($auto);
            case self::SCENARIO_RALLY_PAYMENT:
                return $this->sendRallyPaymentReceived($auto);
            default:
                return false;
        }
    }

    protected function wrapHtml($innerBody)
    {
        return '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body>'
            .$innerBody
            .'</body></html>';
    }

    protected function sendHtml($to, $subject, $htmlBody, $znakForLog = '', $replyToOverride = null)
    {
        if (trim((string) $to) === '') {
            Log::warning('ZhiguliMail skipped: empty to', compact('znakForLog'));

            return false;
        }
        try {
            $from = $this->fromEmail();
            $subjectPlain = html_entity_decode(strip_tags($subject), ENT_QUOTES, 'UTF-8');
            $fromName = config('mail.from.name');
            if ($replyToOverride !== null) {
                $replyTo = trim((string) $replyToOverride);
            } else {
                $replyTo = trim((string) $this->cfg('reply_to_email', ''));
            }

            $swift = $this->buildOutgoingSwiftMessage($to, $from, $fromName, $replyTo, $subjectPlain, $htmlBody);
            $failed = [];
            $accepted = app('swift.mailer')->send($swift, $failed);

            if ($accepted < 1 || !empty($failed)) {
                Log::error('ZhiguliMail transport rejected recipients', [
                    'to' => $to,
                    'znak' => $znakForLog,
                    'accepted' => $accepted,
                    'failed' => $failed,
                ]);
                if ($znakForLog) {
                    @file_put_contents('email_fail.txt', $znakForLog."\n", FILE_APPEND);
                }

                return false;
            }

            return true;
        } catch (\Exception $e) {
            Log::error('ZhiguliMail failed', [
                'error' => $e->getMessage(),
                'to' => $to,
                'znak' => $znakForLog,
            ]);
            if ($znakForLog) {
                @file_put_contents('email_fail.txt', $znakForLog."\n", FILE_APPEND);
            }

            return false;
        }
    }

    /**
     * multipart/alternative: text/plain + text/html, Message-ID на домене From.
     *
     * @return \Swift_Message
     */
    protected function buildOutgoingSwiftMessage($to, $from, $fromName, $replyTo, $subjectPlain, $htmlBody)
    {
        $plain = $this->htmlToPlainText($htmlBody);

        $swift = \Swift_Message::newInstance($subjectPlain)
            ->setFrom([$from => $fromName])
            ->setTo($to)
            ->setReturnPath($from)
            ->setBody($plain, 'text/plain', 'utf-8')
            ->addPart($htmlBody, 'text/html', 'utf-8');

        if ($replyTo !== '') {
            $swift->setReplyTo($replyTo);
        }

        $swift->setId($this->generateMessageId());
        $this->applyTransactionalSwiftHeaders($swift);

        return $swift;
    }

    protected function generateMessageId()
    {
        $domain = ltrim(trim((string) config('mail.message_id_domain', 'zuz.ru')), '@');
        if ($domain === '') {
            $domain = 'zuz.ru';
        }
        try {
            $hex = bin2hex(random_bytes(16));
        } catch (\Exception $e) {
            $hex = md5(uniqid('', true));
        }

        return $hex.'@'.$domain;
    }

    protected function htmlToPlainText($html)
    {
        $html = preg_replace('/<br\s*\/?>/i', "\n", $html);
        $html = preg_replace('/<\/p>/i', "\n\n", $html);
        $html = preg_replace('/<\/tr>/i', "\n", $html);
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace("/[ \t]+\n/", "\n", $text);
        $text = preg_replace("/\n{3,}/", "\n\n", $text);

        return trim($text);
    }

    /**
     * Transactional: без List-Unsubscribe / Precedence:bulk (это для маркетинга).
     */
    protected function applyTransactionalSwiftHeaders(\Swift_Message $swiftMessage)
    {
        $headers = $swiftMessage->getHeaders();
        $headers->addTextHeader('X-Auto-Response-Suppress', 'All');
        $headers->addTextHeader('Auto-Submitted', 'auto-generated');
    }
}
