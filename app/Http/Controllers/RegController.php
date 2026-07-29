<?php

namespace App\Http\Controllers;

use App\Models\Auto;
use App\Services\PhotoService;
use App\Services\RegistrationLogService;
use App\Services\TelegramBotService;
use App\Services\ZhiguliMailService;
use App\Support\RegistrationBypass;
use App\Http\Validation\ValidationMessages;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Mockery\Exception;

class RegController extends Controller
{
    /** @var TelegramBotService */
    private $telegramBot;

    /** @var ZhiguliMailService */
    private $zhiguliMailService;

    /** @var RegistrationLogService */
    private $registrationLog;

    /** @var string */
    private $baseUrl;

    public function __construct(
        TelegramBotService $telegramBot,
        ZhiguliMailService $zhiguliMailService,
        RegistrationLogService $registrationLog
    ) {
        $this->telegramBot = $telegramBot;
        $this->zhiguliMailService = $zhiguliMailService;
        $this->registrationLog = $registrationLog;
        $this->baseUrl = config('app.url');
    }

    public function step1(Request $request)
    {
        if($request->data){
            $decodedData = json_decode(base64_decode($request->data),true);
            session(['telegram_id' => $decodedData['id']]);
            session(['telegram_username' => $decodedData['username']]);
        }
        if ($window = $this->registrationWindowBlockResponse($request)) {
            return $window;
        }
        return view('reg.step1');
    }

    /**
     * @param Request $request
     * @param string $flow fest|rally
     * @param string $reason not_open_yet|no_reg
     * @return void
     */
    private function logRegistrationWindowBlocked(Request $request, $flow, $reason)
    {
        $this->registrationLog->info('registration.window_blocked', [
            'flow' => $flow,
            'reason' => $reason,
            'bypass' => RegistrationBypass::active($request),
        ], $request);
    }

    /**
     * До opens_at — not_open_yet, с closes_at и позже — no_reg.
     * ?bl=svoi (или флаг в сессии) обходит оба порога.
     *
     * @return \Illuminate\Contracts\View\View|null
     */
    private function registrationWindowBlockResponse(Request $request)
    {
        if (RegistrationBypass::active($request)) {
            return null;
        }
        $now = new \DateTime();
        $format = 'Y-m-d H:i:s';

        $opens = config('registration.opens_at');
        if (is_string($opens) && $opens !== '') {
            $opensAt = \DateTime::createFromFormat($format, $opens);
            if ($opensAt && $now < $opensAt) {
                $this->logRegistrationWindowBlocked($request, $this->registrationFlowFromRequest($request), 'not_open_yet');
                return view('reg.not_open_yet');
            }
        }

        $closes = config('registration.closes_at');
        if (is_string($closes) && $closes !== '') {
            $closesAt = \DateTime::createFromFormat($format, $closes);
            if ($closesAt && $now >= $closesAt) {
                $this->logRegistrationWindowBlocked($request, $this->registrationFlowFromRequest($request), 'no_reg');
                return view('reg.no_reg');
            }
        }

        return null;
    }

    /**
     * @param Request $request
     * @return string
     */
    private function registrationFlowFromRequest(Request $request)
    {
        $path = trim($request->path(), '/');
        if (strpos($path, 'rally') === 0) {
            return 'rally';
        }

        return 'fest';
    }

