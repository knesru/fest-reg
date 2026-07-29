<?php

namespace App\Http\Controllers;

use App\Contest\ContestApplicationStatus;
use App\Contest\ParticipantType;
use App\Http\Validation\ValidationMessages;
use App\Models\CostumeApplication;
use App\Models\KaraokeApplication;
use App\Models\WelcomePageSetting;
use App\Services\WelcomePageFlagService;
use App\Support\RegistrationBypass;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;

class FestContestController extends Controller
{
    public function karaokeCreate(Request $request)
    {
        if ($window = $this->registrationWindowBlockResponse($request)) {
            return $window;
        }

        return view('contest.karaoke', $this->contestLayoutData('karaoke', false));
    }

    public function karaokeStore(Request $request)
    {
        if ($window = $this->registrationWindowBlockResponse($request)) {
            return $window;
        }

        $request->merge([
            'phone' => $this->normalizePhoneInput($request->input('phone')),
        ]);

        $validator = Validator::make($request->all(), array_merge(
            $this->baseContestRules(),
            [
                'song_name' => 'required|string|max:255',
            ]
        ), ValidationMessages::getContestApplicationMessages());

        if ($validator->fails()) {
            return redirect()->route('contest.karaoke')
                ->withErrors($validator)
                ->withInput();
        }

        $row = KaraokeApplication::create(array_merge(
            $this->normalizeContestPayload($request, [
                'song_name' => $request->song_name,
            ]),
            ['status' => ContestApplicationStatus::REG]
        ));

        $welcomeSetting = app(WelcomePageFlagService::class)->ensureWelcomeRowForContest(
            $row,
            WelcomePageSetting::FOREIGN_APPLICATIONS_KARAOKE
        );

        $this->sendContestConfirmationMail(
            $row->email,
            config('contests.mail.karaoke_subject'),
            'конкурсе караоке',
            $welcomeSetting->welcome_key
        );

        RegistrationBypass::clear();

        return redirect()->route('contest.karaoke.thanks');
    }

    public function karaokeThanks(Request $request)
    {
        return view('contest.karaoke_thanks', $this->contestLayoutData('karaoke', true));
    }

    public function costumeCreate(Request $request)
    {
        if ($window = $this->registrationWindowBlockResponse($request)) {
            return $window;
        }

        return view('contest.costume', $this->contestLayoutData('costume', false));
    }

    public function costumeStore(Request $request)
    {
        if ($window = $this->registrationWindowBlockResponse($request)) {
            return $window;
        }

        $request->merge([
            'phone' => $this->normalizePhoneInput($request->input('phone')),
        ]);

        $validator = Validator::make($request->all(), array_merge(
            $this->baseContestRules(),
            [
                'costume_name' => 'required|string|max:255',
                'epoch' => 'required|string|max:255',
                'style' => 'required|string|max:255',
            ]
        ), ValidationMessages::getContestApplicationMessages());

        if ($validator->fails()) {
            return redirect()->route('contest.costume')
                ->withErrors($validator)
                ->withInput();
        }

        $row = CostumeApplication::create(array_merge(
            $this->normalizeContestPayload($request, [
                'costume_name' => $request->costume_name,
                'epoch' => $request->epoch,
                'style' => $request->style,
            ]),
            ['status' => ContestApplicationStatus::REG]
        ));

        $welcomeSetting = app(WelcomePageFlagService::class)->ensureWelcomeRowForContest(
            $row,
            WelcomePageSetting::FOREIGN_APPLICATIONS_COSTUME
        );

        $this->sendContestConfirmationMail(
            $row->email,
            config('contests.mail.costume_subject'),
            'конкурсе костюмов',
            $welcomeSetting->welcome_key
        );

        RegistrationBypass::clear();

        return redirect()->route('contest.costume.thanks');
    }

    public function costumeThanks(Request $request)
    {
        return view('contest.costume_thanks', $this->contestLayoutData('costume', true));
    }

