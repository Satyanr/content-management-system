@props(['used', 'limit', 'compact' => false])

@php
    $used = (int) $used;
    $remaining = max(0, $limit - $used);
    $isFull = $remaining === 0;
    $percent = $limit > 0 ? min(100, round($used / $limit * 100, 2)) : 100;
    $usageLabel = \App\Models\MediaAsset::formatSize($used).' dari '.number_format($limit / \App\Models\Company::BYTES_PER_GB).' GB';
@endphp

<div {{ $attributes->class($compact
    ? 'min-w-[9rem]'
    : 'dashboard-card rounded-2xl p-4 sm:p-5') }}>
    <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
        @unless ($compact)
            <h2 class="text-sm font-semibold text-slate-900">{{ __('Penyimpanan perusahaan') }}</h2>
        @endunless
        <span class="text-xs font-medium tabular-nums text-slate-700">{{ $usageLabel }}</span>
    </div>
    <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-slate-200" role="progressbar"
        aria-label="{{ __('Pemakaian penyimpanan') }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $percent }}"
        aria-valuetext="{{ $usageLabel }}">
        <div @class(['h-full rounded-full', 'bg-amber-600' => $isFull, 'bg-violet-600' => !$isFull])
            style="width: {{ $percent }}%"></div>
    </div>
    @unless ($compact)
        <p @class(['mt-2 text-xs', 'font-medium text-amber-800' => $isFull, 'text-slate-600' => !$isFull])>
            {{ $isFull ? __('Kuota penuh. Unggahan baru diblokir.') : __('Sisa :size', ['size' => \App\Models\MediaAsset::formatSize($remaining)]) }}
        </p>
    @endunless
</div>
