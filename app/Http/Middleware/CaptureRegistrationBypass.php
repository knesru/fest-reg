<?php

namespace App\Http\Middleware;

use App\Support\RegistrationBypass;
use Closure;

class CaptureRegistrationBypass
{
    public function handle($request, Closure $next)
    {
        RegistrationBypass::capture($request);

        return $next($request);
    }
}
