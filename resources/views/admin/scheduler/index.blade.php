@extends('layouts.admin')
@section('content')
    <x-cms.page-header title="{{ __('Jadwal') }}" subtitle="Tentukan kapan Playlist ditayangkan dan periksa jadwal yang bertumpuk." />
    <x-cms.workflow-tip title="{{ __('Pilih Playlist yang sudah siap') }}" description="{{ __('Buat jadwal sekali tayang atau mingguan. Prioritas lebih tinggi diputar saat beberapa jadwal bertumpuk.') }}" />
    @livewire('scheduler.schedule-table')
@endsection
