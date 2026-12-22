<x-public-layout>
    <section class="mx-auto max-w-lg px-5 py-12">
        <h1 class="text-2xl font-bold">Simulated order #{{ $order->id }}</h1>
        <p class="mt-3">{{ $order->offer->title }} · Round {{ $order->round->number }}</p>
        <p class="mt-2">{{ $order->quantity }} units · ₦{{ number_format($order->total_kobo / 100, 2) }}</p>
        <p class="mt-3 font-semibold">Status: {{ ucfirst($order->status) }}</p>
        @if ($order->status === 'pending')
            <p class="mt-2 text-sm text-slate-500">Reservation expires {{ $order->paymentAttempt->expires_at->setTimezone('Africa/Lagos')->format('d M Y, H:i') }} WAT.</p>
            <form action="{{ route('simulated.order.resolve', $order) }}" method="POST" class="mt-6 flex flex-wrap gap-3">@csrf
                <button name="result" value="funded" class="rounded-lg bg-[#f56335] px-5 py-3 text-sm font-semibold text-white">Simulate funded</button>
                <button name="result" value="failed" class="rounded-lg border border-stone-300 px-5 py-3 text-sm font-semibold">Simulate failure</button>
            </form>
        @endif
        <a href="{{ route('buyer.dashboard') }}#groups" class="mt-6 inline-block text-sm font-semibold text-[#f56335]">My Group Buys</a>
    </section>
</x-public-layout>