<header class="sticky top-0 z-10 border-b border-slate-200/80 bg-white/90 px-4 py-4 backdrop-blur-md sm:px-6 lg:px-8">
    <div class="flex items-center justify-between gap-4">
        <div>
            <h1 class="text-lg font-semibold tracking-tight text-slate-900 sm:text-xl">@yield('title', 'Dashboard')</h1>
            @hasSection('subtitle')
                <p class="mt-0.5 text-sm text-slate-500">@yield('subtitle')</p>
            @endif
        </div>
        <div class="hidden items-center gap-2 text-sm text-slate-500 sm:flex">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" /></svg>
            {{ now()->format('l, d M Y') }}
        </div>
    </div>
</header>
