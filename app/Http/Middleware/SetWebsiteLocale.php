<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetWebsiteLocale
{
    public const LANGUAGES = ['id' => 'Bahasa Indonesia', 'en' => 'English'];

    public const COOKIE = 'cms_locale';

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->cookie(self::COOKIE);
        App::setLocale(array_key_exists($locale ?? '', self::LANGUAGES) ? $locale : 'id');

        return $next($request);
    }
}
