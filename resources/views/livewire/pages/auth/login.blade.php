<?php

use App\Livewire\Forms\LoginForm;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public LoginForm $form;

    public function login(): void
    {
        try {
            $this->validate();
            $this->form->authenticate();
        } finally {
            $this->form->reset('password');
        }

        Session::regenerate();

        $this->redirectIntended(default: route(auth()->user()->landingRoute(), absolute: false), navigate: true);
    }
}; ?>

<div class="login-form">
    <span class="site-icon"><x-studio-icon name="shield" /></span>
    <h1>{{ __('Log in') }}</h1>
    <p>{{ __('Gunakan akun perusahaan Anda untuk membuka CMS.') }}</p>
    <x-auth-session-status class="mt-3" :status="session('status')" />

    <form method="post" wire:submit="login">
        @csrf
        <div>
            <label class="login-label" for="email">{{ __('Email') }}</label>
            <input class="login-input" wire:model="form.email" id="email" type="email" name="email" required autocomplete="username"
                @error('form.email') aria-invalid="true" aria-describedby="email-error" @enderror>
            <x-input-error id="email-error" :messages="$errors->get('form.email')" class="mt-2" />
        </div>

        <div>
            <label class="login-label" for="password">{{ __('Password') }}</label>
            <input class="login-input" wire:model="form.password" id="password" type="password" name="password" required autocomplete="current-password"
                @error('form.password') aria-invalid="true" aria-describedby="password-error" @enderror>
            <x-input-error id="password-error" :messages="$errors->get('form.password')" class="mt-2" />
        </div>

        <div class="login-options">
            <label for="remember">
                <input wire:model="form.remember" id="remember" type="checkbox" class="rounded border-gray-400" name="remember">
                {{ __('Remember me') }}
            </label>
            <a class="site-text-link" href="{{ route('password.request') }}" wire:navigate>{{ __('Forgot your password?') }}</a>
        </div>
        <button type="submit" class="site-button site-button-accent" wire:loading.attr="disabled" wire:target="login">
            {{ __('Log in') }} <x-studio-icon name="arrow" />
        </button>
    </form>
</div>
