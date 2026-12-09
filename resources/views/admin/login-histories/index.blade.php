@extends('layouts.admin')

@section('content')
    <x-cms.page-header
        title="{{ __('Login History') }}"
        description="{{ __('Monitor user login and logout activity.') }}"
    />

    <livewire:login-histories.login-history-table />
@endsection