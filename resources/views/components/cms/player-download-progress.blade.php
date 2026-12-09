@props(['status'])
@php
    $phase = $status['phase'];
    $total = $status['total'] ?? 0;
    $received = $status['received'] ?? 0;
    $percent = $total > 0 ? (int) floor(100 * $received / $total) : 0;
    $label = __(match ($phase) {
        'downloading' => 'Mengunduh paket playlist',
        'preparing' => 'Memeriksa cache Player',
        'verifying' => 'Memverifikasi paket playlist',
        'failed' => 'Sinkronisasi gagal. Player akan mencoba lagi.',
        'ready' => 'Paket playlist siap',
        default => 'Menunggu Player mengambil pembaruan',
    });
@endphp
<div class="text-xs {{ $phase === 'failed' ? 'text-rose-700' : 'text-slate-600' }}">
    @if ($phase === 'downloading' && $total > 0)
        <div class="flex flex-wrap items-center justify-between gap-x-2">
            <span>{{ $label }}</span>
            <span class="font-semibold tabular-nums text-violet-700">{{ $percent }}%</span>
        </div>
        <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-violet-100" role="progressbar" aria-label="{{ $label }}" aria-valuemin="0" aria-valuemax="{{ $total }}" aria-valuenow="{{ $received }}" aria-valuetext="{{ $percent }}%">
            <div class="h-full rounded-full bg-violet-600 motion-safe:transition-[width]" style="width: {{ $percent }}%"></div>
        </div>
    @elseif (in_array($phase, ['preparing', 'verifying'], true))
        <span role="status" class="inline-flex items-center gap-2">
            <span class="h-3 w-3 rounded-full border-2 border-violet-200 border-t-violet-600 motion-safe:animate-spin" aria-hidden="true"></span>
            {{ $label }}
        </span>
    @else
        {{ $label }}
    @endif
</div>
