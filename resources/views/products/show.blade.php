@extends('layouts.app')

@section('title', $product->name.' — MERSO Al-Ma\'soem Bandung')
@section('description', $product->description ?: 'Detail produk '.$product->name.' di MERSO Merchandise & Souvenir Al-Ma\'soem Bandung.')

@php
    $galleryImages = $product->images
        ->map(fn ($image) => ['url' => $image->image_url, 'alt' => $image->alt_text ?: $product->name])
        ->filter(fn ($image) => ! empty($image['url']))
        ->values();

    if ($galleryImages->isEmpty() && $product->image_url) {
        $galleryImages = collect([['url' => $product->image_url, 'alt' => $product->name]]);
    }

    $hasVariants = $variantsForJs->isNotEmpty();
    $hasAnyVariants = $product->variants->isNotEmpty();
    $colorSwatches = [
        'navy' => '#303489',
        'biru' => '#1D5BA8',
        'putih' => '#FFFFFF',
        'hitam' => '#374151',
        'merah' => '#DC2626',
        'kuning' => '#F5F177',
        'hijau' => '#15803D',
        'abu' => '#9CA3AF',
    ];
@endphp

@section('content')
    <div id="product-detail" class="glass-secondary">
        <section class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8 lg:py-12">
            {{-- Breadcrumb --}}
            <nav class="text-sm text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="transition hover:text-merso-primary">Beranda</a>
                <span class="mx-1.5 text-slate-300">/</span>
                <a href="{{ route('products.index') }}" class="transition hover:text-merso-primary">Katalog Produk</a>
                <span class="mx-1.5 text-slate-300">/</span>
                @if ($product->category)
                    <a href="{{ route('categories.show', $product->category->slug) }}" class="transition hover:text-merso-primary">{{ $product->category->name }}</a>
                    <span class="mx-1.5 text-slate-300">/</span>
                @endif
                <span class="font-semibold text-merso-navy" aria-current="page">{{ $product->name }}</span>
            </nav>

            <div class="mt-8 grid gap-10 lg:grid-cols-2 lg:gap-14">
                {{-- Galeri --}}
                <div>
                    <div class="relative aspect-[4/3] overflow-hidden rounded-[28px] border border-sky-200/70 shadow-[0_8px_30px_rgba(3,25,91,0.08)]" style="background: linear-gradient(135deg, #E9F5FC, #CFE9F7);">
                        @if ($galleryImages->isNotEmpty())
                            <img id="gallery-main-image" src="{{ $galleryImages->first()['url'] }}" alt="{{ $galleryImages->first()['alt'] }}" class="h-full w-full object-cover">
                        @else
                            <span class="absolute -right-4 -top-6 select-none text-[140px] font-extrabold leading-none text-white/40" aria-hidden="true">{{ Str::upper(Str::substr($product->name, 0, 1)) }}</span>
                            <div class="absolute inset-0 flex flex-col items-center justify-center gap-3 text-merso-primary">
                                <span class="flex h-28 w-28 items-center justify-center rounded-[32px] bg-white/95 shadow-xl shadow-merso-navy/10">
                                    <x-icon :name="$productIcon" class="h-14 w-14" />
                                </span>
                                <p class="text-sm font-semibold text-merso-navy">Foto produk segera hadir</p>
                            </div>
                        @endif

                        @if ($product->is_featured)
                            <span class="absolute left-4 top-4 rounded-full bg-merso-navy px-3 py-1 text-[11px] font-bold uppercase tracking-wide text-white">Unggulan</span>
                        @endif
                    </div>

                    @if ($galleryImages->count() > 1)
                        <div class="scroll-fade-x mt-4 flex gap-3 overflow-x-auto pb-1 no-scrollbar" aria-label="Galeri foto produk">
                            @foreach ($galleryImages as $index => $image)
                                <button
                                    type="button"
                                    data-gallery-thumb="{{ $image['url'] }}"
                                    data-gallery-alt="{{ $image['alt'] }}"
                                    class="shrink-0 overflow-hidden rounded-2xl ring-2 transition {{ $index === 0 ? 'ring-merso-primary' : 'ring-transparent hover:ring-merso-primary/40' }}"
                                    aria-label="Lihat foto {{ $index + 1 }}"
                                >
                                    <img src="{{ $image['url'] }}" alt="{{ $image['alt'] }}" loading="lazy" class="h-20 w-24 object-cover">
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- Informasi produk --}}
                <div>
                    @if ($product->category)
                        <a href="{{ route('categories.show', $product->category->slug) }}" class="inline-flex rounded-full bg-merso-light px-4 py-1.5 text-xs font-extrabold uppercase tracking-[0.14em] text-merso-primary transition hover:bg-merso-primary hover:text-white">
                            {{ $product->category->name }}
                        </a>
                    @endif

                    <h1 class="mt-4 text-3xl font-extrabold leading-tight text-merso-navy sm:text-4xl">{{ $product->name }}</h1>

                    <p class="mt-3 text-sm text-slate-500">
                        SKU: <span id="detail-sku" class="font-bold text-merso-dark">{{ $product->sku }}</span>
                    </p>

                    <div class="mt-5 flex flex-wrap items-baseline gap-3">
                        <p id="detail-price" class="text-3xl font-extrabold text-merso-navy">{{ $product->formatted_price }}</p>
                        <p id="detail-price-note" class="hidden text-sm font-semibold text-merso-primary"></p>
                    </div>

                    <p id="detail-stock" class="mt-3 inline-flex items-center gap-2 rounded-full px-3.5 py-1.5 text-sm font-semibold {{ $hasVariants ? 'bg-merso-light text-merso-navy' : (! $hasAnyVariants && $product->stock > 0 ? 'bg-merso-light text-merso-navy' : 'bg-slate-100 text-slate-500') }}">
                        @if ($hasAnyVariants && ! $hasVariants)
                            ● Stok habis
                        @elseif ($hasVariants)
                            Pilih varian untuk melihat ketersediaan stok
                        @elseif ($product->stock > 0)
                            ● Stok tersedia: {{ $product->stock }}
                        @else
                            ● Stok habis
                        @endif
                    </p>
                    <p id="detail-variant-hint" class="mt-2 hidden text-sm text-slate-500" role="status"></p>

                    @if ($product->description)
                        <p class="mt-6 leading-relaxed text-slate-600">{{ $product->description }}</p>
                    @endif

                    {{-- Pilihan varian --}}
                    @if ($sizes->isNotEmpty())
                        <fieldset class="mt-8" data-variant-group="size">
                            <legend class="text-sm font-bold text-merso-navy">
                                Ukuran: <span class="font-semibold text-slate-500" data-selected-size-label>—</span>
                            </legend>
                            <div class="mt-3 flex flex-wrap gap-2.5">
                                @foreach ($sizes as $size)
                                    @php $sizeOutOfStock = $variantsForJs->where('size', $size)->sum('stock') <= 0; @endphp
                                    <button
                                        type="button"
                                        data-variant-size="{{ $size }}"
                                        aria-pressed="false"
                                        class="min-w-14 rounded-full border px-4 py-2.5 text-sm font-bold transition focus:outline-none focus:ring-4 focus:ring-merso-primary/20 {{ $sizeOutOfStock ? 'border-sky-200/70 bg-merso-light/50 text-slate-600 line-through' : 'border-slate-300 glass-secondary text-merso-dark hover:border-merso-primary hover:text-merso-navy' }}"
                                    >
                                        {{ $size }}
                                    </button>
                                @endforeach
                            </div>
                        </fieldset>
                    @endif

                    @if ($colors->isNotEmpty())
                        <fieldset class="mt-6" data-variant-group="color">
                            <legend class="text-sm font-bold text-merso-navy">
                                Warna: <span class="font-semibold text-slate-500" data-selected-color-label>—</span>
                            </legend>
                            <div class="mt-3 flex flex-wrap gap-2.5">
                                @foreach ($colors as $color)
                                    @php
                                        $swatch = $colorSwatches[strtolower($color)] ?? '#E9F5FC';
                                        $colorOutOfStock = $variantsForJs->where('color', $color)->sum('stock') <= 0;
                                    @endphp
                                    <button
                                        type="button"
                                        data-variant-color="{{ $color }}"
                                        aria-pressed="false"
                                        class="inline-flex items-center gap-2 rounded-full border px-4 py-2.5 text-sm font-bold transition focus:outline-none focus:ring-4 focus:ring-merso-primary/20 {{ $colorOutOfStock ? 'border-sky-200/70 bg-merso-light/50 text-slate-600' : 'border-slate-300 glass-secondary text-merso-dark hover:border-merso-primary hover:text-merso-navy' }}"
                                    >
                                        <span class="h-4 w-4 rounded-full ring-1 ring-slate-300" style="background-color: {{ $swatch }};" aria-hidden="true"></span>
                                        {{ $color }}
                                    </button>
                                @endforeach
                            </div>
                        </fieldset>
                    @endif

                    {{-- Jumlah & tombol beli (form ke keranjang; harga diambil server dari database) --}}
                    @if (session('success'))
                        <div class="mt-6 flex items-center gap-3 rounded-2xl bg-merso-light px-5 py-4 text-sm font-semibold text-merso-navy" role="status">
                            <span class="flex h-6 w-6 shrink-0 items-center justify-center btn-glass-primary rounded-full text-xs font-bold text-white">✓</span>
                            {{ session('success') }}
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

                    <form method="POST" action="{{ route('cart.items.store') }}" id="add-to-cart-form">
                        @csrf
                        <input type="hidden" name="product_id" value="{{ $product->id }}">
                        <input type="hidden" name="variant_id" id="detail-variant-id" value="">
                        <div class="mt-8 flex flex-wrap items-center gap-3">
                            <div>
                                <label for="detail-quantity" class="mb-1.5 block text-sm font-bold text-merso-navy">Jumlah</label>
                                <div class="inline-flex items-center overflow-hidden rounded-full border border-slate-300 glass-secondary">
                                    <button type="button" id="quantity-minus" class="px-4 py-3 text-lg font-bold text-merso-navy transition hover:bg-merso-light disabled:cursor-not-allowed disabled:opacity-40" aria-label="Kurangi jumlah">−</button>
                                    <input
                                        id="detail-quantity"
                                        name="quantity"
                                        type="number"
                                        min="1"
                                        value="{{ old('quantity', 1) }}"
                                        class="w-14 border-x border-sky-200/70 py-3 text-center text-sm font-bold text-merso-dark outline-none"
                                        aria-describedby="detail-max-stock"
                                    >
                                    <button type="button" id="quantity-plus" class="px-4 py-3 text-lg font-bold text-merso-navy transition hover:bg-merso-light disabled:cursor-not-allowed disabled:opacity-40" aria-label="Tambah jumlah">+</button>
                                </div>
                                <p id="detail-max-stock" class="mt-1.5 text-xs text-slate-600">
                                    @if ($hasVariants)
                                        Maks. mengikuti stok varian yang dipilih
                                    @elseif ($hasAnyVariants)
                                        Tidak ada varian aktif — produk tidak dapat dibeli
                                    @else
                                        Maks. {{ $product->stock }} pembelian
                                    @endif
                                </p>
                            </div>

                            <button
                                type="submit"
                                id="detail-buy-button"
                                @disabled($hasVariants || ($hasAnyVariants && ! $hasVariants) || $product->stock <= 0)
                                class="mt-6 inline-flex items-center gap-2 rounded-full px-7 py-3.5 text-sm font-bold text-white shadow-lg transition focus:outline-none focus:ring-4 focus:ring-merso-primary/25 active:scale-[0.98] {{ $hasVariants || ($hasAnyVariants && ! $hasVariants) || $product->stock <= 0 ? 'cursor-not-allowed bg-slate-300 shadow-none' : 'btn-glass-primary shadow-merso-primary/25 hover:bg-merso-navy' }}"
                            >
                                <x-icon name="cart" class="h-5 w-5" />
                                <span id="detail-buy-label">{{ $hasAnyVariants && ! $hasVariants ? 'Stok Habis' : ($hasVariants ? 'Pilih Varian Dulu' : ($product->stock > 0 ? 'Tambah ke Keranjang' : 'Stok Habis')) }}</span>
                            </button>
                        </div>
                    </form>

                    {{-- Keunggulan --}}
                    <div class="mt-9 grid gap-3 sm:grid-cols-2">
                        <div class="flex items-center gap-3 rounded-2xl bg-merso-light/60 px-4 py-3.5">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full glass-secondary text-merso-primary"><x-icon name="shield" class="h-5 w-5" /></span>
                            <span class="text-sm leading-snug"><strong class="block text-merso-navy">Produk Resmi</strong><span class="text-slate-500">Merchandise asli Al-Ma'soem</span></span>
                        </div>
                        <div class="flex items-center gap-3 rounded-2xl bg-merso-light/60 px-4 py-3.5">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full glass-secondary text-merso-primary"><x-icon name="truck" class="h-5 w-5" /></span>
                            <span class="text-sm leading-snug"><strong class="block text-merso-navy">Dikirim dari Bandung</strong><span class="text-slate-500">Dikemas rapi untuk pengiriman</span></span>
                        </div>
                    </div>

                    <a href="{{ route('products.index') }}" class="mt-7 inline-flex items-center gap-1.5 text-sm font-semibold text-merso-primary transition hover:text-merso-navy">
                        ← Kembali ke katalog
                    </a>
                </div>
            </div>
        </section>

        {{-- Produk terkait --}}
        @if ($relatedProducts->isNotEmpty())
            <section class="border-t border-merso-light bg-merso-light/40" aria-labelledby="related-title">
                <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
                    <p class="text-xs font-extrabold uppercase tracking-[0.2em] text-merso-primary">Lengkapi Koleksimu</p>
                    <h2 id="related-title" class="mt-2 text-2xl font-extrabold text-merso-navy">Produk Terkait</h2>
                    <div class="mt-7 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                        @foreach ($relatedProducts as $relatedProduct)
                            <x-product.card :product="$relatedProduct" />
                        @endforeach
                    </div>
                </div>
            </section>
        @endif
    </div>

    <script type="application/json" id="product-variants-data">@json($variantsForJs)</script>
    <script>
        window.__mersoProductDetail = {
            hasVariants: @json($hasVariants),
            basePrice: {{ (int) $product->price }},
            baseStock: {{ (int) ($hasAnyVariants && ! $hasVariants ? 0 : $product->stock) }},
            baseSku: @json($product->sku),
            productName: @json($product->name),
        };
    </script>
@endsection
