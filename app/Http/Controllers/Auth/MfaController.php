<?php

namespace App\Http\Controllers\Auth;

use App\Services\CmsMfa;
use Illuminate\Http\Request;

class MfaController
{
    public function __construct(private CmsMfa $mfa) {}

    public function setup(Request $request)
    {
        $user = $request->user();
        if ($user->mfa_secret !== null && ! $this->mfa->verified($user, $request->session())) {
            return redirect()->route('mfa.challenge');
        }

        return response()->view('auth.mfa-setup', [
            'secret' => $user->mfa_secret === null || $request->routeIs('mfa.replace')
                ? $this->mfa->begin($user, $request->session()) : null,
            'required' => $this->mfa->required($user),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function enable(Request $request)
    {
        $code = $request->validate(['otp' => ['required', 'string', 'regex:/\A[0-9]{6}\z/']])['otp'];
        $codes = $this->mfa->enroll($request->user(), $request->session(), $code);
        if ($codes === null) {
            return back()->withErrors(['otp' => __('Kode tidak valid atau penyiapan telah kedaluwarsa.')]);
        }

        return response()->view('auth.mfa-recovery', ['codes' => $codes])
            ->header('Cache-Control', 'private, no-store');
    }

    public function challenge(Request $request)
    {
        $user = $request->user();
        if ($user->mfa_secret === null || $this->mfa->verified($user, $request->session())) {
            return redirect()->intended(route($user->landingRoute(), absolute: false));
        }

        return response()->view('auth.mfa-challenge')->header('Cache-Control', 'private, no-store');
    }

    public function verify(Request $request)
    {
        $code = $request->validate(['otp' => ['required', 'string', 'max:32']])['otp'];
        if (! $this->mfa->challenge($request->user(), $request->session(), $code)) {
            return back()->withErrors(['otp' => __('Kode tidak valid atau sudah digunakan.')]);
        }

        return redirect()->intended(route($request->user()->landingRoute(), absolute: false));
    }

    public function disable(Request $request)
    {
        $this->mfa->remove($request->user(), $request->session());

        return redirect()->route('admin.profile');
    }
}
