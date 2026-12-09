<div>
    <x-cms.alert />
    @error('schedule')<p class="mb-4 rounded bg-red-50 p-3 text-sm text-red-700" role="alert">{{ $message }}</p>@enderror
    <div wire:loading class="mb-3 text-sm text-blue-600" role="status">{{ __('Updating Scheduler...') }}</div>
    @if (!$company)
        <x-cms.card><p class="text-amber-700">{{ __('Pilih workspace perusahaan untuk melihat atau mengelola jadwal.') }}</p></x-cms.card>
    @else
        <div class="mb-4 flex flex-wrap items-center gap-3">
            <x-cms.input aria-label="{{ __('Search schedules') }}" wire:model.live.debounce.350ms="search" placeholder="{{ __('Cari jadwal...') }}" class="max-w-xs" />
            <x-cms.select aria-label="{{ __('Filter Playlist') }}" wire:model.live="playlistFilter"><option value="">{{ __('Semua Playlist') }}</option>@foreach($playlists as $playlist)<option value="{{ $playlist->id }}">{{ $playlist->name }}</option>@endforeach</x-cms.select>
            <x-cms.select aria-label="{{ __('Filter status') }}" wire:model.live="activeFilter"><option value="">{{ __('Semua status') }}</option><option value="1">{{ __('Aktif') }}</option><option value="0">{{ __('Nonaktif') }}</option></x-cms.select>
            <x-cms.select aria-label="{{ __('Filter type') }}" wire:model.live="typeFilter"><option value="">{{ __('Semua jenis') }}</option><option value="once">{{ __('Sekali') }}</option><option value="weekly">{{ __('Mingguan') }}</option></x-cms.select>
            <div class="flex gap-2"><x-cms.button wire:click="$set('view', 'list')" :color="$view === 'list' ? 'primary' : 'secondary'">{{ __('List') }}</x-cms.button><x-cms.button wire:click="$set('view', 'weekly')" :color="$view === 'weekly' ? 'primary' : 'secondary'">{{ __('Mingguan') }}</x-cms.button></div>
            @can('scheduler.create')<x-cms.button wire:click="openCreate" wire:loading.attr="disabled">{{ __('+ Buat Jadwal') }}</x-cms.button>@endcan
        </div>
        @if (!$showModal) @include('livewire.scheduler.conflicts') @endif
        @if ($view === 'weekly')
            @include('livewire.scheduler.weekly')
        @else
            @include('livewire.scheduler.list')
            <div class="my-4">{{ $schedules->links() }}</div>
        @endif
        <div class="mt-6 grid gap-5 xl:grid-cols-2">
            <x-cms.card title="{{ __('Apa yang tayang pada waktu tertentu?') }}" :subtitle="__('Local time in :timezone', ['timezone' => $timezone])">
                <form wire:submit="inspectTime" class="flex flex-wrap items-start gap-3">
                    <x-cms.input aria-label="{{ __('Periksa tanggal dan waktu lokal') }}" type="datetime-local" wire:model="probeTime" name="probeTime" required />
                    <x-cms.button type="submit" wire:loading.attr="disabled">{{ __('Resolve') }}</x-cms.button>
                </form>
                @error('probeTime')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                @if ($at)
                    <div class="mt-4 rounded-lg bg-blue-50 p-4 text-sm text-blue-900">
                        <p class="font-semibold">{{ $playing?->playlist->name ?? __('Tidak ada Playlist terjadwal') }}</p>
                        <p>{{ $at->setTimezone($timezone)->format('Y-m-d H:i P') }}</p>
                        @if($playing)<p>{{ $playing->name }} {{ __('/ Prioritas') }} {{ $playing->priority }} {{ __('/ Schedule #') }}{{ $playing->id }}</p><p class="mt-1 text-xs">{{ __('Highest priority wins; equal priority uses the lowest Schedule ID.') }}</p>@endif
                    </div>
                @endif
                <p class="mt-3 text-xs text-gray-500">{{ __('During a repeated local hour, this lookup uses its first occurrence. Nonexistent local times are rejected.') }}</p>
            </x-cms.card>
            <x-cms.card title="{{ __('Tayangan 7 Hari Mendatang') }}" :subtitle="__('Company-wide playback and unscheduled periods / :timezone', ['timezone' => $timezone])">
                <div class="max-h-96 space-y-2 overflow-y-auto">
                    @foreach(array_slice($upcoming,0,$upcomingLimit) as $segment)
                        <div class="rounded border border-gray-200 p-3 text-xs">
                            <p class="font-semibold text-gray-800">{{ $segment['schedule']?->playlist->name ?? __('Tidak ada Playlist terjadwal') }}</p>
                            <p class="mt-1 text-gray-500">{{ $segment['start']->setTimezone($timezone)->format('D d M H:i P') }} - {{ $segment['end']->setTimezone($timezone)->format('D d M H:i P') }}</p>
                            @if($segment['schedule'])<p class="mt-1 text-gray-500">{{ $segment['schedule']->name }} {{ __('/ Prioritas') }} {{ $segment['schedule']->priority }}</p>@endif
                        </div>
                    @endforeach
                </div>
                @if(count($upcoming)>$upcomingLimit)<x-cms.button color="secondary" wire:click="showMoreUpcoming" class="mt-3">{{ __('Lihat lebih banyak (') }}{{ min($upcomingLimit,count($upcoming)) }}/{{ count($upcoming) }})</x-cms.button>@endif
            </x-cms.card>
        </div>
    @endif
    @include('livewire.scheduler.form')
    @if($detail)
        <x-cms.modal :show="true" title="{{ __('Detail Jadwal') }}" maxWidth="max-w-xl">
            <x-slot name="close"><button type="button" wire:click="closeDetails" aria-label="{{ __('Close details') }}">&times;</button></x-slot>
            <div class="space-y-2 p-5 text-sm text-gray-700">
                <h3 class="font-semibold">{{ $detail['name'] }}</h3><p>Playlist: {{ $detail['playlist'] }}</p>
                <p>{{ $detail['timezone'] }} {{ __('/ Prioritas') }} {{ $detail['priority'] }} / {{ $detail['is_active'] ? __('Active') : __('Inactive') }}</p>
                @if($detail['schedule_type']==='once')<p>{{ $detail['start'] }} - {{ $detail['end'] }}</p>
                @else <p>{{ $detail['start_date'] }} - {{ $detail['end_date'] ?: __('No end date') }}</p><p>{{ $detail['start_time'] }} - {{ $detail['end_time'] }} {{ __('/ ISO days') }} {{ implode(', ', $detail['weekdays']) }}</p>@endif
                @can('scheduler.edit')<x-cms.button wire:click="edit({{ $detail['id'] }})">{{ __('Ubah Jadwal') }}</x-cms.button>@endcan
            </div>
        </x-cms.modal>
    @endif
</div>
