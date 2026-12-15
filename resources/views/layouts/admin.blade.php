<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Dashboard Admin — MERSO')</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-merso-light/40 font-sans text-merso-dark antialiased">
    @php
        $admin = auth()->user();
        $menuItem = fn (string $route, string $label, string $icon, bool $active) =>
            '<a href="'.route($route).'" class="flex items-center gap-3 rounded-2xl px-4 py-3 text-sm font-semibold transition '.($active ? 'bg-white text-merso-navy shadow' : 'text-white/80 hover:bg-white/10 hover:text-white').'" '.($active ? 'aria-current="page"' : '').'>'
            .'<span class="flex h-8 w-8 items-center justify-center rounded-xl '.($active ? 'bg-merso-light text-merso-primary' : 'bg-white/10 text-white').'">'.$icon.'</span>'.$label.'</a>';
    @endphp

    {{-- Sidebar desktop --}}
    <aside class="fixed inset-y-0 left-0 z-40 hidden w-72 flex-col bg-gradient-to-b from-merso-navy to-merso-primary p-6 text-white lg:flex" aria-label="Navigasi admin">
        <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3">
            <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-white text-lg font-extrabold text-merso-navy">M</span>
            <span class="leading-tight">
                <span class="block text-xl font-extrabold tracking-[0.18em]">MERSO</span>
                <span class="block text-[10px] font-semibold uppercase tracking-[0.16em] text-merso-accent">Dashboard Admin</span>
            </span>
        </a>

        <nav class="mt-10 flex-1 space-y-2">
            {!! $menuItem('admin.dashboard', 'Dashboard', '<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z" /></svg>', request()->routeIs('admin.dashboard')) !!}
                {!! $menuItem('admin.products.index', 'Kelola Produk', '<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 0 1-2.247 2.118H6.622a2.25 2.25 0 0 1-2.247-2.118L3.75 7.5m6 4.125 2.25 2.25m0 0 2.25 2.25M12 13.875l2.25-2.25M12 13.875l-2.25 2.25M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125Z" /></svg>', request()->routeIs('admin.products.*')) !!}
                {!! $menuItem('admin.stock-movements.index', 'Riwayat Stok', '<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><circle cx="12" cy="12" r="8.25" /><path stroke-linecap="round" stroke-linejoin="round" d="M12 7.5V12l2.625 1.75" /></svg>', request()->routeIs('admin.stock-movements.index')) !!}
                {!! $menuItem('admin.categories.index', 'Kelola Kategori', '<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 0 0 3 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 0 0 5.223-5.223c.542-.827.369-1.908-.33-2.607l-9.58-9.581A2.25 2.25 0 0 0 9.568 3Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M6 6h.008v.008H6V6Z" /></svg>', request()->routeIs('admin.categories.*')) !!}
                {!! $menuItem('admin.orders.index', 'Kelola Pesanan', '<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 0 1-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 0 0-3.213-9.193 2.056 2.056 0 0 0-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 0 0-10.026 0 1.106 1.106 0 0 0-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12" /></svg>', request()->routeIs('admin.orders.*')) !!}
                {!! $menuItem('admin.customers.index', 'Pelanggan', '<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><circle cx="9" cy="8" r="3.5"/><path stroke-linecap="round" stroke-linejoin="round" d="M3 19c0-3 3-5 6-5s6 2 6 5"/><circle cx="17" cy="9" r="2.5"/><path stroke-linecap="round" stroke-linejoin="round" d="M16 14c2.5.5 4 2 4 5"/></svg>', request()->routeIs('admin.customers.*')) !!}
                {!! $menuItem('admin.payment-methods.index', 'Metode Pembayaran', '<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/><line x1="6" y1="15" x2="10" y2="15"/></svg>', request()->routeIs('admin.payment-methods.*')) !!}
                {!! $menuItem('admin.shipping-methods.index', 'Metode Pengiriman', '<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 1-3 0m3 0h6m-9 0H3.375a1.5 1.5 0 0 1-1.5-1.5V8.25m9.75 5.25v-3m3 3v-3m-9 6.75h9.375c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375"/></svg>', request()->routeIs('admin.shipping-methods.*')) !!}
                {!! $menuItem('admin.reports.index', 'Laporan & Statistik', '<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z" /></svg>', request()->routeIs('admin.reports.index')) !!}
        </nav>

        <div class="space-y-2 border-t border-white/15 pt-5">
            <a href="{{ route('home') }}" class="flex items-center gap-3 rounded-2xl px-4 py-2.5 text-sm font-medium text-white/80 transition hover:bg-white/10 hover:text-white">← Beranda Toko</a>
            <a href="{{ route('products.index') }}" class="flex items-center gap-3 rounded-2xl px-4 py-2.5 text-sm font-medium text-white/80 transition hover:bg-white/10 hover:text-white">Katalog Produk</a>
            <form method="POST" action="{{ route('admin.logout') }}">
                @csrf
                <button type="submit" class="flex w-full items-center gap-3 rounded-2xl px-4 py-2.5 text-left text-sm font-semibold text-merso-accent transition hover:bg-white/10">Keluar dari Admin</button>
            </form>
        </div>
    </aside>

    {{-- Sidebar mobile --}}
    <div id="admin-mobile-sidebar" class="fixed inset-0 z-50 hidden lg:hidden" aria-hidden="true">
        <div class="absolute inset-0 bg-merso-navy/60" data-admin-close></div>
        <aside class="absolute inset-y-0 left-0 flex w-72 max-w-[85vw] flex-col bg-gradient-to-b from-merso-navy to-merso-primary p-6 text-white shadow-2xl">
            <div class="flex items-center justify-between">
                <span class="flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white text-base font-extrabold text-merso-navy">M</span>
                    <span class="text-lg font-extrabold tracking-[0.18em]">MERSO</span>
                </span>
                <button type="button" data-admin-close class="rounded-full p-2 text-white/80 hover:bg-white/10" aria-label="Tutup menu admin">✕</button>
            </div>
            <nav class="mt-8 flex-1 space-y-2 overflow-y-auto">
                {!! $menuItem('admin.dashboard', 'Dashboard', '', request()->routeIs('admin.dashboard')) !!}
                {!! $menuItem('admin.products.index', 'Kelola Produk', '', request()->routeIs('admin.products.*')) !!}
                {!! $menuItem('admin.stock-movements.index', 'Riwayat Stok', '', request()->routeIs('admin.stock-movements.index')) !!}
                {!! $menuItem('admin.categories.index', 'Kelola Kategori', '', request()->routeIs('admin.categories.*')) !!}
                {!! $menuItem('admin.orders.index', 'Kelola Pesanan', '', request()->routeIs('admin.orders.*')) !!}
                {!! $menuItem('admin.customers.index', 'Pelanggan', '', request()->routeIs('admin.customers.*')) !!}
                {!! $menuItem('admin.payment-methods.index', 'Metode Pembayaran', '', request()->routeIs('admin.payment-methods.*')) !!}
                {!! $menuItem('admin.shipping-methods.index', 'Metode Pengiriman', '', request()->routeIs('admin.shipping-methods.*')) !!}
                {!! $menuItem('admin.reports.index', 'Laporan & Statistik', '', request()->routeIs('admin.reports.index')) !!}
            </nav>
            <div class="space-y-2 border-t border-white/15 pt-5">
                <a href="{{ route('home') }}" class="block rounded-2xl px-4 py-2.5 text-sm font-medium text-white/80 hover:bg-white/10">← Beranda Toko</a>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit" class="block w-full rounded-2xl px-4 py-2.5 text-left text-sm font-semibold text-merso-accent hover:bg-white/10">Keluar dari Admin</button>
                </form>
            </div>
        </aside>
    </div>

    <div class="lg:pl-72">
        {{-- Header --}}
        <header class="sticky top-0 z-30 border-b border-slate-200/70 bg-white/95 backdrop-blur">
            <div class="flex items-center gap-3 px-4 py-3.5 sm:px-6 lg:px-8">
                <button type="button" id="admin-mobile-menu-button" class="rounded-full p-2 text-merso-navy transition hover:bg-merso-light lg:hidden" aria-expanded="false" aria-controls="admin-mobile-sidebar" aria-label="Buka menu admin">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" /></svg>
                </button>
                <div class="leading-tight">
                    <p class="font-extrabold text-merso-navy">@yield('page-title', 'Dashboard Admin')</p>
                    <p class="text-xs text-slate-500">MERSO — Merchandise & Souvenir Al-Ma'soem Bandung</p>
                </div>
                <div class="ml-auto flex items-center gap-3">
                    <div class="hidden text-right leading-tight sm:block">
                        <p class="text-sm font-bold text-merso-navy">{{ $admin?->name }}</p>
                        <p class="text-xs font-semibold text-merso-primary">{{ $admin?->role_label }}</p>
                    </div>
                    <span class="flex h-10 w-10 items-center justify-center rounded-full bg-merso-primary font-extrabold text-white">{{ Str::upper(Str::substr($admin?->name ?? 'A', 0, 1)) }}</span>
                </div>
            </div>
        </header>

        <main id="admin-content" class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="mb-6 flex items-center gap-3 rounded-2xl bg-merso-light px-5 py-4 text-sm font-semibold text-merso-navy" role="status">
                    <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-merso-primary text-xs font-bold text-white">✓</span>
                    {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div class="mb-6 rounded-2xl border border-red-200 bg-red-50 px-5 py-4 text-sm font-semibold text-red-700" role="alert">
                    {{ session('error') }}
                </div>
            @endif

            @yield('content')
        </main>

        <footer class="border-t border-slate-200/70 px-4 py-5 text-center text-xs text-slate-400 sm:px-6 lg:px-8">
            MERSO Admin · Merchandise & Souvenir Al-Ma'soem Bandung
        </footer>
    </div>

    <div id="toast" class="pointer-events-none fixed bottom-6 left-1/2 z-[70] hidden -translate-x-1/2" role="status" aria-live="polite" @if (session('success')) data-flash-message="{{ session('success') }}" @endif>
        <div class="flex items-center gap-3 rounded-full bg-merso-navy px-5 py-3 text-sm font-semibold text-white shadow-2xl shadow-merso-navy/30">
            <span class="flex h-6 w-6 items-center justify-center rounded-full bg-merso-accent text-xs font-bold text-merso-navy">✓</span>
            <span id="toast-message">Berhasil.</span>
        </div>
    </div>
</body>
</html>
