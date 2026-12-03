@props(['offer'])
<article {{ $attributes->merge(['class' => 'min-w-0']) }}>
    <a href="{{ route('offers.show', $offer['slug']) }}" wire:navigate class="block" aria-label="View {{ $offer['name'] }}"><div class="relative aspect-[4/3] overflow-hidden rounded-xl bg-[#efeeee]">
        <img src="{{ $offer['image'] }}" alt="{{ $offer['name'] }}" class="h-full w-full object-cover" loading="lazy">
        <span class="absolute left-3 top-3 rounded-full bg-[#f56335] px-2.5 py-1 text-[10px] font-bold uppercase text-white shadow">{{ $offer['discount'] }}% off</span>
        @if ($offer['trending'])<span class="absolute right-3 top-3 rounded-full bg-[#f59e0b] px-2.5 py-1 text-[10px] font-bold text-white shadow">↗ Trending</span>@endif
    </div>
    <h3 class="mt-3 text-sm font-semibold leading-5 text-slate-800">{{ $offer['name'] }}</h3>
    <p class="mt-1 text-xs text-slate-500">by {{ $offer['vendor'] }}</p>
    <p class="mt-2 flex flex-wrap items-baseline gap-2"><span class="font-bold text-[#f56335]">₦{{ number_format($offer['price'], 2) }}</span><span class="text-xs text-slate-400 line-through">₦{{ number_format($offer['original'], 2) }}</span></p>
    <p class="mt-1 text-xs text-slate-500">♧ Min {{ $offer['minimum'] }} buyers for group price</p>
</a></article>
