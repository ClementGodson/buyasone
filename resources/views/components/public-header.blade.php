<header class="bg-white" x-data="{ open: false }" x-on:livewire:navigating.window="open = false" x-on:keydown.escape.window="open = false">
    <div class="mx-auto flex h-16 max-w-[1500px] items-center justify-between px-5 sm:px-8">
        <a href="/" wire:navigate class="flex items-center gap-2 font-bold tracking-tight text-slate-800" aria-label="BuyAsOne home">
            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#f56335] text-white"><svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="3"/><path d="M3 20v-2a6 6 0 0 1 12 0v2M16 5a3 3 0 0 1 0 6m1 2a5 5 0 0 1 4 5v2"/></svg></span>
            <span class="text-lg">BuyAsOne</span>
        </a>
        <nav aria-label="Main navigation" class="hidden items-center gap-8 text-sm font-medium text-slate-500 md:flex">
            <a href="/" wire:navigate @if (request()->is('/') ) aria-current="page" @endif class="{{ request()->routeIs('home') ? 'text-slate-800' : 'text-slate-500' }} hover:text-[#f56335]">Home</a>
            <a href="{{ route('offers.index') }}" wire:navigate @if (request()->routeIs('offers.*')) aria-current="page" @endif class="{{ request()->routeIs('offers.*') ? 'text-slate-800' : 'text-slate-500' }} hover:text-[#f56335]">Browse Offers</a>
            <a href="/#how-it-works" class="hover:text-[#f56335]">How it Works</a>
        </nav>
        <div class="hidden md:block"><a href="{{ route('offers.index') }}" wire:navigate class="rounded-lg bg-[#f56335] px-5 py-3 text-sm font-semibold text-white hover:bg-[#e45124]">Start Buying</a></div>
        <button type="button" class="rounded-lg p-2 text-slate-700 md:hidden" x-on:click="open = !open" :aria-expanded="open.toString()" aria-controls="mobile-menu" aria-label="Toggle navigation">
            <svg x-show="!open" class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
            <svg x-cloak x-show="open" class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
        </button>
    </div>
    <nav id="mobile-menu" x-cloak x-show="open" aria-label="Mobile navigation" class="border-t border-slate-100 px-5 py-4 md:hidden">
        <div class="mx-auto flex max-w-[1500px] flex-col gap-4 text-sm font-medium"><a href="/" wire:navigate @if (request()->is('/') ) aria-current="page" @endif>Home</a><a href="{{ route('offers.index') }}" wire:navigate @if (request()->routeIs('offers.*')) aria-current="page" @endif>Browse Offers</a><a href="/#how-it-works" x-on:click="open = false">How it Works</a><a href="{{ route('offers.index') }}" wire:navigate class="text-[#f56335]">Start Buying</a></div>
    </nav>
</header>
