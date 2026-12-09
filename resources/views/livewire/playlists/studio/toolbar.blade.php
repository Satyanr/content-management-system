<header class="studio-header shrink-0">
    <div class="flex flex-wrap items-center gap-3 px-3 py-2.5 sm:px-5">
        <div class="flex min-w-0 flex-[1_1_15rem] items-center gap-2.5">
            <a href="{{ route('admin.playlists.index') }}" class="studio-button !min-h-9 !px-2.5" title="{{ __('Kembali ke Playlist') }}" aria-label="{{ __('Kembali ke Playlist') }}" @click="if ((dirty || zoneDirty || mediaDirty || busy || gesture) && !confirm(@js(__('Keluar tanpa menyimpan perubahan?')))) $event.preventDefault()"><x-studio-icon name="back" /></a>
            <span class="workspace-mark brand hidden sm:grid"><x-studio-icon name="layers" /></span>
            <div class="min-w-0 flex-1">
                <p class="px-1.5 text-xs font-medium studio-muted">Playlist Studio</p>
                <input aria-label="{{ __('Nama Playlist') }}" wire:model="name" @input="dirty = true" @cannot('playlists.edit') readonly @endcannot maxlength="150" class="block w-full min-w-0 truncate rounded-lg border-transparent bg-transparent px-1.5 py-0.5 text-base font-semibold tracking-tight text-slate-950 hover:bg-violet-50 focus:border-violet-400 focus:ring-violet-400" />
            </div>
        </div>
        <div class="ml-auto flex flex-wrap items-center justify-end gap-2">
            <x-website-language />
            <button x-ref="previewTrigger" type="button" class="studio-button !min-h-9" title="{{ __('Buka Pratinjau Playback') }}" @click="openPreview()"><x-studio-icon name="eye" /> {{ __('Pratinjau') }}</button>
            @can('playlists.edit')
                <button type="button" class="studio-button primary !min-h-9" @click="saveAll()" :disabled="busy || !!gesture" wire:loading.attr="disabled"><x-studio-icon name="save" /> {{ __('Simpan') }}</button>
            @else
                <span class="rounded-full bg-violet-100 px-2.5 py-1 text-xs font-medium text-violet-900">{{ __('Hanya lihat') }}</span>
            @endcan
            <button type="button" @click="$dispatch('cms-guide-open')" aria-label="{{ __('? Bantuan') }}" title="{{ __('Panduan Studio') }}" class="studio-button !min-h-9 !px-2.5"><x-studio-icon name="help" /></button>
        </div>
    </div>

    <div x-cloak x-show="advanced" class="flex max-h-[25dvh] flex-wrap items-center justify-between gap-2 overflow-y-auto border-t studio-rule px-3 py-2 text-xs sm:px-5">
        <div class="flex flex-wrap items-center gap-2.5">
            <label class="flex items-center gap-1.5 studio-muted"><input type="checkbox" x-model="snapEdges" class="rounded text-violet-700 focus:ring-violet-500"> {{ __('Tempel ke tepi') }}</label>
            <label class="flex items-center gap-1.5 studio-muted"><input type="checkbox" x-model="gridEnabled" class="rounded text-violet-700 focus:ring-violet-500"> {{ __('Kisi') }}</label>
            <input aria-label="{{ __('Grid size in output pixels') }}" title="{{ __('Ukuran kisi (px)') }}" type="number" min="1" max="1000" x-model.number="gridSize" class="studio-input !w-16 !py-1 !text-xs">
            <button type="button" class="studio-button" @click="focusStudioProperty('canvasWidth')"><x-studio-icon name="monitor" /> {{ __('Pengaturan kanvas') }}</button>
        </div>
        <div class="hidden flex-wrap items-center gap-2 min-[980px]:flex">
            <button type="button" class="studio-button" :aria-pressed="showPages" @click="showPages = !showPages"><x-studio-icon name="page" /> Page &amp; Media</button>
            <button type="button" class="studio-button" :aria-pressed="showProperties" @click="showProperties = !showProperties"><x-studio-icon name="panel" /> {{ __('Inspektor') }}</button>
            <label class="flex items-center gap-2 studio-muted" x-show="showPages">{{ __('Lebar kiri') }}<input aria-label="{{ __('Panel kiri width') }}" type="range" min="200" max="300" x-model.number="leftWidth" class="w-16"></label>
            <label class="flex items-center gap-2 studio-muted" x-show="showProperties">{{ __('Lebar kanan') }}<input aria-label="{{ __('Panel kanan width') }}" type="range" min="260" max="360" x-model.number="rightWidth" class="w-16"></label>
        </div>
    </div>
</header>
