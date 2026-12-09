<div x-cloak x-show="mobileOpen" @click="closeDrawer()" class="fixed inset-0 z-40 bg-violet-950/35 lg:hidden" aria-hidden="true"></div>
<aside id="admin-sidebar" x-ref="sidebar" :class="{ 'drawer-open': mobileOpen }" :role="mobileOpen ? 'dialog' : null" :aria-modal="mobileOpen ? 'true' : null" @keydown.tab="if (mobileOpen) trapDrawer($event)" class="admin-sidebar" aria-label="{{ __('Navigasi utama') }}">
    <div class="flex h-[4.25rem] shrink-0 items-center gap-3 border-b border-violet-100 px-4">
        <span class="workspace-mark brand"><x-studio-icon name="monitor" class="h-5 w-5"/></span>
        <span class="nav-label truncate text-sm font-semibold tracking-tight text-slate-950" title="{{ $cmsAppName }}">{{ $cmsAppName }}</span>
        <button type="button" @click="closeDrawer()" aria-label="{{ __('Tutup navigasi') }}" class="ml-auto rounded-lg p-3 text-violet-800 hover:bg-violet-100 lg:hidden"><x-studio-icon name="close"/></button>
    </div>
    <nav class="min-h-0 flex-1 overflow-y-auto px-3 py-5">
        <ul class="space-y-1">@foreach ($navGroups['dashboard'] as $item)<x-admin.nav-item :item="$item"/>@endforeach</ul>
        @if (count($navGroups['operational']))
            <p class="nav-label mb-2 mt-6 px-3 text-xs font-medium text-slate-600">{{ __('Operasional') }}</p>
            <ul class="space-y-1">@foreach ($navGroups['operational'] as $item)<x-admin.nav-item :item="$item"/>@endforeach</ul>
        @endif
        @if (count($navGroups['administration']))
            <div x-data="{ expanded: {{ collect($navGroups['administration'])->contains('active', true) ? 'true' : 'false' }} }" class="mt-5 border-t border-violet-100 pt-3">
                <button type="button" @click="if (compact) { expanded = true; toggleSidebar() } else { expanded = !expanded }" :aria-expanded="expanded || compact" aria-label="{{ __('Buka/tutup Administrasi') }}" title="{{ __('Administrasi') }}" class="admin-nav-link w-full"><x-studio-icon name="settings" class="h-5 w-5"/><span class="nav-label flex-1 text-left">{{ __('Administrasi') }}</span><x-studio-icon name="chevron" class="nav-label"/></button>
                <ul x-cloak x-show="expanded || compact" class="mt-2 space-y-1">@foreach ($navGroups['administration'] as $item)<x-admin.nav-item :item="$item"/>@endforeach</ul>
            </div>
        @endif
        @if (count($navGroups['custom']))<div class="mt-5 border-t border-violet-100 pt-4"><p class="nav-label mb-2 px-3 text-xs font-medium text-slate-600">{{ __('Menu lainnya') }}</p><ul class="space-y-1">@foreach ($navGroups['custom'] as $item)<x-admin.nav-item :item="$item"/>@endforeach</ul></div>@endif
    </nav>
</aside>
