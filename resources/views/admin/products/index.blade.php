@extends('layouts.admin')

@section('title', 'Kelola Produk — Admin MERSO')
@section('page-title', 'Kelola Produk')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-merso-navy sm:text-3xl">Daftar Produk</h1>
            <p class="mt-1 text-sm text-slate-500">{{ $products->total() }} produk ditemukan.</p>
        </div>
        <a href="{{ route('admin.products.create') }}" class="inline-flex items-center gap-2 btn-glass-primary rounded-full px-5 py-3 text-sm font-bold text-white shadow-lg shadow-merso-primary/25 transition hover:bg-merso-navy">
            + Tambah Produk
        </a>
    </div>

    {{-- Pencarian & filter --}}
    <form method="GET" action="{{ route('admin.products.index') }}" class="mt-6 grid gap-3 rounded-3xl border border-sky-200/70 glass-secondary p-4 shadow-[0_2px_16px_rgba(3,25,91,0.05)] sm:p-5 md:grid-cols-[1fr_220px_180px_auto_auto]" role="search">
        <div>
            <label for="admin-product-search" class="mb-1.5 block text-xs font-bold uppercase tracking-[0.14em] text-merso-navy">Cari Nama / SKU</label>
            <input id="admin-product-search" name="q" type="search" value="{{ $search }}" placeholder="Cari produk atau SKU…"
                class="w-full rounded-full border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15">
        </div>
        <div>
            <label for="admin-product-category" class="mb-1.5 block text-xs font-bold uppercase tracking-[0.14em] text-merso-navy">Kategori</label>
            <select id="admin-product-category" name="category_id" class="w-full rounded-full border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15">
                <option value="">Semua Kategori</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((string) $selectedCategoryId === (string) $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="admin-product-status" class="mb-1.5 block text-xs font-bold uppercase tracking-[0.14em] text-merso-navy">Status</label>
            <select id="admin-product-status" name="status" class="w-full rounded-full border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15">
                <option value="all" @selected($selectedStatus === 'all')>Semua Status</option>
                <option value="active" @selected($selectedStatus === 'active')>Aktif</option>
                <option value="inactive" @selected($selectedStatus === 'inactive')>Nonaktif</option>
            </select>
        </div>
        <div class="flex items-end">
            <button type="submit" class="w-full btn-glass-primary rounded-full px-5 py-3 text-sm font-bold text-white transition hover:bg-merso-navy md:w-auto">Terapkan</button>
        </div>
        @if ($search !== '' || $selectedCategoryId || $selectedStatus !== 'all')
            <div class="flex items-end">
                <a href="{{ route('admin.products.index') }}" class="w-full rounded-full border border-sky-200/70 px-5 py-3 text-center text-sm font-bold text-merso-dark transition hover:bg-merso-light md:w-auto">Atur Ulang</a>
            </div>
        @endif
    </form>

    {{-- Daftar produk --}}
    <section class="mt-6 overflow-hidden rounded-[28px] border border-sky-200/70 glass-secondary shadow-[0_8px_30px_rgba(3,25,91,0.07)]" aria-label="Daftar produk">
        @if ($products->isEmpty())
            <div class="px-6 py-16 text-center">
                <p class="font-extrabold text-merso-navy">Tidak ada produk yang cocok</p>
                <p class="mt-1 text-sm text-slate-500">Coba ubah kata kunci atau filter pencarian.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-[880px] w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-sky-200/70 bg-merso-light/50 text-xs font-extrabold uppercase tracking-[0.12em] text-slate-500">
                            <th class="px-5 py-4">Produk</th>
                            <th class="px-4 py-4">Kategori</th>
                            <th class="px-4 py-4">Harga</th>
                            <th class="px-4 py-4">Stok</th>
                            <th class="px-4 py-4">Status</th>
                            <th class="px-4 py-4">Dibuat</th>
                            <th class="px-5 py-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($products as $product)
                            <tr class="transition hover:bg-merso-light/30">
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <span class="flex h-12 w-12 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-merso-light text-merso-primary">
                                            @if ($product->image_url)
                                                <img src="{{ $product->image_url }}" alt="{{ $product->name }}" loading="lazy" class="h-full w-full object-cover">
                                            @else
                                                <span class="text-lg font-extrabold">{{ Str::upper(Str::substr($product->name, 0, 1)) }}</span>
                                            @endif
                                        </span>
                                        <span class="min-w-0">
                                            <span class="block truncate font-bold text-merso-navy">{{ $product->name }}</span>
                                            <span class="block text-xs text-slate-500">{{ $product->sku }} · {{ $product->active_variants_count }} varian aktif</span>
                                        </span>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 text-slate-600">{{ $product->category?->name ?? '—' }}</td>
                                <td class="px-4 py-3.5">
                                    <span class="font-bold text-merso-navy">{{ $product->formatted_price }}</span>
                                    @if ($product->discount_percentage)
                                        <span class="block text-xs text-slate-400 line-through">{{ $product->formatted_compare_at_price }}</span>
                                        <span class="mt-0.5 inline-block rounded-full bg-merso-accent px-2 py-0.5 text-[11px] font-extrabold text-merso-navy">-{{ $product->discount_percentage }}%</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5">
                                    @if ($product->stock <= 0)
                                        <span class="inline-flex rounded-full bg-red-100 px-2.5 py-1 text-xs font-extrabold text-red-700">Stok Habis (0)</span>
                                    @elseif ($product->stock <= 10)
                                        <span class="inline-flex rounded-full bg-merso-accent px-2.5 py-1 text-xs font-extrabold text-merso-navy">Stok Rendah ({{ $product->stock }})</span>
                                    @else
                                        <span class="font-semibold text-slate-600">{{ $product->stock }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5">
                                    @if ($product->is_active)
                                        <span class="inline-flex rounded-full bg-merso-light px-2.5 py-1 text-xs font-extrabold text-merso-primary">Aktif</span>
                                    @else
                                        <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-extrabold text-slate-500">Nonaktif</span>
                                    @endif
                                    @if ($product->is_featured)
                                        <span class="mt-1 block text-[11px] font-bold text-merso-primary">Unggulan</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-slate-500">{{ $product->created_at->format('d M Y') }}</td>
                                <td class="px-5 py-3.5">
                                    <div class="flex flex-wrap items-center justify-end gap-1.5">
                                        <a href="{{ route('admin.products.edit', $product) }}" class="rounded-full border border-merso-primary/40 px-3 py-1.5 text-xs font-bold text-merso-primary transition hover:bg-merso-light">Edit</a>
                                        <a href="{{ route('admin.products.variants.index', $product) }}" class="rounded-full border border-sky-200/70 px-3 py-1.5 text-xs font-bold text-merso-dark transition hover:bg-merso-light">Varian</a>
                                        <form method="POST" action="{{ route('admin.products.toggle-active', $product) }}">
                                            @csrf
                                            <button type="submit" class="rounded-full border border-sky-200/70 px-3 py-1.5 text-xs font-bold text-merso-dark transition hover:bg-merso-light">
                                                {{ $product->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.products.destroy', $product) }}" onsubmit="return confirm({{ $product->order_items_count > 0 ? "'Produk ini memiliki riwayat pesanan dan hanya akan dinonaktifkan. Lanjutkan?'" : "'Hapus produk ini secara permanen? Tindakan ini tidak dapat dibatalkan.'" }});">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-full border border-red-200 px-3 py-1.5 text-xs font-bold text-red-600 transition hover:bg-red-50">
                                                {{ $product->order_items_count > 0 ? 'Nonaktifkan' : 'Hapus' }}
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <div class="mt-6">
        {{ $products->links() }}
    </div>
@endsection
