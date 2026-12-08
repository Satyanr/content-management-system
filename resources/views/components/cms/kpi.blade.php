@props(['label', 'value', 'detail' => '', 'icon' => 'monitor'])
<div class="dashboard-card">
    <div class="flex items-center justify-between gap-2">
        <h2 class="text-sm font-medium text-slate-700">{{ $label }}</h2>
        <span class="dashboard-icon"><x-studio-icon :name="$icon" class="h-5 w-5" /></span>
    </div>
    <p class="mt-2 text-3xl font-semibold tracking-tight text-slate-900 tabular-nums" data-kpi="{{ $label }}">{{ number_format($value) }}</p>
    @if ($detail !== '')<p class="mt-1.5 text-xs leading-relaxed text-slate-600">{{ $detail }}</p>@endif
</div>
