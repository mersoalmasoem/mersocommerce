@extends('layouts.admin')

@section('title', 'Kelola Pesanan — Admin MERSO')
@section('page-title', 'Kelola Pesanan')

@php
    $orderStatusColors = [
        'pending' => 'bg-merso-accent text-merso-navy',
        'processing' => 'bg-merso-light text-merso-navy',
        'shipped' => 'bg-merso-navy text-white',
        'completed' => 'bg-merso-primary text-white',
        'cancelled' => 'bg-red-100 text-red-700',
    ];
    $paymentStatusColors = [
        'pending' => 'bg-merso-accent text-merso-navy',
        'paid' => 'bg-merso-primary text-white',
        'failed' => 'bg-red-100 text-red-700',
        'refunded' => 'bg-slate-200 text-slate-600',
    ];
@endphp

@section('content')
    <div>
        <h1 class="text-2xl font-extrabold text-merso-navy sm:text-3xl">Daftar Pesanan</h1>
        <p class="mt-1 text-sm text-slate-500">{{ $orders->total() }} pesanan ditemukan, terbaru terlebih dahulu.</p>
    </div>

    <form method="GET" action="{{ route('admin.orders.index') }}" class="mt-6 grid gap-3 rounded-3xl border border-sky-200/70 glass-secondary p-4 shadow-[0_2px_16px_rgba(3,25,91,0.05)] sm:p-5 lg:grid-cols-[1.4fr_1fr_1fr_1fr_1fr_auto_auto]" role="search">
        <div>
            <label for="admin-order-search" class="mb-1.5 block text-xs font-bold uppercase tracking-[0.14em] text-merso-navy">Cari Nomor / Nama / Email</label>
            <input id="admin-order-search" name="q" type="search" value="{{ $search }}" placeholder="MRS-…, nama, email…"
                class="w-full rounded-full border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15">
        </div>
        <div>
            <label for="admin-order-status" class="mb-1.5 block text-xs font-bold uppercase tracking-[0.14em] text-merso-navy">Status Pesanan</label>
            <select id="admin-order-status" name="order_status" class="w-full rounded-full border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15">
                <option value="">Semua Status</option>
                @foreach (['pending' => 'Pesanan Dibuat', 'processing' => 'Sedang Diproses', 'shipped' => 'Dikirim', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan'] as $value => $label)
                    <option value="{{ $value }}" @selected($selectedOrderStatus === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="admin-payment-status" class="mb-1.5 block text-xs font-bold uppercase tracking-[0.14em] text-merso-navy">Status Pembayaran</label>
            <select id="admin-payment-status" name="payment_status" class="w-full rounded-full border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15">
                <option value="">Semua Status</option>
                @foreach (['pending' => 'Menunggu Pembayaran', 'paid' => 'Lunas', 'failed' => 'Gagal', 'refunded' => 'Dikembalikan'] as $value => $label)
                    <option value="{{ $value }}" @selected($selectedPaymentStatus === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="admin-date-from" class="mb-1.5 block text-xs font-bold uppercase tracking-[0.14em] text-merso-navy">Dari Tanggal</label>
            <input id="admin-date-from" name="date_from" type="date" value="{{ $dateFrom }}" class="w-full rounded-full border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15">
        </div>
        <div>
            <label for="admin-date-to" class="mb-1.5 block text-xs font-bold uppercase tracking-[0.14em] text-merso-navy">Sampai Tanggal</label>
            <input id="admin-date-to" name="date_to" type="date" value="{{ $dateTo }}" class="w-full rounded-full border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15">
        </div>
        <div class="flex items-end">
            <button type="submit" class="w-full btn-glass-primary rounded-full px-5 py-3 text-sm font-bold text-white transition hover:bg-merso-navy lg:w-auto">Terapkan</button>
        </div>
        @if ($search !== '' || $selectedOrderStatus !== '' || $selectedPaymentStatus !== '' || $dateFrom !== '' || $dateTo !== '')
            <div class="flex items-end">
                <a href="{{ route('admin.orders.index') }}" class="w-full rounded-full border border-sky-200/70 px-5 py-3 text-center text-sm font-bold text-merso-dark transition hover:bg-merso-light lg:w-auto">Atur Ulang</a>
            </div>
        @endif
    </form>

    <section class="mt-6 overflow-hidden rounded-[28px] border border-sky-200/70 glass-secondary shadow-[0_8px_30px_rgba(3,25,91,0.07)]" aria-label="Daftar pesanan">
        @if ($orders->isEmpty())
            <div class="px-6 py-16 text-center">
                <p class="font-extrabold text-merso-navy">Tidak ada pesanan yang cocok</p>
                <p class="mt-1 text-sm text-slate-500">Coba ubah kata kunci, filter status, atau rentang tanggal.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-[920px] w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-sky-200/70 bg-merso-light/50 text-xs font-extrabold uppercase tracking-[0.12em] text-slate-500">
                            <th class="px-5 py-4">Pesanan</th>
                            <th class="px-4 py-4">Pelanggan</th>
                            <th class="px-4 py-4">Tanggal</th>
                            <th class="px-4 py-4">Item</th>
                            <th class="px-4 py-4">Pembayaran</th>
                            <th class="px-4 py-4">Status</th>
                            <th class="px-5 py-4 text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($orders as $order)
                            <tr class="transition hover:bg-merso-light/30">
                                <td class="px-5 py-3.5">
                                    <a href="{{ route('admin.orders.show', $order->order_number) }}" class="font-extrabold text-merso-primary transition hover:text-merso-navy">{{ $order->order_number }}</a>
                                </td>
                                <td class="px-4 py-3.5">
                                    <span class="block font-bold text-merso-navy">{{ $order->user?->name ?? $order->recipient_name }}</span>
                                    <span class="block text-xs text-slate-500">{{ $order->user?->email ?? '' }}</span>
                                    <span class="block text-xs text-slate-400">Penerima: {{ $order->recipient_name }}</span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-slate-600">{{ $order->created_at->format('d M Y') }}<span class="block text-xs text-slate-400">{{ $order->created_at->format('H:i') }} WIB</span></td>
                                <td class="px-4 py-3.5 font-semibold text-slate-600">{{ $order->items_quantity ?? $order->items->sum('quantity') }}</td>
                                <td class="px-4 py-3.5">
                                    <span class="block text-slate-600">{{ $order->payment_method_display_name ?? '—' }}</span>
                                    <span class="mt-1 inline-block rounded-full px-2.5 py-1 text-[11px] font-extrabold {{ $paymentStatusColors[$order->payment_status] ?? 'bg-slate-100 text-slate-600' }}">{{ $order->payment_status_label }}</span>
                                </td>
                                <td class="px-4 py-3.5">
                                    <span class="inline-block rounded-full px-2.5 py-1 text-[11px] font-extrabold {{ $orderStatusColors[$order->order_status] ?? 'bg-slate-100 text-slate-600' }}">{{ $order->order_status_label }}</span>
                                </td>
                                <td class="px-5 py-3.5 text-right font-extrabold text-merso-navy">{{ $order->formatted_total_amount }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <div class="mt-6">
        {{ $orders->links() }}
    </div>
@endsection
