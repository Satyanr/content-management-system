<x-guest-layout>
    <div class="login-form">
        <h1>{{ __('Autentikasi dua faktor') }}</h1>
        @if ($secret)
            <p>{{ __('Tambahkan kunci ini ke aplikasi autentikator sebagai akun berbasis waktu, lalu masukkan kode enam digit.') }}</p>
            <p><code>{{ $secret }}</code></p>
            <form method="POST" action="{{ route('mfa.enable') }}">
                @csrf
                <label for="otp">{{ __('Kode autentikator') }}</label>
                <input class="login-input" id="otp" name="otp" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required>
                <x-input-error :messages="$errors->get('otp')" />
                <button class="site-button site-button-accent">{{ __('Aktifkan') }}</button>
            </form>
        @else
            <p>{{ __('Autentikasi dua faktor aktif.') }}</p>
            <a class="site-text-link" href="{{ route('mfa.replace') }}">{{ __('Ganti autentikator dan kode pemulihan') }}</a>
            @unless ($required)
                <form method="POST" action="{{ route('mfa.disable') }}">
                    @csrf
                    @method('DELETE')
                    <button class="site-button site-button-outline">{{ __('Nonaktifkan') }}</button>
                </form>
            @endunless
            <a class="site-text-link" href="{{ route(auth()->user()->landingRoute()) }}">{{ __('Lanjut ke CMS') }}</a>
        @endif
    </div>
</x-guest-layout>
