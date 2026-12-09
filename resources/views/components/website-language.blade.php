<form method="POST" action="{{ route('website.language') }}" {{ $attributes->class('website-language') }} aria-label="{{ __('Language') }}">
    @csrf
    @foreach (\App\Http\Middleware\SetWebsiteLocale::LANGUAGES as $code => $label)
        <button type="submit" name="locale" value="{{ $code }}" lang="{{ $code }}" title="{{ $label }}"
            aria-label="{{ $label }}" aria-pressed="{{ app()->getLocale() === $code ? 'true' : 'false' }}">
            {{ strtoupper($code) }}
        </button>
    @endforeach
</form>
