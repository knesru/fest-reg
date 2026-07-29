<?php

namespace App\Contest;

/**
 * Участник конкурсной заявки: соло или коллектив.
 */
class ParticipantType
{
    const SOLO = 'SOLO';
    const BAND = 'BAND';

    /**
     * @return string[]
     */
    public static function values()
    {
        return [self::SOLO, self::BAND];
    }
}
