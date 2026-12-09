<div wire:poll.60s x-data="{ activation: null }" @device-pairing-code.window="activation = $event.detail" @device-secret-clear.window="activation = null">
    <x-cms.alert />
    <div wire:loading class="mb-3 text-sm text-blue-600" role="status">{{ __('Updating Devices...') }}</div>
    <div wire:ignore x-cloak x-show="activation" class="mb-5 rounded-xl border border-amber-300 bg-amber-50 p-5 text-sm text-amber-900" role="alert">
        <div class="flex items-center justify-between"><h2 class="font-semibold">{{ __('Activation code - shown once') }}</h2><button type="button" @click="activation = null" aria-label="{{ __('Dismiss activation code') }}">&times;</button></div>
        <p class="mt-2" x-text="activation?.name"></p>
        <input readonly aria-label="{{ __('One-time activation code') }}" :value="activation?.code || ''" @click="$el.select()" class="mt-2 w-full max-w-sm rounded border-amber-300 bg-white font-mono text-lg tracking-wider">
        <p class="mt-2" x-text="'Expires: ' + (activation?.expires || '')"></p>
        <p class="mt-1 text-xs">{{ __('Copy this code now. It activates one Device once; it is not the Device credential. Closing or refreshing this page will hide it.') }}</p>
    </div>
    @if(!$company)
        <x-cms.card><p class="text-amber-700">{{ __('Pilih workspace perusahaan untuk melihat atau mengelola perangkat.') }}</p></x-cms.card>
    @else
        <div class="mb-4 flex flex-wrap items-center gap-3">
            <x-cms.input aria-label="{{ __('Cari perangkat') }}" wire:model.live.debounce.350ms="search" placeholder="{{ __('Cari perangkat...') }}" />
            <x-cms.select aria-label="{{ __('Platform filter') }}" wire:model.live="platformFilter"><option value="">{{ __('Semua platform') }}</option>@foreach(['windows','android','linux','other'] as $platform)<option value="{{ $platform }}">{{ ucfirst($platform) }}</option>@endforeach</x-cms.select>
            <x-cms.select aria-label="{{ __('Activation status filter') }}" wire:model.live="statusFilter"><option value="">{{ __('Semua status aktivasi') }}</option><option value="pending">{{ __('Menunggu aktivasi') }}</option><option value="active">{{ __('Aktif') }}</option><option value="disabled">{{ __('Dinonaktifkan') }}</option><option value="online">Online</option><option value="offline">Offline</option><option value="never">{{ __('Belum pernah terhubung') }}</option><option value="revoked">{{ __('Revoked credential') }}</option></x-cms.select>
            <x-cms.select aria-label="{{ __('Group filter') }}" wire:model.live="groupFilter"><option value="">{{ __('Semua Grup') }}</option>@foreach($groups as $group)<option value="{{ $group->id }}">{{ $group->name }}</option>@endforeach</x-cms.select>
            <x-cms.select aria-label="{{ __('Sort Devices') }}" wire:model.live="sortBy">@foreach(['name'=>'Nama','platform'=>'Platform','status'=>'Activation','last_seen_at'=>'Terakhir terhubung','created_at'=>'Created'] as $key=>$label)<option value="{{ $key }}">{{ __($label) }}</option>@endforeach</x-cms.select>
            <x-cms.select aria-label="{{ __('Sort direction') }}" wire:model.live="sortDirection"><option value="asc">{{ __('Ascending') }}</option><option value="desc">{{ __('Descending') }}</option></x-cms.select>
            <x-cms.button wire:click="$set('view','grid')" :color="$view==='grid'?'primary':'secondary'">{{ __('Grid') }}</x-cms.button><x-cms.button wire:click="$set('view','list')" :color="$view==='list'?'primary':'secondary'">{{ __('Daftar') }}</x-cms.button>
            @can('devices.create')<x-cms.button wire:click="openCreate">{{ __('+ Tambah Perangkat') }}</x-cms.button>@endcan
        </div>
        <p class="mb-4 text-xs text-gray-500">{{ __('Status koneksi perangkat /') }} {{ $timezone }} {{ __('/ Interval kabar perangkat:') }} {{ config('devices.heartbeat_interval_seconds') }}{{ __('s; batas status online:') }} {{ config('devices.heartbeat_freshness_seconds') }}s.</p>
        @if($view==='list')
            <x-cms.table><x-slot name="head"><tr>@foreach(['Perangkat / Lokasi','Platform / Resolusi','Groups','Aktivasi / Koneksi','Terakhir terhubung','Tindakan'] as $label)<x-cms.table-header>{{ __($label) }}</x-cms.table-header>@endforeach</tr></x-slot>
                @forelse($devices as $device)
                    <x-cms.table-row wire:key="device-row-{{ $device->id }}">
                        <x-cms.table-cell><a href="{{ route('admin.devices.show',$device->public_id) }}" class="font-semibold text-blue-700">{{ $device->name }}</a><p class="mt-1 text-xs text-gray-500">{{ $device->location ?: __('Lokasi belum diisi') }}</p></x-cms.table-cell>
                        <x-cms.table-cell>{{ ucfirst($device->platform) }}<p class="text-xs text-gray-500">{{ $device->screen_width ? $device->screen_width.' x '.$device->screen_height : __('Belum dilaporkan') }} / {{ $device->orientation }}</p></x-cms.table-cell>
                        <x-cms.table-cell>{{ $device->groups->pluck('name')->implode(', ') ?: __('Tanpa Grup') }}</x-cms.table-cell>
                        <x-cms.table-cell><span class="capitalize">{{ __($device->status) }}</span><p class="mt-1 text-xs {{ $device->connectionStatus()==='Online'?'text-green-700':'text-gray-500' }}">{{ __($device->connectionStatus()) }}</p></x-cms.table-cell>
                        <x-cms.table-cell>{{ $device->last_seen_at?->setTimezone($timezone)->format('d M Y H:i:s') ?? __('Belum pernah terhubung') }}</x-cms.table-cell>
                        <x-cms.table-cell>@include('livewire.devices.actions')</x-cms.table-cell>
                    </x-cms.table-row>
                @empty<x-cms.empty-state colspan="6" message="Belum ada perangkat. Klik Tambah Perangkat untuk memulai." />@endforelse
            </x-cms.table>
        @else
            <div class="grid gap-4 md:grid-cols-2 2xl:grid-cols-3">
                @forelse($devices as $device)
                    <x-cms.card wire:key="device-card-{{ $device->id }}">
                        <div class="flex items-start justify-between gap-3"><a href="{{ route('admin.devices.show',$device->public_id) }}" class="truncate text-lg font-semibold text-gray-900">{{ $device->name }}</a><x-cms.badge :color="$device->connectionStatus()==='Online'?'green':'gray'">{{ __($device->connectionStatus()) }}</x-cms.badge></div>
                        <dl class="my-4 space-y-1 text-xs text-gray-500"><div>{{ ucfirst($device->platform) }} / {{ $device->screen_width ? $device->screen_width.' x '.$device->screen_height : __('Resolusi belum dilaporkan') }} / {{ $device->orientation }}</div><div>{{ __('Lokasi:') }} {{ $device->location ?: '-' }}</div><div>{{ __('Groups:') }} {{ $device->groups->pluck('name')->implode(', ') ?: __('Belum ada') }}</div><div class="capitalize">{{ __('Activation:') }} {{ __($device->status) }}</div><div>{{ __('Terakhir terhubung:') }} {{ $device->last_seen_at?->setTimezone($timezone)->format('d M Y H:i:s') ?? __('Belum pernah terhubung') }}</div></dl>
                        @include('livewire.devices.actions')
                    </x-cms.card>
                @empty<x-cms.card><p class="text-sm text-gray-500">{{ __('Belum ada perangkat. Klik Tambah Perangkat untuk memulai.') }}</p></x-cms.card>@endforelse
            </div>
        @endif
        <div class="my-4">{{ $devices->links() }}</div>
        @include('livewire.devices.groups')
    @endif
    @include('livewire.devices.form')
</div>
