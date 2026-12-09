<div class="mb-3 flex items-center gap-2">
    <x-studio-icon name="image" class="studio-accent" />
    <h2 class="text-sm font-semibold">{{ __('Pustaka Media') }}</h2>
</div>

@can('playlists.edit')
    <button type="button" @click="createWindow()" :disabled="busy || !pageId" class="studio-button mb-3 w-full justify-center">
        <x-studio-icon name="plus" /><span><span class="sr-only">+ </span>{{ __('Tambah Window Baru') }}</span>
    </button>
@endcan

@can('media.view')
    <div class="relative mb-2">
        <label class="sr-only" for="studio-search">{{ __('Cari media') }}</label>
        <x-studio-icon name="search" class="pointer-events-none absolute left-2.5 top-2.5 studio-muted" />
        <input id="studio-search" type="search" wire:model.live.debounce.300ms="mediaSearch" placeholder="{{ __('Cari gambar atau video') }}" maxlength="200" class="studio-input !pl-8 !text-xs" />
    </div>
    <label class="sr-only" for="studio-filter">{{ __('Jenis media') }}</label>
    <select id="studio-filter" wire:model.live="mediaType" class="studio-input mb-3 !text-xs">
        <option value="">{{ __('Gambar & video') }}</option><option value="image">{{ __('Gambar') }}</option><option value="video">{{ __('Video') }}</option>
    </select>

    <div class="space-y-2" wire:loading.class="opacity-50" wire:target="mediaSearch,mediaType,gotoPage">
        @forelse ($media as $asset)
            <article draggable="{{ auth()->user()->can('playlists.edit') ? 'true' : 'false' }}" @dragstart="startMedia($event, { id: {{ $asset->id }}, width: {{ (int) $asset->width }}, height: {{ (int) $asset->height }} })" @dragend="endMedia()" wire:key="studio-media-{{ $asset->id }}" class="min-w-0 rounded-xl border studio-rule studio-subtle p-2 {{ auth()->user()->can('playlists.edit') ? 'cursor-grab' : '' }}">
                <div class="flex min-w-0 items-center gap-2.5">
                    <div class="grid h-10 w-10 shrink-0 place-items-center overflow-hidden rounded-lg bg-violet-100 text-violet-800">
                        @if ($asset->type === 'image')
                            <img draggable="false" src="{{ $asset->url }}" alt="" loading="lazy" class="h-full w-full object-cover" />
                        @else
                            <x-studio-icon name="video" class="h-5 w-5" />
                        @endif
                    </div>
                    <div class="min-w-0">
                        <p class="truncate text-xs font-semibold" title="{{ $asset->title }}">{{ $asset->title }}</p>
                        <p class="mt-1 text-[11px] studio-muted">{{ $asset->type === 'image' ? __('Gambar') : __('Video') }} &middot; {{ $asset->size_formatted }}</p>
                    </div>
                </div>
                @can('playlists.edit')
                    <div class="mt-2 flex flex-wrap gap-1.5">
                        <button type="button" :disabled="busy || !pageId" @click="createMediaWindow({ id: {{ $asset->id }}, width: {{ (int) $asset->width }}, height: {{ (int) $asset->height }} })" title="{{ __('Tampil bersamaan dengan Window lain') }}" class="studio-button">
                            <x-studio-icon name="plus" /> {{ __('Buat Window Baru') }}
                        </button>
                        <button type="button" x-cloak x-show="selectedZoneId" :disabled="busy" @click="addMediaToSelected({{ $asset->id }})" title="{{ __('Diputar bergantian dalam urutan Window ini') }}" class="studio-button studio-accent">{{ __('Tambahkan ke Window Ini') }}</button>
                    </div>
                @endcan
            </article>
        @empty
            <p class="rounded-xl border border-dashed studio-rule studio-subtle p-4 text-xs studio-muted">{{ __('Belum ada media yang cocok. Ubah pencarian atau unggah file melalui menu Konten.') }}</p>
        @endforelse
    </div>
    @if ($media->hasPages())
        <div class="mt-3 flex flex-wrap items-center justify-between gap-2 text-xs">
            <button type="button" wire:click="previousPage('mediaPage')" @disabled($media->onFirstPage()) class="studio-button">{{ __('Sebelumnya') }}</button>
            <span class="studio-muted">{{ $media->currentPage() }}/{{ $media->lastPage() }}</span>
            <button type="button" wire:click="nextPage('mediaPage')" @disabled(!$media->hasMorePages()) class="studio-button">{{ __('Berikutnya') }}</button>
        </div>
    @endif
@else
    <p class="rounded-xl border studio-rule studio-subtle p-3 text-xs studio-muted">{{ __('Anda belum memiliki izin melihat media.') }}</p>
@endcan
