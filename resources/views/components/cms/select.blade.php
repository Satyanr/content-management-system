@props([
    'label' => null,
    'name' => null,
])

<div>
    @if ($label)
        <label class="block mb-2 text-sm font-medium text-gray-900">
            {{ $label }}
        </label>
    @endif

    <select
        {{ $attributes->merge([
            'class' => 'w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500'
        ]) }}
    >
        {{ $slot }}
    </select>

    @if ($name)
        <x-input-error class="mt-2" :messages="$errors->first($name)" />
    @endif
</div>
