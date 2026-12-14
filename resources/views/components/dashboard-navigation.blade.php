@props(['role'])
<div class="flex h-full flex-col bg-[#10192c] text-slate-300">
    <a href="{{ route('home') }}" wire:navigate class="flex h-16 items-center gap-2 border-b border-white/10 px-5 text-lg font-bold text-white"><span class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#f56335] text-white"><svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="3"/><path d="M3 20v-2a6 6 0 0 1 12 0v2M16 5a3 3 0 0 1 0 6m1 2a5 5 0 0 1 4 5v2"/></svg></span>BuyAsOne</a>
    <p class="px-5 pb-3 pt-6 text-xs font-medium uppercase tracking-wider text-slate-400">{{ $role }} portal</p>
    <nav aria-label="{{ $role }} dashboard navigation" class="space-y-1 px-2 text-sm font-semibold">
        <button type="button" x-on:click="section = 'overview'; open = false" :aria-current="section === 'overview' ? 'page' : null" :class="section === 'overview' ? 'bg-[#f56335] text-white' : 'text-slate-400 hover:bg-white/5'" class="flex w-full items-center gap-3 rounded-xl px-4 py-3 text-left"><x-dashboard-icon name="overview" />Overview</button>
        @if ($role === 'Buyer')
            <button type="button" x-on:click="section = 'groups'; open = false" :aria-current="section === 'groups' ? 'page' : null" :class="section === 'groups' ? 'bg-[#f56335] text-white' : 'text-slate-400 hover:bg-white/5'" class="flex w-full items-center gap-3 rounded-xl px-4 py-3 text-left"><x-dashboard-icon name="people" />My Group Buys</button>
        @else
            <button type="button" x-on:click="section = 'listings'; open = false" :aria-current="section === 'listings' ? 'page' : null" :class="section === 'listings' ? 'bg-[#f56335] text-white' : 'text-slate-400 hover:bg-white/5'" class="flex w-full items-center gap-3 rounded-xl px-4 py-3 text-left"><x-dashboard-icon name="box" />My Listings</button>
            <button type="button" x-on:click="section = 'clients'; open = false" :aria-current="section === 'clients' ? 'page' : null" :class="section === 'clients' ? 'bg-[#f56335] text-white' : 'text-slate-400 hover:bg-white/5'" class="flex w-full items-center gap-3 rounded-xl px-4 py-3 text-left"><x-dashboard-icon name="people" />Clients</button>
        @endif
    </nav>
    <div class="mt-auto space-y-4 border-t border-white/10 px-5 py-6 text-sm font-semibold text-slate-400"><a href="{{ route('home') }}" wire:navigate class="block hover:text-white">← &nbsp; Home</a><a href="{{ route('offers.index') }}" wire:navigate class="block hover:text-white">Browse Offers</a><form action="{{ route('logout') }}" method="POST">@csrf<button class="flex items-center gap-3 hover:text-white"><x-dashboard-icon name="logout" /> Logout</button></form></div>
</div>
