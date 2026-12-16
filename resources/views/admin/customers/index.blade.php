@extends('layouts.admin')

@section('title', 'Pelanggan — Admin MERSO')
@section('page-title', 'Pelanggan')

@php
    $rp = fn ($value) => 'Rp'.number_format((float) ($value ?? 0), 0, ',', '.');
    $num = fn ($value) => number_format((int) ($value ?? 0), 0, ',', '.');
@endphp

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-extrabold text-merso-navy sm:text-3xl">Daftar Pelanggan</h1>
            <p class="mt-1 text-sm text-slate-500">{{ $customers->total() }} pelanggan ditemukan.</p>
        </div>
        <a href="{{ route('admin.customers.export', $exportParams) }}" class="inline-flex items-center gap-2 btn-glass-primary rounded-full px-5 py-3 text-sm font-bold text-white shadow-lg shadow-merso-primary/25 transition hover:bg-merso-navy">Export XLSX</a>
    </div>

    {{-- Ringkasan mengikuti hasil filter yang diterapkan --}}
    <section class="mt-6 grid grid-cols-2 gap-4 xl:grid-cols-4" aria-label="Ringkasan pelanggan dalam hasil filter">
        <div class="rounded-3xl border border-sky-200/70 glass-secondary p-5 shadow-[0_2px_16px_rgba(3,25,91,0.05)]">
            <p class="text-xs font-bold uppercase tracking-[0.12em] text-slate-400">Total Pelanggan (Hasil Filter)</p>
            <p class="mt-1.5 text-2xl font-extrabold text-merso-navy">{{ $num($summary['total']) }}</p>
        </div>
        <div class="rounded-3xl border border-sky-200/70 glass-secondary p-5 shadow-[0_2px_16px_rgba(3,25,91,0.05)]">
            <p class="text-xs font-bold uppercase tracking-[0.12em] text-slate-400">Pernah Transaksi Lunas</p>
            <p class="mt-1.5 text-2xl font-extrabold text-merso-navy">{{ $num($summary['withPaid']) }}</p>
        </div>
        <div class="rounded-3xl border border-sky-200/70 glass-secondary p-5 shadow-[0_2px_16px_rgba(3,25,91,0.05)]">
            <p class="text-xs font-bold uppercase tracking-[0.12em] text-slate-400">Belum Pernah Lunas</p>
            <p class="mt-1.5 text-2xl font-extrabold text-merso-navy">{{ $num($summary['withoutPaid']) }}</p>
        </div>
        <div class="rounded-3xl border border-sky-200/70 glass-secondary p-5 shadow-[0_2px_16px_rgba(3,25,91,0.05)]">
            <p class="text-xs font-bold uppercase tracking-[0.12em] text-slate-400">Total Belanja Lunas (Hasil Filter)</p>
            <p class="mt-1.5 truncate text-2xl font-extrabold text-merso-navy">{{ $rp($summary['paidRevenue']) }}</p>
        </div>
    </section>

    @php
        $inputClass = 'w-full rounded-full border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15';
        $labelClass = 'mb-1.5 block text-xs font-bold uppercase tracking-[0.14em] text-merso-navy';
        $hasActiveFilter = $search !== '' || $joinedFrom || $joinedTo || $paidFilter !== 'all' || $sort !== 'newest';
    @endphp

    <form method="GET" action="{{ route('admin.customers.index') }}" class="mt-6 grid gap-3 rounded-3xl border border-sky-200/70 glass-secondary p-4 shadow-[0_2px_16px_rgba(3,25,91,0.05)] sm:p-5 lg:grid-cols-[1.4fr_1fr_1fr_1fr_1fr_auto_auto]" role="search">
        <div>
            <label for="admin-customer-search" class="{{ $labelClass }}">Cari Nama / Email / Telepon</label>
            <input id="admin-customer-search" name="q" type="search" value="{{ $search }}" placeholder="Cari pelanggan…"
                class="{{ $inputClass }}">
        </div>
        <div>
            <label for="admin-customer-joined-from" class="{{ $labelClass }}">Bergabung Dari</label>
            <input id="admin-customer-joined-from" name="joined_from" type="date" value="{{ $joinedFrom }}" class="{{ $inputClass }}">
        </div>
        <div>
            <label for="admin-customer-joined-to" class="{{ $labelClass }}">Bergabung Sampai</label>
            <input id="admin-customer-joined-to" name="joined_to" type="date" value="{{ $joinedTo }}" class="{{ $inputClass }}">
        </div>
        <div>
            <label for="admin-customer-paid-filter" class="{{ $labelClass }}">Status Transaksi Lunas</label>
            <select id="admin-customer-paid-filter" name="paid_filter" class="{{ $inputClass }}">
                @foreach ($paidFilters as $value => $label)
                    <option value="{{ $value }}" @selected($paidFilter === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="admin-customer-sort" class="{{ $labelClass }}">Urutkan</label>
            <select id="admin-customer-sort" name="sort" class="{{ $inputClass }}">
                @foreach ($sorts as $value => $label)
                    <option value="{{ $value }}" @selected($sort === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex items-end">
            <button type="submit" class="w-full btn-glass-primary rounded-full px-5 py-3 text-sm font-bold text-white transition hover:bg-merso-navy lg:w-auto">Terapkan</button>
        </div>
        @if ($hasActiveFilter)
            <div class="flex items-end">
                <a href="{{ route('admin.customers.index') }}" class="w-full rounded-full border border-sky-200/70 px-5 py-3 text-center text-sm font-bold text-merso-dark transition hover:bg-merso-light lg:w-auto">Atur Ulang</a>
            </div>
        @endif
    </form>

    <p class="mt-4 rounded-2xl bg-merso-light/60 px-5 py-3 text-xs leading-relaxed text-slate-500">
        Transaksi lunas &amp; total belanja hanya menghitung pesanan **lunas yang tidak dibatalkan** (definisi sama dengan laporan).
        “Transaksi terakhir” adalah pesanan terakhir berdasarkan tanggal dibuat, termasuk yang belum lunas atau dibatalkan.
    </p>

    <section class="mt-6 overflow-hidden rounded-[28px] border border-sky-200/70 glass-secondary shadow-[0_8px_30px_rgba(3,25,91,0.07)]" aria-label="Daftar pelanggan">
        @if ($customers->isEmpty())
            <div class="px-6 py-16 text-center">
                <p class="font-extrabold text-merso-navy">Tidak ada pelanggan yang cocok dengan filter saat ini</p>
                <p class="mt-1 text-sm text-slate-500">Coba longgarkan kata pencarian, rentang tanggal, atau filter lainnya.</p>
                @if ($hasActiveFilter)
                    <a href="{{ route('admin.customers.index') }}" class="mt-4 inline-flex rounded-full border border-sky-200/70 px-5 py-2.5 text-sm font-bold text-merso-dark transition hover:bg-merso-light">Atur Ulang Filter</a>
                @endif
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-[980px] w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-sky-200/70 bg-merso-light/50 text-xs font-extrabold uppercase tracking-[0.12em] text-slate-500">
                            <th class="px-5 py-4">Pelanggan</th>
                            <th class="px-4 py-4">Telepon</th>
                            <th class="px-4 py-4">Bergabung</th>
                            <th class="px-4 py-4">Transaksi Lunas</th>
                            <th class="px-4 py-4">Total Belanja (Lunas)</th>
                            <th class="px-4 py-4">Transaksi Terakhir</th>
                            <th class="px-5 py-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($customers as $customer)
                            <tr class="transition hover:bg-merso-light/30">
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-merso-light text-lg font-extrabold text-merso-primary">{{ Str::upper(Str::substr($customer->name, 0, 1)) }}</span>
                                        <span class="min-w-0">
                                            <span class="block truncate font-bold text-merso-navy">{{ $customer->name }}</span>
                                            <span class="block truncate text-xs text-slate-500">{{ $customer->email }}</span>
                                            @if ($customer->primaryAddress)
                                                <span class="block truncate text-xs text-slate-400">{{ $customer->primaryAddress->city }}, {{ $customer->primaryAddress->province }}</span>
                                            @endif
                                        </span>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 text-slate-600">{{ $customer->phone ?? '—' }}</td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-slate-600">{{ $customer->created_at->format('d M Y') }}</td>
                                <td class="px-4 py-3.5"><span class="font-bold text-merso-navy">{{ $num($customer->paid_orders_count) }}</span> <span class="text-slate-500">transaksi</span></td>
                                <td class="px-4 py-3.5 font-extrabold text-merso-navy">{{ $rp($customer->paid_total_spending) }}</td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-slate-600">
                                    @if ($customer->last_transaction_at)
                                        {{ \Carbon\Carbon::parse($customer->last_transaction_at)->format('d M Y') }}
                                        <span class="block text-xs text-slate-400">{{ \Carbon\Carbon::parse($customer->last_transaction_at)->format('H:i') }} WIB · dari {{ $num($customer->orders_count) }} pesanan</span>
                                    @else
                                        Belum pernah transaksi
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    <a href="{{ route('admin.customers.show', $customer) }}" class="rounded-full border border-merso-primary/40 px-3 py-1.5 text-xs font-bold text-merso-primary transition hover:bg-merso-light">Detail</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <div class="mt-6">
        {{ $customers->links() }}
    </div>
@endsection
