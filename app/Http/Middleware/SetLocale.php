<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /** @var list<string> */
    public const SUPPORTED = ['en', 'uk'];

    public const DEFAULT = 'en';

    public const COOKIE_NAME = 'locale';

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $this->resolveLocale($request) ?? self::DEFAULT;

        app()->setLocale($locale);

        return $next($request);
    }

    /**
     * Priority: authenticated user's locale → cookie → Accept-Language → null.
     */
    private function resolveLocale(Request $request): ?string
    {
        $user = $request->user();
        if ($user && in_array($user->locale, self::SUPPORTED, true)) {
            return $user->locale;
        }

        $cookie = $request->cookie(self::COOKIE_NAME);
        if (is_string($cookie) && in_array($cookie, self::SUPPORTED, true)) {
            return $cookie;
        }

        return $this->parseAcceptLanguage($request->header('Accept-Language', ''));
    }

    /**
     * Parse the Accept-Language header and return the first supported locale,
     * or null if none of the user's preferences match.
     */
    private function parseAcceptLanguage(string $header): ?string
    {
        if ($header === '') {
            return null;
        }

        foreach (explode(',', $header) as $part) {
            $code = trim(explode(';', $part)[0]);
            $primary = strtolower(substr($code, 0, 2));

            if (in_array($primary, self::SUPPORTED, true)) {
                return $primary;
            }
        }

        return null;
    }
}