    /**
     * @return array
     */
    protected function baseContestRules()
    {
        return [
            'participation_type' => 'required|in:'.implode(',', ParticipantType::values()),
            'name' => 'required|string|max:255',
            'name_director' => 'required_if:participation_type,'.ParticipantType::BAND.'|nullable|string|max:255',
            'phone' => [
                'required',
                'string',
                'max:20',
                'regex:/^\+?[1-9]\d{1,14}$/',
            ],
            'email' => 'required|email|max:255',
            'city' => 'required|string|max:255',
            'description' => 'required|string|max:2048',
        ];
    }

    /**
     * @param \Illuminate\Http\Request $request
     * @param array $extra
     * @return array
     */
    protected function normalizeContestPayload(Request $request, array $extra)
    {
        $type = $request->input('participation_type');

        return array_merge([
            'participation_type' => $type,
            'name' => trim((string) $request->name),
            'name_director' => $type === ParticipantType::BAND ? trim((string) $request->name_director) : null,
            'phone' => $request->phone,
            'email' => trim((string) $request->email),
            'city' => trim((string) $request->city),
            'description' => trim((string) $request->description),
        ], $extra);
    }

    /**
     * @param string $kind karaoke|costume
     * @param bool $thanksPage
     * @return array
     */
    protected function contestLayoutData($kind, $thanksPage)
    {
        if ($kind === 'karaoke') {
            return [
                'fest_contest_header_image' => config('contests.karaoke_header_image'),
                'fest_contest_page_title' => $thanksPage
                    ? 'Конкурс караоке — заявка принята'
                    : 'Конкурс караоке — заявка',
                'fest_contest_heading' => 'Конкурс караоке',
            ];
        }

        return [
            'fest_contest_header_image' => config('contests.costume_header_image'),
            'fest_contest_page_title' => $thanksPage
                ? 'Конкурс костюмов — заявка принята'
                : 'Конкурс костюмов — заявка',
            'fest_contest_heading' => 'Конкурс костюмов',
        ];
    }

    /**
     * @param string $email
     * @param string $subject
     * @param string $contestPhrase например "конкурсе караоке"
     * @param string|null $welcomeKey UUID персональной страницы
     * @return void
     */
    protected function sendContestConfirmationMail($email, $subject, $contestPhrase, $welcomeKey = null)
    {
        $body = "Здравствуйте!\n\n"
            .'Вы зарегистрировались в '.$contestPhrase." на фестивале. Заявка принята.\n\n";
        if (is_string($welcomeKey) && $welcomeKey !== '') {
            $base = rtrim((string) config('app.url'), '/');
            $body .= "Персональная страница: {$base}/welcome?key=".rawurlencode($welcomeKey)."\n\n";
        }
        $body .= "С уважением,\n"
            .'организаторы '.trim((string) config('app.event_3form')).' '.trim((string) config('app.event_name'))."\n";
        if (is_string($welcomeKey) && $welcomeKey !== '') {
            $base = rtrim((string) config('app.url'), '/');
            $body .= 'Связаться с нами: '.$base.'/welcome?key='.rawurlencode($welcomeKey)."\n";
        }

        try {
            Mail::raw($body, function ($message) use ($email, $subject) {
                $message->to($email)->subject($subject);
            });
        } catch (\Exception $e) {
            Log::error('Fest contest confirmation mail failed', [
                'email' => $email,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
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
                return view('reg.not_open_yet');
            }
        }

        $closes = config('registration.closes_at');
        if (is_string($closes) && $closes !== '') {
            $closesAt = \DateTime::createFromFormat($format, $closes);
            if ($closesAt && $now >= $closesAt) {
                return view('reg.no_reg');
            }
        }

        return null;
    }

    /**
     * @param string|null $raw
     * @return string
     */
    private function normalizePhoneInput($raw)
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
}
