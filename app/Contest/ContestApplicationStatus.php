<?php

namespace App\Contest;

/**
 * Статус заявки на конкурс — те же коды, что у поля status у модели Auto (без REG22).
 */
class ContestApplicationStatus
{
    const REG = 'REG';

    const OK = 'OK';

    const CANCEL = 'CANCEL';

    const PRIBYL = 'PRIBYL';

    const OPOZDUN = 'OPOZDUN';

    /**
     * @return string[]
     */
    public static function values(): array
    {
        return [self::REG, self::OK, self::CANCEL, self::PRIBYL, self::OPOZDUN];
    }

    /**
     * Подпись и CSS-класс для персональной страницы welcome.
     *
     * @return array{label: string, class: string}
     */
    public static function welcomePresentation(string $status): array
    {
        $map = [
            self::REG => ['label' => 'Заявка на рассмотрении', 'class' => 'welcome-auto-status--pending'],
            self::OK => ['label' => 'Заявка одобрена', 'class' => 'welcome-auto-status--ok'],
            self::CANCEL => ['label' => 'Заявка отклонена', 'class' => 'welcome-auto-status--rejected'],
            self::PRIBYL => ['label' => 'Участник прибыл', 'class' => 'welcome-auto-status--arrived'],
            self::OPOZDUN => ['label' => 'Не явился', 'class' => 'welcome-auto-status--opozdun'],
        ];

        if (isset($map[$status])) {
            return $map[$status];
        }

        return ['label' => $status, 'class' => 'text-muted'];
    }
}
