@props(['title', 'description', 'code' => null, 'icon' => 'help', 'allowLogout' => false, 'languageSwitch' => false])

<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title }} | CMS Digital Signage</title>
    <link rel="stylesheet" href="{{ asset('css/site.css') }}">
</head>
<body class="site status-site">
    <header class="site-header">
        <div class="site-wrap site-nav">
            <x-site-brand />
            @if ($languageSwitch)
                <x-website-language />
            @endif
        </div>
    </header>
    <main class="status-main">
        <div class="site-wrap">
            <div class="status-card">
                <span class="site-icon"><x-studio-icon :name="$icon" /></span>
                @if ($code)
                    <span class="status-code">HTTP {{ $code }}</span>
                @endif
                <h1>{{ $title }}</h1>
                <p>{{ $description }}</p>
                <div class="site-actions">
                    <a class="site-button site-button-dark" href="{{ route('home', absolute: false) }}"><x-studio-icon name="back" /> {{ __('Kembali ke beranda') }}</a>
                    {{ $slot }}
                    @if ($allowLogout)
                        <form method="post" action="{{ route('logout', absolute: false) }}">
                            @csrf
                            <button class="site-button site-button-outline" type="submit">{{ __('Logout') }}</button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </main>
</body>
</html>
