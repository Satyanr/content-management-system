<dialog wire:ignore.self x-ref="settingsDialog" aria-labelledby="studio-settings-title" class="studio-settings-dialog w-[calc(100%-2rem)] max-w-md overflow-y-auto rounded-2xl border border-violet-100 bg-white p-0 text-slate-900 shadow-xl backdrop:bg-slate-950/50">
<form @submit.prevent="if (await saveProperties()) $refs.settingsDialog.close()" @input="dirty = true" class="space-y-5 p-5 sm:p-6">
    <header class="flex items-center justify-between gap-3">
        <h2 id="studio-settings-title" class="text-lg font-semibold" x-text="settingsPanel === 'canvas' ? @js(__('Pengaturan Kanvas')) : @js(__('Pengaturan Page'))"></h2>
        <button type="button" class="studio-button" @click="$refs.settingsDialog.close()" aria-label="{{ __('Tutup pengaturan') }}">{{ __('Tutup') }}</button>
    </header>
    <fieldset x-show="settingsPanel === 'canvas'" :disabled="settingsPanel !== 'canvas' || !canEdit" class="space-y-4">
        <p class="text-xs studio-muted">{{ __('Ukuran asli dalam piksel. Zoom tampilan tidak mengubah resolusi output.') }}</p>
        <div class="grid grid-cols-2 gap-3">
            <label class="studio-label">{{ __('Width (px)') }}<input x-ref="canvasWidth" type="number" min="64" max="16384" required wire:model="canvasWidth" class="studio-input mt-1" /></label>
            <label class="studio-label">{{ __('Height (px)') }}<input type="number" min="64" max="16384" required wire:model="canvasHeight" class="studio-input mt-1" /></label>
        </div>
        <div class="grid grid-cols-2 gap-2">
            @foreach ([[1920,1080,'FHD'],[1080,1920,'Portrait'],[1920,384,'LED Banner'],[4864,512,'Ultra Wide']] as [$w,$h,$label])
                <button type="button" class="studio-button justify-center" @click="$wire.canvasWidth = {{ $w }}; $wire.canvasHeight = {{ $h }}; dirty = true" title="{{ $w }} &times; {{ $h }} px">{{ $label }}</button>
            @endforeach
        </div>
        <label class="studio-label block">{{ __('Warna latar') }}
            <div class="mt-2 flex items-center gap-2"><input aria-label="{{ __('Canvas color picker') }}" type="color" wire:model="backgroundColor" class="h-9 w-12 rounded border border-violet-200 bg-white" /><input aria-label="{{ __('Canvas background hex') }}" type="text" wire:model="backgroundColor" maxlength="7" class="studio-input" /></div>
        </label>
    </fieldset>
    @if ($activePage)
        <fieldset x-show="settingsPanel === 'page'" :disabled="settingsPanel !== 'page' || !canEdit" class="space-y-3">
            <label class="studio-label block">{{ __('Nama Page') }}<input x-ref="pageName" type="text" required maxlength="100" wire:model="pageName" class="studio-input mt-1" /></label>
            <p class="text-xs studio-muted">{{ __('Tiap Window mengulang urutan medianya sendiri. Jika ada beberapa Page, Studio beralih setelah semua Window menyelesaikan putaran pertama.') }}</p>
        </fieldset>
    @endif
    @if ($errors->any()) <p class="text-sm text-red-700" role="alert">{{ $errors->first() }}</p> @endif
    <p x-show="error" x-text="error" class="text-sm text-red-700" role="alert"></p>
    @can('playlists.edit') <button type="submit" wire:loading.attr="disabled" :disabled="busy || !!gesture" class="studio-button w-full justify-center primary"><x-studio-icon name="save" />{{ __('Simpan Pengaturan') }}</button> @endcan
</form>
</dialog>
