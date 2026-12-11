<?php

use App\Http\Middleware\AuthenticateDevice;
use App\Http\Middleware\BrowserSecurityHeaders;
use App\Http\Middleware\CheckCmsMaintenance;
use App\Http\Middleware\CheckCompanyActive;
use App\Http\Middleware\DeviceApiContext;
use App\Http\Middleware\DeviceEndpointLimit;
use App\Http\Middleware\DeviceRequestGuard;
use App\Http\Middleware\ProtectLegacyMediaStorage;
use App\Http\Middleware\RequireCmsMfa;
use App\Http\Middleware\SetWebsiteLocale;
use App\Http\Middleware\UpdateLoginLastActivity;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__.'/../routes/web.php', api: __DIR__.'/../routes/api.php', commands: __DIR__.'/../routes/console.php', health: '/up')
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [SetWebsiteLocale::class]);
        $middleware->trustHosts(at: fn () => app()->environment('production') || config('demo.trust_host')
            ? ['^'.preg_quote((string) parse_url(config('app.url'), PHP_URL_HOST), '/').'$']
            : ['.*'], subdomains: false);
        $middleware->prepend([BrowserSecurityHeaders::class, ProtectLegacyMediaStorage::class]);
        $middleware->prependToPriorityList(ThrottleRequests::class, DeviceRequestGuard::class);
        $middleware->prependToPriorityList(DeviceRequestGuard::class, DeviceApiContext::class);
        $middleware->alias([
            'device.payload' => DeviceRequestGuard::class,
            'device.auth' => AuthenticateDevice::class,
            'device.context' => DeviceApiContext::class,
            'device.limit' => DeviceEndpointLimit::class,
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
            'cms.maintenance' => CheckCmsMaintenance::class,
            'cms.mfa' => RequireCmsMfa::class,
            'login.activity' => UpdateLoginLastActivity::class,
            'company.active' => CheckCompanyActive::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (Throwable $exception, Request $request) {
            if ($request->is('api/device', 'api/device/*')) {
                return DeviceApiContext::exceptionResponse($exception, $request);
            }

            if (! $request->is('api', 'api/*')) {
                SetWebsiteLocale::apply($request, encrypted: ! $request->hasSession());
            }

            return null;
        });
        $exceptions->dontFlash(['activation_code', 'credential', 'token', 'token_hash', 'code_hash', 'otp', 'recovery_code', 'current_password', 'password', 'password_confirmation']);
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->is('api', 'api/*')
            || $request->routeIs('admin.media-assets.upload'));
    })
    ->create();
