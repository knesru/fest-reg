<?php

namespace App\Http\Controllers;

use App\Models\Auto;
use App\Services\ZhiguliMailService;
use App\Support\PreviewIdentity;
use Illuminate\Http\Request;
use ReflectionClass;
use ReflectionMethod;

class LettersPreviewController extends Controller
{
    public function show(Request $request, ZhiguliMailService $mail)
    {
        if (!PreviewIdentity::authorized($request)) {
            abort(404);
        }

        $base = PreviewIdentity::makePreviewAuto();
        $letters = $this->buildLetterCatalog($mail, $base);

        return view('letters.index', [
            'letters' => $letters,
            'plate' => PreviewIdentity::PREVIEW_PLATE,
            'source' => 'auto_2022',
            'owner' => $base->name_owner,
            'email' => $base->email_owner,
        ]);
    }

    /**
     * @return Auto
     */
    private function withOverrides(Auto $base, array $overrides)
    {
        return PreviewIdentity::withOverrides($base, $overrides);
    }

    /**
     * @return callable
     */
    private function reflector(ZhiguliMailService $mail)
    {
        $ref = new ReflectionClass($mail);

        return function ($method) use ($ref, $mail) {
            $args = array_slice(func_get_args(), 1);
            /** @var ReflectionMethod $m */
            $m = $ref->getMethod($method);
            $m->setAccessible(true);

            return $m->invokeArgs($mail, $args);
        };
    }

