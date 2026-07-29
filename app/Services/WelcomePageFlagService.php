<?php

namespace App\Services;

use App\Models\Auto;
use App\Models\CostumeApplication;
use App\Models\KaraokeApplication;
use App\Models\WelcomePageSetting;
use App\Support\PhoneNormalizer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class WelcomePageFlagService
{
    /** Ключи булевых полей welcome_page_settings (кроме foreign_*, welcome_key). */
    const FLAG_KEYS = [
        'show_org_phone',
        'show_fest_telegram_invite',
        'show_fest_max_invite',
        'show_venue_block',
        'show_yandex_maps',
        'show_fest_website',
        'show_contacts_telegram',
        'show_contacts_max',
        'show_rally_anketa_url',
        'show_rally_max_chat',
        'show_rally_private_telegram',
    ];

    /**
     * Создаёт строку при первой анкете; ключ выдаётся один, перевыпуск — отдельно при необходимости.
     */
    public function ensureWelcomeRow(Auto $auto): WelcomePageSetting
    {
        return WelcomePageSetting::firstOrCreate(
            [
                'foreign_type' => WelcomePageSetting::FOREIGN_AUTO,
                'foreign_id' => $auto->id_auto,
            ],
            ['welcome_key' => $this->generateUuidV4()]
        );
    }

    /**
     * Персональная страница для заявки конкурса (караоке / костюмы / будущие applications_*).
     */
    public function ensureWelcomeRowForContest(Model $application, string $foreignType): WelcomePageSetting
    {
        if (! WelcomePageSetting::isContestApplicationsForeignType($foreignType)) {
            throw new \InvalidArgumentException('foreign_type для конкурсной заявки должен начинаться с applications_: '.$foreignType);
        }

        return WelcomePageSetting::firstOrCreate(
            [
                'foreign_type' => $foreignType,
                'foreign_id' => (int) $application->getKey(),
            ],
            ['welcome_key' => $this->generateUuidV4()]
        );
    }

    public function regenerateWelcomeKey(Auto $auto): WelcomePageSetting
    {
        $row = $this->ensureWelcomeRow($auto);
        $row->welcome_key = $this->generateUuidV4();
        $row->save();

        return $row;
    }

    /**
     * Сливает флаги по ИЛИ (накапливаем видимость ресурсов).
     *
     * @param array $flags ключ => true (только положительные переключатели)
     */
    public function mergeFlags(Auto $auto, array $flags): WelcomePageSetting
    {
        $row = $this->ensureWelcomeRow($auto);
        foreach (self::FLAG_KEYS as $key) {
            if (! empty($flags[$key])) {
                $row->{$key} = true;
            }
        }
        $row->save();

        return $row;
    }

    /**
     * Выставить флаги точным набором (в отличие от mergeFlags: можно обнулить ранее включённые).
     *
     * @param array<string,bool> $values только ключи из FLAG_KEYS; пропуски считаются false
     */
    protected function replaceWelcomeFlags(Auto $auto, array $values): WelcomePageSetting
    {
        $row = $this->ensureWelcomeRow($auto);
        foreach (self::FLAG_KEYS as $key) {
            $row->{$key} = ! empty($values[$key]);
        }
        $row->save();

        return $row;
    }

    /**
     * Как у только что зарегистрировавшегося без одобрения феста: сайт + телефон, без чатов и площадки.
     */
    protected function replaceWithFestRegisteredBaseline(Auto $auto): WelcomePageSetting
    {
        $values = array_fill_keys(self::FLAG_KEYS, false);
        $values['show_org_phone'] = true;
        $values['show_fest_website'] = true;

        return $this->replaceWelcomeFlags($auto, $values);
    }

    public function syncForFestAnketa(Auto $auto)
    {
        $delta = [
            'show_org_phone' => true,
            'show_fest_website' => true,
        ];
        if ($auto->status === 'OK') {
            $delta = array_merge($delta, $this->deltaFestApprovedPack($auto));
        }
        $this->mergeFlags($auto, $delta);
    }

    public function syncForAdminFestOk(Auto $auto)
    {
        $this->mergeFlags($auto, array_merge([
            'show_org_phone' => true,
            'show_fest_website' => true,
        ], $this->deltaFestApprovedPack($auto)));
    }

    public function syncForAdminFestCancel(Auto $auto)
    {
        $this->replaceWithFestRegisteredBaseline($auto);
    }

    public function syncForAdminFestArrived(Auto $auto)
    {
        $this->mergeFlags($auto, [
            'show_org_phone' => true,
            'show_fest_website' => true,
        ]);
    }

    public function syncForRallyAnketaAfterFestOk(Auto $auto)
    {
        $this->mergeFlags($auto, array_merge([
            'show_org_phone' => true,
            'show_fest_website' => true,
            'show_contacts_telegram' => true,
            'show_contacts_max' => true,
        ], $this->deltaRallyChats($auto)));
    }

    public function syncForAdminRallyOk(Auto $auto)
    {
        $this->mergeFlags($auto, array_merge([
            'show_org_phone' => true,
            'show_fest_website' => true,
            'show_contacts_telegram' => true,
            'show_contacts_max' => true,
        ], $this->deltaRallyChats($auto)));
    }

    public function syncForRallyPayment(Auto $auto)
    {
        $this->mergeFlags($auto, array_merge([
            'show_org_phone' => true,
            'show_fest_website' => true,
        ], $this->deltaRallyChats($auto)));
    }

    public function syncForCronCancel(Auto $auto)
    {
        $this->syncForAdminFestCancel($auto);
    }

    public function syncForCronOnlyRally(Auto $auto)
    {
        $this->syncForAdminRallyOk($auto);
    }

    /**
     * Email для склейки заявок: нижний регистр, trim (как у auto.email_owner).
     */
    public function normalizeContactEmail($email): string
    {
        return strtolower(trim((string) $email));
    }

    /**
     * Авто на персональной странице: тот же телефон и email.
     * Без пары телефон+email — только якорное авто (если передано).
     */
    public function autosForPersonalPage(?Auto $anchorAuto, string $normPhone, string $normEmail): Collection
    {
        if ($normPhone === '' || $normEmail === '') {
            return $anchorAuto ? collect([$anchorAuto]) : collect();
        }

        $rows = Auto::where('phone_owner', $normPhone)
            ->whereRaw('LOWER(TRIM(email_owner)) = ?', [$normEmail])
            ->get();

        if ($rows->count() > 0) {
            return $rows->unique('id_auto')->values();
        }

        return $anchorAuto ? collect([$anchorAuto]) : collect();
    }

    /**
     * @see autosForPersonalPage с якорем-авто (обратная совместимость вызовов).
     */
    public function autosForSamePerson(Auto $auto): Collection
    {
        $norm = PhoneNormalizer::normalize($auto->phone_owner);
        $email = $this->normalizeContactEmail($auto->email_owner);

        return $this->autosForPersonalPage($auto, $norm, $email);
    }

    /**
     * Заявки караоке по тому же телефону и email, что при сохранении анкеты.
     */
    public function karaokeApplicationsForNormalizedContact(string $normPhone, string $normEmail): Collection
    {
        if ($normPhone === '' || $normEmail === '') {
            return collect();
        }

        return KaraokeApplication::where('phone', $normPhone)
            ->whereRaw('LOWER(TRIM(email)) = ?', [$normEmail])
            ->orderBy('id')
            ->get();
    }

    /**
     * Заявки конкурса костюмов — та же логика склейки.
     */
    public function costumeApplicationsForNormalizedContact(string $normPhone, string $normEmail): Collection
    {
        if ($normPhone === '' || $normEmail === '') {
            return collect();
        }

        return CostumeApplication::where('phone', $normPhone)
            ->whereRaw('LOWER(TRIM(email)) = ?', [$normEmail])
            ->orderBy('id')
            ->get();
    }

    /**
     * Объединение флагов по ИЛИ по всем welcome_page_settings для списка авто (только type=auto).
     *
     * @return array<string,bool>
     */
    public function mergedFlagsForAutos(Collection $autos): array
    {
        $ids = $autos->pluck('id_auto')->all();
        $rows = WelcomePageSetting::where('foreign_type', WelcomePageSetting::FOREIGN_AUTO)
            ->whereIn('foreign_id', $ids)
            ->get();
        $out = array_fill_keys(self::FLAG_KEYS, false);
        foreach ($rows as $row) {
            foreach (self::FLAG_KEYS as $k) {
                if ($row->{$k}) {
                    $out[$k] = true;
                }
            }
        }

        return $out;
    }

    /**
     * Флаги welcome «как после syncFor*», без записи в БД (для превью).
     * PRIBYL в превью = пакет одобрения (как после OK, затем прибытие).
     *
     * @return array<string,bool>
     */
    public function computeFlagsForAuto(Auto $auto): array
    {
        $out = array_fill_keys(self::FLAG_KEYS, false);
        $apply = function (array $delta) use (&$out) {
            foreach ($delta as $key => $on) {
                if (!empty($on) && array_key_exists($key, $out)) {
                    $out[$key] = true;
                }
            }
        };

        $status = (string) $auto->status;

        if ($status === 'CANCEL') {
            $apply([
                'show_org_phone' => true,
                'show_fest_website' => true,
            ]);

            return $out;
        }

        if ($status === 'ONLYRALLY') {
            $apply([
                'show_org_phone' => true,
                'show_fest_website' => true,
                'show_contacts_telegram' => true,
                'show_contacts_max' => true,
            ]);
            $apply($this->deltaRallyChats($auto));

            return $out;
        }

        $apply([
            'show_org_phone' => true,
            'show_fest_website' => true,
        ]);

        if ($status === 'OK' || $status === 'PRIBYL') {
            $apply($this->deltaFestApprovedPack($auto));
        }

        return $out;
    }

    protected function deltaFestApprovedPack(Auto $auto): array
    {
        $d = [
            'show_fest_telegram_invite' => true,
            'show_fest_max_invite' => true,
            'show_venue_block' => true,
            'show_yandex_maps' => true,
            'show_contacts_telegram' => true,
            'show_contacts_max' => true,
        ];
        $pilot = trim((string) $auto->name_pilot) !== '';
        $intention = in_array($auto->rallye, ['YES', 'MAYBE'], true);
        if ($pilot) {
            $d = array_merge($d, $this->deltaRallyChats($auto));
        } elseif ($intention) {
            $d['show_rally_anketa_url'] = true;
        }

        return $d;
    }

    protected function deltaRallyChats(Auto $auto): array
    {
        $d = [
            'show_rally_max_chat' => true,
        ];
        if (trim((string) env('PRIVATE_TELEGRAM_CHAT', '')) !== '') {
            $d['show_rally_private_telegram'] = true;
        }

        return $d;
    }

    protected function generateUuidV4(): string
    {
        $data = random_bytes(16);
        $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
        $data[8] = chr(ord($data[8]) & 0x3f | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }
}
