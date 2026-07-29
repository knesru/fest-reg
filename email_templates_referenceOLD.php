<?php
/**
 * Отфильтровано под сценарии 1а–6 (фест Жигули / ралли / админка Жигули где есть в коде).
 * Всё остальное (оплата ралли, Спутник-Калуга, ручная рассылка, cron StatusNotificationService и т.д.) убрано.
 *
 * 1б / «список 2022»: авто из legacy-таблицы; если человек уже регистрировался и данные анкеты совпали с legacy,
 * в письме после отправки анкеты попадаем в ветку «одобрена» (одновременно факт регистрации и одобрение по тому же шаблону).
 */

// =============================================================================
// 1а. Факт регистрации на фест. После отправки анкеты (анкета фест)
// 1б. То же письмо, ветка для legacy («список 2022»): ранее регался, данные совпали → в тексте «одобрена» + канал
//
// Оба варианта текста — один метод sendMail(): ветка по $auto->status == 'OK' vs else.
// Триггер: RegController::store() → sendMail(...)
// Расположение: golosoffsu.test/lh-reg-2026/app/Http/Controllers/RegController.php
// =============================================================================

/*
        try{
            $this->sendMail($auto->email_owner, 'anketa@zuz.ru', $auto);
        }catch (Exception $e){
            file_put_contents('email_fail.txt',$auto->znak_auto.'\n', FILE_APPEND);
        }
*/

/*
    protected function sendMail($to, $from, $auto)
    {
        try {
            $a_name = explode(" ", $auto->name_owner);
            $c_name = count($a_name);
            $t_name = "";
            for ($i = 1; $i < $c_name; $i++) {
                $t_name .= " " . $a_name[$i];
            }

            $subject = "Спасибо за регистрацию на ретрофестиваль «Жигули»!";

            $message = "Здравствуйте, " . $t_name . "!<br><br>";
            $message .= "Спасибо за регистрацию на участие в ретрофестивале &laquo;Жигули&raquo; c автомобилем " .
                $auto->name_mark_auto . " " . $auto->name_model_auto . " " . $auto->year_auto . " года выпуска!<br><br>";

            if($auto->status == 'OK') {
                $message .= 'Ваша заявка на участие в ретрофестивале «Жигули» одобрена! Подпишитесь на канал для участников, в нём самая актуальная информация https://t.me/+P_0tXLCHLN42ZjZi.<br><br>';
            } else {
                $message .= 'Ваша заявка на участие в ретрофестивале «Жигули» принята!<br><br>';
            }

            $message .= "Адрес: г. Калуга, Яченская набережная<br>";
            $message .= "Координаты точки регистрации участников: 53.553290, 49.250849<br><br>";

            $html = "<html><head><meta http-equiv=\"Content-Type\" content=\"text/html; charset=utf-8\" />\n";
            $html .= "<title></title>\n";
            $html .= "</head>\n";
            $html .= "<body>";
            $html .= "<p>".$message."</p>";
            $html .= "</body></html>\n";

            $headers = [
//                'MIME-Version: 1.0',
//                'Content-type: text/html; charset=utf-8',
//                'From: ' . $from,
                'X-Mailer: PHP/' . phpversion(),
//                'X-Priority: 1',
                'X-MSMail-Priority: High',
//                'List-Unsubscribe: <mailto:unsubscribe@zuz.ru>',
                'Precedence: bulk',
//                'Date: ' . date('r'),
//                'DKIM-Signature: v=1; a=rsa-sha256; c=relaxed/relaxed; d=zuz.ru; s=default; t=' . time() . '; bh=',
//                'SPF: v=1; include:_spf.zuz.ru ~all',
                'Return-Path: <' . $from . '>'
            ];

            Mail::raw($html, function($message) use ($to, $from, $subject, $headers) {
                $message->to($to)
                    ->from($from)
                    ->subject($subject)
                    ->setContentType('text/html');

                // Добавляем дополнительные заголовки
                foreach ($headers as $header) {
                    $message->getHeaders()->addTextHeader(
                        explode(':', $header)[0],
                        explode(':', $header)[1]
                    );
                }
            });

            return true;
        } catch (\Exception $e) {
            \Log::error('Failed to send email', [
                'error' => $e->getMessage(),
                'to' => $to,
                'auto' => $auto->znak_auto
            ]);
            file_put_contents('email_fail.txt', $auto->znak_auto . '\n', FILE_APPEND);
            return false;
        }
    }
*/

// =============================================================================
// 2а. Одобрение на фест (админка)
// 2б. То же письмо; если ещё заявлен ралли (rallye YES или MAYBE) — дополнительный абзац со ссылкой на анкету ретроралли
//
// Отправка через mail_utf8_html() из zuzru.test/adm-reg-2026/data/functions/functions.php
// Триггер: page_rally_edit(), ветка $f_status == "OK" и смена относительно $status_old
// Расположение: zuzru.test/adm-reg-2026/data/out/page_rally.php
// =============================================================================

