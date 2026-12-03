<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Pool your purchasing power and save together with BuyAsOne.">
    <title>BuyAsOne — Buy better together</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="bg-[#fcfbfa] text-[#1e293b] antialiased">
    <x-public-header />
    <main>{{ $slot }}</main>
    <x-public-footer />
    @livewireScripts
</body>
</html>
