@if (session()->has('success'))
    <div role="status" class="feedback feedback-success mb-4">
        <x-studio-icon name="check" />
        <p>{{ session('success') }}</p>
    </div>
@endif

@if (session()->has('error'))
    <x-input-error class="mb-4" :messages="session('error')" />
@endif