/*
                        if ($f_status == "OK") {
                            $subject = "Ваш автомобиль зарегистрирован для участия в фестивале \"Жигули\"!";
                            $a_name = explode(" ", $row['name_owner']);
                            $c_name = count($a_name);
                            $t_name = "";
                            for ($i = 1; $i < $c_name; $i++) {
                                $t_name .= " ".$a_name[$i];
                            }

                            $message = "Здравствуйте, ".$t_name."!<br><br>";
                            $message .= "Ваш автомобиль ".$row['name_mark_auto']." ".$row['name_model_auto']." ".$row['year_auto']." года выпуска зарегистрирован для участия в фестивале &laquo;Жигули 2022&raquo;. Ждём Вас!<br><br>";
                            $message .= "Адрес: г. Калуга, Яченская набережная<br>";
                            $message .= "Координаты точки регистрации участников: 53.553290, 49.250849<br><br>";
                            $message .= "Время заезда автомобилей на экспозицию:<br>";
                            $message .= "9 сентября 2022 г. 9:00-21:00.<br>";
                            $message .= "10 сентября 2022 г. 8:00-10:00.<br>";
                            $message .= "Время местное (+1 час к московскому).<br><br>";
                            if (($row['rallye'] == "YES") || ($row['rallye'] == "MAYBE")) {
                                $message .= "Для участия в ретроралли <a href=\"https://ladahistory.com/retro_ralli_2022\">заполните анкету</a>.<br><br>";
                            }
                            $message .= "При наличии вопросов задайте их, ответив на это письмо, или по <a href=\"https://t.me/golosoff381\">Telegram</a>.<br><br>";
//                            $message .= "Информация о Фестивале на <a href=\"https://ladahistory.com\">нашем сайте</a>.<br><br>";
                            $message .= "Информация о Фестивале на нашем сайте https://ladahistory.com.<br><br>";
                            $message .= "С уважением, команда организаторов Фестиваля<br>";

//                            mail_utf8($row['email_owner'], "anketa@zuz.ru", $subject, $message);
                            mail_utf8_html($row['email_owner'], "anketa@zuz.ru", $subject, $message);
*/

// =============================================================================
// 3. После регистрации на ралли при условии что уже есть статус Одобрен (анкета ралли)
// =============================================================================

// нет шаблона

// =============================================================================
// 4. Отклонение заявки на фест (админка)
//
// Триггер: page_rally_edit(), ветка $f_status == "CANCEL"
// Расположение: zuzru.test/adm-reg-2026/data/out/page_rally.php
// =============================================================================

/*
                        } elseif ($f_status == "CANCEL") {
                            $subject = "Ваша заявка для участия в фестивале \"Жигули\" отклонена";
                            $a_name = explode(" ", $row['name_owner']);
                            $c_name = count($a_name);
                            $t_name = "";
                            for ($i = 1; $i < $c_name; $i++) {
                                $t_name .= " ".$a_name[$i];
                            }
                            $message = "Здравствуйте, ".$t_name."!<br><br>";
                            $message .= "К сожалению, Ваша заявка на участие в фестивале &laquo;Жигули 2022&raquo; с автомобилем ".$row['name_mark_auto']." ".$row['name_model_auto']." ".$row['year_auto']." года выпуска отклонена.<br>Задать вопрос организаторам Вы можете, ответив на это письмо.<br><br>";
                            $message .= "С уважением, команда организаторов Фестиваля<br>";

                            mail_utf8_html($row['email_owner'], "anketa@zuz.ru", $subject, $message);
*/

// =============================================================================
// 5. Одобрение на ралли при присвоении статуса Одобрен в ралли (админка)
// =============================================================================

// нет письма — нет отдельного одобрения на ралли с отдельным шаблоном

// =============================================================================
// 6. Приветственное письмо при фиксации прибытия, статус Прибыл (админка)
//
// Триггер: page_rally_edit(), ветка $f_status == "PRIBYL"
// Расположение: zuzru.test/adm-reg-2026/data/out/page_rally.php
// =============================================================================

/*
                        } elseif ($f_status == "PRIBYL") {
                            $subject = "С прибытием на фестиваль \"Жигули\"!";
                            $a_name = explode(" ", $row['name_owner']);
                            $c_name = count($a_name);
                            $t_name = "";
                            for ($i = 1; $i < $c_name; $i++) {
                                $t_name .= " ".$a_name[$i];
                            }
                            $message = "Здравствуйте, ".$t_name."!<br><br>";
                            $message .= "С прибытием на фестиваль &laquo;Жигули 2022&raquo;!<br>";
                            $message .= "Рады видеть Вас и Ваш автомобиль ".$row['name_mark_auto']." ".$row['name_model_auto']." ".$row['year_auto']." года выпуска!<br><br>";
                            $message .= "Надеемся, Вам понравится, мы старались.<br><br>";
                            $message .= "С уважением, команда организаторов Фестиваля<br>";

                            mail_utf8_html($row['email_owner'], "anketa@zuz.ru", $subject, $message);
                        }
*/
