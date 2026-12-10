@php
    [$title, $description, $icon] = match ($status) {
        400 => ['Permintaan tidak valid', 'Periksa kembali informasi yang dikirim, lalu coba lagi.', 'help'],
        401 => ['Anda perlu masuk', 'Masuk ke CMS untuk membuka halaman ini.', 'shield'],
        402 => ['Pembayaran diperlukan', 'Hubungi administrator untuk memeriksa status akses Anda.', 'help'],
        403 => ['Akses dibatasi', 'Akun Anda tidak memiliki izin untuk membuka halaman ini.', 'shield'],
        404 => ['Halaman tidak ditemukan', 'Periksa alamat halaman atau kembali ke beranda untuk melanjutkan.', 'search'],
        405 => ['Tindakan tidak tersedia', 'Buka kembali halaman asal dan ulangi tindakan dari sana.', 'help'],
        419 => ['Sesi telah berakhir', 'Buka kembali halaman dan ulangi tindakan Anda.', 'clock'],
        422 => ['Permintaan tidak dapat diproses', 'Periksa informasi yang dimasukkan sebelum mencoba lagi.', 'help'],
        429 => ['Terlalu banyak percobaan', 'Tunggu sebentar, lalu coba lagi.', 'clock'],
        503 => ['Maintenance Mode', 'The system is currently under maintenance. Please try again later.', 'settings'],
        default => $status >= 500
            ? ['Terjadi gangguan pada sistem', 'Coba lagi sebentar lagi. Jika masalah berlanjut, hubungi administrator.', 'settings']
            : ['Halaman tidak dapat dibuka', 'Kembali ke beranda untuk melanjutkan.', 'help'],
    };
@endphp
<x-site-status :title="__($title)" :description="__($description)" :code="$status" :icon="$icon">
    @if ($status === 401)
        <a class="site-button site-button-outline" href="{{ route('login', absolute: false) }}">{{ __('Log in') }}</a>
    @endif
</x-site-status>
