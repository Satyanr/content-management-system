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

        if (! str_starts_with($response->headers->get('Content-Type', ''), 'text/html')) {
            return $response;
        }

        $landingPage = $request->routeIs('home') && $response->isSuccessful();

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('X-Frame-Options', $landingPage ? 'DENY' : 'SAMEORIGIN');
        $response->headers->set('Content-Security-Policy', $landingPage
            ? "default-src 'none'; img-src 'self'; style-src 'self'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'"
            : "base-uri 'self'; object-src 'none'; form-action 'self'; frame-ancestors 'self'");

        if ($landingPage || $request->routeIs('login', 'register', 'password.*', 'verification.*', 'account.pending')) {
            $response->headers->set('Cache-Control', 'private, no-store');
            $response->headers->set('Referrer-Policy', 'same-origin');
        }

        return $response;
    }
}
