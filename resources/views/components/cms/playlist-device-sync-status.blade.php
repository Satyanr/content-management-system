@props(['playlistId', 'statuses' => [], 'compact' => false])
@php
    $devices = collect($statuses);
    $ready = $devices->where('phase', 'ready')->count();
    $downloads = $devices->where('phase', 'downloading');
    $summary = [
        'phase' => match (true) {
            $downloads->isNotEmpty() => 'downloading',
            $devices->contains('phase', 'verifying') => 'verifying',
            $devices->contains('phase', 'preparing') => 'preparing',
            $devices->contains('phase', 'failed') => 'failed',
            $ready === $devices->count() => 'ready',
            default => 'waiting',
        },
        'received' => $downloads->sum('received'),
        'total' => $downloads->sum('total'),
    ];
@endphp
<div class="rounded-xl border border-slate-200 bg-slate-50/80 {{ $compact ? 'px-3 py-2' : 'p-3' }}">
    <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
        <div class="flex shrink-0 items-center gap-2 text-xs font-semibold text-slate-800" aria-live="polite">
            <x-studio-icon name="device" class="h-4 w-4 text-violet-600" />
            {{ $devices->isEmpty() ? __('Belum ada Player yang ditugaskan') : __(':ready / :total Player siap', ['ready' => $ready, 'total' => $devices->count()]) }}
        </div>
        @if ($devices->isNotEmpty())
            <div class="min-w-[10rem] flex-1">
                <x-cms.player-download-progress :status="$summary" />
            </div>
        @endif
        <a href="{{ route('admin.playlists.assignment', $playlistId) }}" class="ml-auto text-xs font-semibold text-violet-700 hover:underline">{{ __('Kelola Player') }}</a>
    </div>
</div>
