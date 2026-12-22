<x-public-layout>
    <section class="mx-auto max-w-lg px-5 py-12">
        <h1 class="text-2xl font-bold">Simulated checkout</h1>
        <p class="mt-3 text-slate-500">{{ $groupBuyRequest->offer->title }} · Round {{ $groupBuyRequest->round->number }}</p>
        <p class="mt-4">{{ $groupBuyRequest->quantity }} units · ₦{{ number_format($groupBuyRequest->total_kobo / 100, 2) }}</p>
        <p class="mt-4 text-sm text-slate-500">This is a local test. No payment will be collected.</p>
        @if ($errors->any())<p role="alert" class="mt-4 text-sm text-red-700">{{ $errors->first() }}</p>@endif
        <form action="{{ route('simulated.checkout.store', $groupBuyRequest) }}" method="POST" class="mt-6">@csrf
            <input type="hidden" name="checkout_key" value="{{ $checkoutKey }}">
            <button class="rounded-lg bg-[#f56335] px-5 py-3 text-sm font-semibold text-white">Reserve units</button>
        </form>
    </section>
</x-public-layout>