# Audit keamanan CMS web

Audit 10 Desember 2026 mencakup kode CMS web, konfigurasi aplikasi, dan dependensi yang terkunci di `composer.lock` serta `package-lock.json`.

| Area | Temuan dan perbaikan |
| --- | --- |
| Dependensi PHP | Audit awal menemukan 60 advisori pada 11 paket, termasuk Laravel dan Livewire. Dependensi terdampak diperbarui. Composer melaporkan nol advisori setelah pembaruan. |
| Dependensi frontend | Audit awal melaporkan 11 entri paket terdampak, termasuk Axios dan Vite. Dependensi diperbarui dalam rentang versi proyek. Audit ulang npm melaporkan nol kerentanan yang diketahui registry. |
| Landing page | Content Security Policy membatasi sumber aset, pengiriman formulir, dan pembingkaian halaman. Landing page dan halaman autentikasi memakai `Cache-Control: private, no-store`. Pemilih bahasa hanya mengarahkan kembali ke origin CMS. |
| Autentikasi | Formulir kata sandi menggunakan POST. Login membatasi percobaan gagal per pasangan email dan IP serta secara keseluruhan per IP. Kata sandi dihapus dari state Livewire setelah diproses. Permintaan reset dibatasi per IP dan memakai pesan yang sama untuk alamat terdaftar maupun alamat yang belum terdaftar. |
| Error web | Halaman error menampilkan pesan umum dan tautan ke beranda. Laravel meneruskan status HTTP dan header yang diberikan exception. API perangkat memakai respons JSON. |

URL unduhan Windows Player harus memakai HTTPS. Jika checksum diisi, landing page hanya menampilkan SHA-256 yang valid. Verifikasi installer, TLS di reverse proxy, host tepercaya, `APP_DEBUG=false`, dan cookie `Secure` dilakukan pada lingkungan yang akan dipublikasikan. [Panduan deployment demo](remote-demo-deployment.md) · [Konfigurasi host dan proxy Laravel](https://laravel.com/docs/13.x/requests#configuring-trusted-hosts)
# Production remediation follow-up

The [production hardening audit](production-hardening-audit.md) tracks findings against baseline `136fefb`. Account/role policies, real email verification, privileged MFA, live workspace binding and authenticated media integrity have regression coverage. Refer to the [readiness report](production-readiness-report.md) for current release and external acceptance status.
