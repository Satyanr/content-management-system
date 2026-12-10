@props([
    'label' => null,
    'name' => null,
])

<label class="flex items-center gap-2 text-sm text-gray-700">
    <input
        type="checkbox"
        {{ $attributes->merge([
            'class' => 'rounded border-gray-300 text-blue-600 focus:ring-blue-500'
        ]) }}
    >

    @if ($label)
        <span>{{ $label }}</span>
    @endif
</label>

@if ($name)
    <x-input-error class="mt-2" :messages="$errors->first($name)" />
@endif
