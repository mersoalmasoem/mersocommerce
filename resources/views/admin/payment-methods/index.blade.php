@extends('layouts.admin')

@section('title', 'Metode Pembayaran — Admin MERSO')
@section('page-title', 'Metode Pembayaran')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-merso-navy sm:text-3xl">Daftar Metode Pembayaran</h1>
            <p class="mt-1 text-sm text-slate-500">{{ $paymentMethods->total() }} metode ditemukan. Khusus Super Admin.</p>
        </div>
        <a href="{{ route('admin.payment-methods.create') }}" class="inline-flex items-center gap-2 btn-glass-primary rounded-full px-5 py-3 text-sm font-bold text-white shadow-lg shadow-merso-primary/25 transition hover:bg-merso-navy">
            + Tambah Metode
        </a>
    </div>

    <form method="GET" action="{{ route('admin.payment-methods.index') }}" class="mt-6 grid gap-3 rounded-3xl border border-sky-200/70 glass-secondary p-4 shadow-[0_2px_16px_rgba(3,25,91,0.05)] sm:p-5 sm:grid-cols-[1.4fr_1fr_200px_auto_auto]" role="search">
        <div>
            <label for="admin-payment-search" class="mb-1.5 block text-xs font-bold uppercase tracking-[0.14em] text-merso-navy">Cari Nama / Kode / Bank</label>
            <input id="admin-payment-search" name="q" type="search" value="{{ $search }}" placeholder="Cari metode pembayaran…"
                class="w-full rounded-full border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15">
        </div>
        <div>
            <label for="admin-payment-type" class="mb-1.5 block text-xs font-bold uppercase tracking-[0.14em] text-merso-navy">Jenis</label>
            <select id="admin-payment-type" name="type" class="w-full rounded-full border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15">
                <option value="all" @selected($selectedType === 'all')>Semua Jenis</option>
                @foreach ($types as $value => $label)
                    <option value="{{ $value }}" @selected($selectedType === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="admin-payment-status" class="mb-1.5 block text-xs font-bold uppercase tracking-[0.14em] text-merso-navy">Status</label>
            <select id="admin-payment-status" name="status" class="w-full rounded-full border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15">
                <option value="all" @selected($selectedStatus === 'all')>Semua Status</option>
                <option value="active" @selected($selectedStatus === 'active')>Aktif</option>
                <option value="inactive" @selected($selectedStatus === 'inactive')>Nonaktif</option>
            </select>
        </div>
        <div class="flex items-end">
            <button type="submit" class="w-full btn-glass-primary rounded-full px-5 py-3 text-sm font-bold text-white transition hover:bg-merso-navy sm:w-auto">Terapkan</button>
        </div>
        @if ($search !== '' || $selectedStatus !== 'all' || $selectedType !== 'all')
            <div class="flex items-end">
                <a href="{{ route('admin.payment-methods.index') }}" class="w-full rounded-full border border-sky-200/70 px-5 py-3 text-center text-sm font-bold text-merso-dark transition hover:bg-merso-light sm:w-auto">Atur Ulang</a>
            </div>
        @endif
    </form>

    <section class="mt-6 overflow-hidden rounded-[28px] border border-sky-200/70 glass-secondary shadow-[0_8px_30px_rgba(3,25,91,0.07)]" aria-label="Daftar metode pembayaran">
        @if ($paymentMethods->isEmpty())
            <div class="px-6 py-16 text-center">
                <p class="font-extrabold text-merso-navy">Tidak ada metode pembayaran yang cocok</p>
                <p class="mt-1 text-sm text-slate-500">Coba ubah kata kunci atau filter.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-[980px] w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-sky-200/70 bg-merso-light/50 text-xs font-extrabold uppercase tracking-[0.12em] text-slate-500">
                            <th class="px-5 py-4">Metode</th>
                            <th class="px-4 py-4">Jenis</th>
                            <th class="px-4 py-4">Bank</th>
                            <th class="px-4 py-4">Konfigurasi</th>
                            <th class="px-4 py-4">Status</th>
                            <th class="px-4 py-4">Pesanan</th>
                            <th class="px-4 py-4">Urutan</th>
                            <th class="px-5 py-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($paymentMethods as $method)
                            <tr class="transition hover:bg-merso-light/30">
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <span class="flex h-12 w-12 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-merso-light text-merso-primary">
                                            @if ($method->effective_type === 'qris' && $method->qris_image_url)
                                                <img src="{{ $method->qris_image_url }}" alt="{{ $method->name }}" loading="lazy" class="h-full w-full object-cover">
                                            @else
                                                <span class="text-lg font-extrabold">{{ Str::upper(Str::substr($method->name, 0, 1)) }}</span>
                                            @endif
                                        </span>
                                        <span class="min-w-0">
                                            <span class="block truncate font-bold text-merso-navy">{{ $method->name }}</span>
                                            <span class="block text-xs text-slate-500">{{ $method->code }}</span>
                                        </span>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <span class="rounded-full bg-merso-light px-2.5 py-1 text-xs font-extrabold text-merso-primary">{{ $method->type_label }}</span>
                                </td>
                                <td class="px-4 py-3.5 text-slate-600">{{ $method->bank_name ?? '—' }}</td>
                                <td class="px-4 py-3.5">
                                    @if ($method->is_configured)
                                        <span class="inline-flex rounded-full bg-merso-light px-2.5 py-1 text-xs font-extrabold text-merso-primary">Terkonfigurasi</span>
                                    @else
                                        <span class="inline-flex rounded-full bg-merso-accent px-2.5 py-1 text-xs font-extrabold text-merso-navy">Belum Lengkap</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5">
                                    @if ($method->is_active)
                                        <span class="inline-flex rounded-full bg-merso-light px-2.5 py-1 text-xs font-extrabold text-merso-primary">Aktif</span>
                                    @else
                                        <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-extrabold text-slate-500">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5"><span class="font-bold text-merso-navy">{{ $method->orders_count }}</span> <span class="text-slate-500">pesanan</span></td>
                                <td class="px-4 py-3.5 text-slate-600">{{ $method->sort_order }}</td>
                                <td class="px-5 py-3.5">
                                    <div class="flex flex-wrap items-center justify-end gap-1.5">
                                        <a href="{{ route('admin.payment-methods.edit', $method) }}" class="rounded-full border border-merso-primary/40 px-3 py-1.5 text-xs font-bold text-merso-primary transition hover:bg-merso-light">Edit</a>
                                        <form method="POST" action="{{ route('admin.payment-methods.toggle-active', $method) }}">
                                            @csrf
                                            <button type="submit" class="rounded-full border border-sky-200/70 px-3 py-1.5 text-xs font-bold text-merso-dark transition hover:bg-merso-light">
                                                {{ $method->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.payment-methods.destroy', $method) }}" onsubmit="return confirm({{ $method->orders_count > 0 ? "'Metode ini sudah digunakan pesanan dan tidak dapat dihapus. Lanjutkan untuk melihat pesan penolakan?'" : "'Hapus metode pembayaran ini secara permanen? Tindakan ini tidak dapat dibatalkan.'" }});">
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
        {{ $paymentMethods->links() }}
    </div>
@endsection
