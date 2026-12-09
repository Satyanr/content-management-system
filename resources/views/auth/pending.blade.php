<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ __('Akun menunggu akses') }}</title>@vite('resources/css/app.css')</head>
<body>
    <main class="mx-auto max-w-xl space-y-4 p-6">
        <x-website-language />
        <h1>{{ __('Akun menunggu akses') }}</h1>
        <p>{{ __('Hubungi administrator untuk memastikan perusahaan aktif dan akses dashboard telah diberikan.') }}</p>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit">{{ __('Keluar') }}</button>
        </form>
    </main>
</body>
</html>
