@props(['offer'])
@php
    $funded = max(0, (int) $offer['funded_units']);
    $target = max(1, (int) $offer['minimum']);
    $progress = min(100, ($funded / $target) * 100);
@endphp
<article {{ $attributes->merge(['class' => 'min-w-0']) }}>
    <a href="{{ route('offers.show', $offer['slug']) }}" wire:navigate class="block" aria-label="View {{ $offer['name'] }}">
        <div class="relative aspect-square overflow-hidden rounded-xl bg-[#efeeee]">
            <img src="{{ $offer['image'] }}" alt="{{ $offer['name'] }}" class="h-full w-full object-contain" loading="lazy">
            @if ($offer['discount'] !== null)<span class="absolute left-3 top-3 rounded-full bg-[#f56335] px-2.5 py-1 text-[10px] font-bold text-white">{{ $offer['discount'] }}% OFF</span>@endif
            @if ($offer['sold_out'])<span class="absolute right-3 top-3 rounded-full bg-slate-700 px-2.5 py-1 text-[10px] font-bold text-white">SOLD OUT</span>@elseif ($offer['expired'])<span class="absolute right-3 top-3 rounded-full bg-slate-700 px-2.5 py-1 text-[10px] font-bold text-white">CLOSED</span>@elseif ($offer['reserved_out'])<span class="absolute right-3 top-3 rounded-full bg-slate-700 px-2.5 py-1 text-[10px] font-bold text-white">TEMPORARILY RESERVED</span>@endif
        </div>
        <h3 class="mt-3 text-sm font-semibold leading-5 text-slate-800">{{ $offer['name'] }}</h3>
        <p class="mt-1 text-xs text-slate-500">by {{ $offer['vendor'] }}</p>
        <p class="mt-2 flex flex-wrap items-baseline gap-2"><span class="font-bold text-[#f56335]">₦{{ number_format($offer['price'], 2) }}</span>@if ($offer['original'] !== null)<span class="text-xs text-slate-400 line-through">₦{{ number_format($offer['original'], 2) }}</span>@endif</p>
        <p class="mt-2 flex items-center gap-1 text-xs text-slate-500"><x-dashboard-icon name="people" class="h-4 w-4 shrink-0" /> Min {{ $target }} {{ $target === 1 ? 'unit' : 'units' }} for Group price</p>
        <p class="mt-1 text-xs text-slate-500">Offer expires at {{ $offer['closes_at']->setTimezone('Africa/Lagos')->format('d M Y, H:i') }} WAT @if ($offer['expired']) · Closed @endif</p>
        <div class="mt-3"><div class="h-1.5 overflow-hidden rounded-full bg-orange-100" role="progressbar" aria-label="Funded group-buy progress" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ (int) $progress }}"><div class="h-full rounded-full bg-[#f56335]" style="width: {{ $progress }}%"></div></div><p class="mt-1 text-xs text-slate-500">{{ $funded }} of {{ $target }} {{ $target === 1 ? 'unit' : 'units' }} funded @if ($funded >= $target) · Target reached @endif</p></div>
    </a>
</article>