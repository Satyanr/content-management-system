<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class BrowserSecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $sensitive = $request->is('admin', 'admin/*', 'account/*', 'livewire/*', 'livewire-*/*')
            || $request->routeIs('login', 'register', 'password.*', 'verification.*', 'mfa.*');
        if ($sensitive) {
            $response->headers->set('Cache-Control', 'private, no-store');
            if (! $response->headers->has('Referrer-Policy')) {
                $response->headers->set('Referrer-Policy', 'same-origin');
            }
        }
        if (config('cms.hsts') && $request->isSecure()
            && parse_url(config('app.url'), PHP_URL_SCHEME) === 'https'
            && strcasecmp($request->getHost(), (string) parse_url(config('app.url'), PHP_URL_HOST)) === 0) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        if (! str_starts_with($response->headers->get('Content-Type', ''), 'text/html')) {
            return $response;
        }

        $landingPage = $request->routeIs('home') && $response->isSuccessful();

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        if (! $response->headers->has('Referrer-Policy')) {
            $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        }
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=(), fullscreen=(self)');
        $response->headers->set('X-Frame-Options', $landingPage ? 'DENY' : 'SAMEORIGIN');
        $response->headers->set('Content-Security-Policy', $landingPage
            ? "default-src 'none'; img-src 'self'; style-src 'self'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'"
            : "base-uri 'self'; object-src 'none'; form-action 'self'; frame-ancestors 'self'");

        if ($landingPage) {
            $response->headers->set('Cache-Control', 'private, no-store');
            $response->headers->set('Referrer-Policy', 'same-origin');
        }
        if ($request->is('admin/*') && config('cms.dashboard_csp_report_only')) {
            $response->headers->set('Content-Security-Policy-Report-Only', "default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; media-src 'self' blob:; font-src 'self' data:; connect-src 'self'; frame-src 'self' blob:; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'");
        }

        return $response;
    }
}
