@props(['messages'])

@if ($messages)
    <div role="alert" {{ $attributes->class('feedback feedback-error') }}>
        <x-studio-icon name="alert" />
        <ul>
            @foreach ((array) $messages as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    </div>
@endif
