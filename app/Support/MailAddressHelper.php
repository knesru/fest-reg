<?php

namespace App\Support;

class MailAddressHelper
{
    /**
     * Один валидный адрес или null (пусто, несколько адресов, мусор).
     *
     * @return string|null нормализованный email в нижнем регистре
     */
    public static function singleEmailOrNull($raw)
    {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return null;
        }

        if (filter_var($raw, FILTER_VALIDATE_EMAIL)) {
            return strtolower($raw);
        }

        $parts = preg_split('/[,;\/|]+/', $raw, -1, PREG_SPLIT_NO_EMPTY);
        if (count($parts) <= 1) {
            $parts = preg_split('/\s+/', $raw, -1, PREG_SPLIT_NO_EMPTY);
        }

        $valid = [];
        foreach ($parts as $part) {
            $part = trim($part, " \t\n\r\0\x0B<>\"'");
            if ($part === '') {
                continue;
            }
            if (filter_var($part, FILTER_VALIDATE_EMAIL)) {
                $valid[] = strtolower($part);
            }
        }

        $valid = array_values(array_unique($valid));

        if (count($valid) === 1) {
            return $valid[0];
        }

        return null;
    }
}