    /**
     * @return array
     */
    private function buildLetterCatalog(ZhiguliMailService $mail, Auto $base)
    {
        $call = $this->reflector($mail);
        $cfg = function ($path) use ($call) {
            return $call('cfg', $path);
        };
        $wrap = function ($inner) use ($call) {
            return $call('wrapHtml', $inner);
        };
        $guest = function (Auto $auto) use ($mail) {
            return htmlspecialchars(
                trim($mail->greetingTailName($auto->name_owner)),
                ENT_QUOTES,
                'UTF-8'
            );
        };
        $line = function (Auto $auto) use ($call) {
            return $call('autoDescriptionLine', $auto);
        };

        $letters = [];

        $push = function ($id, $title, $subject, $html) use (&$letters) {
            $letters[] = compact('id', 'title', 'subject', 'html');
        };

        // --- После анкеты феста ---
        $a = $this->withOverrides($base, ['status' => 'REG', 'rallye' => 'NO', 'name_pilot' => '']);
        $retro = htmlspecialchars($cfg('fest.retro_title'), ENT_QUOTES, 'UTF-8');
        $m = $call('greetingHello', $guest($a));
        $m .= "Спасибо за регистрацию на участие в Фестивале &laquo;{$retro}&raquo; c автомобилем {$line($a)}!<br><br>";
        $m .= 'Ваша заявка на участие в Фестивале «Спутник» принята! Об одобрении пришлём письмо.<br><br>';
        $m .= $call('footerContactsFest', $a, false, false);
        $push('fest_anketa_pending', 'После анкеты феста (ожидание, REG)', $cfg('subjects.fest_anketa'), $wrap($m));

        $a = $this->withOverrides($base, ['status' => 'OK', 'rallye' => 'NO', 'name_pilot' => '']);
        $m = $call('greetingHello', $guest($a));
        $m .= $call('coreFestApprovedAfterHello', $a);
        $m .= $call('footerContactsFest', $a, false, false);
        $push('fest_anketa_ok', 'После анкеты феста (OK, без ралли)', $cfg('subjects.fest_anketa'), $wrap($m));

        $a = $this->withOverrides($base, ['status' => 'OK', 'rallye' => 'YES', 'name_pilot' => '']);
        $m = $call('greetingHello', $guest($a));
        $m .= $call('coreFestApprovedAfterHello', $a);
        $m .= $call('blockInviteToRallyAnketa', $a);
        $m .= $call('footerContactsFest', $a, false, false);
        $push(
            'fest_anketa_ok_rally_intention',
            'После анкеты феста (OK + намерение на ралли)',
            $cfg('subjects.fest_anketa'),
            $wrap($m)
        );

        $a = $this->withOverrides($base, [
            'status' => 'OK',
            'rallye' => 'YES',
            'name_pilot' => $base->name_owner,
        ]);
        $m = $call('greetingHello', $guest($a));
        $m .= $call('coreFestApprovedAfterHello', $a);
        $m .= $call('blockRegisteredRallyChats', $a);
        $m .= $call('footerContactsFest', $a, false, false);
        $push(
            'fest_anketa_ok_rally_registered',
            'После анкеты феста (OK + ралли уже зарегистрировано)',
            $cfg('subjects.fest_anketa'),
            $wrap($m)
        );

        // --- Админка фест ---
        $a = $this->withOverrides($base, ['status' => 'OK', 'rallye' => 'NO', 'name_pilot' => '']);
        $push(
            'admin_fest_ok',
            'Админка: фест одобрен (OK, без ралли)',
            $cfg('subjects.admin_fest_ok'),
            $wrap($call('innerAdminFestOkLetterBody', $a))
        );

        $a = $this->withOverrides($base, ['status' => 'OK', 'rallye' => 'YES', 'name_pilot' => '']);
        $push(
            'admin_fest_ok_rally_intention',
            'Админка: фест одобрен (OK + намерение на ралли)',
            $cfg('subjects.admin_fest_ok'),
            $wrap($call('innerAdminFestOkLetterBody', $a))
        );

        $a = $this->withOverrides($base, [
            'status' => 'OK',
            'rallye' => 'YES',
            'name_pilot' => $base->name_owner,
        ]);
        $push(
            'admin_fest_ok_rally_registered',
            'Админка: фест одобрен (OK + ралли зарегистрировано)',
            $cfg('subjects.admin_fest_ok'),
            $wrap($call('innerAdminFestOkLetterBody', $a))
        );

        $a = $this->withOverrides($base, ['status' => 'CANCEL']);
        $title = htmlspecialchars($cfg('fest.title_laquo'), ENT_QUOTES, 'UTF-8');
        $m = "Здравствуйте, {$guest($a)}!<br><br>";
        $m .= 'К сожалению, Ваша заявка на участие в Фестивале &laquo;'.$title
            ."&raquo; с автомобилем {$line($a)} отклонена.<br>"
            ."Задать вопрос организаторам Вы можете, ответив на это письмо.<br><br>";
        $m .= $call('footerContactsFest', $a, true, false);
        $push('admin_fest_cancel', 'Админка: фест отклонён', $cfg('subjects.admin_fest_cancel'), $wrap($m));

        $a = $this->withOverrides($base, ['status' => 'PRIBYL']);
        $m = "Здравствуйте, {$guest($a)}!<br><br>";
        $m .= "С прибытием на Фестиваль &laquo;{$title}&raquo;!<br>";
        $m .= "Рады видеть Вас и Ваш автомобиль {$line($a)}!<br><br>";
        $m .= 'Надеемся, Вам понравится, мы старались.<br><br>';
        $m .= $call('footerContactsFest', $a, false);
        $push('admin_fest_arrived', 'Админка: прибыл (PRIBYL)', $cfg('subjects.admin_fest_arrived'), $wrap($m));

        // --- Ралли ---
        $a = $this->withOverrides($base, [
            'status' => 'OK',
            'name_pilot' => $base->name_owner,
            'email_crew' => $base->email_owner,
        ]);
        $m = "Здравствуйте, {$guest($a)}!<br><br>";
        $m .= "Ваша заявка с автомобилем {$line($a)} на участие в ретроралли &laquo;{$retro}&raquo; принята.<br><br>";
        $m .= $call('blockAfterRallyAnketaWhenFestOk', $a);
        $m .= $call('footerContactsRally', $a, false, false);
        $push(
            'rally_anketa_after_fest_ok',
            'После анкеты ралли (фест уже OK)',
            $cfg('subjects.rally_anketa_after_fest_ok'),
            $wrap($m)
        );

        $a = $this->withOverrides($base, ['status' => 'ONLYRALLY', 'name_pilot' => $base->name_owner]);
        $push(
            'admin_rally_ok',
            'Админка / cron: ONLYRALLY одобрен',
            $cfg('subjects.admin_rally_ok'),
            $wrap($call('innerAdminRallyOkLetterBody', $a))
        );

        $a = $this->withOverrides($base, [
            'status' => 'OK',
            'name_pilot' => $base->name_owner,
            'pay_rally_date' => date('Y-m-d'),
        ]);
        $festTitle = htmlspecialchars($cfg('fest.title_laquo'), ENT_QUOTES, 'UTF-8');
        $m = "Здравствуйте, {$guest($a)}!<br><br>";
        $m .= 'Стартовый взнос на участие в ретроралли &laquo;'.$festTitle.'&raquo; принят!<br><br>';
        $m .= $call('footerContactsRally', $a, false, false);
        $push('rally_payment', 'Оплата стартового взноса ралли', $cfg('subjects.rally_payment'), $wrap($m));

        // --- Cron cancel + welcome reminders ---
        $a = $this->withOverrides($base, ['status' => 'CANCEL']);
        $push(
            'cron_cancel',
            'Cron: догон CANCEL',
            $cfg('subjects.cron_cancel'),
            $wrap($call('innerCronCancelMissedBody', $a))
        );

        $a = $this->withOverrides($base, ['status' => 'OK']);
        $page = $call('welcomePagePhraseHtml', $a, 'Персональной странице');
        $m = "Здравствуйте, {$guest($a)}!<br><br>";
        $m .= "Вы одобрены для участия в Фестивале &laquo;{$retro}&raquo;. "
            .'На вашей '.$page.' &mdash; адрес площадки, ссылки на каналы для участников и другая полезная информация.<br><br>';
        $m .= 'С уважением,<br>команда организаторов Фестиваля';
        $push(
            'welcome_reminder_fest',
            'Напоминание: Персональная страница (фест)',
            $cfg('subjects.welcome_page_reminder_fest'),
            $wrap($m)
        );

        $a = $this->withOverrides($base, ['status' => 'ONLYRALLY', 'name_pilot' => $base->name_owner]);
        $page = $call('welcomePagePhraseHtml', $a, 'Персональной странице');
        $m = "Здравствуйте, {$guest($a)}!<br><br>";
        $m .= "Вы одобрены для участия в ретроралли &laquo;{$retro}&raquo;. "
            .'На вашей '.$page.' &mdash; контакты и ссылки для участников ралли.<br><br>';
        $m .= $call('footerContactsRally', $a, false, false);
        $push(
            'welcome_reminder_rally',
            'Напоминание: Персональная страница (только ралли)',
            $cfg('subjects.welcome_page_reminder_rally'),
            $wrap($m)
        );

        return $letters;
    }
}
