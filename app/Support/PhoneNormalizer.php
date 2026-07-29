<?php

namespace App\Support;

class PhoneNormalizer
{
    /**
     * Та же логика, что RegController::normalizePhoneInput.
     */
    public static function normalize(?string $raw): string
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
