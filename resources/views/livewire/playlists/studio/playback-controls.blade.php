<div class="flex flex-wrap items-center gap-2 text-xs" aria-label="{{ __('Playback controls') }}">
    <button type="button" @click="playPlayback()" :disabled="busy || loadingPlayback || !playback.total" class="studio-button primary" aria-label="{{ __('Putar') }}" title="{{ __('Putar') }}"><x-studio-icon name="play" /></button>
    <button type="button" @click="pausePlayback()" :disabled="playback.state !== 'Playing'" class="studio-button" aria-label="{{ __('Jeda') }}" title="{{ __('Jeda') }}"><x-studio-icon name="pause" /></button>
    <button type="button" @click="stopPlayback()" :disabled="!playback.total" class="studio-button" aria-label="{{ __('Stop') }}" title="{{ __('Stop') }}"><x-studio-icon name="stop" /></button>
    <button type="button" @click="restartPlayback()" :disabled="busy || !playback.total" class="studio-button" aria-label="{{ __('Ulangi') }}" title="{{ __('Ulangi') }}"><x-studio-icon name="replay" /></button>
    <button type="button" @click="pagePlayback(-1)" :disabled="!playback.total || playbackStale" class="studio-button" aria-label="{{ __('Sebelumnya') }}" title="{{ __('Previous Page') }}"><x-studio-icon name="back" /></button>
    <button type="button" @click="pagePlayback(1)" :disabled="!playback.total || playbackStale" class="studio-button" aria-label="{{ __('Berikutnya') }}" title="{{ __('Next Page') }}"><x-studio-icon name="arrow" /></button>
    <label class="flex items-center gap-1"><input type="checkbox" x-model="loopPlaylist" @change="setLoop()" class="rounded text-violet-700 focus:ring-violet-500">{{ __('Loop') }}</label>
    <label class="flex items-center gap-1"><input type="checkbox" x-model="muted" @change="updateAudio()" class="rounded text-violet-700 focus:ring-violet-500">{{ __('Mute') }}</label>
    <label class="flex items-center gap-1">{{ __('Volume') }}<input aria-label="{{ __('Playback volume') }}" type="range" min="0" max="1" step="0.05" x-model.number="volume" @input="updateAudio()" class="w-16"></label>
    <span class="tabular-nums studio-accent" x-text="formatTime(playback.time) + ' / ' + formatTime(playback.total)"></span>
    <span class="studio-muted" role="status" x-text="playbackStatus()"></span>
</div>
