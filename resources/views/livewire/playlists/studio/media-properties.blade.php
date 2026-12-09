<template x-if="mediaForm && selectedMediaId">
    <form @submit.prevent="saveMedia()" @input="mediaDirty = true" class="mt-4 space-y-3 border-t studio-rule pt-4">
        <h2 class="text-sm font-semibold studio-accent">{{ __('Tampilan media') }}</h2>
        <fieldset :disabled="!canEdit || !canMedia || busy || !!gesture" class="space-y-3">
            <label class="studio-label block">{{ __('Zoom') }} <span x-text="Math.round(mediaForm.scale * 100) + '%'"></span><input aria-label="{{ __('Zoom media') }}" type="range" min="1" max="5" step="0.05" x-model.number="mediaForm.scale" class="mt-2 w-full"></label>
            <label class="studio-label block">{{ __('Geser horizontal') }} <span x-text="mediaForm.offset_x + '%'"></span><input aria-label="{{ __('Geser media horizontal') }}" type="range" min="-100" max="100" step="1" x-model.number="mediaForm.offset_x" class="mt-2 w-full"></label>
            <label class="studio-label block">{{ __('Geser vertikal') }} <span x-text="mediaForm.offset_y + '%'"></span><input aria-label="{{ __('Geser media vertikal') }}" type="range" min="-100" max="100" step="1" x-model.number="mediaForm.offset_y" class="mt-2 w-full"></label>
            <label class="studio-label block">{{ __('Tampilan media') }}<select x-model="mediaForm.fit_mode" @change="mediaFitChanged()" class="studio-input mt-1"><option value="contain">{{ __('Fit — tampil utuh') }}</option><option value="cover">{{ __('Fill / Crop — isi Window') }}</option><option value="stretch">{{ __('Stretch — regangkan') }}</option></select></label>
            <label class="flex items-center gap-2 text-xs"><input type="checkbox" x-model="mediaForm.keep_aspect_ratio" @change="if (!mediaForm.keep_aspect_ratio) mediaForm.fit_mode = 'stretch'; else if (mediaForm.fit_mode === 'stretch') mediaForm.fit_mode = 'contain'" class="rounded text-violet-700 focus:ring-violet-500">{{ __('Jaga rasio media') }}</label>
            <div class="grid grid-cols-2 gap-2"><button type="button" @click="resetMedia()" title="{{ __('Reset Media / Fit ke Window (Alt+R atau Alt+F)') }}" class="studio-button justify-center">Reset / Fit</button><button type="submit" class="studio-button justify-center primary">{{ __('Simpan Media') }}</button></div>
            <button type="button" x-show="mediaDirty" @click="mediaDirty = false; syncMediaSelection()" class="studio-button w-full justify-center">{{ __('Batalkan perubahan media') }}</button>
        </fieldset>
    </form>
</template>
