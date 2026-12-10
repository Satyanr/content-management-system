@props(['status'])

@if ($status)
    <div role="status" {{ $attributes->class('feedback feedback-success') }}>
        <x-studio-icon name="check" />
        <p>{{ $status }}</p>
    </div>
@endif
