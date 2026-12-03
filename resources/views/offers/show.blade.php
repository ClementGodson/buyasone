<x-public-layout>
    <section class="mx-auto min-h-[70vh] max-w-[1500px] px-5 py-10 sm:px-8 sm:py-14">
        <a href="{{ route('offers.index') }}" wire:navigate class="text-sm text-slate-500 hover:text-[#f56335]">← &nbsp; Back to Browse</a>
        <div class="mt-7 grid gap-8 md:grid-cols-2 md:gap-10">
            <div class="relative aspect-square overflow-hidden rounded-2xl bg-[#efeeee]"><img src="{{ $offer['image'] }}" alt="{{ $offer['name'] }}" class="h-full w-full object-cover"><span class="absolute left-4 top-4 rounded-lg bg-[#f56335] px-3 py-1.5 text-sm font-bold text-white">{{ $offer['discount'] }}% OFF</span></div>
            <div><h1 class="text-3xl font-bold tracking-tight sm:text-4xl">{{ $offer['name'] }}</h1><p class="mt-2 text-sm text-slate-500">Sold by <span class="font-semibold text-slate-700">{{ $offer['vendor'] }}</span></p>
                <div class="mt-5 flex flex-wrap items-baseline gap-3"><span class="text-3xl font-bold text-[#f56335]">₦{{ number_format($offer['price'], 2) }}</span><span class="text-slate-400 line-through">₦{{ number_format($offer['original'], 2) }}</span><span class="text-sm font-medium text-emerald-600">Save ₦{{ number_format($offer['original'] - $offer['price'], 2) }} per unit</span></div>
                <p class="mt-6 leading-7 text-slate-500">Join others to buy {{ $offer['name'] }} at a group price from {{ $offer['vendor'] }}.</p>
                <p class="mt-5 text-sm text-slate-500">Min {{ $offer['minimum'] }} units &nbsp; · &nbsp; {{ $offer['stock'] }} in stock</p>
                <h2 class="mt-10 text-lg font-semibold">Sample Group Buy</h2>
                <div class="mt-4 rounded-2xl border border-slate-200 bg-white p-5"><p class="font-medium">Group progress</p><div class="mt-4 flex justify-between text-sm text-slate-500"><span>{{ $offer['funded_units'] }} / {{ $offer['minimum'] }} funded units</span><span>{{ min(100, (int) round($offer['funded_units'] / $offer['minimum'] * 100)) }}%</span></div><div class="mt-2 h-2 overflow-hidden rounded-full bg-orange-100"><div class="h-full bg-[#f56335]" style="width: {{ min(100, (int) round($offer['funded_units'] / $offer['minimum'] * 100)) }}%"></div></div></div>
                <p class="mt-4 text-sm text-slate-500">Group buying and checkout are coming in a later milestone.</p>
            </div>
        </div>
    </section>
</x-public-layout>
