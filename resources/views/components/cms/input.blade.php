@props([
    'label' => null,
    'name' => null,
    'type' => 'text',
])

<div>
    @if ($label)
        <label class="block mb-2 text-sm font-medium text-gray-900">
            {{ $label }}
        </label>
    @endif

    <input
        type="{{ $type }}"
        {{ $attributes->merge([
            'class' => 'w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500'
        ]) }}
    >

    @if ($name)
        <x-input-error class="mt-2" :messages="$errors->first($name)" />
    @endif
</div>
