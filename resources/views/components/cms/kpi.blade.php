@props(['label', 'value', 'detail' => '', 'icon' => 'monitor'])
<div class="dashboard-card">
    <div class="flex items-center gap-2.5">
        <span class="workspace-mark !h-8 !w-8"><x-studio-icon :name="$icon" /></span>
        <h2 class="text-sm font-medium leading-snug text-slate-700">{{ $label }}</h2>
    </div>
    <p class="dashboard-kpi-value mt-4 font-semibold text-slate-950 tabular-nums" data-kpi="{{ $label }}">{{ number_format($value) }}</p>
    @if ($detail !== '')<p class="mt-1.5 text-xs leading-relaxed text-slate-600">{{ $detail }}</p>@endif
</div>
