<?php

use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Notification;
use Illuminate\Auth\Notifications\VerifyEmail;
use Livewire\Volt\Volt;

test('email verification screen can be rendered', function () {
    $user = dashboardUser(['email_verified_at' => null]);

    $response = $this->actingAs($user)->get('/verify-email');

    $response->assertStatus(200);
});

test('email can be verified', function () {
    $user = dashboardUser(['email_verified_at' => null]);

    Event::fake();

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1($user->email)]
    );

    $response = $this->actingAs($user)->get($verificationUrl);

    Event::assertDispatched(Verified::class);
    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
    $response->assertRedirect(route('admin.dashboard', absolute: false).'?verified=1');
});

test('email is not verified with invalid hash', function () {
    $user = User::factory()->unverified()->create();

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1('wrong-email')]
    );

    $this->actingAs($user)->get($verificationUrl);

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

it('requires verification for CMS access and rejects expired links', function () {
    $user = dashboardUser(['email_verified_at' => null]);
    $this->actingAs($user)->get(route('admin.dashboard'))->assertRedirect(route('verification.notice'));
    $expired = URL::temporarySignedRoute('verification.verify', now()->subMinute(), [
        'id' => $user->id, 'hash' => sha1($user->email),
    ]);
    $this->get($expired)->assertForbidden();
    expect($user->refresh()->hasVerifiedEmail())->toBeFalse();
});

it('limits verification resends by account', function () {
    Notification::fake();
    $user = dashboardUser(['email_verified_at' => null]);
    $this->actingAs($user);
    $component = Volt::test('pages.auth.verify-email');
    for ($attempt = 0; $attempt < 3; $attempt++) {
        $component->call('sendVerification')->assertOk();
    }
    $component->call('sendVerification')->assertStatus(429);
    Notification::assertSentToTimes($user, VerifyEmail::class, 3);
});
