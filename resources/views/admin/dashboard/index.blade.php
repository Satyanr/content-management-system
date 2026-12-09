@extends('layouts.admin')

@section('content')
@php
    $shortcuts = [
        'media.view' => ['admin.media-assets.index', 'Konten', 'Pustaka gambar dan video', 'image'],
        'playlists.view' => ['admin.playlists.index', 'Playlist', 'Susun konten tayangan', 'layers'],
        'scheduler.view' => ['admin.scheduler.index', 'Jadwal Tayang', 'Atur waktu pemutaran', 'calendar'],
        'devices.view' => ['admin.devices.index', 'Perangkat', 'Kelola layar dan Player', 'monitor'],
    ];
    $canSeeSchedule = $scheduleStats !== null;
    $canSeeActivity = auth()->user()->can('activity_logs.view');
    $hasOverview = $canSeeSchedule || $deviceStats !== null;
    $hasRail = auth()->user()->canAny(array_keys($shortcuts)) || $canSeeActivity;
@endphp

<div class="dashboard mx-auto max-w-[1440px] space-y-5">
    <header class="flex flex-wrap items-end justify-between gap-4 pt-1 sm:pt-3">
        <div class="min-w-0">
            <h1 class="dashboard-heading text-4xl font-semibold sm:text-[2.75rem]">Dashboard</h1>
            <div class="mt-2 flex items-start gap-2 break-words text-sm text-slate-600">
                <x-studio-icon name="building" class="mt-0.5 text-violet-700" />
                <span class="min-w-0">{{ $allCompanies ? __('Semua Perusahaan') : $workspaceName }}</span>
            </div>
        </div>
        @can('playlists.view')
            <a href="{{ route('admin.playlists.index') }}" class="workspace-button primary"><x-studio-icon name="layers" /> {{ __('Buka Playlist') }}</a>
        @endcan
    </header>

    @if ($allCompanies)
        <p class="flex items-start gap-2.5 rounded-xl border border-violet-200/80 bg-white/65 px-4 py-3 text-sm text-violet-950">
            <x-studio-icon name="building" class="mt-0.5 text-violet-700" />
            <span>{{ __('Ringkasan agregat semua perusahaan. Pilih workspace untuk melihat jadwal perusahaan.') }}</span>
        </p>
    @endif

    @if ($deviceStats !== null || $activePlaylists !== null || $scheduleStats !== null)
        <div class="dashboard-metrics grid gap-3 min-[355px]:grid-cols-2 xl:grid-cols-4">
            @if ($deviceStats !== null)
                <x-cms.kpi label="{{ __('Total Perangkat') }}" :value="$deviceStats['total']" :detail="__(':pending menunggu aktivasi · :other nonaktif/dicabut', ['pending' => $deviceStats['pending'], 'other' => $deviceStats['other']])" icon="monitor" />
                <x-cms.kpi label="{{ __('Perangkat Online') }}" :value="$deviceStats['online']" :detail="__(':count offline atau belum terhubung', ['count' => $deviceStats['offline']])" icon="activity" />
            @endif
            @if ($activePlaylists !== null)
                <x-cms.kpi label="{{ __('Playlist Aktif') }}" :value="$activePlaylists" icon="layers" />
            @endif
            @if ($scheduleStats !== null)
                <x-cms.kpi label="{{ __('Jadwal Aktif Saat Ini') }}" :value="$scheduleStats['active']" :detail="__(':count mendatang dalam 7 hari', ['count' => $scheduleStats['upcoming']])" icon="calendar" />
            @endif
        </div>
    @else
        <p class="dashboard-card text-sm text-slate-600">{{ __('Akun Anda belum memiliki akses ringkasan operasional. Hubungi administrator untuk mendapatkan akses.') }}</p>
    @endif

    @if ($hasOverview || $hasRail)
        <div class="dashboard-split {{ $hasOverview && $hasRail ? 'has-rail' : '' }}">
            @if ($hasOverview)
                <div class="min-w-0 space-y-4">
                    @if ($canSeeSchedule)
                        <section class="dashboard-card">
                            <div class="dashboard-section-head">
                                <h2>{{ __('Dijadwalkan Tayang') }}</h2>
                                <a href="{{ route('admin.scheduler.index') }}" class="dashboard-link">{{ __('Buka jadwal') }} <x-studio-icon name="arrow" /></a>
                            </div>
                            @if ($allCompanies)
                                <p class="dashboard-empty">{{ __('Pilih workspace untuk melihat jadwal yang berlaku untuk semua perangkat di perusahaan tersebut.') }}</p>
                            @elseif ($scheduled)
                                <div class="dashboard-scheduled flex items-start gap-3 sm:gap-4">
                                    <span class="workspace-mark !h-10 !w-10 !bg-white sm:!h-12 sm:!w-12"><x-studio-icon name="video" class="h-5 w-5" /></span>
                                    <div class="min-w-0">
                                        <h3 class="break-words text-xl font-semibold tracking-tight">{{ $scheduled->playlist->name }}</h3>
                                        <p class="mt-1 break-words text-sm text-slate-700">{{ $scheduled->name }} {{ __('· Semua perangkat') }}</p>
                                        @if ($scheduledWindow)
                                            <p class="mt-2 text-xs leading-relaxed text-slate-600">{{ $scheduledWindow['start']->setTimezone($scheduled->timezone)->format('d M Y H:i') }} &ndash; {{ $scheduledWindow['end']->setTimezone($scheduled->timezone)->format('d M Y H:i') }} ({{ $scheduled->timezone }})</p>
                                        @endif
                                    </div>
                                </div>
                            @else
                                <div class="dashboard-empty">
                                    <h3 class="font-semibold text-slate-800">{{ __('Belum ada jadwal aktif untuk semua perangkat') }}</h3>
                                    <p class="mt-1">{{ __('Perangkat tetap dapat memutar playlist utama atau mengikuti jadwal khususnya.') }}</p>
                                </div>
                            @endif
                            @if ($transition)
                                @php $transitionZone = $scheduled?->timezone ?? 'UTC'; @endphp
                                <p class="mt-3 flex items-start gap-2 text-xs leading-relaxed text-slate-600">
                                    <x-studio-icon name="clock" />
                                    <span>{{ __('Peralihan berikutnya') }} <time datetime="{{ $transition->toIso8601String() }}">{{ $transition->setTimezone($transitionZone)->format('d M Y H:i') }} ({{ $transitionZone }})</time></span>
                                </p>
                            @endif
                        </section>
                    @endif

                    @if ($deviceStats !== null)
                        <section class="dashboard-card">
                            <div class="dashboard-section-head">
                                <h2>{{ __('Status Perangkat') }}</h2>
                                <a href="{{ route('admin.devices.index') }}" class="dashboard-link" aria-label="{{ __('Lihat semua perangkat') }}">{{ __('Lihat semua') }} <x-studio-icon name="arrow" /></a>
                            </div>

                            @if ($deviceStats['total'] > 0)
                                <div class="mb-4 flex items-center gap-3 rounded-xl bg-violet-50/70 px-3.5 py-2.5 text-sm">
                                    <span class="shrink-0 font-medium text-violet-950">{{ $deviceStats['online'] }} {{ __('dari') }} {{ $deviceStats['total'] }} online</span>
                                    <div class="h-1.5 min-w-0 flex-1 overflow-hidden rounded-full bg-violet-200/70" aria-hidden="true">
                                        <div class="h-full rounded-full bg-violet-600" style="width: {{ $deviceStats['online'] / $deviceStats['total'] * 100 }}%"></div>
                                    </div>
                                </div>
                            @endif

                            @if ($recentDevices->isNotEmpty())
                                <ul class="grid gap-3 min-[600px]:grid-cols-2 min-[1400px]:grid-cols-3">
                                    @foreach ($recentDevices as $device)
                                        @php
                                            $status = $device->connectionStatus();
                                            $label = ['Online' => 'Online', 'Offline' => 'Offline', 'Pending' => 'Menunggu aktivasi', 'Disabled' => 'Nonaktif', 'Revoked' => 'Akses dicabut', 'Never connected' => 'Belum terhubung'][$status] ?? $status;
                                            $tone = match ($status) {
                                                'Online' => 'bg-emerald-100/75 text-emerald-900',
                                                'Pending' => 'bg-amber-100/80 text-amber-900',
                                                default => 'bg-slate-200/70 text-slate-700',
                                            };
                                        @endphp
                                        <li class="min-w-0">
                                            <a href="{{ route('admin.devices.show', $device->public_id) }}" class="dashboard-device group">
                                                <div class="flex flex-wrap items-start justify-between gap-2">
                                                    <span class="workspace-mark"><x-studio-icon name="monitor" /></span>
                                                    <span class="inline-flex max-w-full items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $tone }}">
                                                        <span aria-hidden="true" class="h-1.5 w-1.5 shrink-0 rounded-full bg-current"></span>{{ __($label) }}
                                                    </span>
                                                </div>
                                                <div class="min-w-0 pr-6">
                                                    <p class="break-words text-sm font-semibold text-slate-900">{{ $device->name }}</p>
                                                    <p class="mt-1 break-words text-xs text-slate-600">{{ ucfirst($device->platform) }} &middot; {{ $device->last_seen_at?->locale(app()->getLocale())->diffForHumans() ?? __('Belum pernah terhubung') }}</p>
                                                </div>
                                                <x-studio-icon name="external" class="absolute inset-auto bottom-3.5 right-3.5 text-violet-700" />
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            @else
                                <p class="dashboard-empty">{{ __('Belum ada perangkat. Tambahkan layar dari halaman Perangkat.') }}</p>
                            @endif
                        </section>
                    @endif
                </div>
            @endif

            @if ($hasRail)
                <div class="min-w-0 space-y-4">
                    @canany(array_keys($shortcuts))
                        <section class="dashboard-card">
                            <div class="dashboard-section-head"><h2>{{ __('Akses Cepat') }}</h2></div>
                            <ul class="grid gap-2 min-[390px]:grid-cols-2 min-[1200px]:grid-cols-1 min-[1350px]:grid-cols-2">
                                @foreach ($shortcuts as $permission => [$route, $label, $description, $icon])
                                    @can($permission)
                                        <li class="min-w-0">
                                            <a href="{{ route($route) }}" class="dashboard-shortcut">
                                                <span class="workspace-mark"><x-studio-icon :name="$icon" /></span>
                                                <span class="min-w-0 flex-1">
                                                    <span class="block break-words">{{ __($label) }}</span>
                                                    <span class="block text-xs font-normal text-slate-600">{{ __($description) }}</span>
                                                </span>
                                                <x-studio-icon name="arrow" class="text-violet-700" />
                                            </a>
                                        </li>
                                    @endcan
                                @endforeach
                            </ul>
                        </section>
                    @endcanany

                    @if ($canSeeActivity)
                        <section class="dashboard-card">
                            <div class="dashboard-section-head">
                                <h2>{{ __('Aktivitas Terbaru') }}</h2>
                                <a href="{{ route('admin.activity-logs.index') }}" class="dashboard-link" aria-label="{{ __('Lihat semua aktivitas') }}">{{ __('Lihat semua') }} <x-studio-icon name="arrow" /></a>
                            </div>
                            <ul class="space-y-4">
                                @forelse ($latestActivities as $activity)
                                    <li class="flex gap-3">
                                        <span class="workspace-mark !h-8 !w-8"><x-studio-icon name="activity" /></span>
                                        <div class="min-w-0">
                                            <p class="break-words text-sm text-slate-800">{{ $activity->description ?? $activity->action }}</p>
                                            <p class="mt-1 break-words text-xs text-slate-600">{{ $activity->user?->name ?? __('Sistem') }} &middot; {{ $activity->created_at?->locale(app()->getLocale())->diffForHumans() }}</p>
                                        </div>
                                    </li>
                                @empty
                                    <li class="dashboard-empty">{{ __('Belum ada aktivitas.') }}</li>
                                @endforelse
                            </ul>
                        </section>
                    @endif
                </div>
            @endif
        </div>
    @endif

    <p class="text-xs text-slate-600">{{ __('Data diambil pada') }} <time datetime="{{ $asOf->toIso8601String() }}">{{ $asOf->format('d M Y H:i:s') }} {{ __('UTC') }}</time>.</p>
</div>
@endsection
