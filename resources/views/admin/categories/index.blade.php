@extends('layouts.admin')

@section('title', 'Kelola Kategori — Admin MERSO')
@section('page-title', 'Kelola Kategori')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-merso-navy sm:text-3xl">Daftar Kategori</h1>
            <p class="mt-1 text-sm text-slate-500">{{ $categories->total() }} kategori ditemukan.</p>
        </div>
        <a href="{{ route('admin.categories.create') }}" class="inline-flex items-center gap-2 btn-glass-primary rounded-full px-5 py-3 text-sm font-bold text-white shadow-lg shadow-merso-primary/25 transition hover:bg-merso-navy">
            + Tambah Kategori
        </a>
    </div>

    <form method="GET" action="{{ route('admin.categories.index') }}" class="mt-6 grid gap-3 rounded-3xl border border-sky-200/70 glass-secondary p-4 shadow-[0_2px_16px_rgba(3,25,91,0.05)] sm:p-5 sm:grid-cols-[1fr_200px_auto_auto]" role="search">
        <div>
            <label for="admin-category-search" class="mb-1.5 block text-xs font-bold uppercase tracking-[0.14em] text-merso-navy">Cari Nama Kategori</label>
            <input id="admin-category-search" name="q" type="search" value="{{ $search }}" placeholder="Cari kategori…"
                class="w-full rounded-full border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15">
        </div>
        <div>
            <label for="admin-category-status" class="mb-1.5 block text-xs font-bold uppercase tracking-[0.14em] text-merso-navy">Status</label>
            <select id="admin-category-status" name="status" class="w-full rounded-full border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15">
                <option value="all" @selected($selectedStatus === 'all')>Semua Status</option>
                <option value="active" @selected($selectedStatus === 'active')>Aktif</option>
                <option value="inactive" @selected($selectedStatus === 'inactive')>Nonaktif</option>
            </select>
        </div>
        <div class="flex items-end">
            <button type="submit" class="w-full btn-glass-primary rounded-full px-5 py-3 text-sm font-bold text-white transition hover:bg-merso-navy sm:w-auto">Terapkan</button>
        </div>
        @if ($search !== '' || $selectedStatus !== 'all')
            <div class="flex items-end">
                <a href="{{ route('admin.categories.index') }}" class="w-full rounded-full border border-sky-200/70 px-5 py-3 text-center text-sm font-bold text-merso-dark transition hover:bg-merso-light sm:w-auto">Atur Ulang</a>
            </div>
        @endif
    </form>

    <section class="mt-6 overflow-hidden rounded-[28px] border border-sky-200/70 glass-secondary shadow-[0_8px_30px_rgba(3,25,91,0.07)]" aria-label="Daftar kategori">
        @if ($categories->isEmpty())
            <div class="px-6 py-16 text-center">
                <p class="font-extrabold text-merso-navy">Tidak ada kategori yang cocok</p>
                <p class="mt-1 text-sm text-slate-500">Coba ubah kata kunci atau filter status.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-[760px] w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-sky-200/70 bg-merso-light/50 text-xs font-extrabold uppercase tracking-[0.12em] text-slate-500">
                            <th class="px-5 py-4">Kategori</th>
                            <th class="px-4 py-4">Jumlah Produk</th>
                            <th class="px-4 py-4">Status</th>
                            <th class="px-5 py-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($categories as $category)
                            <tr class="transition hover:bg-merso-light/30">
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <span class="flex h-12 w-12 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-merso-light text-merso-primary">
                                            @if ($category->image_url)
                                                <img src="{{ $category->image_url }}" alt="{{ $category->name }}" loading="lazy" class="h-full w-full object-cover">
                                            @else
                                                <span class="text-lg font-extrabold">{{ Str::upper(Str::substr($category->name, 0, 1)) }}</span>
                                            @endif
                                        </span>
                                        <span class="min-w-0">
                                            <span class="block truncate font-bold text-merso-navy">{{ $category->name }}</span>
                                            <span class="block text-xs text-slate-500">/{{ $category->slug }}</span>
                                            @if ($category->description)
                                                <span class="mt-0.5 block max-w-md truncate text-xs text-slate-400">{{ $category->description }}</span>
                                            @endif
                                        </span>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <span class="font-bold text-merso-navy">{{ $category->products_count }}</span>
                                    <span class="text-slate-500">produk</span>
                                </td>
                                <td class="px-4 py-3.5">
                                    @if ($category->is_active)
                                        <span class="inline-flex rounded-full bg-merso-light px-2.5 py-1 text-xs font-extrabold text-merso-primary">Aktif</span>
                                    @else
                                        <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-extrabold text-slate-500">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="flex flex-wrap items-center justify-end gap-1.5">
                                        <a href="{{ route('admin.categories.edit', $category) }}" class="rounded-full border border-merso-primary/40 px-3 py-1.5 text-xs font-bold text-merso-primary transition hover:bg-merso-light">Edit</a>
                                        <form method="POST" action="{{ route('admin.categories.toggle-active', $category) }}">
                                            @csrf
                                            <button type="submit" class="rounded-full border border-sky-200/70 px-3 py-1.5 text-xs font-bold text-merso-dark transition hover:bg-merso-light">
                                                {{ $category->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" onsubmit="return confirm({{ $category->products_count > 0 ? "'Kategori ini masih memiliki produk dan tidak dapat dihapus. Lanjutkan untuk melihat pesan penolakan?'" : "'Hapus kategori ini secara permanen? Tindakan ini tidak dapat dibatalkan.'" }});">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-full border border-red-200 px-3 py-1.5 text-xs font-bold text-red-600 transition hover:bg-red-50">Hapus</button>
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
        {{ $categories->links() }}
    </div>
@endsection
