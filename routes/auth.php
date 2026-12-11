<?php

use App\Http\Controllers\Auth\VerifyEmailController;
use App\Http\Controllers\Auth\MfaController;
use App\Livewire\Actions\Logout;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use Livewire\Volt\Volt;

Route::middleware('guest')->group(function () {
    if (config('demo.registration_enabled')) {
        Volt::route('register', 'pages.auth.register')->name('register');
    }

    Volt::route('login', 'pages.auth.login')
        ->name('login');

    Volt::route('forgot-password', 'pages.auth.forgot-password')
        ->name('password.request');

    Route::get('reset-password/{token}', function (Request $request, string $token) {
        abort_unless(preg_match('/\A[a-f0-9]{64}\z/i', $token), 404);
        $request->session()->put('cms_password_reset', ['token' => $token, 'email' => $request->string('email')->limit(255)->value()]);

        return redirect()->route('password.reset.form')->withHeaders([
            'Cache-Control' => 'private, no-store', 'Referrer-Policy' => 'no-referrer',
        ]);
    })->name('password.reset');
    Volt::route('reset-password', 'pages.auth.reset-password')->name('password.reset.form');
});

Route::middleware(['auth', 'auth.session'])->group(function () {
    Route::view('account/pending', 'auth.pending')->middleware('verified')->name('account.pending');
    Volt::route('verify-email', 'pages.auth.verify-email')
        ->name('verification.notice');

    Route::get('verify-email/{id}/{hash}', VerifyEmailController::class)
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');

    Volt::route('confirm-password', 'pages.auth.confirm-password')
        ->name('password.confirm');

    Route::prefix('account/mfa')->name('mfa.')->middleware('verified')->group(function () {
        Route::get('challenge', [MfaController::class, 'challenge'])->name('challenge');
        Route::post('challenge', [MfaController::class, 'verify'])->middleware('throttle:cms-mfa')->name('verify');
        Route::get('setup', [MfaController::class, 'setup'])->middleware('password.confirm')->name('setup');
        Route::get('replace', [MfaController::class, 'setup'])->middleware('password.confirm')->name('replace');
        Route::post('setup', [MfaController::class, 'enable'])->middleware(['password.confirm', 'throttle:cms-mfa'])->name('enable');
        Route::delete('setup', [MfaController::class, 'disable'])->middleware('password.confirm')->name('disable');
    });

    Route::post('logout', function (Logout $logout) {
        $logout();

        return redirect('/');
    })->name('logout');
});