    /**
     * @param string|null $value
     * @param int $maxLen
     * @return string|null
     */
    private function sanitizeSportLicenseInput($value, $maxLen = 100)
    {
        if ($value === null || $value === '') {
            return null;
        }
        $clean = html_entity_decode(trim(strip_tags((string) $value)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if (function_exists('mb_strlen') && mb_strlen($clean, 'UTF-8') > $maxLen) {
            $clean = mb_substr($clean, 0, $maxLen, 'UTF-8');
        } elseif (strlen($clean) > $maxLen) {
            $clean = substr($clean, 0, $maxLen);
        }
        return $clean === '' ? null : $clean;
    }

    /**
     * Удаляет пробелы, скобки и минусы; приводит частые варианты РФ к +7… для проверки E.164.
     */
    private function normalizePhoneInput(?string $raw): string
    {
        if ($raw === null) {
            return '';
        }
        $s = preg_replace('/[\s\-\(\)]+/u', '', trim((string) $raw));
        if ($s === '') {
            return '';
        }
        if (preg_match('/^8(\d{10})$/', $s, $m)) {
            return '+7'.$m[1];
        }
        if (preg_match('/^7(\d{10})$/', $s, $m)) {
            return '+7'.$m[1];
        }

        return $s;
    }

    private function generateCaptcha()
    {
        $num1 = rand(1, 9);
        $num2 = rand(1, 9);
        $operation = rand(0, 1) ? '+' : '-';

        // Если операция вычитания, убедимся что результат не будет отрицательным
        if ($operation === '-' && $num1 < $num2) {
            $temp = $num1;
            $num1 = $num2;
            $num2 = $temp;
        }

        // Преобразуем числа в слова
        $numbers = [
            1 => 'один', 2 => 'два', 3 => 'три', 4 => 'четыре',
            5 => 'пять', 6 => 'шесть', 7 => 'семь', 8 => 'восемь', 9 => 'девять'
        ];

        $operationWord = $operation === '+' ? 'плюс' : 'минус';

        // Вычисляем правильный ответ
        $answer = $operation === '+' ? $num1 + $num2 : $num1 - $num2;

        // Сохраняем ответ в сессии
        session(['captcha_answer' => $answer]);

        // Формируем текст капчи
        return $numbers[$num1] . ' ' . $operationWord . ' ' . $numbers[$num2];
    }

    private function convertRussianNumberToLatin($number)
    {
        // Убираем все пробелы
        $number = str_replace(' ', '', $number);

        // Массив соответствия русских и латинских букв
        $russianToLatin = [
            'А' => 'A', 'В' => 'B', 'Е' => 'E', 'К' => 'K', 'М' => 'M', 'Н' => 'H',
            'О' => 'O', 'Р' => 'P', 'С' => 'C', 'Т' => 'T', 'У' => 'Y', 'Х' => 'X'
        ];

        // Конвертируем русские буквы в латинские
        $number = mb_strtoupper($number, 'UTF-8');
        foreach ($russianToLatin as $rus => $lat) {
            $number = str_replace($rus, $lat, $number);
        }

        return $number;
    }

    private function validateRussianNumber($number)
    {
        // Конвертируем номер в латинский формат
        $number = $this->convertRussianNumberToLatin($number);

        // Допустимые буквы (теперь только латинские)
        $allowedLetters = ['A', 'B', 'E', 'K', 'M', 'H', 'O', 'P', 'C', 'T', 'Y', 'X'];

        // Регулярные выражения для разных типов номеров
        $patterns = [
            // Автомобильные и мотоциклетные номера (тип 1 и 1А)
            '/^[' . implode('', $allowedLetters) . ']\d{3}[' . implode('', $allowedLetters) . ']{2}\d{2,3}$/',

            // Прицепные номера (тип 2)
            '/^[' . implode('', $allowedLetters) . ']{2}\d{3}[' . implode('', $allowedLetters) . ']\d{2,3}$/',

            // Транзитные номера (тип 3)
            '/^\d{4}[' . implode('', $allowedLetters) . ']{2}\d{2,3}$/'
        ];

        // Проверяем номер по всем шаблонам
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $number)) {
                return true;
            }
        }

