<?php

namespace App\Providers;

use App\Listeners\LogSuccessfulLogin;
use App\Listeners\LogSuccessfulLogout;
use App\Models\User;
use App\Http\Middleware\CheckCmsMaintenance;
use App\Http\Middleware\CheckCompanyActive;
use App\Http\Middleware\RequireCmsMfa;
use App\Policies\PermissionPolicy;
use App\Policies\RolePolicy;
use App\Services\DeviceLifecycle;
use App\Services\WorkspaceService;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Middleware\AuthenticateSession;
use Illuminate\Auth\Middleware\EnsureEmailIsVerified;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Auth\Middleware\RedirectIfAuthenticated;
use Illuminate\Foundation\Vite;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Livewire\Livewire;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Role::class, RolePolicy::class);
        Gate::policy(Permission::class, PermissionPolicy::class);
        // Named grants apply to argumentless checks. Object checks must reach their policy.
        Gate::before(static function (User $actor, string $ability, array $arguments): ?bool {
            if ($arguments === [] || $arguments === ['web']) {
                return $actor->checkPermissionTo($ability, $arguments[0] ?? null) ? true : null;
            }

            return null;
        });
        Password::defaults(fn () => Password::min($this->app->environment('production') ? 12 : 8)->max(72)
            ->rules(static function (string $attribute, mixed $value, \Closure $fail): void {
                if (is_string($value) && strlen($value) > 72) {
                    $fail(__('The password must not exceed 72 bytes.'));
                }
            }));
        Livewire::addPersistentMiddleware([
            AuthenticateSession::class, EnsureEmailIsVerified::class, RequirePassword::class, RedirectIfAuthenticated::class,
            CheckCmsMaintenance::class, CheckCompanyActive::class, RequireCmsMfa::class,
            PermissionMiddleware::class, RoleMiddleware::class, RoleOrPermissionMiddleware::class,
        ]);
        \Livewire\on('dehydrate', function ($component, $context): void {
            if (str_starts_with((string) ($context->memo['path'] ?? request()->path()), 'admin/')) {
                $context->addMemo('cmsWorkspace', app(WorkspaceService::class)->snapshotContext());
            }
        });
        \Livewire\on('snapshot-verified', function (array $snapshot): void {
            if (str_starts_with((string) ($snapshot['memo']['path'] ?? ''), 'admin/')) {
                $workspace = $snapshot['memo']['cmsWorkspace'] ?? '';
                abort_unless(is_string($workspace) && hash_equals(app(WorkspaceService::class)->snapshotContext(), $workspace), 409, 'Reload the page after changing workspace.');
            }
        });
        RateLimiter::for('cms-mfa', fn (Request $request) => [
            Limit::perMinute(5)->by('mfa-user:'.$request->user()?->id),
            Limit::perMinute(25)->by('mfa-ip:'.$request->ip()),
        ]);
        RateLimiter::for('cms-media-upload', fn (Request $request) => Limit::perMinute(30)->by('media-upload:'.$request->user()?->id));
        RateLimiter::for('cms-media-stream', fn (Request $request) => Limit::perMinute(600)->by('media-stream:'.$request->user()?->id));

        if (config('demo.use_built_assets')) {
            $this->app->make(Vite::class)->useHotFile(storage_path('framework/vite-tailnet.hot'));
        }

        $proxies = array_values(array_filter(array_map('trim', explode(',', (string) config('demo.trusted_proxies')))));
        foreach ($proxies as $proxy) {
            [$address, $prefix] = array_pad(explode('/', $proxy, 2), 2, null);
            $max = str_contains($address, ':') ? 128 : 32;
            if (! filter_var($address, FILTER_VALIDATE_IP)
                || ($prefix !== null && (! ctype_digit($prefix) || (int) $prefix < 1 || (int) $prefix > $max))) {
                throw new \RuntimeException('Trusted proxies must be specific IP addresses or bounded CIDR ranges.');
            }
        }
        TrustProxies::at($proxies);
        TrustProxies::withHeaders(Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO | Request::HEADER_X_FORWARDED_PORT);

        RateLimiter::for('device-activate', function (Request $request) {
            return [Limit::perMinute(5)->by('activate-ip:'.$request->ip()),
                Limit::perMinute(5)->by('activate-code:'.hash('sha256', DeviceLifecycle::normalizeCode($request->input('activation_code'))))];
        });
        RateLimiter::for('device-ingress', fn (Request $request) => Limit::perMinute(120)->by('device-ip:'.$request->ip()));
        RateLimiter::for('device-player-ingress', fn (Request $request) => Limit::perMinute(1200)->by('device-player-ip:'.$request->ip()));
        Event::listen(Login::class, LogSuccessfulLogin::class);
        Event::listen(Logout::class, LogSuccessfulLogout::class);
    }
}
