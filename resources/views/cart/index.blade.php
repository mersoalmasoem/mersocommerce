@extends('layouts.app')

@section('title', 'Keranjang Belanja — MERSO Al-Ma\'soem Bandung')
@section('description', 'Periksa isi keranjang belanja merchandise MERSO sebelum melanjutkan.')

@php
    $iconBySlug = [
        'apparel' => 'shirt',
        'tas-totebag' => 'bag',
        'tumbler-mug' => 'cup',
        'aksesoris' => 'tag',
        'souvenir' => 'gift',
        'stationery' => 'book',
    ];
@endphp

@section('content')
    <section class="glass-secondary">
        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8 lg:py-12">
            <nav class="text-sm text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="transition hover:text-merso-primary">Beranda</a>
                <span class="mx-1.5 text-slate-300">/</span>
                <a href="{{ route('products.index') }}" class="transition hover:text-merso-primary">Katalog Produk</a>
                <span class="mx-1.5 text-slate-300">/</span>
                <span class="font-semibold text-merso-navy" aria-current="page">Keranjang</span>
            </nav>

            <div class="mt-4 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="text-xs font-extrabold uppercase tracking-[0.2em] text-merso-primary">Belanja di MERSO</p>
                    <h1 class="mt-2 text-3xl font-extrabold text-merso-navy sm:text-4xl">Keranjang Belanja</h1>
                </div>
                @if ($items->isNotEmpty())
                    <p class="rounded-full bg-merso-light px-4 py-2 text-sm font-semibold text-merso-navy">
                        {{ $availableItems->sum('quantity') }} produk siap checkout
                    </p>
                @endif
            </div>

            @if (session('success'))
                <div class="mt-6 flex items-center gap-3 rounded-2xl bg-merso-light px-5 py-4 text-sm font-semibold text-merso-navy" role="status">
                    <span class="flex h-6 w-6 shrink-0 items-center justify-center btn-glass-primary rounded-full text-xs font-bold text-white">✓</span>
                    {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div class="mt-6 rounded-2xl border border-red-200 bg-red-50 px-5 py-4 text-sm font-semibold text-red-700" role="alert">
                    {{ session('error') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mt-6 rounded-2xl border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-700" role="alert">
                    <ul class="list-disc ps-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($items->isEmpty())
                {{-- Keranjang kosong --}}
                <div class="mt-10 rounded-[32px] border border-dashed border-merso-primary/40 bg-merso-light/40 px-6 py-16 text-center">
                    <span class="mx-auto flex h-20 w-20 items-center justify-center rounded-full glass-secondary text-merso-primary shadow-sm">
                        <x-icon name="cart" class="h-10 w-10" />
                    </span>
                    <h2 class="mt-6 text-2xl font-extrabold text-merso-navy">Keranjangmu masih kosong</h2>
                    <p class="mx-auto mt-2 max-w-md text-sm leading-relaxed text-slate-500">
                        Yuk jelajahi katalog merchandise resmi Al-Ma'soem dan temukan kaos, tumbler, totebag, atau souvenir favoritmu.
                    </p>
                    <div class="mt-7 flex flex-wrap justify-center gap-3">
                        <a href="{{ route('products.index') }}" class="inline-flex items-center gap-2 btn-glass-primary rounded-full px-6 py-3 text-sm font-bold text-white shadow-lg shadow-merso-primary/25 transition hover:bg-merso-navy">
                            Lanjut Belanja
                            <x-icon name="arrow" class="h-4 w-4" />
                        </a>
                    </div>
                </div>
            @else
                <div class="mt-9 grid gap-8 lg:grid-cols-[1fr_360px] lg:items-start">
                    {{-- Daftar item --}}
                    <div class="space-y-4">
                        <div class="hidden grid-cols-[1fr_170px_210px_110px] gap-4 px-5 text-xs font-extrabold uppercase tracking-[0.14em] text-slate-400 md:grid" aria-hidden="true">
                            <span>Produk</span>
                            <span>Harga Satuan</span>
                            <span>Jumlah</span>
                            <span class="text-right">Subtotal</span>
                        </div>

                        @foreach ($items as $item)
                            @php
                                $product = $item->product;
                                $variant = $item->variant;
                                $available = $item->is_available;
                                $icon = $iconBySlug[$product?->category?->slug] ?? 'bag';
                                $variantLabel = collect([$variant?->size ? 'Ukuran '.$variant->size : null, $variant?->color ? 'Warna '.$variant->color : null])->filter()->implode(' · ');
                                $imageUrl = $product?->image_url ?: ($product?->relationLoaded('images') && $product->images->isNotEmpty() ? $product->images->first()->image_url : null);
                            @endphp

                            <article class="rounded-3xl border {{ $available ? 'border-sky-200/70' : 'border-red-200 bg-red-50/40' }} glass-secondary p-5 shadow-[0_2px_16px_rgba(3,25,91,0.05)]">
                                <div class="grid gap-5 md:grid-cols-[1fr_170px_210px_110px] md:items-center">
                                    {{-- Produk --}}
                                    <div class="flex items-center gap-4">
                                        <div class="relative flex h-20 w-20 shrink-0 items-center justify-center overflow-hidden rounded-2xl" style="background: linear-gradient(135deg, #E9F5FC, #CFE9F7);">
                                            @if ($imageUrl)
                                                <img src="{{ $imageUrl }}" alt="{{ $product->name }}" loading="lazy" class="h-full w-full object-cover">
                                            @else
                                                <x-icon :name="$icon" class="h-9 w-9 text-merso-primary" />
                                            @endif
                                        </div>
                                        <div class="min-w-0">
                                            @if ($product)
                                                <a href="{{ route('products.show', $product->slug) }}" class="font-bold leading-snug text-merso-navy transition hover:text-merso-primary">{{ $product->name }}</a>
                                            @else
                                                <p class="font-bold text-merso-navy">Produk tidak tersedia</p>
                                            @endif
                                            <p class="mt-1 text-xs text-slate-500">
                                                SKU: <span class="font-semibold text-merso-dark">{{ $variant?->sku ?? $product?->sku ?? '—' }}</span>
                                                @if ($variantLabel)
                                                    <br>{{ $variantLabel }}
                                                @endif
                                            </p>
                                            @if (! $available)
                                                <p class="mt-1.5 inline-flex rounded-full bg-red-100 px-2.5 py-1 text-[11px] font-bold text-red-700">Produk tidak tersedia</p>
                                            @elseif ($item->exceeds_stock)
                                                <p class="mt-1.5 inline-flex rounded-full bg-merso-accent px-2.5 py-1 text-[11px] font-bold text-merso-navy">Stok tersisa {{ $item->available_stock }}</p>
                                            @endif
                                        </div>
                                    </div>

                                    {{-- Harga satuan --}}
                                    <div>
                                        <p class="text-xs font-bold uppercase tracking-[0.14em] text-slate-400 md:hidden">Harga Satuan</p>
                                        <p class="mt-1 font-bold text-merso-navy md:mt-0">{{ $item->formatted_unit_price }}</p>
                                    </div>

                                    {{-- Jumlah --}}
                                    <div>
                                        <p class="text-xs font-bold uppercase tracking-[0.14em] text-slate-400 md:hidden">Jumlah</p>
                                        @if ($available)
                                            <form method="POST" action="{{ route('cart.items.update', $item) }}" class="mt-1.5 flex items-center gap-2 md:mt-0">
                                                @csrf
                                                @method('PUT')
                                                <div class="inline-flex items-center overflow-hidden rounded-full border border-slate-300">
                                                    <button type="button" data-cart-delta="-1" class="px-3.5 py-2.5 font-bold text-merso-navy transition hover:bg-merso-light" aria-label="Kurangi jumlah {{ $product?->name }}">−</button>
                                                    <input
                                                        type="number"
                                                        name="quantity"
                                                        value="{{ $item->quantity }}"
                                                        min="1"
                                                        @if ($item->available_stock > 0) max="{{ $item->available_stock }}" @endif
                                                        class="w-12 border-x border-sky-200/70 py-2.5 text-center text-sm font-bold outline-none"
                                                        aria-label="Jumlah {{ $product?->name }}"
                                                    >
                                                    <button type="button" data-cart-delta="1" class="px-3.5 py-2.5 font-bold text-merso-navy transition hover:bg-merso-light" aria-label="Tambah jumlah {{ $product?->name }}">+</button>
                                                </div>
                                                <button type="submit" class="rounded-full border border-merso-primary/40 px-3.5 py-2 text-xs font-bold text-merso-primary transition hover:bg-merso-primary hover:text-white">Perbarui</button>
                                            </form>
                                        @else
                                            <p class="mt-1.5 text-sm text-slate-400 md:mt-0">{{ $item->quantity }} — tidak dapat diubah</p>
                                        @endif
                                    </div>

                                    {{-- Subtotal + hapus --}}
                                    <div class="flex items-center justify-between gap-3 md:block md:text-right">
                                        <div>
                                            <p class="text-xs font-bold uppercase tracking-[0.14em] text-slate-400 md:hidden">Subtotal</p>
                                            <p class="font-extrabold text-merso-navy">{{ $item->formatted_line_subtotal }}</p>
                                        </div>
                                        <form method="POST" action="{{ route('cart.items.destroy', $item) }}" class="md:mt-2" onsubmit="return confirm('Hapus produk ini dari keranjang?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-sm font-semibold text-red-600 transition hover:text-red-700 hover:underline">Hapus</button>
                                        </form>
                                    </div>
                                </div>
                            </article>
                        @endforeach

                        @if ($hasUnavailableItems)
                            <p class="rounded-2xl bg-merso-accent/60 px-5 py-3.5 text-sm font-semibold text-merso-navy" role="status">
                                Ada item yang tidak tersedia atau stoknya berubah. Item tersebut tidak dihitung dalam total — silakan hapus item yang tidak tersedia.
                            </p>
                        @endif
                    </div>

                    {{-- Ringkasan belanja --}}
                    <aside class="rounded-[28px] border border-sky-200/70 glass-secondary p-6 shadow-[0_8px_30px_rgba(3,25,91,0.08)] lg:sticky lg:top-40" aria-labelledby="cart-summary-title">
                        <h2 id="cart-summary-title" class="text-lg font-extrabold text-merso-navy">Ringkasan Belanja</h2>
                        <dl class="mt-5 space-y-3 text-sm">
                            <div class="flex items-center justify-between">
                                <dt class="text-slate-500">Subtotal ({{ $availableItems->sum('quantity') }} produk)</dt>
                                <dd class="font-bold text-merso-dark">{{ $formattedTotal }}</dd>
                            </div>
                            <div class="flex items-center justify-between">
                                <dt class="text-slate-500">Pengiriman</dt>
                                <dd class="text-slate-400">Dihitung saat checkout</dd>
                            </div>
                            <div class="flex items-center justify-between border-t border-dashed border-sky-200/70 pt-4">
                                <dt class="font-bold text-merso-navy">Total Belanja</dt>
                                <dd class="text-xl font-extrabold text-merso-navy">{{ $formattedTotal }}</dd>
                            </div>
                        </dl>

                        <a
                            href="{{ route('checkout.index') }}"
                            class="mt-6 flex w-full items-center justify-center gap-2 btn-glass-primary rounded-full px-6 py-3.5 text-sm font-bold text-white shadow-lg shadow-merso-primary/25 transition hover:bg-merso-navy"
                        >
                            Lanjut Checkout
                            <x-icon name="arrow" class="h-4 w-4" />
                        </a>
                        <a href="{{ route('products.index') }}" class="mt-3 flex w-full items-center justify-center rounded-full border border-merso-primary/40 px-6 py-3.5 text-sm font-bold text-merso-primary transition hover:bg-merso-light hover:text-merso-navy">
                            Lanjut Belanja
                        </a>
                        <p class="mt-4 text-center text-xs leading-relaxed text-slate-400">
                            Harga satuan tersimpan saat produk dimasukkan ke keranjang. Ongkos kirim dihitung pada tahap checkout nanti.
                        </p>
                    </aside>
                </div>
            @endif
        </div>
    </section>
@endsection
