<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetApiLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $supported = config('tenancy.locales', ['en', 'ar']);
        $default = config('tenancy.default_locale', 'en');

        $requested = $request->query('lang')
            ?? $request->header('Accept-Language');

        $locale = $default;

        if (is_string($requested) && $requested !== '') {
            $normalized = strtolower(substr(trim($requested), 0, 2));
            if (in_array($normalized, $supported, true)) {
                $locale = $normalized;
            }
        }

        app()->setLocale($locale);

        return $next($request);
    }
}