        return false;
    }

    public function step2(Request $request)
    {
        if ($window = $this->registrationWindowBlockResponse($request)) {
            return $window;
        }
        $validator = Validator::make($request->all(), [
            'znak_auto' => 'required|string|max:50',
            'znak_check' => 'nullable|boolean',
            'town_auto' => 'required|string|max:255',
        ], array_merge(ValidationMessages::getMessages(), ValidationMessages::getStep1Messages()));

        $validator->after(function ($validator) use ($request) {
            if (!$request->znak_check && !$this->validateRussianNumber($request->znak_auto)) {
                $validator->errors()->add('znak_auto', 'Гос. номер подозрительный. Если у вас необычный номер (иностранный, старого образца и т.п.), поставьте соответствующую галочку.');
            }
        });

        if ($validator->fails()) {
            $this->registrationLog->warning('fest.step1.validation_failed', [
                'errors' => $validator->errors()->toArray(),
            ], $request);

            return redirect()
                ->back()
                ->withErrors($validator)
                ->withInput();
        }

        // Если номер прошел валидацию и не стоит галка znak_check, конвертируем его
        $znak_auto = $request->znak_auto;
        $znak_auto = $this->convertRussianNumberToLatin($znak_auto);

        // Сначала ищем в основной таблице
        $auto = Auto::where('znak_auto', $znak_auto)->first();

        if ($auto) {
            $this->registrationLog->info('fest.step1.already_registered', [
                'id_auto' => $auto->id_auto,
                'status' => $auto->status,
            ], $request);

            return view('reg.already_registered', ['auto' => $auto]);
        }

        session()->forget('ban');
        session()->forget('ban_reason');
        // Если не нашли в основной таблице, ищем в legacy
        $legacyAuto = Auto::fromLegacyTable()->where('znak_auto', $znak_auto)->first();

        if($legacyAuto && $legacyAuto->ban){
            session(['ban' => true]);
            session(['ban_reason' => $legacyAuto->ban_reason]);
        }

        if ($legacyAuto && !$legacyAuto->ban) {
            // Если нашли в legacy и условия подходят, создаем новую запись
            $auto = new Auto();
            $auto->znak_auto = $legacyAuto->znak_auto;
            $auto->name_mark_auto = $legacyAuto->name_mark_auto;
            $auto->name_model_auto = $legacyAuto->name_model_auto;
            $auto->year_auto = $legacyAuto->year_auto;
            $auto->name_owner = $legacyAuto->name_owner;
            $auto->phone_owner = $legacyAuto->phone_owner;
            $auto->email_owner = $legacyAuto->email_owner;
            $auto->town_auto = $request->town_auto;
            $auto->name_club = $legacyAuto->name_club;
            // Сохраняем в сессии информацию о том, что это legacy-автомобиль
            session(['is_legacy_auto' => true]);
        } else {
            // Если нигде не нашли, создаем пустую модель
            $auto = new Auto();
            $auto->znak_auto = $znak_auto;
            $auto->town_auto = $request->town_auto;
            // Очищаем флаг legacy-автомобиля
            session()->forget('is_legacy_auto');
        }

        $captchaText = $this->generateCaptcha();

        $this->registrationLog->info('fest.step1.step2_opened', [
            'legacy_auto' => (bool) session('is_legacy_auto'),
            'banned_legacy' => (bool) session('ban'),
        ], $request);

        return view('reg.step2', [
            'auto' => $auto,
            'znak_check' => $request->znak_check,
            'captchaText' => $captchaText
        ]);
    }

    public function store(Request $request)
    {
        if ($window = $this->registrationWindowBlockResponse($request)) {
            return $window;
        }

        $this->registrationLog->info('fest.store.attempt', [], $request);

        $request->merge([
            'phone_owner' => $this->normalizePhoneInput($request->input('phone_owner')),
        ]);

        $validator = Validator::make($request->all(), [
            'name_mark_auto' => 'required|string|max:255',
            'name_model_auto' => 'required|string|max:255',
            'condition_auto' => 'required|in:PRESERVED,RESTORED',
            'year_auto' => 'required|integer|min:1885|max:' . (date('Y')),
            'name_owner' => 'required|string|max:50',
            'phone_owner' => [
                'required',
                'string',
                'max:20',
                'regex:/^\+?[1-9]\d{1,14}$/'  // Международный формат E.164
            ],
            'email_owner' => 'required|email|max:255',
            'rallye' => 'required|in:YES,NO,MAYBE',
            'znak_auto' => 'required|string|max:50',
            'town_auto' => 'required|string|max:255',
            'captcha' => 'required|integer',
        ], array_merge(ValidationMessages::getMessages(), ValidationMessages::getStep2Messages(), [
            'phone_owner.regex' => 'Телефон укажите с кодом страны (допускаются скобки и пробелы), например: +7 903 123-45-67'
        ]));

        $photoService = new PhotoService();
        $znak_auto = $request->znak_auto;
        $znak_auto = $this->convertRussianNumberToLatin($znak_auto);
        $validator->after(function ($validator) use ($request, $photoService,$znak_auto) {
            if (!$request->agreement || $request->agreement!='on') {
                $validator->errors()->add('agreement', 'Мы не можем зарегистрировать без вашего согласия на обработку персональных данных.');
            }
            if(!session('is_legacy_auto') && $photoService->getTempPhotosCount($znak_auto)<2){
                $validator->errors()->add('photos','Нужно залить минимум 2 фотографии');
            }
        });

        $tempPhotosCount = $photoService->getTempPhotosCount($znak_auto);

        // Тестовая 500 для проверки страницы ошибки и registration.log (ввести в капчу: 500).
        if ((string) $request->captcha === '500') {
            throw new \RuntimeException('Тестовая ошибка 500 (captcha=500)');
        }

        // Проверяем капчу
        if ($request->captcha != session('captcha_answer')) {
            $validator->errors()->add('captcha', 'Формальности всем не нравятся, но спамеры не дремлют.');
            $this->registrationLog->warning('fest.store.captcha_failed', [
                'captcha_provided' => $request->captcha,
                'errors' => $validator->errors()->toArray(),
                'temp_photos' => $tempPhotosCount,
            ], $request);
            // Генерируем новую капчу перед редиректом
            $captchaText = $this->generateCaptcha();
            return redirect()
                ->route('reg.step2', [
                    'znak_auto' => $request->znak_auto,
                    'znak_check' => $request->znak_check,
                    'town_auto' => $request->town_auto
                ])
                ->withErrors($validator)
                ->withInput()
                ->with('captchaText', $captchaText);
        }

        if ($validator->fails()) {
            $this->registrationLog->warning('fest.store.validation_failed', [
                'errors' => $validator->errors()->toArray(),
                'temp_photos' => $tempPhotosCount,
                'uploaded_files' => $request->hasFile('photos') ? 'present' : 'none',
            ], $request);
            // Генерируем новую капчу при других ошибках валидации
            $captchaText = $this->generateCaptcha();
            return redirect()
                ->route('reg.step2', [
                    'znak_auto' => $request->znak_auto,
                    'znak_check' => $request->znak_check,
                    'town_auto' => $request->town_auto
                ])
                ->withErrors($validator)
                ->withInput()
                ->with('captchaText', $captchaText);
        }

        // Ищем или создаем запись по номеру автомобиля
        $auto = Auto::firstOrCreate(
            ['znak_auto' => $znak_auto],
            $request->except(['photos', 'znak_auto'])
        );

        $legacyAuto = Auto::fromLegacyTable()->where('znak_auto', $znak_auto)->first();

        // Проверяем, были ли изменения в данных
        $isChanged = false;
        $fieldsToCheck = [
            'name_mark_auto',
            'name_model_auto',
            'year_auto',
            'name_owner',
            'phone_owner',
            'email_owner',
            'town_auto'
        ];

        $changed_field = '';


        foreach ($fieldsToCheck as $field) {
//            print $field . ' ' . $legacyAuto->$field . ' ' . $request->$field . "<br/>\n";
            if ($legacyAuto && $legacyAuto->$field != $request->$field) {
                $changed_field .= ' ' . $legacyAuto->$field . '<>' . $request->$field . ' ';
                $isChanged = true;
//                break;
            }
        }

        if (session('ban')) {
            $auto->ban = 1;
            $banReason = session('ban_reason');
            if ($banReason !== null && $banReason !== '') {
                $auto->ban_reason = $banReason;
            }
            $auto->save();
            session()->forget('ban');
            session()->forget('ban_reason');
        }


        if(session('telegram_id')){
            $auto->telegram_id = session('telegram_id');
            if(session('telegram_username')){
                $auto->telegram_username = session('telegram_username');
            }
            $auto->save();
        }

        if (session('is_legacy_auto')) {
            $tg_message = $this->festTelegramApprovedMessage();
            $auto->status = 'OK';
            if($isChanged){
                $auto->status = 'REG22';
                $tg_message = $this->festTelegramAcceptedMessage();
            }
            $auto->telegram_sent_status = $auto->status;
            $auto->email_sent_status = $auto->status;
            $auto->save();
            if(session('telegram_id')) {
                $this->telegramBot->sendMessage(session('telegram_id'),$tg_message);
            }

            // Очищаем флаг после использования
            session()->forget('is_legacy_auto');
        }

        // Если это legacy-автомобиль и данные не изменились, устанавливаем статус OK
        if (session('is_legacy_auto') && !$isChanged) {
            $auto->status = 'OK';
            $auto->telegram_sent_status = 'OK';
            $auto->email_sent_status = 'OK';
            $auto->save();
            // Очищаем флаг после использования
            session()->forget('is_legacy_auto');
            if(session('telegram_id')) {
                $this->telegramBot->sendMessage(session('telegram_id'), $this->festTelegramApprovedMessage());
            }
        }else{
            if(session('telegram_id')) {
                $this->telegramBot->sendMessage(session('telegram_id'), $this->festTelegramAcceptedMessage());
            }
        }

        // Обрабатываем фотографии
//        if ($request->hasFile('photos')) {

        if($photoService->getTempPhotosCount($znak_auto)>0) {
            try {
                $storedFiles = $photoService->moveTempPhotosToPermanent($auto->znak_auto, $auto->id_auto);
                if (empty($storedFiles)) {
                    throw new \Exception('Не удалось загрузить фотографии');
                }
            } catch (\Exception $e) {
                $this->registrationLog->error('fest.store.photo_move_failed', [
                    'message' => $e->getMessage(),
                ], $request);

                return redirect()
                    ->back()
                    ->withErrors(['photos' => $e->getMessage()])
                    ->withInput();
            }
        }

        try{
            $this->zhiguliMailService->sendAfterFestAnketa($auto);
        }catch (Exception $e){
            $this->registrationLog->error('fest.store.email_failed', [
                'id_auto' => $auto->id_auto,
                'message' => $e->getMessage(),
            ], $request);
            file_put_contents('email_fail.txt',$auto->znak_auto.'\n', FILE_APPEND);
        }

//        }
        $request->session()->forget('errors');
        RegistrationBypass::clear();

        $this->registrationLog->info('fest.store.success', [
            'id_auto' => $auto->id_auto,
            'status' => $auto->status,
            'rallye' => $auto->rallye,
            'legacy_auto' => (bool) session('is_legacy_auto'),
        ], $request);

        return redirect()->route('reg.congratulations', array_filter([
            'status' => $auto->status,
            'rally' => $auto->rallye,
            'znak_auto' => $auto->znak_auto,
            'name_pilot' => $auto->name_owner,
        ]));
    }


    public function rallyStep1(Request $request)
    {
        // Временно показываем заглушку
//        return view('reg.rally_coming_soon');

        if ($window = $this->registrationWindowBlockResponse($request)) {
            return $window;
        }

        // Основной код (закомментирован)
         return view('reg.rally1')->with('rally_header',true);
    }

    public function rallyStep2(Request $request)
    {
        // Временно показываем заглушку
        //return view('reg.rally_coming_soon');

        if ($window = $this->registrationWindowBlockResponse($request)) {
            return $window;
        }

        $this->registrationLog->info('rally.step2.attempt', [], $request);

        // Основной код (закомментирован)

        $validator = Validator::make($request->all(), [
            'znak_auto' => 'required|string|max:255|min:3',
            'name_pilot' => 'required|string|max:255|min:3',
        ],array_merge(ValidationMessages::getRallyStep1Messages(),[
            'znak_auto.min'=>'Слишком короткая часть номера. Попробуйте ввести больше 2 символов',
            'name_pilot.min'=>'Слишком короткая часть ФИО. Попробуйте ввести больше 2 символов',
        ]));

        if ($validator->fails()) {
            $this->registrationLog->warning('rally.step1.validation_failed', [
                'errors' => $validator->errors()->toArray(),
            ], $request);

            return redirect()
                ->route('reg.rally.step1', RegistrationBypass::routeParams($request))
                ->withErrors($validator)
                ->withInput()->with('rally_header',true);;
        }

        // Проверяем существование автомобиля
        $znak_auto = $request->znak_auto;
        $name_owner = isset($request->name_owner)?$request->name_owner:$request->name_pilot;
        $znak_auto = $this->convertRussianNumberToLatin($znak_auto);
        //->orWhere('name', 'like', '%' . Input::get('name') . '%')->get();
        $autos = Auto::where('znak_auto','=', $znak_auto)->
        where('name_owner','like','%'.$name_owner.'%')->
            where('status','!=','CANCEL')->get();
        if(count($autos)>1){
            $this->registrationLog->warning('rally.step2.ambiguous_auto', [
                'matches' => count($autos),
            ], $request);

            return redirect()
                ->route('reg.rally.step1', RegistrationBypass::routeParams($request))
                ->withErrors(
                    [
//                        'znak_auto' => 'Не удается однозначно определить автомобиль. Попробуйте ввести больше символов',
                        'name_pilot' => 'Не удается однозначно определить автомобиль. Попробуйте ввести больше символов в номер или ФИО'
                    ]
                )
                ->withInput()->with('rally_header',true);
        }
        $auto = Auto::where('znak_auto','=', $znak_auto)->first();

        if (count($autos)==0) {
            $this->registrationLog->warning('rally.step2.auto_not_found', [], $request);

            return redirect()
                ->route('reg.rally.step1', RegistrationBypass::routeParams($request))
                ->withErrors(['no_auto' => 'Автомобиль не найден.'])
                ->withInput()->with('rally_header',true);
        }

        // Если автомобиль найден и у него не заполнено поле name_pilot,
        // переходим к заполнению остальных данных
        $this->registrationLog->info('rally.step2.form_opened', [
            'id_auto' => $autos[0]->id_auto,
            'already_registered' => empty($autos[0]->name_pilot) ? 'NO' : 'YES',
        ], $request);

        return view('reg.rally2', [
            'znak_auto' => $autos[0]->znak_auto,
            'name_pilot' => $autos[0]->name_owner,
            'phone_pilot' => $autos[0]->phone_owner,
            'town' => $autos[0]->town_auto,
            'name_mark_auto' => $autos[0]->name_mark_auto,
            'name_model_auto' => $autos[0]->name_model_auto,
            'year_auto' => $autos[0]->year_auto,
            'color_auto' => $autos[0]->color_auto,
            'about' => $autos[0]->about,
            'name_shturman' => $autos[0]->name_shturman,
            'town_shturman' => $autos[0]->town_shturman,
            'phone_shturman' => $autos[0]->phone_shturman,
            'birthdate_pilot' => $autos[0]->birthdate_pilot,
            'birthdate_shturman' => $autos[0]->birthdate_shturman,
            'email_crew' => $autos[0]->email_crew,
            'novice' => $autos[0]->novice,
            'number_prava' => $autos[0]->number_prava,
            'opyt_rally' => $autos[0]->opyt_rally,
            'pilot_has_sport_license' => $autos[0]->pilot_has_sport_license,
            'pilot_sport_license_number' => $autos[0]->pilot_sport_license_number,
            'pilot_sport_license_region' => $autos[0]->pilot_sport_license_region,
            'shturman_has_sport_license' => $autos[0]->shturman_has_sport_license,
            'shturman_sport_license_number' => $autos[0]->shturman_sport_license_number,
            'shturman_sport_license_region' => $autos[0]->shturman_sport_license_region,
            'already_registered' => empty($autos[0]->name_pilot)?'NO':'YES',
            'rally_header'=>true,
        ]);

    }

    public function rallyStore(Request $request)
    {
        if ($window = $this->registrationWindowBlockResponse($request)) {
            return $window;
        }

        $this->registrationLog->info('rally.store.attempt', [], $request);

        $request->merge([
            'phone_pilot' => $this->normalizePhoneInput($request->input('phone_pilot')),
            'phone_shturman' => $this->normalizePhoneInput($request->input('phone_shturman')),
        ]);

        $validator = Validator::make($request->all(), [
            'znak_auto' => 'required',
            'color_auto' => 'required',
            'name_pilot' => 'required',
            'birthdate_pilot' => 'required',
            'town' => 'required',
            'phone_pilot' => [
                'required',
                'string',
                'max:20',
                'regex:/^\+?[1-9]\d{1,14}$/'  // Международный формат E.164
            ],
            'name_shturman' => 'required',
            'birthdate_shturman' => 'required',
            'town_shturman' => 'required',
            'phone_shturman' => [
                'required',
                'string',
                'max:20',
                'regex:/^\+?[1-9]\d{1,14}$/'  // Международный формат E.164
            ],
            'email_crew' => 'required|email|max:255',
            'opyt_rally' => 'required|in:MASTER,AMATEUR,LADA',
            'pilot_sport_license_number' => 'required_if:pilot_has_sport_license,1|nullable|string|max:100',
            'pilot_sport_license_region' => 'required_if:pilot_has_sport_license,1|nullable|string|max:255',
            'shturman_sport_license_number' => 'required_if:shturman_has_sport_license,1|nullable|string|max:100',
            'shturman_sport_license_region' => 'required_if:shturman_has_sport_license,1|nullable|string|max:255',
        ],
        ValidationMessages::getRallyStep2Messages());

        $validator->after(function ($validator) use ($request) {
            $regions = config('rf_subjects');
            if ($request->get('pilot_has_sport_license') == '1') {
                $r = $request->get('pilot_sport_license_region');
                if (!in_array($r, $regions, true)) {
                    $validator->errors()->add('pilot_sport_license_region', 'Пожалуйста, выберите регион из списка');
                }
            }
            if ($request->get('shturman_has_sport_license') == '1') {
                $r = $request->get('shturman_sport_license_region');
                if (!in_array($r, $regions, true)) {
                    $validator->errors()->add('shturman_sport_license_region', 'Пожалуйста, выберите регион из списка');
                }
            }
        });

        if ($validator->fails()) {

            $znak_auto = $request->znak_auto;
            $znak_auto = $this->convertRussianNumberToLatin($znak_auto);
            $auto = Auto::where('znak_auto', $znak_auto)->first();

            $name_owner = null;
            if($auto){
                $name_owner = $auto->name_owner;
            }

            $this->registrationLog->warning('rally.store.validation_failed', [
                'errors' => $validator->errors()->toArray(),
            ], $request);

            return redirect()
                ->route('reg.rally.step2',
                    array_merge(
                        [
                            'znak_auto' => $request->znak_auto,
                            'name_pilot' => $request->name_pilot,
                            'name_owner' => $name_owner,
                        ],
                        RegistrationBypass::routeParams($request)
                    ))
                ->withErrors($validator)
                ->withInput();
        }

        // Находим автомобиль
        $znak_auto = $request->znak_auto;
        $znak_auto = $this->convertRussianNumberToLatin($znak_auto);
        $auto = Auto::where('znak_auto', $znak_auto)->first();

        if (!$auto) {
            $this->registrationLog->warning('rally.store.auto_not_found', [], $request);

            return redirect()
                ->route('reg.rally.step2', RegistrationBypass::routeParams($request))
                ->withErrors(['znak_auto' => 'Автомобиль с таким номером не найден...'])
                ->withInput()->with('rally_header',true);
        }

        $pilotLic = $request->get('pilot_has_sport_license') == '1';
        $shturmanLic = $request->get('shturman_has_sport_license') == '1';

        $licensePayload = [
            'pilot_has_sport_license' => $pilotLic,
            'shturman_has_sport_license' => $shturmanLic,
            'pilot_sport_license_number' => null,
            'pilot_sport_license_birthdate' => null,
            'pilot_sport_license_region' => null,
            'shturman_sport_license_number' => null,
            'shturman_sport_license_region' => null,
        ];
        if ($pilotLic) {
            $licensePayload['pilot_sport_license_number'] = $this->sanitizeSportLicenseInput($request->pilot_sport_license_number, 100);
            $licensePayload['pilot_sport_license_region'] = $this->sanitizeSportLicenseInput($request->pilot_sport_license_region, 255);
        }
        if ($shturmanLic) {
            $licensePayload['shturman_sport_license_number'] = $this->sanitizeSportLicenseInput($request->shturman_sport_license_number, 100);
            $licensePayload['shturman_sport_license_region'] = $this->sanitizeSportLicenseInput($request->shturman_sport_license_region, 255);
        }

        // Обновляем данные автомобиля
        $auto->update(array_merge([
            'rallye' => 'YES',
            'name_pilot' => $request->name_pilot,
            'name_shturman' => $request->name_shturman,
            'birthdate_shturman' => $request->birthdate_shturman,
            'phone_pilot' => $request->phone_pilot,
            'birthdate_pilot' => $request->birthdate_pilot,
            'email_crew' => $request->email_crew,
            'novice' => !empty($request->novice),
            'town' => $request->town,
            'town_shturman' => $request->town_shturman,
            'phone_shturman' => $request->phone_shturman,
            'number_prava' => $request->number_prava?:'',
            'opyt_rally' => $request->opyt_rally,
            'reg_rally_date' => date('Y-m-d H:i:s'),
            'about'=>$request->about?:'',
            'color_auto'=>$request->color_auto,
        ], $licensePayload));

        $auto->refresh();

        try {
            $this->zhiguliMailService->sendAfterRallyAnketaIfFestOk($auto);
        } catch (\Exception $e) {
            $this->registrationLog->error('rally.store.email_failed', [
                'message' => $e->getMessage(),
                'znak' => $auto->znak_auto,
            ], $request);
            Log::error('Failed to send rally registration email', [
                'error' => $e->getMessage(),
                'znak' => $auto->znak_auto,
            ]);
        }

        RegistrationBypass::clear();

        $this->registrationLog->info('rally.store.success', [
            'id_auto' => $auto->id_auto,
            'status' => $auto->status,
        ], $request);

        return redirect()->route('reg.rally_congratulations', array_filter([
            'status' => $auto->status,
            'rally_header' => 'YES',
        ]));
    }

    public function congratulations(Request $request)
    {
        return view('reg.congratulations', [
            'status' => $request->get('status', 'success'),
            'rally' => $request->get('rally', 'NO'),
            'znak_auto' => $request->znak_auto?:'',
            'name_pilot' => $request->name_pilot?:'',
        ]);
    }
    public function rally_congratulations(Request $request)
    {
        return view('reg.rally_congratulations', [
            'status' => $request->get('status', 'success'),
            'rally' => $request->get('rally', 'NO'),
            'rally_header' => 'YES',
        ]);
    }

    public function sendManualMail($id_auto)
    {
        try {
            $auto = Auto::find($id_auto);

            if (!$auto) {
                return response()->json([
                    'success' => false,
                    'message' => 'Автомобиль не найден'
                ], 404);
            }

            if (!$auto->email_owner) {
                return response()->json([
                    'success' => false,
                    'message' => 'Email владельца не указан'
                ], 400);
            }

            $result = $this->zhiguliMailService->sendAfterFestAnketa($auto);

            if ($result) {
                return response()->json([
                    'success' => true,
                    'message' => 'Письмо успешно отправлено',
                    'to' => $auto->email_owner,
                    'auto' => $auto->znak_auto
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Ошибка при отправке письма',
                    'to' => $auto->email_owner,
                    'auto' => $auto->znak_auto
                ], 500);
            }

        } catch (\Exception $e) {
            Log::error('Error in manual mail sending', [
                'error' => $e->getMessage(),
                'id_auto' => $id_auto
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Внутренняя ошибка сервера',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    protected function festTelegramApprovedMessage()
    {
        return 'Ваша заявка на участие в Фестивале «Спутник» одобрена! Подпишитесь на канал для участников, в нём самая актуальная информация '
            .config('zhiguli_mail.fest.telegram_invite_url').'.';
    }

    protected function festTelegramAcceptedMessage()
    {
        return 'Ваша заявка на участие в Фестивале «Спутник» принята! Я уведомлю об одобрении.';
    }
}
