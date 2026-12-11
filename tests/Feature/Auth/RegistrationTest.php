<?php

namespace Tests\Feature\Auth;

use Livewire\Volt\Volt;

test('registration screen can be rendered', function () {
    $response = $this->get('/register');

    $response
        ->assertOk()
        ->assertSeeVolt('pages.auth.register');
});

test('new users can register', function () {
    $component = Volt::test('pages.auth.register')
        ->set('name', 'Test User')
        ->set('email', 'test@example.com')
        ->set('password', 'password')
        ->set('password_confirmation', 'password');

    $component->call('register');

    $component->assertRedirect(route('account.pending', absolute: false));

    $this->assertAuthenticated();
    expect(auth()->user()->company_id)->toBeNull();
    $this->get(route('account.pending'))->assertRedirect(route('verification.notice'));
    $this->get(route('admin.dashboard'))->assertRedirect(route('verification.notice'));
});
