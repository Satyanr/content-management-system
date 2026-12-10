@php $inPreview = $inPreview ?? false; @endphp
<section wire:ignore class="flex shrink-0 flex-col overflow-hidden border-t studio-rule studio-subtle" aria-label="{{ $inPreview ? 'Preview' : 'Editor' }} timeline">
    <div class="space-y-2 px-3 py-2">
        @include('livewire.playlists.studio.playback-controls')
        <div class="flex flex-wrap items-center gap-3 text-xs studio-muted">
            @if ($inPreview)
                <button type="button" @click="timelineOpen = !timelineOpen" :aria-expanded="timelineOpen" class="studio-accent" x-text="timelineOpen ? 'Sembunyikan timeline' : 'Tampilkan timeline'"></button>
            @endif
            <button type="button" @click="tracksOpen = !tracksOpen" :aria-expanded="tracksOpen" class="studio-accent">{{ __('Urutan tiap Window') }}</button>
            <label>{{ __('Zoom') }} <input type="range" min="8" max="100" step="2" x-model.number="timelineZoom" aria-label="{{ __('Timeline zoom') }}" class="w-24 align-middle"></label>
            @if (!$inPreview)<label>{{ __('Tinggi') }} <input type="range" min="140" max="360" step="10" x-model.number="timelineHeight" aria-label="{{ __('Timeline height') }}" class="w-20 align-middle"></label>@endif
            <button type="button" @click="loadPlayback()" :disabled="busy || loadingPlayback" class="studio-accent disabled:opacity-40">{{ __('Muat ulang timeline tersimpan') }}</button>
            <span x-cloak x-show="playbackStale" class="text-amber-800">{{ __('Data tersimpan berubah') }}</span>
            <button type="button" x-cloak x-show="playbackMode && !preview" @click="stopPlayback()" class="studio-accent">{{ __('Kembali ke editor') }}</button>
        </div>
        <div x-cloak x-show="audioBlocked" class="flex flex-wrap items-center gap-2 text-xs text-amber-800" role="alert">{{ __('Browser blocked playback/audio.') }}
            <button type="button" @click="muted = true; updateAudio(); playPlayback()" class="studio-button">{{ __('Play muted') }}</button>
            <button type="button" @click="muted = false; updateAudio(); playPlayback()" class="studio-button">{{ __('Enable Audio') }}</button>
        </div>
        <div x-cloak x-show="playbackError" class="feedback feedback-error" role="alert"><x-studio-icon name="alert" /><span x-text="playbackError"></span></div>
    </div>
    <div x-show="timelineOpen" :style="{ height: {{ $inPreview ? '200' : 'timelineHeight' }} + 'px' }" class="overflow-auto border-t studio-rule"
        @scroll="timelineScroll = $el.scrollLeft; timelineViewport = $el.clientWidth">
        <div class="relative min-h-full touch-none" :style="{ width: Math.max(1, playback.total * timelineScale()) + 'px' }"
            @pointerdown="timelinePointer($event)" role="slider" tabindex="0" aria-label="{{ __('Seek playlist time') }}" aria-valuemin="0" :aria-valuemax="playback.total" :aria-valuenow="playback.time">
            <div class="relative h-6 border-b studio-rule text-[10px] studio-muted">
                <template x-for="tick in rulerTicks()" :key="tick"><span class="absolute top-0 h-full border-l border-violet-200 pl-1" :style="{ left: tick * timelineScale() + 'px' }" x-text="formatTime(tick)"></span></template>
            </div>
            <div class="relative h-8 border-b studio-rule">
                <template x-for="page in playbackManifest?.pages || []" :key="page.id"><div class="absolute top-1 h-6 truncate rounded border px-2 text-xs" :class="playback.page?.id === page.id ? 'border-violet-400 bg-violet-100 text-violet-950' : 'border-violet-100 bg-white text-slate-700'" :style="{ left: page.start * timelineScale() + 'px', width: Math.max(1, page.duration * timelineScale() - 2) + 'px' }" :title="page.name + ' / ' + page.duration + 's'" x-text="page.name + ' / ' + page.duration + 's'"></div></template>
            </div>
            <div x-show="tracksOpen">
                <template x-for="track in timelineTracks()" :key="track.zone.id">
                    <div class="relative border-b studio-rule" :style="{ height: collapsedTracks[track.zone.id] ? '24px' : '54px' }">
                        <button type="button" @pointerdown.stop @click.stop="collapsedTracks[track.zone.id] = !collapsedTracks[track.zone.id]" class="sticky left-0 z-10 block max-w-48 truncate bg-white/95 px-2 text-[10px] text-slate-700" :title="track.zone.name" x-text="track.zone.name + (track.zone.visible ? '' : ' / Hidden')"></button>
                        <div x-show="!collapsedTracks[track.zone.id]">
                            <template x-for="segment in track.segments" :key="segment.key"><div class="absolute top-5 h-7 overflow-hidden rounded border px-1 text-[10px] leading-6 text-slate-900" :class="isActiveSegment(segment, track.zone.id) ? 'border-violet-400 bg-violet-200' : segment.item.type === 'image' ? 'border-violet-200 bg-violet-100' : 'border-slate-200 bg-slate-100'" :style="{ left: segment.start * timelineScale() + 'px', width: Math.max(1, segment.duration * timelineScale() - 2) + 'px' }" :title="segment.item.title + ' / ' + durationLabel(segment.item)" x-text="segment.item.title + ' / ' + durationLabel(segment.item)"></div></template>
                            <span x-show="track.pending" class="absolute top-6 rounded border border-dashed border-amber-500 px-2 text-xs text-amber-800" :style="{ left: Math.max(timelineScroll, playback.page.start * timelineScale()) + 'px' }">{{ __('Auto video: Loading metadata / Unknown length') }}</span>
                            <span x-show="!track.pending && !track.segments.length" class="sticky left-2 text-[10px] text-slate-500">{{ __('Empty, unknown media, or outside visible time range') }}</span>
                        </div>
                    </div>
                </template>
            </div>
            <div class="pointer-events-none absolute inset-y-0 z-20 border-l-2 border-violet-600" :style="{ left: playback.time * timelineScale() + 'px' }"><span class="absolute -left-1 top-0 h-3 w-2 rounded-b bg-violet-600"></span></div>
        </div>
    </div>
</section>
