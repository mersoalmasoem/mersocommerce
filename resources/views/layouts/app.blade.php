<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="@yield('description', 'Toko resmi merchandise dan souvenir Al-Ma\'soem Bandung. Kaos, tumbler, totebag, dan souvenir khas Bandung.')">
    <title>@yield('title', 'MERSO — Merchandise & Souvenir Al-Ma\'soem Bandung')</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-white">
    <a href="#konten-utama" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-[60] focus:rounded-full focus:bg-merso-navy focus:px-4 focus:py-2 focus:text-white">Lewati ke konten utama</a>

    <x-layout.header />

    <main id="konten-utama">
        @yield('content')
    </main>

    <x-layout.footer />

    {{-- Toast notifikasi (dipakai JavaScript untuk keranjang & pencarian) --}}
    <div id="toast" class="pointer-events-none fixed bottom-6 left-1/2 z-[70] hidden -translate-x-1/2" role="status" aria-live="polite" @if (session('success')) data-flash-message="{{ session('success') }}" @endif>
        <div class="flex items-center gap-3 rounded-full bg-merso-navy px-5 py-3 text-sm font-semibold text-white shadow-2xl shadow-merso-navy/30">
            <span class="flex h-6 w-6 items-center justify-center rounded-full bg-merso-accent text-xs font-bold text-merso-navy">✓</span>
            <span id="toast-message">Produk ditambahkan ke keranjang.</span>
        </div>
    </div>
</body>
</html>
