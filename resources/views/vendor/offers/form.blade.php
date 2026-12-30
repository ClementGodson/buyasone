<x-dashboard-layout role="Vendor" section="listings">
    <a href="{{ route('vendor.offers.index') }}" wire:navigate class="text-sm text-slate-500">← Back to My Listings</a>
    <div class="mt-6 max-w-2xl rounded-2xl border border-stone-200 bg-white p-5 shadow-sm sm:p-8"><h2 class="text-xl font-semibold">{{ $offer->exists ? 'Edit Draft' : 'Add New Listing' }}</h2><p class="mt-2 text-sm text-slate-500">Each round quantity is both the group target and the maximum units at the group price. Confirm that you can supply this quantity. All times are in Lagos time.</p>
    @if ($errors->any())<div role="alert" class="mt-5 rounded-lg bg-red-50 p-4 text-sm text-red-700"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <form method="POST" action="{{ $offer->exists ? route('vendor.offers.update', $offer) : route('vendor.offers.store') }}" enctype="multipart/form-data" class="mt-6 space-y-5">@csrf @if ($offer->exists) @method('PUT') @endif
        <div x-data="{ filename: '' }" class="text-sm font-medium">
            <label for="product-image" class="block">Product Image {{ $offer->exists ? '(optional replacement)' : '*' }}</label>
            <div class="mt-2 flex flex-wrap items-center gap-3">
                <span class="relative inline-flex overflow-hidden rounded-lg bg-[#f56335] px-5 py-3 font-semibold text-white hover:bg-[#e45124] focus-within:ring-2 focus-within:ring-[#f56335] focus-within:ring-offset-2">
                    <span x-text="filename ? 'Change Image' : 'Upload Image'">Upload Image</span>
                    <input id="product-image" type="file" name="image" accept="image/jpeg,image/png,image/webp" @required(! $offer->exists) aria-describedby="image-help @error('image') image-error @enderror" @error('image') aria-invalid="true" @enderror x-on:change="filename = $event.target.files[0]?.name || ''" class="absolute inset-0 h-full w-full cursor-pointer opacity-0">
                </span>
                <span x-cloak x-show="filename" x-text="filename" class="min-w-0 break-all text-sm font-normal text-slate-600" aria-live="polite"></span>
            </div>
            <p id="image-help" class="mt-1 text-xs font-normal text-slate-500">JPEG, PNG or WebP, up to 2 MB. @if ($offer->exists) Your current image remains until you save a replacement. @endif</p>
            @error('image')<p id="image-error" class="mt-1 text-sm font-normal text-red-700" role="alert">{{ $message }}</p>@enderror
        </div>
        <label class="block text-sm font-medium">Title *<input name="title" required maxlength="160" value="{{ old('title', $offer->title) }}" class="mt-2 w-full rounded-lg border border-stone-200 px-4 py-3 outline-none focus:border-[#f56335]"></label>
        <label class="block text-sm font-medium">Description *<textarea name="description" required maxlength="5000" rows="4" class="mt-2 w-full rounded-lg border border-stone-200 px-4 py-3 outline-none focus:border-[#f56335]">{{ old('description', $offer->description) }}</textarea></label>
        <div class="grid gap-5 sm:grid-cols-2"><label class="block text-sm font-medium">Category *<input name="category" required maxlength="80" value="{{ old('category', $offer->category) }}" placeholder="e.g. Food" class="mt-2 w-full rounded-lg border border-stone-200 px-4 py-3 outline-none focus:border-[#f56335]"></label><label class="block text-sm font-medium">Group price per unit (₦) *<input name="price" required inputmode="decimal" pattern="[0-9]+([.][0-9]{1,2})?" value="{{ old('price', $offer->exists ? number_format($offer->price_kobo / 100, 2, '.', '') : '') }}" placeholder="0.00" class="mt-2 w-full rounded-lg border border-stone-200 px-4 py-3 outline-none focus:border-[#f56335]"></label></div>
        <label class="block text-sm font-medium">Original price (₦) <span class="font-normal text-slate-500">(optional)</span><input name="original_price" inputmode="decimal" pattern="[0-9]+([.][0-9]{1,2})?" value="{{ old('original_price', $offer->original_price_kobo !== null ? number_format($offer->original_price_kobo / 100, 2, '.', '') : '') }}" placeholder="0.00" @error('original_price') aria-invalid="true" aria-describedby="original-price-error" @enderror class="mt-2 w-full rounded-lg border border-stone-200 px-4 py-3 outline-none focus:border-[#f56335]">@error('original_price')<span id="original-price-error" role="alert" class="mt-1 block text-sm text-red-700">{{ $message }}</span>@enderror</label>
        <div class="grid gap-5 sm:grid-cols-2"><label class="block text-sm font-medium">Round quantity *<input type="number" min="1" max="1000000" name="target_quantity" required value="{{ old('target_quantity', $offer->target_quantity) }}" class="mt-2 w-full rounded-lg border border-stone-200 px-4 py-3 outline-none focus:border-[#f56335]"></label><label class="block text-sm font-medium">Closes at (Lagos time) *<input type="datetime-local" name="closes_at" required value="{{ old('closes_at', $offer->closes_at?->setTimezone('Africa/Lagos')->format('Y-m-d\TH:i')) }}" class="mt-2 w-full rounded-lg border border-stone-200 px-4 py-3 outline-none focus:border-[#f56335]"></label></div>

        <fieldset class="space-y-3 rounded-xl border border-stone-200 p-4">
            <legend class="px-1 text-sm font-semibold">Buyer enquiries</legend>
            <p class="text-sm text-slate-500">These settings apply to all your listings. Add an international phone number in <a href="{{ route('profile.edit') }}" wire:navigate class="font-semibold text-[#f56335] underline">Profile</a> before enabling contact.</p>
            <input type="hidden" name="update_enquiry_preferences" value="1">
            <input type="hidden" name="show_call" value="0"><label class="flex items-center gap-3 text-sm font-medium"><input type="checkbox" name="show_call" value="1" @checked(old('show_call', auth()->user()->show_call)) class="h-4 w-4 accent-[#f56335]"> Show Call button</label>
            <input type="hidden" name="show_whatsapp" value="0"><label class="flex items-center gap-3 text-sm font-medium"><input type="checkbox" name="show_whatsapp" value="1" @checked(old('show_whatsapp', auth()->user()->show_whatsapp)) class="h-4 w-4 accent-[#f56335]"> Show WhatsApp button</label>
            @error('contact_phone')<p role="alert" class="text-sm text-red-700">{{ $message }}</p>@enderror
        </fieldset>

        <div class="flex flex-wrap justify-end gap-3"><a href="{{ route('vendor.offers.index') }}" wire:navigate class="rounded-lg border border-stone-200 px-5 py-3 text-sm font-semibold">Cancel</a><button class="rounded-lg bg-[#f56335] px-5 py-3 text-sm font-semibold text-white">Save Draft</button></div>
    </form></div>
</x-dashboard-layout>
