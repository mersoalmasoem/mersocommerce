@extends('layouts.admin')

@section('title', 'Varian Produk — Admin MERSO')
@section('page-title', 'Kelola Varian')

@section('content')
    <div class="mx-auto max-w-4xl">
        <nav class="text-sm text-slate-500" aria-label="Breadcrumb">
            <a href="{{ route('admin.products.index') }}" class="transition hover:text-merso-primary">Daftar Produk</a>
            <span class="mx-1.5 text-slate-300">/</span>
            <a href="{{ route('admin.products.edit', $product) }}" class="transition hover:text-merso-primary">{{ $product->name }}</a>
            <span class="mx-1.5 text-slate-300">/</span>
            <span class="font-semibold text-merso-navy" aria-current="page">Varian</span>
        </nav>

        <div class="mt-4 flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-2xl font-extrabold text-merso-navy sm:text-3xl">Varian: {{ $product->name }}</h1>
                <p class="mt-1 text-sm text-slate-500">SKU produk: <strong class="text-merso-dark">{{ $product->sku }}</strong> · Harga utama: <strong class="text-merso-dark">{{ $product->formatted_price }}</strong></p>
            </div>
            <a href="{{ route('admin.products.edit', $product) }}" class="rounded-full border border-sky-200/70 glass-secondary px-5 py-2.5 text-sm font-bold text-merso-dark transition hover:bg-merso-light">← Edit Produk</a>
        </div>

        @if ($errors->any())
            <div class="mt-6 rounded-2xl border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-700" role="alert">
                <ul class="list-disc ps-5">
                    @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            </div>
        @endif

        {{-- Tambah varian --}}
        <section class="mt-7 rounded-[28px] border border-sky-200/70 glass-secondary p-6 shadow-[0_8px_30px_rgba(3,25,91,0.07)] sm:p-8" aria-labelledby="add-variant-title">
            <h2 id="add-variant-title" class="text-lg font-extrabold text-merso-navy">Tambah Varian Baru</h2>
            <form method="POST" action="{{ route('admin.products.variants.store', $product) }}" class="mt-5 grid gap-4 sm:grid-cols-2">
                @csrf
                <div>
                    <label for="new-size" class="mb-1.5 block text-sm font-bold text-merso-navy">Ukuran</label>
                    <input id="new-size" name="size" type="text" value="{{ old('size') }}" placeholder="Mis. L atau All Size" class="w-full rounded-2xl border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15">
                </div>
                <div>
                    <label for="new-color" class="mb-1.5 block text-sm font-bold text-merso-navy">Warna</label>
                    <input id="new-color" name="color" type="text" value="{{ old('color') }}" placeholder="Mis. Navy" class="w-full rounded-2xl border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15">
                </div>
                <div>
                    <label for="new-sku" class="mb-1.5 block text-sm font-bold text-merso-navy">SKU Varian <span class="text-red-600">*</span></label>
                    <input id="new-sku" name="sku" type="text" value="{{ old('sku') }}" required placeholder="MRS-APR-001-L" class="w-full rounded-2xl border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15">
                </div>
                <div>
                    <label for="new-price" class="mb-1.5 block text-sm font-bold text-merso-navy">Harga Khusus (Rp)</label>
                    <input id="new-price" name="price" type="number" min="0" step="1" value="{{ old('price') }}" placeholder="Kosongkan = harga produk utama" class="w-full rounded-2xl border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15">
                </div>
                <div>
                    <label for="new-stock" class="mb-1.5 block text-sm font-bold text-merso-navy">Stok <span class="text-red-600">*</span></label>
                    <input id="new-stock" name="stock" type="number" min="0" step="1" value="{{ old('stock', 0) }}" required class="w-full rounded-2xl border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15">
                </div>
                <label class="inline-flex items-center gap-2 self-end pb-1 text-sm font-semibold text-merso-dark">
                    <input type="checkbox" name="is_active" value="1" class="h-4 w-4 rounded border-slate-300 accent-[#1951FC]" checked>
                    Varian aktif
                </label>
                <div class="sm:col-span-2">
                    <button type="submit" class="btn-glass-primary rounded-full px-6 py-3 text-sm font-bold text-white shadow-lg shadow-merso-primary/25 transition hover:bg-merso-navy">Tambah Varian</button>
                </div>
            </form>
        </section>

        {{-- Daftar varian --}}
        <section class="mt-6 space-y-4" aria-label="Daftar varian produk">
            @if ($variants->isEmpty())
                <div class="rounded-2xl border border-dashed border-merso-primary/40 glass-secondary px-6 py-10 text-center text-sm text-slate-500">
                    Produk ini belum memiliki varian. Pelanggan akan memakai harga dan stok utama produk.
                </div>
            @endif

            @foreach ($variants as $variant)
                <article class="rounded-[24px] border {{ $variant->is_active ? 'border-sky-200/70' : 'border-sky-200/70 bg-merso-light/50 opacity-80' }} glass-secondary p-5 shadow-[0_2px_16px_rgba(3,25,91,0.05)] sm:p-6" @style(!$variant->is_active ? 'background-color:#F8FAFC' : '')>
                    <form method="POST" action="{{ route('admin.products.variants.update', [$product, $variant]) }}" class="grid gap-4 sm:grid-cols-2">
                        @csrf
                        @method('PUT')
                        <div class="flex flex-wrap items-center gap-2 sm:col-span-2">
                            <p class="font-extrabold text-merso-navy">{{ $variant->sku }}</p>
                            @if ($variant->is_active)
                                <span class="rounded-full bg-merso-light px-2.5 py-1 text-[11px] font-extrabold text-merso-primary">Aktif</span>
                            @else
                                <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-extrabold text-slate-500">Nonaktif</span>
                            @endif
                            @if ($variant->stock <= 0)
                                <span class="rounded-full bg-red-100 px-2.5 py-1 text-[11px] font-extrabold text-red-700">Stok Habis</span>
                            @elseif ($variant->stock <= 10)
                                <span class="rounded-full bg-merso-accent px-2.5 py-1 text-[11px] font-extrabold text-merso-navy">Stok Rendah ({{ $variant->stock }})</span>
                            @endif
                        </div>

                        <div>
                            <label for="size-{{ $variant->id }}" class="mb-1.5 block text-sm font-bold text-merso-navy">Ukuran</label>
                            <input id="size-{{ $variant->id }}" name="size" type="text" value="{{ old('size', $variant->size) }}" class="w-full rounded-2xl border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15">
                        </div>
                        <div>
                            <label for="color-{{ $variant->id }}" class="mb-1.5 block text-sm font-bold text-merso-navy">Warna</label>
                            <input id="color-{{ $variant->id }}" name="color" type="text" value="{{ old('color', $variant->color) }}" class="w-full rounded-2xl border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15">
                        </div>
                        <div>
                            <label for="sku-{{ $variant->id }}" class="mb-1.5 block text-sm font-bold text-merso-navy">SKU Varian</label>
                            <input id="sku-{{ $variant->id }}" name="sku" type="text" value="{{ old('sku', $variant->sku) }}" required class="w-full rounded-2xl border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15">
                        </div>
                        <div>
                            <label for="price-{{ $variant->id }}" class="mb-1.5 block text-sm font-bold text-merso-navy">Harga Khusus (Rp)</label>
                            <input id="price-{{ $variant->id }}" name="price" type="number" min="0" step="1" value="{{ old('price', $variant->price) }}" placeholder="Kosongkan = harga produk utama" class="w-full rounded-2xl border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15">
                        </div>
                        <div>
                            <label for="stock-{{ $variant->id }}" class="mb-1.5 block text-sm font-bold text-merso-navy">Stok</label>
                            <input id="stock-{{ $variant->id }}" name="stock" type="number" min="0" step="1" value="{{ old('stock', $variant->stock) }}" required class="w-full rounded-2xl border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15">
                        </div>
                        <div class="sm:col-span-2">
                            <label for="stock-reason-{{ $variant->id }}" class="mb-1.5 block text-sm font-bold text-merso-navy">Alasan Perubahan Stok</label>
                            <input id="stock-reason-{{ $variant->id }}" name="stock_reason" type="text" maxlength="500" value="{{ old('stock_reason') }}" placeholder="Wajib diisi bila stok berubah" class="w-full rounded-2xl border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15">
                            <p class="mt-1 text-xs text-slate-400">Dicatat pada riwayat pergerakan stok. Maksimal 500 karakter.</p>
                        </div>
                        <label class="inline-flex items-center gap-2 self-end pb-1 text-sm font-semibold text-merso-dark">
                            <input type="checkbox" name="is_active" value="1" class="h-4 w-4 rounded border-slate-300 accent-[#1951FC]" @checked(old('is_active', $variant->is_active))>
                            Varian aktif
                        </label>

                        <div class="flex flex-wrap gap-2 sm:col-span-2">
                            <button type="submit" class="btn-glass-primary rounded-full px-5 py-2.5 text-sm font-bold text-white transition hover:bg-merso-navy">Simpan Varian</button>
                        </div>
                    </form>

                    <form method="POST" action="{{ route('admin.products.variants.toggle-active', [$product, $variant]) }}" class="mt-3">
                        @csrf
                        <button type="submit" class="rounded-full border {{ $variant->is_active ? 'border-red-200 text-red-600 hover:bg-red-50' : 'border-merso-primary/40 text-merso-primary hover:bg-merso-light' }} px-4 py-2 text-xs font-bold transition">
                            {{ $variant->is_active ? 'Nonaktifkan Varian' : 'Aktifkan Varian' }}
                        </button>
                    </form>
                </article>
            @endforeach
        </section>
    </div>
@endsection
