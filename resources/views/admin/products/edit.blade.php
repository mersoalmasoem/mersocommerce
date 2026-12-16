@extends('layouts.admin')

@section('title', 'Edit Produk — Admin MERSO')
@section('page-title', 'Edit Produk')

@section('content')
    <div class="mx-auto max-w-3xl">
        <nav class="text-sm text-slate-500" aria-label="Breadcrumb">
            <a href="{{ route('admin.products.index') }}" class="transition hover:text-merso-primary">Daftar Produk</a>
            <span class="mx-1.5 text-slate-300">/</span>
            <span class="font-semibold text-merso-navy" aria-current="page">{{ $product->name }}</span>
        </nav>

        <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-extrabold text-merso-navy sm:text-3xl">Edit Produk</h1>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.products.variants.index', $product) }}" class="rounded-full bg-merso-navy px-5 py-2.5 text-sm font-bold text-white transition hover:bg-merso-primary">
                    Kelola Varian ({{ $product->active_variants_count }} aktif)
                </a>
                <a href="{{ route('products.show', $product->slug) }}" target="_blank" rel="noopener" class="rounded-full border border-sky-200/70 glass-secondary px-5 py-2.5 text-sm font-bold text-merso-dark transition hover:bg-merso-light">Lihat di Toko ↗</a>
            </div>
        </div>

        @if ($product->order_items_count > 0)
            <div class="mt-5 rounded-2xl bg-merso-accent/60 px-5 py-3.5 text-sm font-semibold text-merso-navy" role="status">
                Produk ini sudah memiliki riwayat pesanan ({{ $product->order_items_count }} item). Produk tidak dapat dihapus permanen — gunakan Batal Aktif/Nonaktifkan bila perlu. Snapshot pada pesanan lama tetap aman.
            </div>
        @endif

        @if ($errors->any())
            <div class="mt-6 rounded-2xl border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-700" role="alert">
                <ul class="list-disc ps-5">
                    @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('admin.products.update', $product) }}" enctype="multipart/form-data" class="mt-7 rounded-[28px] border border-sky-200/70 glass-secondary p-6 shadow-[0_8px_30px_rgba(3,25,91,0.07)] sm:p-8">
            @csrf
            @method('PUT')
            @include('admin.products._form', ['product' => $product, 'categories' => $categories])
            <div class="mt-7 flex flex-wrap gap-3">
                <button type="submit" class="btn-glass-primary rounded-full px-6 py-3 text-sm font-bold text-white shadow-lg shadow-merso-primary/25 transition hover:bg-merso-navy">Simpan Perubahan</button>
                <a href="{{ route('admin.products.index') }}" class="inline-flex items-center rounded-full border border-sky-200/70 px-6 py-3 text-sm font-bold text-merso-dark transition hover:bg-merso-light">Kembali</a>
            </div>
        </form>
    </div>
@endsection
