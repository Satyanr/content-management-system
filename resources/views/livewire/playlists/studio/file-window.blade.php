<label class="studio-label block" x-show="selectedMediaId">{{ __('Media dalam Window') }}
    <select x-effect="$el.value = selectedMediaId ?? ''" @change="selectMedia(Number($event.target.value)); $event.target.value = selectedMediaId ?? ''" class="studio-input mt-1">
        @foreach ($activePage?->zones ?? [] as $zone)
            @foreach ($zone->items as $item)
                <option wire:key="media-option-{{ $item->id }}" value="{{ $item->id }}" x-show="selectedZoneId === {{ $zone->id }}" :disabled="selectedZoneId !== {{ $zone->id }}">
                    {{ $loop->iteration }}. {{ auth()->user()->can('media.view') ? ($item->mediaAsset?->title ?? __('Media tidak tersedia')) : 'Media' }}
                </option>
            @endforeach
        @endforeach
    </select>
</label>

@foreach ($activePage?->zones ?? [] as $zone)
    @foreach ($zone->items as $item)
        <details x-cloak x-show="selectedMediaId === {{ $item->id }}" wire:key="media-options-{{ $item->id }}" class="mt-3 rounded-lg border studio-rule studio-subtle px-3 py-2 text-xs">
            <summary class="cursor-pointer font-semibold">{{ __('Durasi, putaran & urutan') }}</summary>
            <div class="mt-3 space-y-3">
                <div class="flex flex-wrap gap-x-3 gap-y-1 studio-muted">
                    <span x-text="fileDurationLabel({{ $item->id }})">{{ $item->duration_seconds !== null ? $item->duration_seconds.'s' : ($item->mediaAsset?->type === 'image' ? '10s' : __('Ikuti video')) }}</span>
                    <span>{{ $item->max_plays ? __(':count putaran per Player', ['count' => $item->max_plays]) : __('Selalu ulangi') }}</span>
                </div>
                <p x-cloak x-show="fileExceedsPage({{ $item->id }})" class="text-amber-800">{{ __('Durasi item lebih panjang dari Page. Pemutaran mungkin terpotong dan tidak dihitung selesai.') }}</p>
                @can('playlists.edit')
                    <div>
                        <label class="studio-label" for="duration-{{ $item->id }}">{{ __('Durasi (detik)') }}</label>
                        <div class="mt-1 flex flex-wrap items-center gap-1">
                            <input id="duration-{{ $item->id }}" x-init="if (durationDrafts[{{ $item->id }}] === undefined) durationDrafts[{{ $item->id }}] = {{ $item->duration_seconds ?? ($item->mediaAsset?->type === 'image' ? 10 : "''") }}" type="number" min="1" max="86400" :value="durationDrafts[{{ $item->id }}] ?? ''" @input="durationDrafts[{{ $item->id }}] = $event.target.value" placeholder="{{ __('Auto') }}" class="studio-input !w-20 !py-1">
                            <button type="button" @click="saveDuration({{ $zone->id }}, {{ $item->id }})" :disabled="busy" class="studio-button !px-2">{{ __('Simpan durasi') }}</button>
                            @if ($item->mediaAsset?->type === 'video')
                                <button type="button" @click="saveDuration({{ $zone->id }}, {{ $item->id }}, true)" :disabled="busy" class="studio-button !px-2">{{ __('Ikuti video') }}</button>
                            @endif
                        </div>
                    </div>
                    <label class="studio-label block">{{ __('Jumlah putaran (0 = selalu ulangi)') }}
                        <input type="number" min="0" max="1000000000" value="{{ $item->max_plays }}" :disabled="busy" @change="perform(() => $wire.updateItemLimit(pageId, {{ $zone->id }}, {{ $item->id }}, Number($event.target.value)), {refreshForm:false})" class="studio-input mt-1" aria-label="Jumlah Putaran item {{ $item->id }}">
                    </label>
                    <div class="flex flex-wrap gap-1">
                        <button type="button" @click="moveItem({{ $zone->id }}, {{ $item->id }}, -1)" :disabled="busy || {{ $loop->first ? 'true' : 'false' }}" class="studio-button !px-2" title="{{ __('Putar lebih awal') }}">{{ __('Naik') }}</button>
                        <button type="button" @click="moveItem({{ $zone->id }}, {{ $item->id }}, 1)" :disabled="busy || {{ $loop->last ? 'true' : 'false' }}" class="studio-button !px-2" title="{{ __('Putar lebih akhir') }}">{{ __('Turun') }}</button>
                        <button type="button" @click="removeItem({{ $zone->id }}, {{ $item->id }})" :disabled="busy" class="studio-button !px-2 !text-red-700" title="{{ __('Keluarkan dari urutan tanpa menghapus file asli') }}">{{ __('Keluarkan') }}</button>
                    </div>
                @endcan
                @if (\Illuminate\Support\Facades\Route::has('admin.proof-of-play.index'))
                    @can('playback.view')
                        <a class="inline-block studio-accent hover:underline" href="{{ route('admin.proof-of-play.index') }}">{{ __('Laporan kuota per Player') }}</a>
                    @endcan
                @endif
            </div>
        </details>
    @endforeach
@endforeach
