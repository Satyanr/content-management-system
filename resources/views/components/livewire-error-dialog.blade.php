<dialog class="request-error" aria-labelledby="request-error-title" aria-describedby="request-error-description"
    data-request-error
    data-session-title="{{ __('Sesi telah berakhir') }}"
    data-session-description="{{ __('Buka kembali halaman dan ulangi tindakan Anda.') }}"
    data-network-title="{{ __('Koneksi terputus') }}"
    data-network-description="{{ __('Periksa koneksi internet Anda, lalu coba kembali.') }}">
    <div class="request-error-icon"><x-studio-icon name="alert" /></div>
    <h2 id="request-error-title"></h2>
    <p id="request-error-description"></p>
    <div class="request-error-actions">
        <a class="workspace-button primary" href="{{ route('home', absolute: false) }}">{{ __('Kembali ke beranda') }}</a>
        <button class="workspace-button" type="button" data-reload>{{ __('Muat ulang halaman') }}</button>
        <form method="dialog"><button class="workspace-button" type="submit">{{ __('Tutup') }}</button></form>
    </div>
</dialog>
