@extends('layouts.app')

@section('title', 'MERSO — Merchandise & Souvenir Al-Ma\'soem Bandung')
@section('description', 'Belanja merchandise dan souvenir resmi Al-Ma\'soem Bandung: kaos, tumbler, totebag, dan paket souvenir khas Bandung.')

@section('content')
    <x-home.hero />

    {{-- Keunggulan toko --}}
    <section class="border-b border-merso-light glass-secondary" aria-label="Keunggulan belanja di MERSO">
        <div class="mx-auto grid max-w-7xl grid-cols-1 gap-4 px-4 py-6 sm:grid-cols-3 sm:px-6 lg:px-8">
            @foreach ([
                ['truck', 'Pengiriman Cepat', 'Dikemas rapi dan dikirim dari Bandung.'],
                ['shield', 'Produk Resmi', 'Merchandise asli Al-Ma\'soem Bandung.'],
                ['gift', 'Cocok untuk Hadiah', 'Paket souvenir untuk kelulusan & kenang-kenangan.'],
            ] as [$icon, $title, $description])
                <div class="flex items-center gap-4 rounded-2xl px-2 py-1">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-merso-light text-merso-primary">
                        <x-icon :name="$icon" class="h-6 w-6" />
                    </span>
                    <span>
                        <span class="block text-sm font-bold text-merso-navy">{{ $title }}</span>
                        <span class="block text-sm text-slate-500">{{ $description }}</span>
                    </span>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Kategori merchandise --}}
    <section id="kategori" class="scroll-mt-36 glass-secondary">
        <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
            <p class="text-xs font-extrabold uppercase tracking-[0.2em] text-merso-primary">Jelajahi</p>
            <div class="mt-2 flex flex-wrap items-end justify-between gap-4">
                <h2 class="text-2xl font-extrabold text-merso-navy sm:text-3xl">Kategori Merchandise</h2>
                <p id="search-info" class="hidden rounded-full bg-merso-light px-4 py-1.5 text-sm font-semibold text-merso-navy" role="status"></p>
            </div>
            <div class="mt-8 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @forelse ($categories as $category)
                    <x-home.category-card :category="$category" />
                @empty
                    <p class="rounded-3xl border border-dashed border-merso-primary/40 px-6 py-10 text-center text-sm text-slate-500 sm:col-span-2 lg:col-span-3">Belum ada kategori aktif saat ini.</p>
                @endforelse
            </div>
        </div>
    </section>

    {{-- Produk unggulan --}}
    <x-home.product-section
        id="produk-unggulan"
        title="Produk Unggulan"
        subtitle="Paling dicari dan paling disukai pembeli — pilihan terlaris dari koleksi MERSO."
        :products="$featuredProducts"
        empty-message="Belum ada produk unggulan saat ini."
        accent
    />

    {{-- Banner promosi tambahan --}}
    <x-home.promo-banner />

    {{-- Produk terbaru --}}
    <x-home.product-section
        id="produk-terbaru"
        title="Produk Terbaru"
        subtitle="Baru saja tiba di MERSO. Jadi yang pertama memilikinya sebelum kehabisan."
        :products="$latestProducts"
        empty-message="Belum ada produk terbaru saat ini."
    />
@endsection
