<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ __('Kelola konten digital signage, jadwal tayang, dan perangkat Windows dari satu dashboard.') }}">
    <title>CMS Digital Signage | Digital Signage Management Platform</title>
    <link rel="stylesheet" href="{{ asset('css/site.css') }}">
</head>
<body class="site landing">
    @php
        $accountRoute = auth()->user()?->landingRoute() ?? 'login';
        $accountLabel = match ($accountRoute) {
            'account.pending' => __('Status Akun'),
            'admin.dashboard' => __('Buka Dashboard'),
            default => __('Masuk ke CMS'),
        };
    @endphp
    <a class="site-skip" href="#main-content">{{ __('Lewati ke konten') }}</a>
    <header class="site-header" id="top">
        <div class="site-wrap site-nav">
            <x-site-brand />
            <nav class="site-nav-links" aria-label="{{ __('Navigasi utama') }}">
                <a href="#features">{{ __('Fitur') }}</a>
                <a href="#pricing">{{ __('Harga') }}</a>
                <a href="#download">Windows Player</a>
            </nav>
            <div class="site-nav-actions">
                <x-website-language />
                <a class="site-button site-button-accent" href="{{ route($accountRoute) }}">{{ $accountLabel }} <x-studio-icon name="arrow" /></a>
            </div>
        </div>
    </header>

    <main id="main-content">
        <section class="site-wrap landing-hero" aria-labelledby="hero-title">
            <div class="hero-copy">
                <h1 id="hero-title">{{ __('Semua layar,') }} <em>{{ __('satu kendali.') }}</em></h1>
                <p>{{ __('Susun playlist, jadwalkan tayangan, dan pantau perangkat digital signage dari satu dashboard.') }}</p>
                <div class="site-actions">
                    <a class="site-button site-button-accent" href="{{ route($accountRoute) }}">{{ $accountLabel }} <x-studio-icon name="arrow" /></a>
                    <a class="site-button site-button-outline" href="#features">{{ __('Lihat fitur') }}</a>
                </div>
            </div>
            <figure class="hero-visual">
                <img src="{{ asset('images/signage-lobby.webp') }}" alt="{{ __('Layar digital signage menampilkan visual berwarna toska dan hijau di lobi.') }}" width="1280" height="853" fetchpriority="high">
                <figcaption><x-studio-icon name="monitor" /> {{ __('Digital signage di lobi') }}</figcaption>
            </figure>
        </section>

        <section class="site-wrap landing-section features" id="features" aria-labelledby="features-title">
            <div class="section-heading">
                <p class="site-kicker">{{ __('Fitur') }}</p>
                <h2 id="features-title">{{ __('Dari konten ke layar') }}</h2>
            </div>
            <div class="feature-grid">
                @foreach ([
                    ['layers', 'Susun playlist', 'Unggah gambar dan video, lalu atur beberapa area tayang di Playlist Studio.'],
                    ['calendar', 'Jadwalkan tayangan', 'Tetapkan playlist ke perangkat dan atur kapan konten berganti.'],
                    ['monitor', 'Kelola perangkat', 'Pantau layar per perusahaan. Konten yang sudah tersimpan tetap bisa diputar saat offline.'],
                    ['activity', 'Tinjau pemutaran', 'Lihat riwayat tayang melalui Proof of Play dan ekspor laporan ke Excel.'],
                ] as [$icon, $title, $description])
                    <article class="feature-card">
                        <span class="site-icon"><x-studio-icon :name="$icon" /></span>
                        <h3>{{ __($title) }}</h3>
                        <p>{{ __($description) }}</p>
                    </article>
                @endforeach
            </div>
        </section>

        <section class="pricing-section" id="pricing" aria-labelledby="pricing-title">
            <div class="site-wrap landing-section pricing-grid">
                <div class="section-heading">
                    <h2 id="pricing-title">{{ __('Harga sesuai kebutuhan') }}</h2>
                    <p>{{ __('Siapkan jumlah layar, lokasi pemasangan, dan kebutuhan penyimpanan saat meminta penawaran.') }}</p>
                </div>
                <article class="pricing-card">
                    <h3>{{ __('Penawaran untuk perusahaan') }}</h3>
                    <p>{{ __('Hubungi administrator untuk mendapatkan informasi harga dan pilihan paket.') }}</p>
                    @if ($pricingContact)
                        <a class="site-button site-button-accent" href="mailto:{{ $pricingContact }}">{{ __('Minta penawaran') }} <x-studio-icon name="arrow" /></a>
                    @endif
                </article>
            </div>
        </section>

        <section class="site-wrap landing-section" id="download" aria-labelledby="download-title">
            <div class="download-grid">
                <div class="section-heading">
                    <span class="site-icon"><x-studio-icon name="download" /></span>
                    <h2 id="download-title">Windows Player</h2>
                    <p>{{ __('Putar playlist dalam layar penuh di Windows 10 / 11 (x64).') }}</p>
                    @if ($downloadUrl)
                        <a class="site-button site-button-accent" href="{{ $downloadUrl }}" rel="noreferrer"><x-studio-icon name="download" /> {{ __('Download Windows Player') }}</a>
                        @if ($downloadChecksum)
                            <p class="checksum">SHA-256 <code>{{ $downloadChecksum }}</code></p>
                        @endif
                    @else
                        <p class="download-status"><x-studio-icon name="clock" /> {{ __('Download belum tersedia') }}</p>
                    @endif
                </div>
                <div class="setup">
                    <h3>{{ __('Cara menghubungkan layar') }}</h3>
                    <ol>
                        <li>{{ __('Pasang Windows Player di perangkat yang terhubung ke layar.') }}</li>
                        <li>{{ __('Buat perangkat dan kode aktivasi di CMS.') }}</li>
                        <li>{{ __('Masukkan alamat HTTPS CMS dan kode aktivasi di Player, lalu tetapkan playlist dari CMS.') }}</li>
                    </ol>
                </div>
            </div>
        </section>

        <section class="site-wrap landing-section faq" aria-labelledby="faq-title">
            <div class="section-heading">
                <h2 id="faq-title">{{ __('Pertanyaan umum') }}</h2>
            </div>
            <div>
                @foreach ([
                    ['Apakah Player tetap berjalan saat offline?', 'Player dapat memutar konten yang sudah diunduh. Sinkronisasi dan pengiriman laporan dilanjutkan saat koneksi kembali.'],
                    ['Apakah CMS bisa dipakai beberapa perusahaan?', 'Ya. Workspace dan akses data dipisahkan berdasarkan perusahaan serta izin akun.'],
                    ['Di mana saya melihat laporan pemutaran?', 'Buka Proof of Play di CMS. Jika akun Anda memiliki izin ekspor, laporan dapat diunduh sebagai file Excel.'],
                ] as [$question, $answer])
                    <details>
                        <summary>{{ __($question) }} <x-studio-icon name="chevron" /></summary>
                        <p>{{ __($answer) }}</p>
                    </details>
                @endforeach
            </div>
        </section>
    </main>

    <footer class="site-footer">
        <div class="site-wrap">
            <x-site-brand />
            <span>&copy; {{ now()->year }} CMS Digital Signage</span>
            <a class="site-text-link" href="#top">{{ __('Kembali ke atas ↑') }}</a>
        </div>
    </footer>
</body>
</html>
