<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Обход окна регистрации (?bl=svoi): держим в сессии до успешного завершения формы.
 */
class RegistrationBypass
{
    const SESSION_KEY = 'registration_bl_svoi';
    const VALUE = 'svoi';

    public static function capture(Request $request)
    {
        if ($request->input('bl') === self::VALUE) {
            session([self::SESSION_KEY => true]);
        }
    }

    public static function active(Request $request = null)
    {
        if ($request && $request->input('bl') === self::VALUE) {
            return true;
        }

        return (bool) session(self::SESSION_KEY);
    }

    public static function clear()
    {
        session()->forget(self::SESSION_KEY);
    }

    /**
     * @return array
     */
    public static function routeParams(Request $request = null)
    {
        if (self::active($request)) {
            return ['bl' => self::VALUE];
        }

        return [];
    }
}
