@extends('layouts.admin')

@section('title', 'Detail Pelanggan — Admin MERSO')
@section('page-title', 'Detail Pelanggan')

@php
    $rp = fn ($value) => 'Rp'.number_format((float) ($value ?? 0), 0, ',', '.');
    $num = fn ($value) => number_format((int) ($value ?? 0), 0, ',', '.');
@endphp

@section('content')
    <nav class="text-sm text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('admin.customers.index') }}" class="transition hover:text-merso-primary">Daftar Pelanggan</a>
        <span class="mx-1.5 text-slate-300">/</span>
        <span class="font-semibold text-merso-navy" aria-current="page">{{ $customer->name }}</span>
    </nav>

    <div class="mt-5 flex flex-wrap items-center gap-4">
        <span class="flex h-16 w-16 items-center justify-center btn-glass-primary rounded-full text-2xl font-extrabold text-white shadow-lg shadow-merso-primary/25">{{ Str::upper(Str::substr($customer->name, 0, 1)) }}</span>
        <div class="min-w-0">
            <h1 class="truncate text-2xl font-extrabold text-merso-navy sm:text-3xl">{{ $customer->name }}</h1>
            <p class="mt-1 text-sm text-slate-500">Bergabung {{ $customer->created_at->format('d M Y') }} · {{ $customer->email }}@if ($customer->phone) · {{ $customer->phone }} @endif</p>
        </div>
        <span class="rounded-full glass-secondary px-4 py-2 text-xs font-bold text-merso-navy shadow-sm ring-1 ring-slate-200">{{ $customer->role_label }}</span>
    </div>

    {{-- Ringkasan transaksi --}}
    <section class="mt-7 grid grid-cols-2 gap-4 xl:grid-cols-4" aria-label="Ringkasan transaksi pelanggan">
        <div class="rounded-3xl border border-sky-200/70 glass-secondary p-5 shadow-[0_2px_16px_rgba(3,25,91,0.05)]">
            <p class="text-xs font-bold uppercase tracking-[0.12em] text-slate-600">Total Pesanan</p>
            <p class="mt-1.5 text-2xl font-extrabold text-merso-navy">{{ $num($summary['ordersCount']) }}</p>
            <p class="mt-1 text-xs text-slate-600">Semua status</p>
        </div>
        <div class="rounded-3xl border border-sky-200/70 glass-secondary p-5 shadow-[0_2px_16px_rgba(3,25,91,0.05)]">
            <p class="text-xs font-bold uppercase tracking-[0.12em] text-slate-600">Transaksi Lunas</p>
            <p class="mt-1.5 text-2xl font-extrabold text-merso-navy">{{ $num($summary['paidOrdersCount']) }}</p>
            <p class="mt-1 text-xs text-slate-600">Lunas dan tidak dibatalkan</p>
        </div>
        <div class="rounded-3xl border border-sky-200/70 glass-secondary p-5 shadow-[0_2px_16px_rgba(3,25,91,0.05)]">
            <p class="text-xs font-bold uppercase tracking-[0.12em] text-slate-600">Total Belanja (Lunas)</p>
            <p class="mt-1.5 truncate text-2xl font-extrabold text-merso-navy">{{ $rp($summary['paidTotalSpending']) }}</p>
            <p class="mt-1 text-xs text-slate-600">Definisi sama dengan laporan pendapatan</p>
        </div>
        <div class="rounded-3xl border border-sky-200/70 glass-secondary p-5 shadow-[0_2px_16px_rgba(3,25,91,0.05)]">
            <p class="text-xs font-bold uppercase tracking-[0.12em] text-slate-600">Pesanan Terakhir</p>
            <p class="mt-1.5 text-2xl font-extrabold text-merso-navy">{{ $summary['lastTransactionAt'] ? $summary['lastTransactionAt']->format('d M Y') : '—' }}</p>
            <p class="mt-1 text-xs text-slate-600">Berdasarkan tanggal dibuat, semua status</p>
        </div>
    </section>

    <div class="mt-6 grid gap-6 lg:grid-cols-[380px_1fr] lg:items-start">
        {{-- Profil & alamat --}}
        <div class="space-y-6">
            <section class="rounded-[28px] border border-sky-200/70 glass-secondary p-6 shadow-[0_8px_30px_rgba(3,25,91,0.07)]" aria-labelledby="customer-profile-title">
                <h2 id="customer-profile-title" class="text-lg font-extrabold text-merso-navy">Profil Pelanggan</h2>
                <dl class="mt-4 space-y-3 text-sm">
                    <div class="flex justify-between gap-3"><dt class="font-bold text-slate-600">Nama</dt><dd class="text-right text-slate-700">{{ $customer->name }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="font-bold text-slate-600">Email</dt><dd class="text-right text-slate-700">{{ $customer->email }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="font-bold text-slate-600">Telepon</dt><dd class="text-right text-slate-700">{{ $customer->phone ?? '—' }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="font-bold text-slate-600">Role</dt><dd class="text-right text-slate-700">{{ $customer->role_label }}</dd></div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="font-bold text-slate-600">Email</dt>
                        <dd>
                            @if ($customer->email_verified_at)
                                <span class="rounded-full bg-merso-light px-2.5 py-1 text-[11px] font-extrabold text-merso-primary">Terkonfirmasi</span>
                            @else
                                <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-extrabold text-slate-500">Belum Terkonfirmasi</span>
                            @endif
                        </dd>
                    </div>
                    <div class="flex justify-between gap-3"><dt class="font-bold text-slate-600">Bergabung</dt><dd class="text-right text-slate-700">{{ $customer->created_at->format('d M Y · H:i') }} WIB</dd></div>
                </dl>
            </section>

            <section class="rounded-[28px] border border-sky-200/70 glass-secondary p-6 shadow-[0_8px_30px_rgba(3,25,91,0.07)]" aria-labelledby="customer-addresses-title">
                <h2 id="customer-addresses-title" class="text-lg font-extrabold text-merso-navy">Alamat Tersimpan</h2>
                @if ($addresses->isEmpty())
                    <div class="mt-4 rounded-2xl bg-merso-light/60 px-5 py-6 text-center text-sm font-semibold text-merso-navy">
                        Pelanggan belum memiliki alamat tersimpan.
                    </div>
                @else
                    <ul class="mt-4 space-y-3">
                        @foreach ($addresses as $address)
                            <li class="rounded-2xl border {{ $address->is_primary ? 'border-merso-primary/50 bg-merso-light/50' : 'border-sky-200/70' }} p-4">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="font-bold text-merso-navy">{{ $address->recipient_name }}</p>
                                    @if ($address->is_primary)
                                        <span class="rounded-full bg-merso-accent px-2 py-0.5 text-[11px] font-extrabold text-merso-navy">Utama</span>
                                    @endif
                                </div>
                                <p class="mt-1 text-sm text-slate-500">{{ $address->phone }}</p>
                                <p class="mt-1 text-sm leading-relaxed text-slate-600">{{ $address->full_address }}</p>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>

        {{-- Riwayat pesanan milik pelanggan ini --}}
        <section class="overflow-hidden rounded-[28px] border border-sky-200/70 glass-secondary shadow-[0_8px_30px_rgba(3,25,91,0.07)]" aria-labelledby="customer-orders-title">
            <div class="px-6 pt-6 sm:px-7">
                <h2 id="customer-orders-title" class="text-lg font-extrabold text-merso-navy">Riwayat Pesanan</h2>
                <p class="mt-1 text-xs text-slate-600">Hanya pesanan milik pelanggan ini, terbaru terlebih dahulu.</p>
            </div>

            @if ($orders->isEmpty())
                <div class="px-6 py-12 text-center text-sm text-slate-500">
                    Pelanggan belum pernah membuat pesanan.
                </div>
            @else
                <div class="mt-4 scroll-shadow-x overflow-x-auto">
                    <table class="min-w-[760px] w-full text-left text-sm">
                        <thead>
                            <tr class="border-b border-sky-200/70 bg-merso-light/50 text-xs font-extrabold uppercase tracking-[0.12em] text-slate-500">
                                <th class="px-5 py-4">Pesanan</th>
                                <th class="px-4 py-4">Tanggal</th>
                                <th class="px-4 py-4">Pembayaran</th>
                                <th class="px-4 py-4">Status Pesanan</th>
                                <th class="px-4 py-4">Status Pembayaran</th>
                                <th class="px-5 py-4 text-right">Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($orders as $order)
                                <tr class="transition hover:bg-merso-light/30">
                                    <td class="px-5 py-3.5">
                                        <a href="{{ route('admin.orders.show', $order->order_number) }}" class="font-extrabold text-merso-primary transition hover:text-merso-navy">{{ $order->order_number }}</a>
                                        <span class="block text-xs text-slate-600">{{ $num($order->items_quantity) }} produk</span>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3.5 text-slate-600">{{ $order->created_at->format('d M Y') }}<span class="block text-xs text-slate-600">{{ $order->created_at->format('H:i') }} WIB</span></td>
                                    <td class="px-4 py-3.5 text-slate-600">{{ $order->payment_method_display_name ?? '—' }}</td>
                                    <td class="px-4 py-3.5"><span class="inline-block rounded-full bg-merso-light px-2.5 py-1 text-[11px] font-extrabold text-merso-navy">{{ $order->order_status_label }}</span></td>
                                    <td class="px-4 py-3.5"><span class="inline-block rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-extrabold text-slate-600">{{ $order->payment_status_label }}</span></td>
                                    <td class="px-5 py-3.5 text-right font-extrabold text-merso-navy">{{ $order->formatted_total_amount }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            <div class="px-6 py-5">
                {{ $orders->links() }}
            </div>
        </section>
    </div>
@endsection
