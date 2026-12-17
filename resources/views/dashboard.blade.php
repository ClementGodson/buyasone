<x-dashboard-layout :role="$role">
    <section x-show="section === 'overview'" aria-label="Overview">
        @if ($role === 'Buyer')
            <div class="grid gap-4 lg:grid-cols-3"><x-dashboard-stat label="Total Contributions" icon="bag" /><x-dashboard-stat label="Active Groups" icon="people" tone="blue" /><x-dashboard-stat label="Total Spent" icon="money" tone="green" /></div>
            <div class="mt-6 rounded-2xl border border-stone-200 bg-white p-6"><div class="flex flex-wrap items-center justify-between gap-4"><h2 class="font-semibold">Recent Contributions</h2><a href="{{ route('offers.index') }}" wire:navigate class="rounded-lg border border-stone-200 px-4 py-2 text-sm font-medium hover:border-[#f56335]">Browse Offers →</a></div><p class="mt-6 text-sm leading-6 text-slate-500">Your contributions will appear here when group buying is available.</p></div>
        @else
            <div class="mb-6"><h2 class="text-2xl font-semibold">{{ auth()->user()->displayName() ? 'Welcome, '.auth()->user()->displayName() : 'Welcome to BuyAsOne' }}</h2><a href="{{ route('profile.edit') }}" wire:navigate class="mt-2 inline-block text-sm font-semibold text-[#f56335]">Edit profile</a></div>
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4"><x-dashboard-stat label="Total Listings" icon="box" :value="$listingCount" /><x-dashboard-stat label="Active Group Buys" icon="people" tone="blue" /><x-dashboard-stat label="Awaiting Collection" icon="check" tone="amber" /><x-dashboard-stat label="Revenue Potential" icon="money" tone="green" /></div>
            <div class="mt-6 rounded-2xl border border-stone-200 bg-white p-6"><h2 class="font-semibold">Recent Group Buys</h2><p class="mt-6 text-sm leading-6 text-slate-500">Group buys will appear here when campaigns are available.</p></div>
        @endif
    </section>
    @if ($role === 'Buyer')
        <section x-cloak x-show="section === 'groups'"><h2 class="text-xl font-semibold">My Group Buys</h2><div class="mt-5 rounded-2xl border border-stone-200 bg-white p-6"><p class="text-sm leading-6 text-slate-500">Your group buys will appear here when group buying is available.</p><a href="{{ route('offers.index') }}" wire:navigate class="mt-5 inline-block text-sm font-semibold text-[#f56335]">Browse Offers →</a></div></section>
    @else
        <section x-cloak x-show="section === 'listings'"><h2 class="text-xl font-semibold">My Listings</h2><div class="mt-5 rounded-2xl border border-stone-200 bg-white p-6"><p class="text-sm leading-6 text-slate-500">Your listings will appear here when vendor publishing is available.</p></div></section>
        <section x-cloak x-show="section === 'clients'"><h2 class="text-xl font-semibold">Clients</h2><div class="mt-5 grid gap-5"><div class="rounded-2xl border border-stone-200 bg-white p-6"><h3 class="font-semibold">Awaiting Collection</h3><p class="mt-4 text-sm text-slate-500">Collection details will appear here when fulfilment is available.</p></div><div class="rounded-2xl border border-stone-200 bg-white p-6"><h3 class="font-semibold">Collected Items</h3><p class="mt-4 text-sm text-slate-500">Completed collections will appear here when fulfilment is available.</p></div></div></section>
    @endif
</x-dashboard-layout>
