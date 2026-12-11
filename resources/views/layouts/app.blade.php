<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'White Elephant')</title>
    @php($description = 'Run a White Elephant gift exchange from your phone. Guests join with a code and follow every open and steal.')
    <meta name="description" content="{{ $description }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="White Elephant">
    <meta property="og:title" content="@yield('title', 'White Elephant')">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ asset('og.jpg') }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="White Elephant: host a gift exchange, guests join with a code">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><text y=%22.9em%22 font-size=%2290%22>🎁</text></svg>">
    <script>window.reverb = @json(config('broadcasting.connections.reverb.client'));</script>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gradient-to-br from-[#0f2a1d] to-[#0a1410] text-stone-100 antialiased">
    @yield('content')
    @stack('scripts')
</body>
</html>
