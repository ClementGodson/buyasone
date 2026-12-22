<x-dashboard-layout role="Vendor" section="listings">
    <a href="{{ route('vendor.offers.index') }}" wire:navigate class="text-sm text-slate-500">← Back to My Listings</a>
    @if (session('status'))<p role="status" class="mt-4 text-sm text-emerald-700">{{ session('status') }}</p>@endif
    @if ($errors->any())<div role="alert" class="mt-4 rounded-lg bg-red-50 p-4 text-sm text-red-700">{{ $errors->first() }}</div>@endif
    <div class="mt-6 grid gap-8 md:grid-cols-2"><img src="{{ $offer->demo_image_url ?: route('offers.image', $offer) }}" alt="{{ $offer->title }}" class="aspect-square w-full rounded-2xl bg-stone-100 object-cover"><div><p class="text-sm font-semibold text-[#f56335]">{{ $offer->unpublished_at ? 'Unpublished · Only you can see this' : ($offer->published_at ? ($fundedUnits >= $round->target_quantity ? 'Sold Out' : ($round->closes_at->isPast() ? 'Closed' : 'Published · Open')) : 'Draft preview · Only you can see this') }}</p><h2 class="mt-3 text-3xl font-bold">{{ $offer->title }}</h2><p class="mt-3 font-semibold text-[#f56335]">₦{{ number_format($offer->price_kobo / 100, 2) }} per unit</p><p class="mt-5 whitespace-pre-line text-slate-600">{{ $offer->description }}</p><p class="mt-5 text-sm text-slate-500">{{ $offer->category }} · Round {{ $round->number }} · Target {{ $round->target_quantity }} units · Closes {{ $round->closes_at->setTimezone('Africa/Lagos')->format('d M Y, H:i') }} WAT</p><p class="mt-2 text-sm text-slate-500">{{ $fundedUnits }} / {{ $round->target_quantity }} funded units</p>
    <p class="mt-2 text-sm text-slate-500">{{ $offer->stock_quantity === null ? 'Stock not confirmed' : 'Confirmed stock: '.$offer->stock_quantity.' units' }}</p>
    @if (($offer->stock_quantity === null || $offer->stock_quantity < $round->target_quantity) && ! $offer->unpublished_at)
        <form action="{{ route('vendor.offers.stock', $offer) }}" method="POST" class="mt-4 flex flex-wrap items-end gap-3">@csrf
            <label class="text-sm font-medium">Confirm total stock<input type="number" name="stock_quantity" min="1" max="1000000" required class="mt-1 block rounded-lg border border-stone-200 px-4 py-3"></label>
            <button class="rounded-lg bg-[#f56335] px-5 py-3 text-sm font-semibold text-white">Confirm stock</button>
        </form>
    @endif
    @if ($offer->published_at && ! $offer->unpublished_at)

        @if ($fundedUnits >= $round->target_quantity)
            <form action="{{ route('vendor.offers.rounds.start', $offer) }}" method="POST" class="mt-5 space-y-3 rounded-xl border border-stone-200 p-4">@csrf
                <h3 class="font-semibold">Start New Round</h3><input type="hidden" name="round_id" value="{{ $round->id }}">
                <label class="block text-sm">Round quantity<input type="number" min="1" max="1000000" name="target_quantity" required class="mt-1 block w-full rounded-lg border border-stone-200 p-3"></label>
                <label class="block text-sm">Closing time (Lagos)<input type="datetime-local" name="closes_at" required class="mt-1 block w-full rounded-lg border border-stone-200 p-3"></label>
                <label class="block text-sm"><input type="checkbox" name="confirm" value="1" required> I confirm I can supply this quantity.</label>
                <button class="rounded-lg bg-[#f56335] px-5 py-3 text-sm font-semibold text-white">Start New Round</button>
            </form>
        @elseif ($round->closes_at->isFuture())
            <form action="{{ route('vendor.offers.rounds.schedule', $offer) }}" method="POST" class="mt-5 space-y-3 rounded-xl border border-stone-200 p-4">@csrf
                <h3 class="font-semibold">Automatically open one next round</h3><input type="hidden" name="round_id" value="{{ $round->id }}">
                <label class="block text-sm">Next round quantity<input type="number" min="1" max="1000000" name="target_quantity" required value="{{ $round->next_target_quantity }}" class="mt-1 block w-full rounded-lg border border-stone-200 p-3"></label>
                <label class="block text-sm">Duration in minutes<input type="number" min="1" max="525600" name="duration_minutes" required value="{{ $round->next_duration_minutes }}" class="mt-1 block w-full rounded-lg border border-stone-200 p-3"></label>
                <label class="block text-sm"><input type="checkbox" name="confirm" value="1" required> I confirm I can supply the next round.</label>
                <button class="rounded-lg border border-stone-300 px-5 py-3 text-sm font-semibold">Schedule next round</button>
            </form>
        @endif
    @endif
    @if (! $offer->published_at)<div class="mt-6 flex flex-wrap gap-3"><a href="{{ route('vendor.offers.edit', $offer) }}" wire:navigate class="rounded-lg border border-stone-200 px-5 py-3 text-sm font-semibold">Edit Draft</a><form action="{{ route('vendor.offers.publish', $offer) }}" method="POST">@csrf<button class="rounded-lg bg-[#f56335] px-5 py-3 text-sm font-semibold text-white">Publish Offer</button></form></div><p class="mt-4 text-sm text-slate-500">Publishing makes this offer public and locks all fields.</p>@elseif (! $offer->unpublished_at)<a href="{{ route('offers.show', $offer) }}" wire:navigate class="mt-6 inline-block text-sm font-semibold text-[#f56335]">View public offer →</a><p class="mt-4 text-sm text-slate-500">Published offers cannot be edited.</p><form action="{{ route('vendor.offers.unpublish', $offer) }}" method="POST" class="mt-6 space-y-3">@csrf<label class="flex items-start gap-2 text-sm text-slate-600"><input type="checkbox" name="confirm" value="1" required class="mt-1"><span>I understand this offer will be removed from public view and cannot be republished yet.</span></label><button class="rounded-lg border border-red-300 px-5 py-3 text-sm font-semibold text-red-700 hover:bg-red-50">Unpublish Offer</button></form>@else<p class="mt-6 text-sm text-slate-500">This offer is unpublished. Its terms remain locked and republishing is not available.</p><p class="mt-2 text-sm text-slate-500">Published {{ $offer->published_at->setTimezone('Africa/Lagos')->format('d M Y, H:i') }} WAT · Unpublished {{ $offer->unpublished_at->setTimezone('Africa/Lagos')->format('d M Y, H:i') }} WAT</p>@endif</div></div>
</x-dashboard-layout>
