<footer class="bg-[#f8f7f6]">
    <div class="mx-auto max-w-[1500px] px-5 pb-8 pt-14 sm:px-8">
        <div class="grid gap-10 sm:grid-cols-2 md:grid-cols-4">
            <div class="md:col-span-2"><a href="/" wire:navigate class="inline-flex items-center gap-2 font-bold text-slate-800"><span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#f56335] text-white">♧</span>BuyAsOne</a><p class="mt-4 max-w-xs text-sm leading-6 text-slate-500">Pool your purchasing power with others to unlock wholesale prices on the products you love.</p></div>
            <div><h2 class="text-sm font-semibold">Platform</h2><ul class="mt-4 space-y-3 text-sm text-slate-500"><li><a class="hover:text-[#f56335]" href="{{ route('offers.index') }}" wire:navigate>Browse Offers</a></li><li><a class="hover:text-[#f56335]" href="/#how-it-works">How it Works</a></li></ul></div>
            <div><h2 class="text-sm font-semibold">Explore</h2><ul class="mt-4 space-y-3 text-sm text-slate-500"><li><a class="hover:text-[#f56335]" href="/#latest">Latest Offers</a></li><li><a class="hover:text-[#f56335]" href="/" wire:navigate>Home</a></li></ul></div>
        </div>
        <p class="mt-12 border-t border-slate-200 pt-7 text-center text-xs text-slate-500">&copy; {{ date('Y') }} BuyAsOne. All rights reserved.</p>
    </div>
</footer>
