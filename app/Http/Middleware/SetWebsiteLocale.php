<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Cookie\CookieValuePrefix;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetWebsiteLocale
{
    public const LANGUAGES = ['id' => 'Bahasa Indonesia', 'en' => 'English'];

    public const COOKIE = 'cms_locale';

    public function handle(Request $request, Closure $next): Response
    {
        self::apply($request);

        return $next($request);
    }

    public static function apply(Request $request, bool $encrypted = false): void
    {
        $locale = $request->cookie(self::COOKIE);

        // Errors outside the web middleware can carry the original encrypted cookie.
        if ($encrypted && is_string($locale) && config('app.key')) {
            try {
                $encrypter = app('encrypter');
                $locale = CookieValuePrefix::validate(self::COOKIE, $encrypter->decryptString($locale), $encrypter->getAllKeys());
            } catch (DecryptException) {
                $locale = null;
            }
        }

        App::setLocale(is_string($locale) && isset(self::LANGUAGES[$locale]) ? $locale : 'id');
    }
}
