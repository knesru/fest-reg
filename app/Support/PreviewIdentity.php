<?php

namespace App\Support;

use App\Models\Auto;
use App\Models\WelcomePageSetting;
use Illuminate\Http\Request;

/**
 * Общий «стенд» для превью писем и welcome: один номер, один access key, in-memory Auto.
 */
class PreviewIdentity
{
    const ACCESS_KEY = 'daf5cc85-1c2d-490f-bbc5-c90183d4f51e';
    const PREVIEW_PLATE = 'O802AP777';
    const PREVIEW_WELCOME_KEY = 'letters-preview-welcome-key';

    const ALLOWED_STATUSES = ['REG', 'REG22', 'OK', 'CANCEL', 'ONLYRALLY', 'PRIBYL'];

    public static function authorized(Request $request)
    {
        return $request->input('bl') === 'svoi'
            && (string) $request->input('key') === self::ACCESS_KEY;
    }

    /**
     * @return Auto
     */
    public static function loadLegacyOrFail()
    {
        $legacy = Auto::fromLegacyTable()
            ->where('znak_auto', self::PREVIEW_PLATE)
            ->first();

        if (!$legacy) {
            abort(404, 'Номер '.self::PREVIEW_PLATE.' не найден в auto_2022');
        }

        return $legacy;
    }

    /**
     * Базовый несохранённый Auto + welcome-связь для превью.
     *
     * @return Auto
     */
    public static function makePreviewAuto(Auto $legacy = null)
    {
        if ($legacy === null) {
            $legacy = self::loadLegacyOrFail();
        }

        $auto = new Auto();
        $auto->forceFill([
            'id_auto' => (int) ($legacy->id_auto ?: 900001),
            'znak_auto' => $legacy->znak_auto,
            'name_mark_auto' => $legacy->name_mark_auto,
            'name_model_auto' => $legacy->name_model_auto,
            'year_auto' => $legacy->year_auto,
            'name_owner' => $legacy->name_owner,
            'phone_owner' => $legacy->phone_owner,
            'email_owner' => $legacy->email_owner ?: 'preview@test.test',
            'town_auto' => $legacy->town_auto,
            'name_club' => $legacy->name_club,
            'status' => 'REG',
            'rallye' => 'NO',
            'name_pilot' => '',
            'email_crew' => '',
            'ban' => (int) $legacy->ban,
        ]);

        $welcome = new WelcomePageSetting();
        $welcome->forceFill([
            'foreign_type' => WelcomePageSetting::FOREIGN_AUTO,
            'foreign_id' => $auto->id_auto,
            'welcome_key' => self::PREVIEW_WELCOME_KEY,
        ]);
        $auto->setRelation('welcome', $welcome);

        return $auto;
    }

    /**
     * @return Auto
     */
    public static function withOverrides(Auto $base, array $overrides)
    {
        $auto = new Auto();
        $auto->forceFill(array_merge($base->getAttributes(), $overrides));
        $auto->setRelation('welcome', $base->welcome);

        return $auto;
    }

    /**
     * Auto из query: status, pilot=1, optional rallye=YES|NO|MAYBE.
     *
     * @return Auto
     */
    public static function autoFromRequest(Request $request)
    {
        $status = strtoupper(trim((string) $request->query('status', 'REG')));
        if (!in_array($status, self::ALLOWED_STATUSES, true)) {
            abort(404, 'Неизвестный status для превью');
        }

        $withPilot = (string) $request->query('pilot', '0') === '1';
        $rallye = strtoupper(trim((string) $request->query('rallye', $withPilot ? 'YES' : 'NO')));
        if (!in_array($rallye, ['YES', 'NO', 'MAYBE'], true)) {
            $rallye = $withPilot ? 'YES' : 'NO';
        }

        $base = self::makePreviewAuto();
        $overrides = [
            'status' => $status,
            'rallye' => $withPilot ? 'YES' : $rallye,
            'name_pilot' => $withPilot ? (string) $base->name_owner : '',
        ];

        return self::withOverrides($base, $overrides);
    }
}
