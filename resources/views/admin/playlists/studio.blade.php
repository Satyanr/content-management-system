<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Playlist Studio - {{ $playlist->name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="bg-violet-50 font-sans antialiased">
    <script id="studio-messages" type="application/json">@json(trans('studio.messages'))</script>
    @livewire('playlists.playlist-studio', ['playlistId' => $playlist->id])
    <x-cms.welcome-guide />
    @livewireScriptConfig
</body>
</html>
