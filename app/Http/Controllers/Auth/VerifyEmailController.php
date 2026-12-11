<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use App\Models\User;

class VerifyEmailController extends Controller
{
    /**
     * Mark the authenticated user's email address as verified.
     */
    public function __invoke(EmailVerificationRequest $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->intended(route($request->user()->landingRoute(), absolute: false).'?verified=1');
        }

        $user = $request->user();
        $marked = User::query()->whereKey($user->id)->where('email', $user->email)
            ->whereNull('email_verified_at')->update(['email_verified_at' => now()]);
        abort_unless($marked || $user->refresh()->hasVerifiedEmail(), 403);
        if ($marked) {
            event(new Verified($user->refresh()));
        }

        return redirect()->intended(route($request->user()->landingRoute(), absolute: false).'?verified=1');
    }
}
