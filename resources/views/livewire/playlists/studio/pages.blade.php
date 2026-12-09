<div class="flex items-center justify-between gap-2 px-3 pb-2 pt-3">
    <div class="flex min-w-0 items-center gap-2">
        <x-studio-icon name="page" class="studio-accent" />
        <h2 class="text-sm font-semibold">{{ __('Pages') }}</h2>
        <span class="rounded-full bg-violet-100 px-2 py-0.5 text-xs font-medium text-violet-900">{{ $pages->count() }}</span>
    </div>
    @can('playlists.edit')
        <button type="button" @click="addPage()" :disabled="busy || !!gesture" wire:loading.attr="disabled" class="studio-button !px-2" title="{{ __('Tambah Page') }}" aria-label="{{ __('Tambah Page') }}"><x-studio-icon name="plus" /></button>
    @endcan
</div>

<div class="max-h-[38dvh] space-y-2 overflow-y-auto px-3 pb-3">
    @forelse ($pages as $page)
        <div wire:key="studio-page-{{ $page->id }}" class="studio-page-card {{ $page->id === $activePageId ? 'is-active' : '' }}">
            <button type="button" @click="selectPage({{ $page->id }})" :disabled="busy || !!gesture" wire:loading.attr="disabled" aria-pressed="{{ $page->id === $activePageId ? 'true' : 'false' }}" class="flex w-full items-center gap-2.5 rounded-xl p-2 text-left">
                <span class="grid h-11 w-14 shrink-0 place-items-center overflow-hidden rounded-lg border border-violet-100 bg-white/80" aria-hidden="true">
                    <span class="grid place-items-center rounded text-white/75" style="width: min(42px, {{ 30 * $playlist->canvas_width / $playlist->canvas_height }}px); aspect-ratio: {{ $playlist->canvas_width }}/{{ $playlist->canvas_height }}; background-color: {{ $page->background_color ?: $playlist->background_color }}">
                        <x-studio-icon name="monitor" class="h-3 w-3 mix-blend-difference" />
                    </span>
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block truncate text-xs font-semibold" title="{{ $page->name }}">{{ $page->name }}</span>
                    <span class="mt-1 block text-[11px] studio-muted" x-text="pageDurationLabel({{ $page->id }}, {{ $page->zones_count }})">{{ __('Otomatis ·') }} {{ $page->zones_count }} Window</span>
                </span>
            </button>
            @can('playlists.edit')
                <div class="flex items-center justify-between border-t studio-rule px-2.5 py-1">
                    <button type="button" class="py-1 text-xs font-medium studio-accent hover:underline" @click="editPageProperties({{ $page->id }})">{{ __('Pengaturan Page') }}</button>
                    <button type="button" wire:click="deletePage({{ $page->id }})" wire:confirm="{{ __('Hapus Page beserta semua Window di dalamnya?') }}" :disabled="busy || !!gesture || {{ $pages->count() <= 1 ? 'true' : 'false' }}" wire:loading.attr="disabled" class="rounded-md p-1 text-slate-600 hover:bg-red-100 hover:text-red-700 disabled:cursor-not-allowed disabled:opacity-30" title="{{ __('Hapus Page') }}" aria-label="Delete {{ $page->name }}"><x-studio-icon name="trash" /></button>
                </div>
            @endcan
        </div>
    @empty
        <p class="rounded-xl border border-dashed studio-rule studio-subtle p-3 text-xs studio-muted">{{ __('Belum ada Page.') }}</p>
    @endforelse
    @error('pages') <p class="text-xs text-red-700" role="alert">{{ $message }}</p> @enderror
</div>
