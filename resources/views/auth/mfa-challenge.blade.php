<x-guest-layout>
    <div class="login-form">
        <h1>{{ __('Verifikasi dua faktor') }}</h1>
        <p>{{ __('Masukkan kode autentikator atau salah satu kode pemulihan Anda.') }}</p>
        <form method="POST" action="{{ route('mfa.verify') }}">
            @csrf
            <label for="otp">{{ __('Kode verifikasi') }}</label>
            <input class="login-input" id="otp" name="otp" autocomplete="one-time-code" maxlength="32" required>
            <x-input-error :messages="$errors->get('otp')" />
            <button class="site-button site-button-accent">{{ __('Verifikasi') }}</button>
        </form>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="site-button site-button-outline">{{ __('Log Out') }}</button>
        </form>
    </div>
</x-guest-layout>
