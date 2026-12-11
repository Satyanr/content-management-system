<?php

use App\Services\CmsMfa;
use PragmaRX\Google2FA\Google2FA;
use Spatie\Permission\Models\Role;

it('requires a privileged administrator to confirm a password and enroll before CMS access', function () {
    config(['cms.mfa_required' => true]);
    $admin = dashboardUser()->assignRole(Role::findOrCreate('admin', 'web'));
    $this->actingAs($admin)->get(route('admin.dashboard'))->assertRedirect(route('mfa.setup'));
    $this->get(route('mfa.setup'))->assertRedirect(route('password.confirm'));
    $this->withSession(['auth.password_confirmed_at' => time()]);
    $this->get(route('mfa.setup'))->assertOk()->assertHeader('Cache-Control', 'no-store, private');
    $secret = session('cms_mfa_pending.secret');
    $code = app(Google2FA::class)->getCurrentOtp($secret, intdiv(now()->timestamp, 30));
    $this->post(route('mfa.enable'), ['otp' => $code])->assertOk()->assertSee('Kode pemulihan');
    expect($admin->refresh()->mfa_secret)->toBe($secret)
        ->and($admin->getRawOriginal('mfa_secret'))->not->toBe($secret);
    expect($admin->toArray())->not->toHaveKeys(['mfa_secret', 'mfa_recovery_hashes']);
    $this->get(route('admin.dashboard'))->assertOk();
    $this->delete(route('mfa.disable'))->assertForbidden();
});

it('accepts a recovery code only once and rejects repeated TOTP steps', function () {
    $user = dashboardUser();
    $this->actingAs($user);
    $service = app(CmsMfa::class);
    $session = session()->driver();
    $secret = $service->begin($user, $session);
    $code = app(Google2FA::class)->getCurrentOtp($secret, intdiv(now()->timestamp, 30));
    $codes = $service->enroll($user, $session, $code);
    $user->refresh();
    expect($codes)->toHaveCount(8)
        ->and($service->challenge($user, $session, $code))->toBeFalse();
    $session->forget(CmsMfa::SESSION_KEY);
    $this->get(route('admin.dashboard'))->assertRedirect(route('mfa.challenge'));
    expect($service->challenge($user, $session, $codes[0]))->toBeTrue()
        ->and($service->challenge($user, $session, $codes[0]))->toBeFalse();
    expect($user->refresh()->mfa_recovery_hashes)->toHaveCount(7);
});
