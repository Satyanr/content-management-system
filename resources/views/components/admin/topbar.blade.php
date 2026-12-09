<header class="admin-topbar">
    <div class="flex min-h-[4.25rem] flex-wrap items-center justify-between gap-2 px-4 py-2.5 sm:px-6 lg:px-8">
        <div class="flex min-w-0 items-center gap-3">
            <button x-ref="sidebarToggle" type="button" @click="toggleSidebar()" aria-label="{{ __('Buka/tutup navigasi') }}" aria-controls="admin-sidebar" :aria-expanded="desktop ? !sidebarCollapsed : mobileOpen" title="{{ __('Buka/tutup navigasi') }}" class="workspace-button !px-2.5"><x-studio-icon name="menu" class="h-5 w-5"/></button>
            <nav aria-label="{{ __('Breadcrumb') }}" class="min-w-0 text-sm"><span class="hidden text-slate-500 sm:inline">CMS <span class="mx-2 text-violet-400">/</span></span><span class="font-semibold text-slate-800">{{ $currentPage }}</span></nav>
        </div>
        <div class="order-2 flex items-center gap-2">
            <x-website-language />
            <button type="button" @click="$dispatch('cms-guide-open')" title="{{ __('Buka panduan penggunaan') }}" aria-label="{{ __('Bantuan') }}" class="workspace-button !border-transparent !px-2.5"><x-studio-icon name="help" class="h-5 w-5 text-violet-700"/></button>
            <div x-data="{ open: false }" class="relative" @click.outside="open = false" @keydown.escape.stop="open = false; $refs.account.focus()">
                <button x-ref="account" type="button" @click="open = !open" :aria-expanded="open" aria-controls="account-menu" aria-label="{{ __('Menu akun') }}" class="workspace-button !gap-2 !border-transparent !p-1.5"><span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-violet-100 text-sm font-semibold text-violet-900">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span><span class="hidden max-w-32 truncate text-sm text-slate-700 xl:block">{{ auth()->user()->name }}</span><x-studio-icon name="chevron" class="text-violet-700"/></button>
                <div id="account-menu" x-cloak x-show="open" class="absolute right-0 z-30 mt-2 w-56 rounded-xl border border-slate-200 bg-white p-2 shadow-lg">
                    <p class="truncate border-b border-slate-100 px-3 py-3 text-sm font-medium text-slate-700">{{ auth()->user()->name }}</p>
                    <a href="{{ route('admin.profile') }}" class="block rounded-lg px-3 py-3 text-sm text-slate-700 hover:bg-slate-50">{{ __('Profil saya') }}</a>
                    <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="w-full rounded-lg px-3 py-3 text-left text-sm text-red-700 hover:bg-red-50">{{ __('Keluar') }}</button></form>
                </div>
            </div>
        </div>
        <div class="order-3 w-full sm:order-1 sm:w-auto sm:flex-1 sm:pr-2"><x-admin.company-indicator/></div>
    </div>
</header>
