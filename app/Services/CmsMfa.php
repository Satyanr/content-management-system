<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

class CmsMfa
{
    public const SESSION_KEY = 'cms_mfa_verified';

    public function __construct(private Google2FA $totp) {}

    public function required(User $user): bool
    {
        return config('cms.mfa_required') && ($user->hasAnyRole(['super-admin', 'admin'])
            || $user->getAllPermissions()->contains(fn ($permission) => preg_match('/^users\.(create|edit|delete)$/', $permission->name)));
    }

    public function verified(User $user, Session $session): bool
    {
        return $user->mfa_secret !== null
            && hash_equals($this->fingerprint($user), (string) $session->get(self::SESSION_KEY, ''));
    }

    public function begin(User $user, Session $session): string
    {
        abort_unless($user->mfa_secret === null || $this->verified($user, $session), 403);
        $pending = $session->get('cms_mfa_pending', []);
        $fingerprint = $this->fingerprint($user);
        if (($pending['fingerprint'] ?? null) !== $fingerprint || ($pending['expires'] ?? 0) <= now()->timestamp) {
            $pending = ['secret' => $this->totp->generateSecretKey(), 'fingerprint' => $fingerprint, 'expires' => now()->addMinutes(10)->timestamp];
            $session->put('cms_mfa_pending', $pending);
        }

        return $pending['secret'];
    }

    public function enroll(User $actor, Session $session, string $code): ?array
    {
        $pending = $session->get('cms_mfa_pending', []);
        if (($pending['fingerprint'] ?? null) !== $this->fingerprint($actor) || ($pending['expires'] ?? 0) <= now()->timestamp) {
            return null;
        }
        abort_unless($actor->mfa_secret === null || $this->verified($actor, $session), 403);
        $step = $this->step($pending['secret'], $code, 0);
        if ($step === false) {
            return null;
        }

        [$codes, $fingerprint] = DB::transaction(function () use ($actor, $pending, $step) {
            $user = User::query()->lockForUpdate()->findOrFail($actor->id);
            abort_unless(hash_equals($this->fingerprint($user), $pending['fingerprint']), 409);
            $codes = array_map(fn () => bin2hex(random_bytes(16)), range(1, 8));
            $user->forceFill([
                'mfa_secret' => $pending['secret'],
                'mfa_recovery_hashes' => array_map($this->digest(...), $codes),
                'mfa_last_step' => $step,
                'remember_token' => Str::random(60),
            ])->save();

            return [$codes, $this->fingerprint($user)];
        });
        $session->forget('cms_mfa_pending');
        $this->markVerified($fingerprint, $session);

        return $codes;
    }

    public function challenge(User $actor, Session $session, string $code): bool
    {
        $fingerprint = DB::transaction(function () use ($actor, $code): ?string {
            $user = User::query()->lockForUpdate()->findOrFail($actor->id);
            if ($user->mfa_secret === null || ! hash_equals($user->password, $actor->password)) {
                return null;
            }
            $step = $this->step($user->mfa_secret, $code, $user->mfa_last_step ?? 0);
            if ($step !== false) {
                $user->forceFill(['mfa_last_step' => $step])->save();

                return $this->fingerprint($user);
            }
            if (! preg_match('/\A[a-f0-9]{32}\z/i', $code)) {
                return null;
            }
            $digest = $this->digest(strtolower($code));
            $hashes = $user->mfa_recovery_hashes ?? [];
            foreach ($hashes as $index => $hash) {
                if (hash_equals($hash, $digest)) {
                    unset($hashes[$index]);
                    $user->forceFill(['mfa_recovery_hashes' => array_values($hashes)])->save();

                    return $this->fingerprint($user);
                }
            }

            return null;
        });
        if ($fingerprint !== null) {
            $this->markVerified($fingerprint, $session);
        }

        return $fingerprint !== null;
    }

    public function remove(User $actor, Session $session): void
    {
        DB::transaction(function () use ($actor, $session): void {
            $user = User::query()->lockForUpdate()->findOrFail($actor->id);
            abort_unless(! $this->required($user) && $this->verified($user, $session), 403);
            $user->forceFill([
                'mfa_secret' => null, 'mfa_last_step' => null, 'mfa_recovery_hashes' => null,
                'remember_token' => Str::random(60),
            ])->save();
        });
        $session->forget([self::SESSION_KEY, 'cms_mfa_pending', 'auth.password_confirmed_at']);
        $session->regenerate(true);
    }

    private function step(string $secret, string $code, int $last): int|false
    {
        if (! preg_match('/\A[0-9]{6}\z/', $code)) {
            return false;
        }

        $step = intdiv(now()->timestamp, 30);

        return $this->totp->verifyKeyNewer($secret, $code, $last, 1, $step);
    }

    private function digest(string $code): string
    {
        return hash_hmac('sha256', $code, (string) config('app.key'));
    }

    private function fingerprint(User $user): string
    {
        return $this->digest($user->id."\0".$user->password."\0".$user->mfa_secret);
    }

    private function markVerified(string $fingerprint, Session $session): void
    {
        $session->regenerate(true);
        $session->put(self::SESSION_KEY, $fingerprint);
    }
}
