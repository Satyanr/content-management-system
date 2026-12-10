<div class="playlist-studio flex h-screen h-[100dvh] min-h-0 flex-col overflow-hidden"
    x-data="playlistStudio" data-user-id="{{ auth()->id() }}" data-width="{{ $playlist->canvas_width }}" data-height="{{ $playlist->canvas_height }}" data-playback-debug="{{ app()->environment(['local', 'testing']) ? '1' : '0' }}"
    @studio-playback-invalidated.window="invalidatePlayback()"
    @keydown.window="mediaShortcut($event); playbackKey($event)"
    @studio-editor-sync.window="syncEditor($event.detail.data)"
    @studio-select-window.window="requestSelection($event.detail.id)"
    @studio-canvas-resized.window="applyCanvas($event.detail.width, $event.detail.height)"
    @studio-saved.window="applyCanvas($event.detail.width, $event.detail.height); dirty = false"
    @keydown.ctrl.s.window.prevent="@can('playlists.edit') saveAll() @endcan" @keydown.meta.s.window.prevent="@can('playlists.edit') saveAll() @endcan"
    @keydown.escape.window="if (preview) closePreview()"
    @beforeunload.window="if (dirty || zoneDirty || mediaDirty || busy || gesture) { $event.preventDefault(); $event.returnValue = ''; }">
    <script type="application/json" x-ref="editorData">@json($editorData)</script>
    @include('livewire.playlists.studio.toolbar')

    <div class="flex shrink-0 flex-wrap items-center gap-x-4 gap-y-1 px-3 py-2 text-xs sm:px-5" role="status" aria-live="polite">
        <span wire:loading class="studio-accent">{{ __('Memperbarui Studio...') }}</span>
        <span wire:loading.remove class="min-w-0 break-words">
            @if (session()->has('success'))
                <span class="text-emerald-800">{{ session('success') }}</span>
            @else
                <span class="studio-muted">{{ $playlist->company->name }} &middot; {{ $pages->count() }} Page</span>
            @endif
        </span>
        <span x-cloak x-show="dirty || zoneDirty || mediaDirty" class="rounded-full bg-amber-100 px-2 py-0.5 font-medium text-amber-900">{{ __('Perubahan belum disimpan') }}</span>
        <span x-cloak x-show="busy" class="studio-accent">{{ __('Menyimpan perubahan...') }}</span>
        <div x-cloak x-show="error" class="feedback feedback-error" role="alert"><x-studio-icon name="alert" /><span x-text="error"></span></div>
        <span x-cloak x-show="extentX > width || extentY > height" class="text-amber-900">{{ __('Ada Window di luar kanvas. Perbesar kanvas atau pindahkan Window.') }}</span>
        <x-input-error :messages="$errors->first()" />
    </div>

    @can('devices.view')
        @livewire('playlists.playlist-device-sync-status', ['playlistId' => $playlist->id], key('playlist-device-sync-'.$playlist->id))
    @endcan

    <nav class="studio-mobile-tabs shrink-0 gap-1 px-3 pb-2" aria-label="{{ __('Panel Studio') }}">
        <button type="button" @click="mobilePanel = 'canvas'" :aria-pressed="mobilePanel === 'canvas'" class="studio-button min-w-0 flex-1"><x-studio-icon name="monitor" /> {{ __('Kanvas') }}</button>
        <button type="button" @click="mobilePanel = 'library'; showPages = true" :aria-pressed="mobilePanel === 'library'" class="studio-button min-w-0 flex-1"><x-studio-icon name="page" /> Page &amp; Media</button>
        <button type="button" @click="mobilePanel = 'properties'; showProperties = true" :aria-pressed="mobilePanel === 'properties'" class="studio-button min-w-0 flex-1"><x-studio-icon name="panel" /> {{ __('Inspektor') }}</button>
    </nav>

    <div class="studio-layout min-h-0 flex-1 gap-3 overflow-hidden px-3 pb-3 sm:px-4 sm:pb-4" :data-mobile-panel="mobilePanel" data-mobile-panel="canvas">
        <aside x-show="showPages" :style="{ width: leftWidth + 'px' }" class="studio-panel studio-library-panel shrink-0 overflow-y-auto" aria-label="{{ __('Playlist pages') }}">
            @include('livewire.playlists.studio.pages')
            <section class="border-t studio-rule p-3">@include('livewire.playlists.studio.library')</section>
        </aside>

        <main class="studio-stage flex min-h-0 min-w-0 flex-1 flex-col overflow-hidden" aria-label="{{ __('Canvas workspace') }}">
            <div class="flex shrink-0 flex-wrap items-center justify-between gap-2 border-b studio-rule px-3 py-2">
                <div class="flex min-w-0 items-center gap-2">
                    <x-studio-icon name="monitor" class="studio-accent" />
                    <div class="min-w-0">
                        <h1 class="truncate text-sm font-semibold">{{ $activePage?->name ?? __('Kanvas') }}</h1>
                        <button type="button" class="inline-flex items-center gap-1 text-left text-xs studio-muted hover:underline" @click="focusStudioProperty('canvasWidth')" aria-label="{{ __('Pengaturan Kanvas') }}" title="{{ __('Atur resolusi kanvas') }}"><x-studio-icon name="settings" class="h-3.5 w-3.5" /> {{ $playlist->canvas_width }} &times; {{ $playlist->canvas_height }} px</button>
                    </div>
                </div>
                <div class="flex items-center gap-1">
                    <button type="button" class="studio-button !px-2" aria-label="{{ __('Perkecil tampilan') }}" title="{{ __('Perkecil tampilan') }}" @click="zoom(-0.05)" :disabled="scale <= 0.25"><x-studio-icon name="minus" /></button>
                    <span class="w-10 text-center text-xs studio-muted tabular-nums" x-text="Math.round(scale * 100) + '%'"></span>
                    <button type="button" class="studio-button !px-2" aria-label="{{ __('Perbesar tampilan') }}" title="{{ __('Perbesar tampilan') }}" @click="zoom(0.05)" :disabled="scale >= 2"><x-studio-icon name="plus" /></button>
                    <button type="button" class="studio-button" :aria-pressed="fitMode" @click="fit()" title="{{ __('Sesuaikan kanvas dengan area kerja') }}"><x-studio-icon name="fit" /> {{ __('Fit') }}</button>
                </div>
            </div>

            <div x-ref="viewport" class="studio-workspace min-h-0 flex-1 overflow-auto p-4 sm:p-8" tabindex="0" aria-label="{{ __('Scrollable canvas') }}">
                <div class="flex min-h-full w-max min-w-full items-center justify-center">
                    <div class="relative shrink-0" :style="{ width: width * scale + 'px', height: height * scale + 'px' }">
                        <div x-show="!playbackMode" x-ref="canvas" @dragover="dragOver($event)" @drop="dropMedia($event)" @dragleave.self="dropGhost = null" @pointerdown.self="selectWindow(null)" class="studio-output absolute left-0 top-0 origin-top-left overflow-hidden"
                            :style="{ width: width + 'px', height: height + 'px', transform: 'scale(' + scale + ')', backgroundImage: gridEnabled ? 'linear-gradient(#9a85ca50 1px, transparent 1px), linear-gradient(90deg, #9a85ca50 1px, transparent 1px)' : 'none', backgroundSize: gridSize + 'px ' + gridSize + 'px' }"
                            style="background-color: {{ $playlist->background_color }}" aria-label="{{ __('Playlist output canvas') }}">
                            @include('livewire.playlists.studio.windows', ['interactive' => true])
                            <div x-cloak x-show="dropGhost" class="pointer-events-none absolute border-2 border-dashed border-violet-300 bg-violet-500/30" :style="dropGhost ? { left: dropGhost.x + 'px', top: dropGhost.y + 'px', width: dropGhost.width + 'px', height: dropGhost.height + 'px', zIndex: 2000000 } : {}"></div>
                        </div>
                        <div x-show="playbackMode" x-ref="inlinePlayback" wire:ignore class="studio-output absolute inset-0 z-30 overflow-hidden"></div>
                        <div x-show="!playbackMode">@include('livewire.playlists.studio.empty-canvas')</div>
                        @can('playlists.edit')
                            @foreach (['e' => 'right: -6px; top: 25%; width: 12px; height: 50%; cursor: ew-resize', 's' => 'bottom: -6px; left: 25%; height: 12px; cursor: ns-resize', 'se' => 'right: -6px; bottom: -6px; width: 14px; height: 14px; cursor: nwse-resize'] as $handle => $style)
                                <button type="button" x-show="advanced && !playbackMode" @pointerdown="startCanvas($event, '{{ $handle }}')" :disabled="busy" class="absolute z-20 touch-none rounded border border-violet-700 bg-violet-300 hover:bg-violet-400" style="{{ $style }}" title="Ubah resolusi kanvas {{ $handle }}" aria-label="Resize canvas {{ $handle }}"></button>
                            @endforeach
                        @endcan
                    </div>
                </div>
            </div>

            <footer class="flex shrink-0 flex-wrap items-center justify-between gap-2 border-t studio-rule px-3 py-2 text-xs">
                <button type="button" @click="timelineOpen = !timelineOpen" :aria-pressed="timelineOpen" :aria-expanded="timelineOpen" class="studio-button"><x-studio-icon name="clock" /> {{ __('Timeline') }} <span x-text="timelineOpen ? @js(__('− Tutup')) : @js(__('+ Buka'))"></span></button>
                <span x-cloak x-show="gesture" class="studio-accent" x-text="gesture?.type === 'canvas' ? width + ' × ' + height + ' px' : (zoneForm ? 'X ' + zoneForm.x + ' Y ' + zoneForm.y + ' / ' + zoneForm.width + ' × ' + zoneForm.height + ' px' : '')"></span>
                <button type="button" @click="advanced = !advanced" :aria-pressed="advanced" :aria-expanded="advanced" class="studio-button"><x-studio-icon name="settings" /> {{ __('Lanjutan') }}</button>
            </footer>
            <div x-cloak x-show="timelineOpen" class="studio-inline-timeline max-h-[46dvh] shrink-0 overflow-y-auto">@include('livewire.playlists.studio.timeline', ['inPreview' => false])</div>
        </main>

        <aside x-show="showProperties" :style="{ width: rightWidth + 'px' }" class="studio-panel studio-properties-panel shrink-0 overflow-y-auto" aria-label="{{ __('Inspektor Window dan Media') }}">
            <header class="sticky top-0 z-10 space-y-3 border-b studio-rule bg-white px-3 py-3">
                <div class="grid grid-cols-2 gap-1 rounded-lg studio-subtle p-1" role="group" aria-label="{{ __('Pengaturan Window dan Media') }}">
                    <button type="button" @click="inspectorTab = 'window'" :aria-pressed="inspectorTab === 'window'" class="studio-button justify-center"><x-studio-icon name="layers" /> Window</button>
                    <button type="button" @click="inspectorTab = 'media'" :aria-pressed="inspectorTab === 'media'" class="studio-button justify-center"><x-studio-icon name="image" /> Media</button>
                </div>
                <label class="studio-label block" x-show="Object.keys(zones).length">{{ __('Window aktif') }}
                    <select x-effect="$el.value = selectedZoneId ?? ''" @change="selectWindow(Number($event.target.value) || null); $event.target.value = selectedZoneId ?? ''" class="studio-input mt-1">
                        <option value="">{{ __('Pilih Window') }}</option>
                        @foreach ($activePage?->zones ?? [] as $zone)
                            <option wire:key="inspector-window-{{ $zone->id }}" value="{{ $zone->id }}">{{ $zone->name }}</option>
                        @endforeach
                    </select>
                </label>
            </header>
            <div class="p-3 sm:p-4">
                <p x-show="!selectedZoneId" class="rounded-xl border border-dashed studio-rule studio-subtle p-3 text-xs leading-relaxed studio-muted">{{ __('Pilih Window di kanvas atau dari daftar di atas.') }}</p>
                <section x-cloak x-show="inspectorTab === 'window' && selectedZoneId">
                    @include('livewire.playlists.studio.window-properties')
                    <button type="button" @click="advanced = !advanced" :aria-pressed="advanced" class="studio-button mt-3 w-full justify-center min-[980px]:!hidden"><x-studio-icon name="settings" /> {{ __('Opsi lanjutan') }}</button>
                </section>
                <section x-cloak x-show="inspectorTab === 'media' && selectedZoneId">
                    <p x-show="!selectedMediaId" class="rounded-xl border border-dashed studio-rule studio-subtle p-3 text-xs studio-muted">{{ __('Tambahkan media dari pustaka ke Window ini.') }}</p>
                    @include('livewire.playlists.studio.file-window')
                    @include('livewire.playlists.studio.media-properties')
                </section>
            </div>
        </aside>
    </div>

    @include('livewire.playlists.studio.properties')
    @include('livewire.playlists.studio.playback-preview')
</div>
