<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ request()->routeIs('login') ? __('Log in').' | ' : '' }}CMS Digital Signage</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/site.css') }}">
</head>
<body class="site guest-site">
    <header class="site-header">
        <div class="site-wrap site-nav">
            <x-site-brand />
            <div class="site-nav-actions">
                <x-website-language />
                <a class="site-button site-button-outline" href="{{ route('home', absolute: false) }}"><x-studio-icon name="back" /> {{ __('Kembali ke beranda') }}</a>
            </div>
        </div>
    </header>
    <main class="site-wrap guest-main">
        @if (request()->routeIs('login'))
            <div class="guest-login">
                <div class="login-visual">
                    <img src="{{ asset('images/signage-lobby.webp') }}" alt="" width="1280" height="853">
                    <p>{{ __('Kelola konten, jadwal, dan layar dalam satu dashboard.') }}</p>
                </div>
                <div class="guest-card">{{ $slot }}</div>
            </div>
        @else
            <div class="guest-card">{{ $slot }}</div>
        @endif
    </main>
    <x-livewire-error-dialog />
    @livewireScriptConfig
</body>
</html>
