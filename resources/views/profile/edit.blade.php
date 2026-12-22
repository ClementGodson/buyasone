<x-public-layout>
    <section class="mx-auto max-w-lg px-5 py-12">
        <h1 class="text-2xl font-bold">Your profile</h1>
        <p class="mt-2 text-sm text-slate-500">Choose the name shown on your account. Your username stays the same.</p>
        @if (session('status'))<p role="status" class="mt-4 text-sm text-emerald-700">{{ session('status') }}</p>@endif
        <form method="POST" action="{{ route('profile.update') }}" class="mt-6 space-y-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">@csrf @method('PUT')
            <label for="display-name" class="block text-sm font-medium">Display name</label>
            <input id="display-name" name="name" required maxlength="255" value="{{ old('name', auth()->user()->displayName() ?? '') }}" @error('name') aria-describedby="name-error" aria-invalid="true" @enderror class="w-full rounded-lg border border-slate-200 px-4 py-3 outline-none focus:border-[#f56335]">
            @error('name')<p id="name-error" role="alert" class="text-sm text-red-700">{{ $message }}</p>@enderror
            <button class="rounded-lg bg-[#f56335] px-5 py-3 text-sm font-semibold text-white hover:bg-[#e45124]">Save display name</button>
        </form>
        @if (auth()->user()->account_type === 'vendor')
            <form method="POST" action="{{ route('profile.contact') }}" class="mt-6 space-y-4 rounded-2xl border border-slate-200 bg-white p-6">@csrf @method('PUT')
                <h2 class="font-semibold">Public contact options</h2>
                <label for="contact-phone" class="block text-sm">Phone number in international format</label>
                <input id="contact-phone" name="contact_phone" value="{{ old('contact_phone', auth()->user()->contact_phone) }}" placeholder="+2348012345678" class="w-full rounded-lg border border-slate-200 px-4 py-3">
                @error('contact_phone')<p role="alert" class="text-sm text-red-700">{{ $message }}</p>@enderror
                <label class="block text-sm"><input type="checkbox" name="show_call" value="1" @checked(old('show_call', auth()->user()->show_call))> Allow buyers to call</label>
                <label class="block text-sm"><input type="checkbox" name="show_whatsapp" value="1" @checked(old('show_whatsapp', auth()->user()->show_whatsapp))> Allow WhatsApp messages</label>
                <button class="rounded-lg bg-[#f56335] px-5 py-3 text-sm font-semibold text-white">Save contact options</button>
            </form>
        @endif
        <a href="{{ route(auth()->user()->account_type.'.dashboard') }}" wire:navigate class="mt-6 inline-block text-sm font-semibold text-[#f56335]">Back to dashboard</a>
    </section>
</x-public-layout>