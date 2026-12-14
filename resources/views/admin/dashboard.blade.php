@extends('layouts.admin')

@section('title', 'Dashboard Admin — MERSO')
@section('page-title', 'Dashboard')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-extrabold text-merso-navy sm:text-3xl">Ringkasan Toko</h1>
            <p class="mt-1 text-sm text-slate-500">Statistik langsung dari database MERSO.</p>
        </div>
        <span class="rounded-full bg-white px-4 py-2 text-xs font-bold text-merso-navy shadow-sm ring-1 ring-slate-200">
            {{ auth()->user()->role_label }}
        </span>
    </div>

    {{-- Kartu statistik --}}
    <section class="mt-7 grid grid-cols-2 gap-4 xl:grid-cols-4" aria-label="Statistik toko">
        @foreach ([
            ['Total Produk Aktif', number_format($stats['totalActiveProducts'], 0, ',', '.'), 'bg-merso-primary'],
            ['Total Kategori', number_format($stats['totalCategories'], 0, ',', '.'), 'bg-merso-navy'],
            ['Total Pesanan', number_format($stats['totalOrders'], 0, ',', '.'), 'bg-merso-primary'],
            ['Menunggu Pembayaran', number_format($stats['pendingPaymentOrders'], 0, ',', '.'), 'bg-merso-navy'],
            ['Pesanan Diproses', number_format($stats['processingOrders'], 0, ',', '.'), 'bg-merso-primary'],
            ['Total Pelanggan', number_format($stats['totalCustomers'], 0, ',', '.'), 'bg-merso-navy'],
            ['Total Stok Produk', number_format($stats['totalStock'], 0, ',', '.'), 'bg-merso-primary'],
            ['Pendapatan (Lunas)', $stats['formattedRevenue'], 'bg-merso-navy'],
        ] as [$label, $value, $bg])
            <div class="rounded-3xl border border-slate-200/80 bg-white p-5 shadow-[0_2px_16px_rgba(48,52,137,0.05)]">
                <span class="block h-2 w-10 rounded-full {{ $bg }}" aria-hidden="true"></span>
                <p class="mt-4 text-xs font-bold uppercase tracking-[0.12em] text-slate-400">{{ $label }}</p>
                <p class="mt-1.5 truncate text-2xl font-extrabold text-merso-navy sm:text-3xl">{{ $value }}</p>
            </div>
        @endforeach
    </section>

    <div class="mt-6 grid gap-6 lg:grid-cols-[1fr_380px] lg:items-start">
        {{-- Pesanan terbaru --}}
        <section class="rounded-[28px] border border-slate-200/80 bg-white p-6 shadow-[0_8px_30px_rgba(48,52,137,0.07)] sm:p-7" aria-labelledby="recent-orders-title">
            <div class="flex items-center justify-between gap-3">
                <h2 id="recent-orders-title" class="text-lg font-extrabold text-merso-navy">Pesanan Terbaru</h2>
                @if (auth()->user()->hasAccessToAdminArea('admin_pesanan'))
                    <a href="{{ route('admin.orders.index') }}" class="text-sm font-bold text-merso-primary transition hover:text-merso-navy">Kelola Pesanan →</a>
                @endif
            </div>

            @if ($recentOrders->isEmpty())
                <div class="mt-6 rounded-2xl border border-dashed border-merso-primary/40 bg-merso-light/40 px-5 py-10 text-center text-sm text-slate-500">
                    Belum ada pesanan yang tercatat.
                </div>
            @else
                <ul class="mt-5 divide-y divide-dashed divide-slate-200">
                    @foreach ($recentOrders as $order)
                        <li class="flex flex-wrap items-center justify-between gap-3 py-4 first:pt-0 last:pb-0">
                            <div class="min-w-0">
                                <p class="truncate font-bold text-merso-navy">{{ $order->order_number }}</p>
                                <p class="mt-0.5 truncate text-sm text-slate-500">
                                    {{ $order->user?->name ?? '—' }} · {{ $order->items->sum('quantity') }} produk · {{ $order->created_at->format('d M Y') }}
                                </p>
                            </div>
                            <div class="flex shrink-0 flex-wrap items-center gap-2">
                                <span class="rounded-full bg-merso-accent px-2.5 py-1 text-[11px] font-extrabold text-merso-navy">{{ $order->order_status_label }}</span>
                                <span class="rounded-full bg-merso-light px-2.5 py-1 text-[11px] font-bold text-merso-navy">{{ $order->payment_status_label }}</span>
                                <span class="font-extrabold text-merso-navy">{{ $order->formatted_total_amount }}</span>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- Stok menipis --}}
        <section class="rounded-[28px] border border-slate-200/80 bg-white p-6 shadow-[0_8px_30px_rgba(48,52,137,0.07)] sm:p-7" aria-labelledby="low-stock-title">
            <h2 id="low-stock-title" class="text-lg font-extrabold text-merso-navy">Stok Menipis</h2>
            <p class="mt-1 text-xs text-slate-400">Produk aktif dengan stok utama ≤ 10.</p>

            @if ($lowStockProducts->isEmpty())
                <div class="mt-6 rounded-2xl bg-merso-light/60 px-5 py-8 text-center text-sm font-semibold text-merso-navy">
                    Semua stok produk aktif aman.
                </div>
            @else
                <ul class="mt-5 space-y-3">
                    @foreach ($lowStockProducts as $product)
                        <li class="flex items-center justify-between gap-3 rounded-2xl border border-slate-200/80 px-4 py-3">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-bold text-merso-navy">{{ $product->name }}</p>
                                <p class="truncate text-xs text-slate-500">{{ $product->category?->name ?? 'Tanpa kategori' }}</p>
                            </div>
                            <span class="shrink-0 rounded-full px-2.5 py-1 text-[11px] font-extrabold {{ $product->stock <= 0 ? 'bg-red-100 text-red-700' : 'bg-merso-accent text-merso-navy' }}">
                                Stok {{ $product->stock }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
@endsection
