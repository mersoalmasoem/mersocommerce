@props(['categories' => []])

@php
    $headerCategories = [];
    if (\Illuminate\Support\Facades\Schema::hasTable('categories')) {
        $headerCategories = \App\Models\Category::active()->orderBy('name')->get();
    }
    $currentCategorySlug = request()->route('category')?->slug ?? request('category');
    $cartCount = 0;
    if (\Illuminate\Support\Facades\Schema::hasTable('carts') && \Illuminate\Support\Facades\Schema::hasTable('cart_items')) {
        $headerCart = app(\App\Services\CartService::class)->currentCart(false);
        $cartCount = $headerCart ? (int) $headerCart->items()->sum('quantity') : 0;
    }
@endphp

<div class="sticky top-0 z-50">
    {{-- Top bar --}}
    <div class="bg-merso-navy text-white">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-2 text-[12px] font-medium sm:px-6 lg:px-8">
            <p class="flex items-center gap-2">
                <span class="hidden sm:inline">✦</span>
                <span>Gratis ongkir untuk pembelian di atas Rp150.000</span>
            </p>
            <nav class="hidden items-center gap-5 text-white/80 md:flex" aria-label="Tautan bantuan">
                <a href="#footer" class="transition hover:text-white">Bantuan</a>
                <a href="{{ route('products.index') }}" class="transition hover:text-white">Katalog Produk</a>
                <a href="{{ route('home') }}#promo" class="transition hover:text-white">Promo</a>
            </nav>
        </div>
    </div>

    {{-- Header utama --}}
    <header class="border-b border-merso-light bg-white/95 shadow-[0_8px_30px_rgba(48,52,137,0.06)] backdrop-blur">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex items-center gap-3 py-4 sm:gap-6">
                {{-- Mobile menu button --}}
                <button type="button" id="mobile-menu-button" class="rounded-full p-2 text-merso-navy transition hover:bg-merso-light lg:hidden" aria-expanded="false" aria-controls="mobile-menu" aria-label="Buka menu">
                    <x-icon name="menu" class="h-6 w-6" />
                </button>

                {{-- Logo --}}
                <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-3" aria-label="MERSO — ke beranda">
                    <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-merso-primary text-lg font-extrabold tracking-tight text-white shadow-lg shadow-merso-primary/25">M</span>
                    <span class="leading-tight">
                        <span class="block text-[22px] font-extrabold tracking-[0.18em] text-merso-navy">MERSO</span>
                        <span class="hidden text-[10px] font-semibold uppercase tracking-[0.14em] text-merso-primary sm:block">Merchandise &amp; Souvenir</span>
                    </span>
                </a>

                {{-- Pencarian desktop --}}
                <form id="search-form" class="mx-auto hidden w-full max-w-xl flex-1 md:flex" role="search" action="{{ route('products.index') }}" method="GET">
                    <label for="search-input" class="sr-only">Cari produk MERSO</label>
                    <div class="group relative w-full">
                        <x-icon name="search" class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400 transition group-focus-within:text-merso-primary" />
                        <input id="search-input" name="q" type="search" autocomplete="off" placeholder="Cari kaos, tumbler, totebag, souvenir…"
                            class="w-full rounded-full border border-slate-200 bg-merso-light/60 py-3 pl-11 pr-28 text-sm text-merso-dark outline-none transition placeholder:text-slate-400 focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15">
                        <button type="submit" class="absolute right-1.5 top-1/2 -translate-y-1/2 rounded-full bg-merso-primary px-5 py-2 text-sm font-semibold text-white transition hover:bg-merso-navy">Cari</button>
                    </div>
                </form>

                {{-- Aksi --}}
                <div class="ml-auto flex items-center gap-1 sm:gap-2 md:ml-0">
                    @auth
                        <a href="{{ route('account') }}" class="hidden items-center gap-2 rounded-full px-3 py-2 text-sm font-semibold text-merso-navy transition hover:bg-merso-light sm:flex" aria-label="Akun {{ auth()->user()->name }}">
                            <x-icon name="user" class="h-6 w-6" />
                            <span class="hidden xl:block xl:text-left xl:leading-tight">
                                <span class="block max-w-28 truncate text-[11px] font-medium text-slate-500">Halo, {{ Str::before(auth()->user()->name, ' ') }}</span>
                                <span class="block">Akun Saya</span>
                            </span>
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="hidden items-center gap-2 rounded-full px-3 py-2 text-sm font-semibold text-merso-navy transition hover:bg-merso-light sm:flex">
                            <x-icon name="user" class="h-6 w-6" />
                            <span class="hidden xl:block xl:text-left xl:leading-tight">
                                <span class="block text-[11px] font-medium text-slate-500">Halo, Masuk</span>
                                <span class="block">Akun</span>
                            </span>
                        </a>
                    @endauth
                    <a href="{{ route('cart.index') }}" class="relative flex items-center gap-2 rounded-full px-3 py-2 text-sm font-semibold text-merso-navy transition {{ request()->routeIs('cart.index') ? 'bg-merso-light' : 'hover:bg-merso-light' }}" aria-label="Keranjang belanja, {{ $cartCount }} produk">
                        <x-icon name="cart" class="h-6 w-6" />
                        <span class="hidden xl:block">Keranjang</span>
                        <span id="cart-count" class="absolute -right-0.5 -top-0.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-merso-accent px-1 text-[11px] font-extrabold text-merso-navy ring-2 ring-white">{{ $cartCount }}</span>
                    </a>
                </div>
            </div>

            {{-- Pencarian mobile --}}
            <form id="search-form-mobile" class="pb-4 md:hidden" role="search" action="{{ route('products.index') }}" method="GET">
                <label for="search-input-mobile" class="sr-only">Cari produk MERSO</label>
                <div class="relative">
                    <x-icon name="search" class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" />
                    <input id="search-input-mobile" name="q" type="search" autocomplete="off" placeholder="Cari produk…"
                        class="w-full rounded-full border border-slate-200 bg-merso-light/60 py-2.5 pl-11 pr-4 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15">
                </div>
            </form>
        </div>

        {{-- Navigasi kategori --}}
        <nav class="hidden border-t border-merso-light lg:block" aria-label="Navigasi kategori">
            <div class="mx-auto flex max-w-7xl items-center gap-1 overflow-x-auto px-4 py-2 no-scrollbar sm:px-6 lg:px-8">
                <a href="{{ route('home') }}" class="shrink-0 rounded-full px-4 py-2 text-sm font-semibold text-merso-navy transition hover:bg-merso-light">Beranda</a>
                <a href="{{ route('products.index') }}" class="shrink-0 rounded-full px-4 py-2 text-sm font-semibold transition {{ request()->routeIs('products.index') && !request('category') ? 'bg-merso-light text-merso-navy' : 'text-merso-dark hover:bg-merso-light hover:text-merso-navy' }}">Semua Produk</a>
                @foreach ($headerCategories as $navCategory)
                    <a href="{{ route('categories.show', $navCategory->slug) }}" class="shrink-0 rounded-full px-4 py-2 text-sm font-medium transition {{ $currentCategorySlug === $navCategory->slug ? 'bg-merso-primary text-white' : 'text-merso-dark hover:bg-merso-light hover:text-merso-navy' }}" @if ($currentCategorySlug === $navCategory->slug) aria-current="page" @endif>{{ $navCategory->name }}</a>
                @endforeach
                <a href="{{ route('home') }}#promo" class="ml-auto shrink-0 rounded-full px-4 py-2 text-sm font-semibold text-merso-primary transition hover:bg-merso-light">Promo Hari Ini</a>
            </div>
        </nav>

        {{-- Mobile menu --}}
        <div id="mobile-menu" class="hidden border-t border-merso-light bg-white lg:hidden">
            <nav class="space-y-1 px-4 py-4" aria-label="Menu seluler">
                <a href="{{ route('home') }}" class="block rounded-xl px-4 py-3 text-sm font-semibold text-merso-navy transition hover:bg-merso-light">Beranda</a>
                <a href="{{ route('products.index') }}" class="block rounded-xl px-4 py-3 text-sm font-semibold text-merso-navy transition hover:bg-merso-light">Semua Produk</a>
                @foreach ($headerCategories as $navCategory)
                    <a href="{{ route('categories.show', $navCategory->slug) }}" class="block rounded-xl px-4 py-3 text-sm font-medium text-merso-dark transition hover:bg-merso-light">{{ $navCategory->name }}</a>
                @endforeach
                <a href="{{ route('home') }}#promo" class="block rounded-xl px-4 py-3 text-sm font-semibold text-merso-primary">Promo Hari Ini</a>
                <a href="{{ route('cart.index') }}" class="flex items-center gap-2 rounded-xl px-4 py-3 text-sm font-medium text-merso-dark transition hover:bg-merso-light">
                    <x-icon name="cart" class="h-5 w-5" /> Keranjang ({{ $cartCount }})
                </a>
                @auth
                    <a href="{{ route('account') }}" class="flex items-center gap-2 rounded-xl px-4 py-3 text-sm font-medium text-merso-dark transition hover:bg-merso-light">
                        <x-icon name="user" class="h-5 w-5" /> Akun Saya ({{ Str::before(auth()->user()->name, ' ') }})
                    </a>
                @else
                    <a href="{{ route('login') }}" class="flex items-center gap-2 rounded-xl px-4 py-3 text-sm font-medium text-merso-dark transition hover:bg-merso-light">
                        <x-icon name="user" class="h-5 w-5" /> Masuk / Daftar
                    </a>
                @endauth
            </nav>
        </div>
    </header>
</div>
