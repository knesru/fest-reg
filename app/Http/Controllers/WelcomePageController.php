<?php

namespace App\Http\Controllers;

use App\Models\Auto;
use App\Models\CostumeApplication;
use App\Models\KaraokeApplication;
use App\Models\WelcomePageSetting;
use App\Models\WelcomePageVisit;
use App\Services\WelcomePageFlagService;
use App\Support\PhoneNormalizer;
use App\Support\PreviewIdentity;
use Illuminate\Http\Request;

class WelcomePageController extends Controller
{
    /** UUID v4 в query `key`. */
    const KEY_REGEX = '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i';

    /** Заголовок вкладки браузера для персональной страницы и «битой» ссылки. */
    const PAGE_TITLE = 'Памятка участника';

    /**
     * @param array $merge
     * @return \Illuminate\Http\Response
     */
    protected function invalidKeyResponse(array $merge = [])
    {
        return response()->view('welcome.invalid_key', array_merge([
            'welcome_page_title' => self::PAGE_TITLE,
        ], $merge), 404);
    }

    public function showWelcome(Request $request, WelcomePageFlagService $flags)
    {
        return $this->show($request, $flags, 'welcome');
    }

    public function showSorry(Request $request, WelcomePageFlagService $flags)
    {
        return $this->show($request, $flags, 'sorry');
    }

    protected function show(Request $request, WelcomePageFlagService $flags, string $entryRoute)
    {
        if (PreviewIdentity::authorized($request)) {
            return $this->showPreview($request, $flags, $entryRoute);
        }

        $key = (string) $request->query('key', '');
        if ($key === '' || ! preg_match(self::KEY_REGEX, $key)) {
            return $this->invalidKeyResponse();
        }

        $welcomeRow = WelcomePageSetting::where('welcome_key', $key)->first();
        if (! $welcomeRow) {
            return $this->invalidKeyResponse();
        }

        $foreignType = $welcomeRow->foreign_type;
        $foreignId = (int) $welcomeRow->foreign_id;

        $this->logVisit($request, $key, $entryRoute, $foreignType, $foreignId);

        if ($foreignType === WelcomePageSetting::FOREIGN_AUTO) {
            return $this->showAutoWelcome($flags, $entryRoute, $key, $foreignId);
        }

        if ($foreignType === WelcomePageSetting::FOREIGN_APPLICATIONS_KARAOKE) {
            return $this->showFromKaraokeAnchor($flags, $entryRoute, $key, $foreignId);
        }

        if ($foreignType === WelcomePageSetting::FOREIGN_APPLICATIONS_COSTUME) {
            return $this->showFromCostumeAnchor($flags, $entryRoute, $key, $foreignId);
        }

        return $this->invalidKeyResponse();
    }

    /**
     * Превью welcome без записи visit/флагов в БД: тот же человек, что /letters.
     */
    protected function showPreview(Request $request, WelcomePageFlagService $flags, string $entryRoute)
    {
        $auto = PreviewIdentity::autoFromRequest($request);
        $computedFlags = $flags->computeFlagsForAuto($auto);

        return view('welcome.show', [
            'entryRoute' => $entryRoute,
            'welcomeKey' => PreviewIdentity::PREVIEW_WELCOME_KEY,
            'keyAuto' => $auto,
            'autos' => collect([$auto]),
            'karaokeApplications' => collect(),
            'costumeApplications' => collect(),
            'flags' => $computedFlags,
            'zhiguli' => config('zhiguli_mail'),
            'orgPhoneE164' => config('zhiguli_mail.org_support_phone_e164'),
            'welcome_page_title' => self::PAGE_TITLE.' (превью)',
            'previewMode' => true,
            'previewStatus' => (string) $auto->status,
            'previewPilot' => trim((string) $auto->name_pilot) !== '',
            'previewRallye' => (string) $auto->rallye,
        ]);
    }

    protected function logVisit(Request $request, string $key, string $entryRoute, string $foreignType, int $foreignId)
    {
        WelcomePageVisit::create([
            'welcome_key' => $key,
            'entry_route' => $entryRoute,
            'foreign_type' => $foreignType,
            'foreign_id' => $foreignId,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent() ? substr((string) $request->userAgent(), 0, 65535) : null,
            'referer' => $request->header('Referer') ? substr((string) $request->header('Referer'), 0, 512) : null,
        ]);
    }

    protected function showAutoWelcome(WelcomePageFlagService $flags, string $entryRoute, string $key, int $idAuto)
    {
        $keyAuto = Auto::find($idAuto);
        if (! $keyAuto) {
            return $this->invalidKeyResponse();
        }

        $norm = PhoneNormalizer::normalize($keyAuto->phone_owner);
        $email = $flags->normalizeContactEmail($keyAuto->email_owner);

        return $this->renderPersonalWelcome($flags, $entryRoute, $key, $norm, $email, $keyAuto);
    }

    protected function showFromKaraokeAnchor(WelcomePageFlagService $flags, string $entryRoute, string $key, int $id)
    {
        $row = KaraokeApplication::find($id);
        if (! $row) {
            return $this->invalidKeyResponse();
        }

        $norm = PhoneNormalizer::normalize($row->phone);
        $email = $flags->normalizeContactEmail($row->email);

        return $this->renderPersonalWelcome($flags, $entryRoute, $key, $norm, $email, null);
    }

    protected function showFromCostumeAnchor(WelcomePageFlagService $flags, string $entryRoute, string $key, int $id)
    {
        $row = CostumeApplication::find($id);
        if (! $row) {
            return $this->invalidKeyResponse();
        }

        $norm = PhoneNormalizer::normalize($row->phone);
        $email = $flags->normalizeContactEmail($row->email);

        return $this->renderPersonalWelcome($flags, $entryRoute, $key, $norm, $email, null);
    }

    /**
     * Одна вёрстка: автомобили, караоке, костюмы по phone + email.
     */
    protected function renderPersonalWelcome(
        WelcomePageFlagService $flags,
        string $entryRoute,
        string $key,
        string $normPhone,
        string $normEmail,
        ?Auto $anchorAuto
    ) {
        $autos = $flags->autosForPersonalPage($anchorAuto, $normPhone, $normEmail);
        $autos->load('welcome');
        $merged = $flags->mergedFlagsForAutos($autos);

        $karaokeApplications = $flags->karaokeApplicationsForNormalizedContact($normPhone, $normEmail);
        $costumeApplications = $flags->costumeApplicationsForNormalizedContact($normPhone, $normEmail);

        return view('welcome.show', [
            'entryRoute' => $entryRoute,
            'welcomeKey' => $key,
            'keyAuto' => $autos->first(),
            'autos' => $autos,
            'karaokeApplications' => $karaokeApplications,
            'costumeApplications' => $costumeApplications,
            'flags' => $merged,
            'zhiguli' => config('zhiguli_mail'),
            'orgPhoneE164' => config('zhiguli_mail.org_support_phone_e164'),
            'welcome_page_title' => self::PAGE_TITLE,
        ]);
    }
}
