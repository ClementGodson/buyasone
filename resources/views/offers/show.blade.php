<x-public-layout>
    <section class="mx-auto min-h-[70vh] max-w-[1500px] px-5 py-10 sm:px-8 sm:py-14">
        <a href="{{ route('offers.index') }}" wire:navigate class="text-sm text-slate-500 hover:text-[#f56335]">← &nbsp; Back to Browse</a>
        <div class="mt-7 grid gap-8 md:grid-cols-2 md:gap-10">
            <div class="relative aspect-square overflow-hidden rounded-2xl bg-[#efeeee]">
                <img src="{{ $offer['image'] }}" alt="{{ $offer['name'] }}" class="h-full w-full object-contain">
                @if ($offer['sold_out'])<span class="absolute left-4 top-4 rounded-lg bg-slate-700 px-3 py-1.5 text-sm font-bold text-white">SOLD OUT</span>@elseif ($offer['expired'])<span class="absolute left-4 top-4 rounded-lg bg-slate-700 px-3 py-1.5 text-sm font-bold text-white">CLOSED</span>@elseif ($offer['discount'])<span class="absolute left-4 top-4 rounded-lg bg-[#f56335] px-3 py-1.5 text-sm font-bold text-white">{{ $offer['discount'] }}% OFF</span>@endif
            </div>
            <div>
                <h1 class="text-3xl font-bold tracking-tight sm:text-4xl">{{ $offer['name'] }}</h1>
                <div class="mt-2 flex flex-wrap items-center gap-3 text-sm text-slate-500">
                    <span>Sold by <span class="font-semibold text-slate-700">{{ $offer['vendor'] }}</span></span>
                    @if ($offer['contact_phone'] && $offer['show_call'])<a href="tel:{{ $offer['contact_phone'] }}" aria-label="Call {{ $offer['vendor'] }}" title="Call vendor" class="text-[#f56335]"><svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 3h4l2 5-2 2a15 15 0 0 0 5 5l2-2 5 2v4c0 1-1 2-2 2C10 20 4 14 3 5c0-1 1-2 2-2Z"/></svg></a>@endif
                    @if ($offer['contact_phone'] && $offer['show_whatsapp'])<a href="https://wa.me/{{ ltrim($offer['contact_phone'], '+') }}?text={{ rawurlencode('Hello, I am interested in '.$offer['name'].' '.route('offers.show', $offer['slug'])) }}" aria-label="Message {{ $offer['vendor'] }} on WhatsApp" title="Message on WhatsApp" target="_blank" rel="noopener noreferrer" class="text-[#f56335]"><svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 11a8 8 0 0 1-12 7l-4 1 1-4a8 8 0 1 1 15-4Z"/><path d="M9 8c1 3 2 4 5 5"/></svg></a>@endif
                </div>
                <div class="mt-5 flex flex-wrap items-baseline gap-3"><span class="text-3xl font-bold text-[#f56335]">₦{{ number_format($offer['price'], 2) }}</span>@if ($offer['original'])<span class="text-slate-400 line-through">₦{{ number_format($offer['original'], 2) }}</span>@endif</div>
                <p class="mt-6 whitespace-pre-line leading-7 text-slate-500">{{ $offer['description'] }}</p>
                <p class="mt-5 text-sm text-slate-500">Target {{ $offer['minimum'] }} units · {{ $offer['sold_out'] ? 'Sold Out' : ($offer['expired'] ? 'Closed' : ($offer['reserved_out'] ? 'Temporarily reserved' : 'Open')) }} · Closes {{ $offer['closes_at']->setTimezone('Africa/Lagos')->format('d M Y, H:i') }} WAT</p>
                <h2 class="mt-10 text-lg font-semibold">Campaign progress</h2>
                @php($progress = min(100, (int) floor($offer['funded_units'] * 100 / max(1, $offer['minimum']))))
                <div class="mt-4 rounded-2xl border border-slate-200 bg-white p-5"><div class="flex justify-between text-sm text-slate-500"><span>{{ $offer['funded_units'] }} / {{ $offer['minimum'] }} funded units</span><span>{{ $progress }}%</span></div><div class="mt-2 h-2 overflow-hidden rounded-full bg-orange-100"><div class="h-full bg-[#f56335]" style="width: {{ $progress }}%"></div></div></div>
                @if (! $offer['expired'] && ! $offer['sold_out'])<a href="{{ route('offers.join', $offer['slug']) }}" wire:navigate class="mt-5 inline-block rounded-lg bg-[#f56335] px-5 py-3 text-sm font-semibold text-white">Join Group Buy</a>@endif
                <p class="mt-4 text-sm text-slate-500">Requests are unpaid and do not reserve units.</p>
            </div>
        </div>
    </section>
</x-public-layout>