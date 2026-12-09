<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ __('Kelola konten digital signage, jadwal tayang, dan perangkat Windows dari satu dashboard.') }}">
    <title>CMS Digital Signage | Digital Signage Management Platform</title>
    @vite('resources/css/landing.css')
</head>
<body>
    @php
        $accountRoute = auth()->user()?->landingRoute() ?? 'login';
        $accountLabel = match ($accountRoute) {
            'account.pending' => __('Status Akun'),
            'admin.dashboard' => __('Buka Dashboard'),
            default => __('Masuk ke CMS'),
        };
    @endphp
    <a class="skip-link" href="#main-content">{{ __('Lewati ke konten') }}</a>
    <header class="site-header" id="top">
        <div class="wrap site-nav">
            <a class="brand" href="{{ route('home') }}">
                <span class="brand-mark"><x-studio-icon name="monitor" /></span>
                <span>CMS <strong>Digital Signage</strong></span>
            </a>
            <nav aria-label="{{ __('Navigasi utama') }}">
                <a href="#features">{{ __('Fitur') }}</a>
                <a href="#download">Windows Player</a>
            </nav>
            <div class="site-nav-actions">
                <x-website-language />
                <a class="site-button outline" href="{{ route($accountRoute) }}">{{ $accountLabel }} <span aria-hidden="true">&rarr;</span></a>
            </div>
        </div>
    </header>

    <main id="main-content">
        <section class="hero">
            <div class="wrap hero-grid">
                <div class="hero-copy">
                    <h1>{{ __('Semua layar,') }}<br><span>{{ __('satu kendali.') }}</span></h1>
                    <p>{{ __('Susun playlist, jadwalkan tayangan, dan pantau perangkat digital signage dari satu dashboard.') }}</p>
                    <div class="hero-actions">
                        <a class="site-button primary" href="{{ route($accountRoute) }}">{{ $accountLabel }} <span aria-hidden="true">&rarr;</span></a>
                        <a class="site-button outline" href="#download"><x-studio-icon name="download" /> Windows Player</a>
                    </div>
                </div>
                <img class="hero-photo" src="{{ asset('images/signage-lobby.webp') }}" alt="{{ __('Layar digital signage menampilkan visual berwarna toska dan hijau di lobi.') }}" width="1280" height="853" fetchpriority="high">
            </div>
        </section>

        <section class="features wrap" id="features" aria-labelledby="features-title">
            <h2 id="features-title">{{ __('Dari konten ke layar') }}</h2>
            <div class="feature-grid">
                @foreach ([
                    ['layers', 'Susun playlist', 'Unggah gambar dan video, lalu atur beberapa area tayang di Playlist Studio.'],
                    ['calendar', 'Jadwalkan tayangan', 'Tetapkan playlist ke perangkat dan atur kapan konten berganti.'],
                    ['monitor', 'Kelola perangkat', 'Pantau layar per perusahaan. Konten yang sudah tersimpan tetap bisa diputar saat offline.'],
                    ['activity', 'Tinjau pemutaran', 'Lihat riwayat tayang melalui Proof of Play dan ekspor laporan ke Excel.'],
                ] as [$icon, $title, $description])
                    <article class="feature">
                        <span class="feature-icon"><x-studio-icon :name="$icon" /></span>
                        <h3>{{ __($title) }}</h3>
                        <p>{{ __($description) }}</p>
                    </article>
                @endforeach
            </div>
        </section>

        <section class="download" id="download" aria-labelledby="download-title">
            <div class="wrap download-grid">
                <div>
                    <h2 id="download-title">Windows Player</h2>
                    <p class="download-description">{{ __('Putar playlist dalam layar penuh di Windows 10 / 11 (x64).') }}</p>
                    @if ($downloadUrl)
                        <a class="site-button primary" href="{{ $downloadUrl }}"><x-studio-icon name="download" /> {{ __('Download Windows Player') }}</a>
                        @if ($downloadChecksum)
                            <p class="checksum">{{ __('SHA-256') }} <code>{{ $downloadChecksum }}</code></p>
                        @endif
                    @else
                        <p class="download-status"><x-studio-icon name="download" /> {{ __('Download belum tersedia') }}</p>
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

        <section class="faq wrap" aria-labelledby="faq-title">
            <h2 id="faq-title">{{ __('Pertanyaan umum') }}</h2>
            <div>
                <details><summary>{{ __('Apakah Player tetap berjalan saat offline?') }}</summary><p>{{ __('Player dapat memutar konten yang sudah diunduh. Sinkronisasi dan pengiriman laporan dilanjutkan saat koneksi kembali.') }}</p></details>
                <details><summary>{{ __('Apakah CMS bisa dipakai beberapa perusahaan?') }}</summary><p>{{ __('Ya. Workspace dan akses data dipisahkan berdasarkan perusahaan serta izin akun.') }}</p></details>
                <details><summary>{{ __('Di mana saya melihat laporan pemutaran?') }}</summary><p>{{ __('Buka Proof of Play di CMS. Jika akun Anda memiliki izin ekspor, laporan dapat diunduh sebagai file Excel.') }}</p></details>
            </div>
        </section>
    </main>

    <footer class="site-footer">
        <div class="wrap"><span>&copy; {{ now()->year }} CMS Digital Signage</span><a href="#top">{{ __('Kembali ke atas ↑') }}</a></div>
    </footer>
</body>
</html>
