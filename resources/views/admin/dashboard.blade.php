@extends('layouts.admin')

@section('title', 'Dashboard Admin — MERSO')
@section('page-title', 'Dashboard')

@php
    $rp = fn ($value) => 'Rp'.number_format((float) $value, 0, ',', '.');
    $num = fn ($value) => number_format((int) $value, 0, ',', '.');
    $trendMax = max((float) ($trend->max('revenue') ?? 0), 1.0);
    $trendCount = $trend->count();
    $labelEvery = max((int) ceil($trendCount / 12), 1);
    $trendRevenueTotal = (float) $trend->sum('revenue');
@endphp

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-extrabold text-merso-navy sm:text-3xl">Ringkasan Toko</h1>
            <p class="mt-1 text-sm text-slate-500">Statistik langsung dari database MERSO.</p>
        </div>
        <span class="rounded-full glass-secondary px-4 py-2 text-xs font-bold text-merso-navy shadow-sm ring-1 ring-slate-200">
            {{ auth()->user()->role_label }}
        </span>
    </div>

    {{-- KPI utama: pendapatan sepanjang waktu + aksi yang perlu perhatian --}}
    <section class="mt-7 grid gap-4 md:grid-cols-2 xl:grid-cols-4" aria-label="Indikator utama">
        <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-merso-navy to-merso-primary p-6 text-white shadow-[0_12px_35px_rgba(3,25,91,0.22)]">
            <span class="absolute -right-6 -top-6 flex h-24 w-24 items-center justify-center rounded-full bg-white/10 text-3xl font-extrabold" aria-hidden="true">M</span>
            <p class="text-xs font-bold uppercase tracking-[0.14em] text-merso-accent">Pendapatan Total (Lunas)</p>
            <p class="mt-2 text-3xl font-extrabold sm:text-4xl">{{ $stats['formattedRevenue'] }}</p>
            <p class="mt-2 text-sm text-white/80">Sepanjang waktu · hanya transaksi lunas dan tidak dibatalkan</p>
            <p class="mt-4 inline-flex rounded-full bg-white/15 px-3 py-1 text-xs font-bold">
                {{ $num($stats['paidOrderCount']) }} transaksi lunas
            </p>
        </div>

        <a href="{{ route('admin.orders.index', ['payment_status' => 'pending']) }}" class="group rounded-3xl border border-sky-200/70 glass-secondary p-6 shadow-[0_2px_16px_rgba(3,25,91,0.05)] transition hover:border-merso-primary/40 hover:shadow-[0_8px_30px_rgba(3,25,91,0.12)]">
            <span class="block h-2 w-10 rounded-full bg-merso-accent" aria-hidden="true"></span>
            <p class="mt-4 text-xs font-bold uppercase tracking-[0.12em] text-slate-600">Menunggu Pembayaran</p>
            <p class="mt-1.5 text-3xl font-extrabold text-merso-navy">{{ $num($stats['pendingPaymentOrders']) }}</p>
            <p class="mt-2 text-sm font-bold text-merso-primary group-hover:text-merso-navy">Lihat pesanan menunggu →</p>
        </a>

        <a href="{{ route('admin.orders.index', ['order_status' => 'processing']) }}" class="group rounded-3xl border border-sky-200/70 glass-secondary p-6 shadow-[0_2px_16px_rgba(3,25,91,0.05)] transition hover:border-merso-primary/40 hover:shadow-[0_8px_30px_rgba(3,25,91,0.12)]">
            <span class="block h-2 w-10 rounded-full bg-gradient-to-r from-merso-royal to-merso-electric" aria-hidden="true"></span>
            <p class="mt-4 text-xs font-bold uppercase tracking-[0.12em] text-slate-600">Pesanan Diproses</p>
            <p class="mt-1.5 text-3xl font-extrabold text-merso-navy">{{ $num($stats['processingOrders']) }}</p>
            <p class="mt-2 text-sm font-bold text-merso-primary group-hover:text-merso-navy">Lihat pesanan diproses →</p>
        </a>

        <a href="{{ route('admin.reports.index') }}" class="group rounded-3xl border border-sky-200/70 glass-secondary p-6 shadow-[0_2px_16px_rgba(3,25,91,0.05)] transition hover:border-merso-primary/40 hover:shadow-[0_8px_30px_rgba(3,25,91,0.12)]">
            <span class="block h-2 w-10 rounded-full bg-merso-navy" aria-hidden="true"></span>
            <p class="mt-4 text-xs font-bold uppercase tracking-[0.12em] text-slate-600">Pendapatan 30 Hari</p>
            <p class="mt-1.5 text-3xl font-extrabold text-merso-navy">{{ $rp($trendRevenueTotal) }}</p>
            <p class="mt-2 text-sm font-bold text-merso-primary group-hover:text-merso-navy">Buka laporan lengkap →</p>
        </a>
    </section>

    {{-- KPI sekunder --}}
    <section class="mt-4 grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-5" aria-label="Statistik toko lainnya">
        @foreach ([
            ['Total Pesanan', $num($stats['totalOrders']), route('admin.orders.index')],
            ['Total Produk Aktif', $num($stats['totalActiveProducts']), route('admin.products.index')],
            ['Total Kategori', $num($stats['totalCategories']), route('admin.categories.index')],
            ['Total Pelanggan', $num($stats['totalCustomers']), route('admin.customers.index')],
            ['Total Stok Produk Utama', $num($stats['totalStock']), route('admin.products.index')],
        ] as [$label, $value, $href])
            @if ($href)
                <a href="{{ $href }}" class="group rounded-3xl border border-sky-200/70 glass-secondary p-5 shadow-[0_2px_16px_rgba(3,25,91,0.05)] transition hover:border-merso-primary/40">
                    <p class="text-xs font-bold uppercase tracking-[0.12em] text-slate-600">{{ $label }}</p>
                    <p class="mt-1.5 truncate text-2xl font-extrabold text-merso-navy">{{ $value }}</p>
                    <p class="mt-1 text-xs font-bold text-merso-primary group-hover:text-merso-navy">Buka halaman →</p>
                </a>
            @else
                <div class="rounded-3xl border border-sky-200/70 glass-secondary p-5 shadow-[0_2px_16px_rgba(3,25,91,0.05)]">
                    <p class="text-xs font-bold uppercase tracking-[0.12em] text-slate-600">{{ $label }}</p>
                    <p class="mt-1.5 truncate text-2xl font-extrabold text-merso-navy">{{ $value }}</p>
                    <p class="mt-1 text-xs text-slate-600">Akun pelanggan terdaftar</p>
                </div>
            @endif
        @endforeach
    </section>

    {{-- Grafik & produk terlaris (30 hari terakhir, sumber sama dengan halaman laporan) --}}
    <div class="mt-6 grid gap-6 lg:grid-cols-[1.6fr_1fr] lg:items-start">
        <section class="rounded-[28px] border border-sky-200/70 glass-secondary p-6 shadow-[0_8px_30px_rgba(3,25,91,0.07)] sm:p-7" aria-labelledby="dashboard-trend-title">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 id="dashboard-trend-title" class="text-lg font-extrabold text-merso-navy">Tren Pendapatan Harian</h2>
                    <p class="mt-1 text-xs text-slate-600">30 hari terakhir berdasarkan tanggal verifikasi pembayaran. Hari tanpa transaksi bernilai Rp0.</p>
                </div>
                <span class="text-xs font-bold text-slate-600">{{ $trendFrom->format('d M Y') }} – {{ $trendTo->format('d M Y') }}</span>
            </div>

            @if ($trendRevenueTotal <= 0)
                <div class="mt-6 rounded-2xl bg-merso-light/60 px-5 py-8 text-center text-sm font-semibold text-merso-navy">
                    Belum ada penjualan pada 30 hari terakhir.
                </div>
            @endif

            <div class="mt-6 flex h-52 items-end gap-1" role="img" aria-label="Grafik batang pendapatan harian 30 hari terakhir, tertinggi {{ $rp($trendMax) }}">
                @foreach ($trend as $index => $day)
                    @php $height = max(((float) $day['revenue'] / $trendMax) * 100, $day['revenue'] > 0 ? 2 : 0); @endphp
                    <div class="flex min-w-0 flex-1 flex-col items-center justify-end gap-2 self-stretch" title="{{ \Carbon\Carbon::parse($day['date'])->format('d M Y') }} — {{ $rp($day['revenue']) }} ({{ $num($day['orders']) }} transaksi)">
                        <div class="w-full rounded-t-lg {{ $day['revenue'] > 0 ? 'bg-merso-primary' : 'bg-merso-light' }}" style="height: {{ $height }}%"></div>
                        @if ($index % $labelEvery === 0)
                            <span class="max-w-full truncate text-[10px] font-bold text-slate-600">{{ \Carbon\Carbon::parse($day['date'])->format('d/m') }}</span>
                        @else
                            <span class="text-[10px] text-transparent">.</span>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>

        <section class="rounded-[28px] border border-sky-200/70 glass-secondary p-6 shadow-[0_8px_30px_rgba(3,25,91,0.07)] sm:p-7" aria-labelledby="dashboard-top-products-title">
            <div class="flex items-center justify-between gap-3">
                <h2 id="dashboard-top-products-title" class="text-lg font-extrabold text-merso-navy">Produk Terlaris</h2>
                <a href="{{ route('admin.reports.index') }}" class="text-sm font-bold text-merso-primary transition hover:text-merso-navy">Laporan →</a>
            </div>
            <p class="mt-1 text-xs text-slate-600">30 hari terakhir · dari snapshot transaksi, tanpa ongkir.</p>

            @if ($topProducts->isEmpty())
                <div class="mt-5 rounded-2xl bg-merso-light/60 px-5 py-8 text-center text-sm font-semibold text-merso-navy">
                    Belum ada produk terlaris pada 30 hari terakhir.
                </div>
            @else
                <ol class="mt-5 space-y-3">
                    @foreach ($topProducts as $index => $row)
                        <li class="flex items-center justify-between gap-3 rounded-2xl border border-sky-200/70 px-4 py-3">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-bold text-merso-navy">{{ $index + 1 }}. {{ $row['product_name'] }}</p>
                                <p class="truncate text-xs text-slate-500">{{ $row['product_sku'] }} · {{ $num($row['quantity']) }} terjual</p>
                            </div>
                            <span class="shrink-0 font-extrabold text-merso-navy">{{ $rp($row['revenue']) }}</span>
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-[1fr_380px] lg:items-start">
        {{-- Pesanan terbaru --}}
        <section class="rounded-[28px] border border-sky-200/70 glass-secondary p-6 shadow-[0_8px_30px_rgba(3,25,91,0.07)] sm:p-7" aria-labelledby="recent-orders-title">
            <div class="flex items-center justify-between gap-3">
                <h2 id="recent-orders-title" class="text-lg font-extrabold text-merso-navy">Pesanan Terbaru</h2>
                <a href="{{ route('admin.orders.index') }}" class="text-sm font-bold text-merso-primary transition hover:text-merso-navy">Kelola Pesanan →</a>
            </div>

            @if ($recentOrders->isEmpty())
                <div class="mt-6 rounded-2xl border border-dashed border-merso-primary/40 bg-merso-light/40 px-5 py-10 text-center text-sm text-slate-500">
                    Belum ada pesanan yang tercatat.
                </div>
            @else
                <ul class="mt-5 divide-y divide-dashed divide-sky-200/70">
                    @foreach ($recentOrders as $order)
                        <li class="flex flex-wrap items-center justify-between gap-3 py-4 first:pt-0 last:pb-0">
                            <div class="min-w-0">
                                <a href="{{ route('admin.orders.show', $order->order_number) }}" class="truncate font-extrabold text-merso-primary transition hover:text-merso-navy">{{ $order->order_number }}</a>
                                <p class="mt-0.5 truncate text-sm text-slate-500">
                                    {{ $order->user?->name ?? '—' }} · {{ $order->items->sum('quantity') }} produk · {{ $order->created_at->format('d M Y') }}
                                </p>
                                <p class="truncate text-xs text-slate-600">
                                    {{ $order->payment_method_display_name ?? 'Tanpa metode pembayaran' }} · {{ $order->shipping_method_display_name ?? 'Tanpa metode pengiriman' }}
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

        {{-- Stok menipis: produk utama dan varian --}}
        <section class="rounded-[28px] border border-sky-200/70 glass-secondary p-6 shadow-[0_8px_30px_rgba(3,25,91,0.07)] sm:p-7" aria-labelledby="low-stock-title">
            <h2 id="low-stock-title" class="text-lg font-extrabold text-merso-navy">Stok Menipis</h2>
            <p class="mt-1 text-xs text-slate-600">Stok ≤ 10 pada produk aktif dan varian aktif.</p>

            <h3 class="mt-5 text-sm font-extrabold text-merso-navy">Produk (stok utama)</h3>
            @if ($lowStockProducts->isEmpty())
                <p class="mt-3 rounded-2xl bg-merso-light/60 px-5 py-5 text-sm font-semibold text-merso-navy">Semua stok utama produk aktif aman.</p>
            @else
                <ul class="mt-3 space-y-3">
                    @foreach ($lowStockProducts as $product)
                        <li class="flex items-center justify-between gap-3 rounded-2xl border border-sky-200/70 px-4 py-3">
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

            <h3 class="mt-6 text-sm font-extrabold text-merso-navy">Varian</h3>
            @if ($lowStockVariants->isEmpty())
                <p class="mt-3 rounded-2xl bg-merso-light/60 px-5 py-5 text-sm font-semibold text-merso-navy">Semua stok varian aktif aman.</p>
            @else
                <ul class="mt-3 space-y-3">
                    @foreach ($lowStockVariants as $variant)
                        <li class="flex items-center justify-between gap-3 rounded-2xl border border-sky-200/70 px-4 py-3">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-bold text-merso-navy">{{ $variant->product?->name ?? 'Produk terhapus' }}</p>
                                <p class="truncate text-xs text-slate-500">{{ collect([$variant->size, $variant->color])->filter()->implode(' · ') ?: 'Tanpa varian' }} · {{ $variant->sku }}</p>
                            </div>
                            <span class="shrink-0 rounded-full px-2.5 py-1 text-[11px] font-extrabold {{ $variant->stock <= 0 ? 'bg-red-100 text-red-700' : 'bg-merso-accent text-merso-navy' }}">
                                Stok {{ $variant->stock }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
@endsection
