@php
    $workspaceService = app(\App\Services\WorkspaceService::class);
    $workspaceCompanyId = $workspaceService->companyId();
    $isSuperAdmin = auth()->user()->hasRole('super-admin');
    $company = $workspaceService->company();
@endphp
<div class="flex min-w-0 sm:justify-end">
    @if ($isSuperAdmin)
        <form method="POST" action="{{ route('admin.workspace.change') }}" class="w-full sm:max-w-64">
            @csrf
            <label class="sr-only" for="workspace-company">{{ __('Workspace aktif') }}</label>
            <select id="workspace-company" name="company_id" onchange="this.form.submit()" class="min-h-10 w-full rounded-xl border-violet-100 bg-white text-sm text-slate-800 focus:border-violet-500 focus:ring-violet-500">
                <option value="">{{ __('Semua Perusahaan') }}</option>
                @foreach (\App\Models\Company::query()->orderBy('name')->get() as $item)<option value="{{ $item->id }}" @selected((int) $workspaceCompanyId === (int) $item->id)>{{ $item->name }} / {{ $item->code }}</option>@endforeach
            </select>
        </form>
    @else
        <div class="flex min-h-10 min-w-0 items-center gap-2 rounded-xl border border-violet-100 bg-white px-3 text-sm"><x-studio-icon name="building" class="text-violet-700"/><span class="truncate text-slate-700">{{ $company?->name ?? __('Tanpa perusahaan') }}</span><span class="shrink-0 text-xs {{ $company?->is_active ? 'text-emerald-700' : 'text-red-700' }}">{{ $company?->is_active ? __('Aktif') : __('Nonaktif') }}</span></div>
    @endif
</div>
