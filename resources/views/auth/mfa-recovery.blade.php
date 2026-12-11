<x-guest-layout>
    <div class="login-form">
        <h1>{{ __('Kode pemulihan') }}</h1>
        <p>{{ __('Simpan kode ini di tempat aman. Setiap kode hanya dapat digunakan sekali dan hanya ditampilkan sekarang.') }}</p>
        <ul>
            @foreach ($codes as $code)
                <li><code>{{ $code }}</code></li>
            @endforeach
        </ul>
        <a class="site-button site-button-accent" href="{{ route(auth()->user()->landingRoute()) }}">{{ __('Lanjut ke CMS') }}</a>
    </div>
</x-guest-layout>
