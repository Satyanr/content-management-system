<?php

use App\Http\Middleware\SetWebsiteLocale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('shows pricing and only offers a link for a valid pricing contact', function () {
    config(['website.pricing_contact_email' => '']);
    $this->get('/')->assertOk()->assertSee('id="pricing"', false)->assertSee('Harga sesuai kebutuhan')->assertDontSee('mailto:');

    config(['website.pricing_contact_email' => 'penawaran+cms@example.com']);
    $this->get('/')->assertOk()->assertSee('href="mailto:penawaran%2Bcms@example.com"', false);

    config(['website.pricing_contact_email' => 'penawaran@example.com?bcc=lain@example.com']);
    $this->get('/')->assertOk()->assertDontSee('mailto:');
});

it('protects the public landing page and keeps language redirects on the same origin', function () {
    $this->get('/')->assertOk()
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Content-Security-Policy', "default-src 'none'; img-src 'self'; style-src 'self'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'")
        ->assertHeader('Cache-Control', 'no-store, private');

    $this->from('https://example.com/page')->post(route('website.language'), ['locale' => 'en'])
        ->assertRedirect('/');
});

it('renders localized browser errors with a home button and preserves device API responses', function () {
    $this->get('/absent-page')->assertNotFound()->assertSee('Halaman tidak ditemukan')
        ->assertSee('href="/"', false)->assertSee('Kembali ke beranda');

    $this->withCookie(SetWebsiteLocale::COOKIE, 'en')->get('/absent-page')
        ->assertNotFound()->assertSee('lang="en"', false)->assertSee('Page not found');

    $this->get('/api/device/absent-endpoint')->assertNotFound()->assertHeader('Content-Type', 'application/json')
        ->assertDontSee('Kembali ke beranda');
});

it('renders the public landing page with unavailable download by default', function () {
    config(['player.windows_download_url' => null]);
    $this->get('/')->assertOk()->assertSee('Digital Signage Management Platform')->assertSee('Download belum tersedia')->assertSee('Windows 10 / 11');
});

it('only displays a configured valid HTTPS download URL', function ($url, $available) {
    config(['player.windows_download_url' => $url]);
    $response = $this->get('/')->assertOk();
    if ($available) {
        $response->assertSee('href="https://example.com/player.exe"', false)->assertDontSee('Download belum tersedia');
    } else {
        $response->assertSee('Download belum tersedia')->assertDontSee('Unduh Windows Player');
    }
})->with([
    ['https://example.com/player.exe', true],
    ['http://example.com/player.exe', false],
    ['javascript:alert(1)', false],
    ['https://user:pass@example.com/player.exe', false],
    ['not a url', false],
]);

it('links authenticated users to their permitted landing route', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->get('/')->assertOk()->assertSee('href="'.route('account.pending').'"', false)->assertSee('Status Akun');
});

it('shows only explicitly configured checksum metadata for an available installer', function () {
    $digest = str_repeat('a1', 32);
    config(['player.windows_download_sha256' => $digest, 'player.windows_download_url' => null]);
    $this->get('/')->assertOk()->assertDontSee('SHA-256');

    config(['player.windows_download_url' => 'https://example.com/player.exe']);
    $this->get('/')->assertOk()->assertSee(strtoupper($digest));

    config(['player.windows_download_sha256' => 'invalid']);
    $this->get('/')->assertOk()->assertDontSee('SHA-256')->assertSee('Unduh Windows Player');
});

it('switches the public website and login to either supported language', function () {
    $this->get('/')->assertOk()->assertSee('lang="id"', false)->assertSee('Semua layar,');
    $this->from('/')->post(route('website.language'), ['locale' => 'en'])
        ->assertRedirect('/')->assertCookie(SetWebsiteLocale::COOKIE, 'en');

    $this->withCookie(SetWebsiteLocale::COOKIE, 'en')->get('/')
        ->assertOk()->assertSee('lang="en"', false)->assertSee('Every screen,')->assertDontSee('Semua layar,');
    $this->get('/login')->assertOk()->assertSee('Log in')->assertSee('lang="en"', false);
    $this->post(route('website.language'), ['locale' => 'id'])->assertCookie(SetWebsiteLocale::COOKIE, 'id');
    $this->postJson(route('website.language'), ['locale' => 'fr'])->assertUnprocessable()->assertCookieMissing(SetWebsiteLocale::COOKIE);
});
