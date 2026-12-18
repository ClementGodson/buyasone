@props(['role', 'section' => 'overview'])
<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ $role }} Dashboard — BuyAsOne</title>@vite(['resources/css/app.css', 'resources/js/app.js']) @livewireStyles</head>
<body class="bg-[#faf9f8] text-[#111c30] antialiased">
<div x-data="{ open: false, section: @js($section) }" x-init="if (window.location.hash === '#clients') section = 'clients'; if (window.location.hash === '#groups') section = 'groups'" x-on:keydown.escape.window="open = false" x-on:livewire:navigating.window="open = false" class="min-h-screen">
    <aside class="fixed inset-y-0 left-0 hidden w-[250px] md:block"><x-dashboard-navigation :role="$role" /></aside>
    <div x-cloak x-show="open" class="fixed inset-0 z-40 bg-black/50 md:hidden" x-on:click="open = false" aria-hidden="true"></div>
    <aside x-cloak x-show="open" class="fixed inset-y-0 left-0 z-50 w-[min(280px,85vw)] md:hidden" id="dashboard-mobile-menu"><x-dashboard-navigation :role="$role" /></aside>
    <div class="min-h-screen md:pl-[250px]">
        <header class="flex h-16 items-center justify-between border-b border-stone-200 bg-white px-4 sm:px-8"><div class="flex min-w-0 items-center gap-3"><button type="button" class="rounded p-1 text-slate-700 md:hidden" x-on:click="open = !open" :aria-expanded="open.toString()" aria-controls="dashboard-mobile-menu" aria-label="Toggle dashboard navigation"><svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button><h1 class="text-lg font-semibold"><span class="sr-only">{{ $role }} Dashboard — </span><span x-text="{overview: 'Overview', groups: 'My Group Buys', listings: 'My Listings', clients: 'Clients'}[section]"></span></h1></div><div class="flex items-center gap-3"><a href="{{ route('home') }}" wire:navigate class="hidden text-sm font-medium text-slate-500 hover:text-[#f56335] sm:block">Home</a><div class="hidden text-right sm:block"><p class="text-sm font-medium">{{ auth()->user()->displayName() ?? 'Account' }}</p><p class="text-xs text-slate-500">{{ $role }}</p></div><span class="flex h-10 w-10 items-center justify-center rounded-full bg-[#f56335] font-semibold text-white" aria-label="{{ $role }} account">{{ mb_strtoupper(mb_substr(auth()->user()->displayName() ?? 'Account', 0, 1)) }}</span></div></header>
        <main class="p-4 sm:p-8">{{ $slot }}</main>
    </div>
</div>
@livewireScripts
</body></html>
