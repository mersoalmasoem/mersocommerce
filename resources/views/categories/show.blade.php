@extends('layouts.app')

@section('title', $category->name.' — MERSO Al-Ma\'soem Bandung')
@section('description', $category->description ?: 'Produk kategori '.$category->name.' di MERSO Merchandise & Souvenir Al-Ma\'soem Bandung.')

@section('content')
    {{-- Kepala kategori --}}
    <section class="bg-gradient-to-br from-merso-navy via-merso-primary to-[#2B7FD4]">
        <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
            <nav class="text-sm text-white/70" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="transition hover:text-white">Beranda</a>
                <span class="mx-1.5 text-white/40">/</span>
                <a href="{{ route('products.index') }}" class="transition hover:text-white">Katalog Produk</a>
                <span class="mx-1.5 text-white/40">/</span>
                <span class="font-semibold text-white" aria-current="page">{{ $category->name }}</span>
            </nav>

            <div class="mt-5 flex flex-wrap items-end justify-between gap-4">
                <div class="max-w-2xl">
                    <span class="inline-flex rounded-full bg-merso-accent px-4 py-1.5 text-xs font-extrabold uppercase tracking-[0.14em] text-merso-navy">Kategori</span>
                    <h1 class="mt-4 text-3xl font-extrabold text-white sm:text-4xl">{{ $category->name }}</h1>
                    @if ($category->description)
                        <p class="mt-2 text-sm leading-relaxed text-white/80 sm:text-base">{{ $category->description }}</p>
                    @endif
                </div>
                <p class="rounded-full bg-white/15 px-4 py-2 text-sm font-semibold text-white backdrop-blur">
                    {{ $products->total() }} produk
                </p>
            </div>
        </div>
    </section>

    {{-- Pencarian dalam kategori + daftar produk --}}
    <section class="glass-secondary">
        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
            <x-catalog.filter-bar
                :action="route('categories.show', $category->slug)"
                :search="$search"
                :categories="$categories"
                selected-category-slug=""
                :show-category-filter="false"
                :reset-url="route('categories.show', $category->slug)"
                search-placeholder="Cari dalam kategori ini…"
            />

            {{-- Pindah kategori --}}
            <nav class="scroll-fade-x mt-4 flex gap-2 overflow-x-auto pb-1 no-scrollbar" aria-label="Pindah kategori">
                <a href="{{ route('products.index') }}" class="shrink-0 rounded-full glass-secondary px-4 py-2 text-sm font-semibold text-merso-dark ring-1 ring-slate-200 transition hover:bg-merso-light hover:text-merso-navy">Semua Produk</a>
                @foreach ($categories as $otherCategory)
                    <a
                        href="{{ route('categories.show', $otherCategory->slug) }}"
                        class="shrink-0 rounded-full px-4 py-2 text-sm font-semibold transition {{ $otherCategory->is($category) ? 'bg-merso-primary text-white' : 'glass-secondary text-merso-dark ring-1 ring-slate-200 hover:bg-merso-light hover:text-merso-navy' }}"
                        @if ($otherCategory->is($category)) aria-current="page" @endif
                    >
                        {{ $otherCategory->name }}
                    </a>
                @endforeach
            </nav>

            <div class="mt-8">
                @if ($products->total() > 0)
                    @if ($search !== '')
                        <p class="mb-6 text-sm text-slate-500" role="status">
                            Menampilkan hasil untuk “<strong class="text-merso-navy">{{ $search }}</strong>” pada kategori {{ $category->name }}.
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
                        <h2 class="mt-5 text-xl font-extrabold text-merso-navy">Belum ada produk yang cocok</h2>
                        <p class="mx-auto mt-2 max-w-md text-sm leading-relaxed text-slate-500">
                            @if ($search !== '')
                                Belum ada produk bernama “{{ $search }}” dalam kategori {{ $category->name }}. Coba kata kunci lain.
                            @else
                                Kategori {{ $category->name }} belum memiliki produk aktif. Jelajahi kategori lain, yuk.
                            @endif
                        </p>
                        <a href="{{ route('products.index') }}" class="mt-6 inline-flex btn-glass-primary rounded-full px-6 py-3 text-sm font-semibold text-white transition hover:bg-merso-navy">
                            Ke Katalog Utama
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </section>
@endsection
