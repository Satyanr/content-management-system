@extends('layouts.admin')
@section('content')
<div class="dashboard mx-auto max-w-7xl space-y-5">
    <header class="dashboard-intro">
        <div class="min-w-0">
            <h1 class="text-3xl font-semibold tracking-tight text-white sm:text-4xl">Dashboard</h1>
            <p class="mt-2 break-words text-sm text-slate-300">{{ $workspaceName }}</p>
        </div>
        <button type="button" @click="$dispatch('cms-guide-open')" class="dashboard-guide">
            <x-studio-icon name="help" class="h-5 w-5" /> Panduan memulai
        </button>
    </header>

    @if ($allCompanies)
        <p class="rounded-xl border border-teal-200 bg-teal-50 px-4 py-3 text-sm text-teal-950">Ringkasan agregat semua perusahaan. Pilih workspace untuk melihat jadwal perusahaan.</p>
    @endif

    @if ($deviceStats !== null || $activePlaylists !== null || $scheduleStats !== null)
        <div class="dashboard-metrics grid gap-3 min-[360px]:grid-cols-2 lg:grid-cols-4">
            @if ($deviceStats !== null)
                <x-cms.kpi label="Total Perangkat" :value="$deviceStats['total']" :detail="$deviceStats['pending'].' menunggu aktivasi · '.$deviceStats['other'].' nonaktif/dicabut'" icon="monitor" />
                <x-cms.kpi label="Perangkat Online" :value="$deviceStats['online']" :detail="$deviceStats['offline'].' offline atau belum terhubung'" icon="activity" />
            @endif
            @if ($activePlaylists !== null)
                <x-cms.kpi label="Playlist Aktif" :value="$activePlaylists" icon="video" />
            @endif
            @if ($scheduleStats !== null)
                <x-cms.kpi label="Jadwal Aktif Saat Ini" :value="$scheduleStats['active']" :detail="$scheduleStats['upcoming'].' mendatang dalam 7 hari'" icon="calendar" />
            @endif
        </div>
    @else
        <p class="dashboard-card text-sm text-slate-600">Akun Anda belum memiliki akses ringkasan operasional. Hubungi administrator untuk mendapatkan akses.</p>
    @endif

    @php
        $shortcuts = [
            'media.view' => ['admin.media-assets.index', 'Konten', 'image'],
            'playlists.view' => ['admin.playlists.index', 'Playlist', 'layers'],
            'scheduler.view' => ['admin.scheduler.index', 'Jadwal Tayang', 'calendar'],
            'devices.view' => ['admin.devices.index', 'Perangkat', 'monitor'],
        ];
        $canSeeSchedule = $scheduleStats !== null;
        $canSeeActivity = auth()->user()->can('activity_logs.view');
    @endphp
    @canany(array_keys($shortcuts))
        <div class="dashboard-panels {{ $canSeeSchedule ? 'dashboard-panels-split' : '' }}">
            @if ($canSeeSchedule)
                <section class="dashboard-card">
                    <div class="dashboard-section-head">
                        <h2>Dijadwalkan Tayang</h2>
                        <a href="{{ route('admin.scheduler.index') }}" class="dashboard-link">Buka Jadwal Tayang <x-studio-icon name="arrow" /></a>
                    </div>
                    @if ($allCompanies)
                        <p class="dashboard-empty">Pilih workspace untuk melihat jadwal yang berlaku untuk semua perangkat di perusahaan tersebut.</p>
                    @elseif ($scheduled)
                        <div class="scheduled-item">
                            <span class="dashboard-icon"><x-studio-icon name="video" class="h-5 w-5" /></span>
                            <div class="min-w-0">
                                <h3 class="break-words text-lg font-semibold tracking-tight text-slate-900">{{ $scheduled->playlist->name }}</h3>
                                <p class="mt-1 break-words text-sm text-slate-600">{{ $scheduled->name }} <span aria-hidden="true">&middot;</span> Semua perangkat</p>
                                @if ($scheduledWindow)
                                    <p class="mt-2 text-xs text-slate-600">{{ $scheduledWindow['start']->setTimezone($scheduled->timezone)->format('d M Y H:i') }} &ndash; {{ $scheduledWindow['end']->setTimezone($scheduled->timezone)->format('d M Y H:i') }} ({{ $scheduled->timezone }})</p>
                                @endif
                            </div>
                        </div>
                    @else
                        <div class="dashboard-empty">
                            <h3 class="font-semibold text-slate-800">Belum ada jadwal aktif untuk semua perangkat</h3>
                            <p class="mt-1">Perangkat tetap dapat memutar playlist utama atau mengikuti jadwal khususnya.</p>
                        </div>
                    @endif
                    @if ($transition)
                        @php $transitionZone = $scheduled?->timezone ?? 'UTC'; @endphp
                        <p class="mt-3 text-xs text-slate-600">Peralihan berikutnya pada <time datetime="{{ $transition->toIso8601String() }}">{{ $transition->setTimezone($transitionZone)->format('d M Y H:i') }} ({{ $transitionZone }})</time>.</p>
                    @endif
                </section>
            @endif
            <section class="dashboard-card">
                <div class="dashboard-section-head"><h2>Akses Cepat</h2></div>
                <ul class="grid grid-cols-2 gap-2">
                    @foreach ($shortcuts as $permission => [$route, $label, $icon])
                        @can($permission)
                            <li class="min-w-0"><a href="{{ route($route) }}" class="dashboard-shortcut">
                                <span class="dashboard-icon"><x-studio-icon :name="$icon" /></span>
                                <span class="break-words"><span class="sr-only">Buka </span>{{ $label }}</span>
                            </a></li>
                        @endcan
                    @endforeach
                </ul>
            </section>
        </div>
    @endcanany

    @if ($deviceStats !== null || $canSeeActivity)
        <div class="dashboard-panels {{ $deviceStats !== null && $canSeeActivity ? 'dashboard-panels-split' : '' }}">
            @if ($deviceStats !== null)
                <section class="dashboard-card">
                    <div class="dashboard-section-head">
                        <h2>Status Perangkat</h2>
                        <a href="{{ route('admin.devices.index') }}" class="dashboard-link" aria-label="Lihat semua perangkat">Lihat semua <x-studio-icon name="arrow" /></a>
                    </div>
                    <ul class="divide-y divide-slate-100">
                        @forelse ($recentDevices as $device)
                            @php
                                $status = $device->connectionStatus();
                                $label = ['Online' => 'Online', 'Offline' => 'Offline', 'Pending' => 'Menunggu aktivasi', 'Disabled' => 'Nonaktif', 'Revoked' => 'Akses dicabut', 'Never connected' => 'Belum terhubung'][$status] ?? $status;
                                $tone = match ($status) {
                                    'Online' => 'bg-emerald-50 text-emerald-800',
                                    'Pending' => 'bg-amber-50 text-amber-800',
                                    default => 'bg-slate-100 text-slate-700',
                                };
                            @endphp
                            <li><a href="{{ route('admin.devices.show', $device->public_id) }}" class="flex flex-wrap items-center justify-between gap-x-3 gap-y-2 rounded-lg py-3 hover:bg-slate-50">
                                <div class="flex min-w-0 items-center gap-3">
                                    <span class="dashboard-icon"><x-studio-icon name="monitor" /></span>
                                    <div class="min-w-0">
                                        <p class="break-words text-sm font-semibold text-slate-800">{{ $device->name }}</p>
                                        <p class="mt-1 text-xs text-slate-600">{{ ucfirst($device->platform) }} &middot; {{ $device->last_seen_at?->locale('id')->diffForHumans() ?? 'Belum pernah terhubung' }}</p>
                                    </div>
                                </div>
                                <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $tone }}">{{ $label }}</span>
                            </a></li>
                        @empty
                            <li class="dashboard-empty">Belum ada perangkat. Tambahkan layar dari halaman Perangkat.</li>
                        @endforelse
                    </ul>
                </section>
            @endif
            @if ($canSeeActivity)
                <section class="dashboard-card">
                    <div class="dashboard-section-head">
                        <h2>Aktivitas Terbaru</h2>
                        <a href="{{ route('admin.activity-logs.index') }}" class="dashboard-link" aria-label="Lihat semua aktivitas">Lihat semua <x-studio-icon name="arrow" /></a>
                    </div>
                    <ul class="divide-y divide-slate-100">
                        @forelse ($latestActivities as $activity)
                            <li class="py-3 first:pt-1">
                                <p class="break-words text-sm text-slate-800">{{ $activity->description ?? $activity->action }}</p>
                                <p class="mt-1 break-words text-xs text-slate-600">{{ $activity->user?->name ?? 'Sistem' }} &middot; {{ $activity->created_at?->locale('id')->diffForHumans() }}</p>
                            </li>
                        @empty
                            <li class="dashboard-empty">Belum ada aktivitas.</li>
                        @endforelse
                    </ul>
                </section>
            @endif
        </div>
    @endif

    <p class="text-xs text-slate-600">Data diambil pada <time datetime="{{ $asOf->toIso8601String() }}">{{ $asOf->format('d M Y H:i:s') }} UTC</time>.</p>
</div>
@endsection
