@extends('layouts.app')

@section('title', 'Katalog Produk — MERSO Al-Ma\'soem Bandung')
@section('description', 'Jelajahi katalog merchandise resmi MERSO: kaos, jaket, tumbler, mug, topi, tas, dan alat tulis Al-Ma\'soem Bandung.')

@section('content')
    {{-- Kepala katalog --}}
    <section class="bg-gradient-to-br from-merso-light via-white to-merso-light">
        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
            <nav class="text-sm text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="transition hover:text-merso-primary">Beranda</a>
                <span class="mx-1.5 text-slate-300">/</span>
                <span class="font-semibold text-merso-navy" aria-current="page">Katalog Produk</span>
            </nav>

            <div class="mt-4 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="text-xs font-extrabold uppercase tracking-[0.2em] text-merso-primary">Belanja di MERSO</p>
                    <h1 class="mt-2 text-3xl font-extrabold text-merso-navy sm:text-4xl">Katalog Produk</h1>
                    <p class="mt-2 max-w-2xl text-sm leading-relaxed text-slate-500 sm:text-base">
                        Merchandise resmi Al-Ma'soem Bandung untuk siswa, orang tua, dan alumni. Cari dan saring berdasarkan kategori favoritmu.
                    </p>
                </div>
                <p class="rounded-full glass-secondary px-4 py-2 text-sm font-semibold text-merso-navy shadow-sm ring-1 ring-merso-light">
                    {{ $products->total() }} produk ditemukan
                </p>
            </div>

            <div class="mt-7">
                <x-catalog.filter-bar
                    :action="route('products.index')"
                    :search="$search"
                    :categories="$categories"
                    :selected-category-slug="$selectedCategorySlug"
                    :reset-url="route('products.index')"
                    search-placeholder="Cari kaos, tumbler, totebag…"
                />
            </div>
        </div>
    </section>

    {{-- Daftar produk --}}
    <section class="glass-secondary">
        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
            @if ($products->total() > 0)
                @if ($search !== '' || $selectedCategorySlug !== '')
                    <p class="mb-6 text-sm text-slate-500" role="status">
                        Menampilkan hasil
                        @if ($search !== '') untuk “<strong class="text-merso-navy">{{ $search }}</strong>” @endif
                        @if ($selectedCategorySlug !== '')
                            pada kategori <strong class="text-merso-navy">{{ $categories->firstWhere('slug', $selectedCategorySlug)?->name ?? $selectedCategorySlug }}</strong>
                        @endif
                    </p>
                @endif

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                    @foreach ($products as $product)
                        <x-product.card :product="$product" />
                    @endforeach
                </div>

                <div class="mt-10">
                    {{ $products->links() }}
                </div>
            @else
                <div class="rounded-[32px] border border-dashed border-merso-primary/40 bg-merso-light/40 px-6 py-16 text-center">
                    <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-full glass-secondary text-merso-primary shadow-sm">
                        <x-icon name="search" class="h-8 w-8" />
                    </span>
                    <h2 class="mt-5 text-xl font-extrabold text-merso-navy">Produk tidak ditemukan</h2>
                    <p class="mx-auto mt-2 max-w-md text-sm leading-relaxed text-slate-500">
                        @if ($search !== '')
                            Belum ada produk dengan nama “{{ $search }}”. Coba kata kunci lain atau jelajahi semua kategori.
                        @else
                            Belum ada produk aktif pada kategori ini. Silakan kembali ke katalog utama.
                        @endif
                    </p>
                    <a href="{{ route('products.index') }}" class="mt-6 inline-flex btn-glass-primary rounded-full px-6 py-3 text-sm font-semibold text-white transition hover:bg-merso-navy">
                        Lihat Semua Produk
                    </a>
                </div>
            @endif
        </div>
    </section>
@endsection
