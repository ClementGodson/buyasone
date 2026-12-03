<x-public-layout>
    <section class="mx-auto min-h-[65vh] max-w-[1500px] px-5 py-12 sm:px-8 sm:py-16">
        <h1 class="text-3xl font-bold tracking-tight sm:text-4xl">Browse Offers</h1>
        <p class="mt-3 text-sm leading-6 text-slate-500 sm:text-base">Discover products available for group purchase at wholesale prices</p>
        <form action="{{ route('offers.index') }}" method="get" class="mt-8 flex flex-wrap items-center gap-3" role="search">
            <label class="min-w-[200px] flex-1"><span class="sr-only">Search products or vendors</span><input name="q" value="{{ $search }}" placeholder="Search products..." class="w-full rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm outline-none focus:border-[#f56335]"></label>
            <input type="hidden" name="category" value="{{ $category }}">
            <label><span class="sr-only">Sort offers</span><select name="sort" class="rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm"><option value="featured" @selected($sort === 'featured')>Featured</option><option value="price-low" @selected($sort === 'price-low')>Price: low to high</option><option value="price-high" @selected($sort === 'price-high')>Price: high to low</option></select></label>
            <button class="rounded-lg bg-[#f56335] px-4 py-2.5 text-sm font-semibold text-white">Search</button>
        </form>
        <nav aria-label="Offer categories" class="mt-4 flex flex-wrap gap-2">
            @foreach (['All', ...$categories] as $item)
                <a href="{{ route('offers.index', array_filter(['q' => $search, 'sort' => $sort === 'featured' ? null : $sort, 'category' => $item === 'All' ? null : $item])) }}" wire:navigate @if ($category === $item) aria-current="true" @endif class="rounded-lg border px-4 py-2 text-xs font-semibold {{ $category === $item ? 'border-[#f56335] bg-[#f56335] text-white' : 'border-slate-200 bg-white text-slate-600 hover:border-[#f56335]' }}">{{ $item }}</a>
            @endforeach
        </nav>
        @if ($offers->isEmpty())
            <div class="py-20 text-center"><h2 class="text-xl font-semibold">No offers found</h2><p class="mt-2 text-slate-500">Try another search or category.</p><a href="{{ route('offers.index') }}" wire:navigate class="mt-4 inline-block font-semibold text-[#f56335]">Clear filters</a></div>
        @else
            <div class="mt-8 grid grid-cols-2 gap-x-4 gap-y-10 md:grid-cols-4 md:gap-x-5">@foreach ($offers as $offer)<x-offer-card :offer="$offer" />@endforeach</div>
        @endif
    </section>
</x-public-layout>
