@extends('layouts.admin')

@section('title', 'Laporan & Statistik — Admin MERSO')
@section('page-title', 'Laporan & Statistik')

@php
    $rp = fn ($value) => 'Rp'.number_format((float) $value, 0, ',', '.');
    $num = fn ($value) => number_format((int) $value, 0, ',', '.');
    $trendMax = max((float) ($report['trend']->max('revenue') ?? 0), 1.0);
    $trendCount = $report['trend']->count();
    $labelEvery = max((int) ceil($trendCount / 12), 1);
    $exportParams = ['period' => $preset, 'date_from' => $dateFrom, 'date_to' => $dateTo];
    $comparison = $report['comparison'];
    $comparisonRows = [
        ['Pendapatan Total', $comparison['revenue'], $rp($comparison['revenue']['current']), $rp($comparison['revenue']['previous']), ($comparison['revenue']['change'] < 0 ? '−' : '').$rp(abs($comparison['revenue']['change']))],
        ['Transaksi Lunas', $comparison['transactions'], $num($comparison['transactions']['current']), $num($comparison['transactions']['previous']), ($comparison['transactions']['change'] < 0 ? '−' : '').$num(abs($comparison['transactions']['change']))],
        ['Produk Terjual', $comparison['itemsSold'], $num($comparison['itemsSold']['current']), $num($comparison['itemsSold']['previous']), ($comparison['itemsSold']['change'] < 0 ? '−' : '').$num(abs($comparison['itemsSold']['change']))],
    ];
@endphp

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-extrabold text-merso-navy sm:text-3xl">Laporan &amp; Statistik</h1>
            <p class="mt-1 text-sm text-slate-500">
                Periode: <strong class="text-merso-navy">{{ $presetLabel }}</strong> ·
                {{ $report['from']->format('d M Y') }} – {{ $report['to']->format('d M Y') }}
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.reports.export.sales', $exportParams) }}" class="btn-glass-primary rounded-full px-4 py-2 text-xs font-bold text-white shadow-sm transition hover:bg-merso-navy">Export Laporan Penjualan (XLSX)</a>
            <a href="{{ route('admin.reports.export.top-products', $exportParams) }}" class="rounded-full border border-sky-200/70 glass-secondary px-4 py-2 text-xs font-bold text-merso-dark shadow-sm transition hover:bg-merso-light">Export Produk Terlaris (XLSX)</a>
            <span class="rounded-full glass-secondary px-4 py-2 text-xs font-bold text-merso-navy shadow-sm ring-1 ring-slate-200">
                {{ auth()->user()->role_label }}
            </span>
        </div>
    </div>

    {{-- Filter periode --}}
    <form method="GET" action="{{ route('admin.reports.index') }}" class="mt-6 grid gap-3 rounded-3xl border border-sky-200/70 glass-secondary p-4 shadow-[0_2px_16px_rgba(3,25,91,0.05)] sm:p-5 lg:grid-cols-[1.2fr_1fr_1fr_auto_auto]" role="search">
        <div>
            <label for="report-period" class="mb-1.5 block text-xs font-bold uppercase tracking-[0.14em] text-merso-navy">Periode</label>
            <select id="report-period" name="period" class="w-full rounded-full border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15">
                @foreach ($presets as $value => $label)
                    <option value="{{ $value }}" @selected($preset === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="report-date-from" class="mb-1.5 block text-xs font-bold uppercase tracking-[0.14em] text-merso-navy">Dari Tanggal</label>
            <input id="report-date-from" name="date_from" type="date" value="{{ $dateFrom }}" class="w-full rounded-full border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15">
        </div>
        <div>
            <label for="report-date-to" class="mb-1.5 block text-xs font-bold uppercase tracking-[0.14em] text-merso-navy">Sampai Tanggal</label>
            <input id="report-date-to" name="date_to" type="date" value="{{ $dateTo }}" class="w-full rounded-full border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15">
        </div>
        <div class="flex items-end">
            <button type="submit" class="w-full btn-glass-primary rounded-full px-5 py-3 text-sm font-bold text-white transition hover:bg-merso-navy lg:w-auto">Terapkan</button>
        </div>
        <div class="flex items-end">
            <a href="{{ route('admin.reports.index') }}" class="w-full rounded-full border border-sky-200/70 px-5 py-3 text-center text-sm font-bold text-merso-dark transition hover:bg-merso-light lg:w-auto">Atur Ulang</a>
        </div>
        <p class="text-xs text-slate-400 lg:col-span-5">Tanggal kustom dipakai bila periode “Kustom” dipilih. Semua angka mengikuti rentang tanggal yang dipilih.</p>
    </form>

    {{-- Kartu KPI --}}
    <section class="mt-7 grid grid-cols-2 gap-4 xl:grid-cols-4" aria-label="Indikator utama">
        @foreach ([
            ['Pendapatan Total (Lunas)', $rp($report['revenueTotal']), 'Termasuk ongkir · terverifikasi ≠ dibatalkan', 'bg-merso-navy'],
            ['Penjualan Produk', $rp($report['productSales']), 'Subtotal produk, tanpa ongkir', 'bg-merso-primary'],
            ['Transaksi Lunas', $num($report['paidOrderCount']), 'Pesanan paid & tidak cancelled', 'bg-merso-primary'],
            ['Rata-rata / Transaksi (AOV)', $rp($report['averageOrderValue']), 'Pendapatan total ÷ transaksi lunas', 'bg-merso-navy'],
            ['Ongkir Diterima', $rp($report['shippingReceived']), 'Bagian shipping_cost dari pesanan lunas', 'bg-merso-primary'],
            ['Diskon', $rp($report['discountTotal']), 'discount_amount pesanan lunas', 'bg-merso-navy'],
            ['Item Terjual', $num($report['itemsSold']), 'Total quantity pada pesanan lunas', 'bg-merso-primary'],
            ['Pesanan Dibuat', $num($report['ordersCreated']), 'Berdasarkan tanggal pesanan dalam periode', 'bg-merso-navy'],
        ] as [$label, $value, $note, $bg])
            <div class="rounded-3xl border border-sky-200/70 glass-secondary p-5 shadow-[0_2px_16px_rgba(3,25,91,0.05)]">
                <span class="block h-2 w-10 rounded-full {{ $bg }}" aria-hidden="true"></span>
                <p class="mt-4 text-xs font-bold uppercase tracking-[0.12em] text-slate-400">{{ $label }}</p>
                <p class="mt-1.5 truncate text-2xl font-extrabold text-merso-navy sm:text-3xl">{{ $value }} <span class="sr-only">({{ $note }})</span></p>
                <p class="mt-1 text-xs text-slate-400">{{ $note }}</p>
            </div>
        @endforeach
    </section>

    <p class="mt-4 rounded-2xl bg-merso-light/60 px-5 py-4 text-xs leading-relaxed text-slate-500">
        Definisi pendapatan: hanya pesanan <strong class="text-merso-navy">lunas (`paid`)</strong> yang <strong class="text-merso-navy">tidak dibatalkan</strong>,
        berdasarkan tanggal verifikasi pembayaran (`payment_verified_at`, fallback tanggal pesanan). Pesanan pending, gagal, dikembalikan (`refunded`), dan dibatalkan tidak dihitung.
        Pelanggan unik pada periode pendapatan: <strong class="text-merso-navy">{{ $num($report['uniqueCustomers']) }}</strong>.
    </p>

    {{-- Perbandingan periode sebelumnya --}}
    <section class="mt-6 overflow-hidden rounded-[28px] border border-sky-200/70 glass-secondary shadow-[0_8px_30px_rgba(3,25,91,0.07)]" aria-labelledby="comparison-title">
        <div class="px-6 pt-6 sm:px-7">
            <h2 id="comparison-title" class="text-lg font-extrabold text-merso-navy">Perbandingan Periode Sebelumnya</h2>
            <p class="mt-1 text-xs text-slate-400">
                Periode sebelumnya berdurasi sama: {{ $comparison['previousFrom']->format('d M Y') }} – {{ $comparison['previousTo']->format('d M Y') }}.
                Semua angka memakai definisi pendapatan yang sama (lunas, tidak dibatalkan, tanggal verifikasi).
            </p>
        </div>
        <div class="mt-4 overflow-x-auto">
            <table class="min-w-[680px] w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-sky-200/70 bg-merso-light/50 text-xs font-extrabold uppercase tracking-[0.12em] text-slate-500">
                        <th class="px-5 py-4">Metrik</th>
                        <th class="px-4 py-4 text-right">Periode Ini</th>
                        <th class="px-4 py-4 text-right">Periode Sebelumnya</th>
                        <th class="px-4 py-4 text-right">Selisih</th>
                        <th class="px-5 py-4 text-right">Perubahan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($comparisonRows as [$label, $metric, $currentValue, $previousValue, $changeValue])
                        <tr class="transition hover:bg-merso-light/30">
                            <td class="px-5 py-3.5 font-bold text-merso-navy">{{ $label }}</td>
                            <td class="px-4 py-3.5 text-right font-extrabold text-merso-navy">{{ $currentValue }}</td>
                            <td class="px-4 py-3.5 text-right text-slate-600">{{ $previousValue }}</td>
                            <td class="px-4 py-3.5 text-right font-semibold text-slate-600">{{ $changeValue }}</td>
                            <td class="px-5 py-3.5 text-right">
                                @if ($metric['percent'] === null)
                                    @if ($metric['direction'] === 'new')
                                        <span class="inline-block rounded-full bg-merso-light px-2.5 py-1 text-[11px] font-extrabold text-merso-navy">Baru</span>
                                        <span class="block text-[11px] text-slate-400">periode sebelumnya kosong</span>
                                    @else
                                        <span class="inline-block rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-extrabold text-slate-500">—</span>
                                    @endif
                                @elseif ($metric['direction'] === 'up')
                                    <span class="inline-block rounded-full bg-emerald-100 px-2.5 py-1 text-[11px] font-extrabold text-emerald-700">▲ +{{ number_format($metric['percent'], 1, ',', '.') }}%</span>
                                @elseif ($metric['direction'] === 'down')
                                    <span class="inline-block rounded-full bg-red-100 px-2.5 py-1 text-[11px] font-extrabold text-red-700">▼ {{ number_format($metric['percent'], 1, ',', '.') }}%</span>
                                @else
                                    <span class="inline-block rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-extrabold text-slate-600">Tetap 0%</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    {{-- Tren harian --}}
    <section class="mt-6 rounded-[28px] border border-sky-200/70 glass-secondary p-6 shadow-[0_8px_30px_rgba(3,25,91,0.07)] sm:p-7" aria-labelledby="trend-title">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 id="trend-title" class="text-lg font-extrabold text-merso-navy">Tren Pendapatan Harian</h2>
                <p class="mt-1 text-xs text-slate-400">Berdasarkan tanggal verifikasi pembayaran. Hari tanpa transaksi bernilai Rp0.</p>
            </div>
            <span class="text-xs font-bold text-slate-400">{{ $num($trendCount) }} hari</span>
        </div>

        <div class="mt-6 flex h-52 items-end gap-1" role="img" aria-label="Grafik batang pendapatan harian, tertinggi {{ $rp($trendMax) }}">
            @foreach ($report['trend'] as $index => $day)
                @php $height = max(((float) $day['revenue'] / $trendMax) * 100, $day['revenue'] > 0 ? 2 : 0); @endphp
                <div class="flex min-w-0 flex-1 flex-col items-center justify-end gap-2 self-stretch" title="{{ \Carbon\Carbon::parse($day['date'])->format('d M Y') }} — {{ $rp($day['revenue']) }} ({{ $num($day['orders']) }} transaksi)">
                    <div class="w-full rounded-t-lg {{ $day['revenue'] > 0 ? 'bg-merso-primary' : 'bg-merso-light' }}" style="height: {{ $height }}%"></div>
                    @if ($index % $labelEvery === 0)
                        <span class="max-w-full truncate text-[10px] font-bold text-slate-400">{{ \Carbon\Carbon::parse($day['date'])->format('d/m') }}</span>
                    @else
                        <span class="text-[10px] text-transparent">.</span>
                    @endif
                </div>
            @endforeach
        </div>

        <details class="mt-5">
            <summary class="cursor-pointer text-sm font-bold text-merso-primary transition hover:text-merso-navy">Rincian tanggal</summary>
            <div class="mt-3 max-h-72 overflow-auto rounded-2xl border border-sky-200/70">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-sky-200/70 bg-merso-light/50 text-xs font-extrabold uppercase tracking-[0.12em] text-slate-500">
                            <th class="px-5 py-3">Tanggal</th>
                            <th class="px-4 py-3">Transaksi Lunas</th>
                            <th class="px-5 py-3 text-right">Pendapatan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($report['trend'] as $day)
                            <tr class="{{ $day['revenue'] == 0 ? 'text-slate-400' : '' }}">
                                <td class="px-5 py-2.5 font-semibold">{{ \Carbon\Carbon::parse($day['date'])->format('d M Y') }}</td>
                                <td class="px-4 py-2.5">{{ $num($day['orders']) }}</td>
                                <td class="px-5 py-2.5 text-right font-bold text-merso-navy">{{ $rp($day['revenue']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </details>
    </section>

    {{-- Breakdown status --}}
    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        @foreach ([
            ['Status Pembayaran', 'paymentStatusBreakdown'],
            ['Status Pesanan', 'orderStatusBreakdown'],
        ] as [$title, $key])
            <section class="rounded-[28px] border border-sky-200/70 glass-secondary p-6 shadow-[0_8px_30px_rgba(3,25,91,0.07)] sm:p-7" aria-labelledby="status-{{ $key }}">
                <h2 id="status-{{ $key }}" class="text-lg font-extrabold text-merso-navy">{{ $title }}</h2>
                <p class="mt-1 text-xs text-slate-400">Berdasarkan tanggal pesanan dibuat dalam periode. Nominal bukan pendapatan kecuali status “Lunas”.</p>
                <ul class="mt-5 space-y-3">
                    @foreach ($report[$key] as $row)
                        <li class="flex items-center justify-between gap-3 rounded-2xl border border-sky-200/70 px-4 py-3">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-bold text-merso-navy">{{ $row['label'] }}</p>
                                <p class="text-xs text-slate-400">{{ $num($row['orders']) }} pesanan</p>
                            </div>
                            <span class="shrink-0 font-extrabold text-merso-navy">{{ $rp($row['amount']) }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endforeach
    </div>

    {{-- Metode pembayaran & pengiriman --}}
    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        @foreach ([
            ['Pendapatan per Metode Pembayaran', 'paymentMethods'],
            ['Pendapatan per Metode Pengiriman', 'shippingMethods'],
        ] as [$title, $key])
            <section class="rounded-[28px] border border-sky-200/70 glass-secondary p-6 shadow-[0_8px_30px_rgba(3,25,91,0.07)] sm:p-7" aria-labelledby="method-{{ $key }}">
                <h2 id="method-{{ $key }}" class="text-lg font-extrabold text-merso-navy">{{ $title }}</h2>
                <p class="mt-1 text-xs text-slate-400">Hanya pesanan lunas tidak dibatalkan, berdasarkan tanggal verifikasi.</p>
                @if ($report[$key]->isEmpty())
                    <div class="mt-5 rounded-2xl bg-merso-light/60 px-5 py-8 text-center text-sm font-semibold text-merso-navy">Tidak ada data pada periode ini.</div>
                @else
                    <ul class="mt-5 space-y-3">
                        @foreach ($report[$key] as $row)
                            <li class="flex items-center justify-between gap-3 rounded-2xl border border-sky-200/70 px-4 py-3">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-bold text-merso-navy">{{ $row['name'] }}</p>
                                    <p class="text-xs text-slate-400">{{ $num($row['orders']) }} transaksi lunas</p>
                                </div>
                                <span class="shrink-0 font-extrabold text-merso-navy">{{ $rp($row['revenue']) }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @endforeach
    </div>

    {{-- Produk, varian & kategori terlaris --}}
    <section class="mt-6 overflow-hidden rounded-[28px] border border-sky-200/70 glass-secondary shadow-[0_8px_30px_rgba(3,25,91,0.07)]" aria-labelledby="top-products-title">
        <div class="px-6 pt-6 sm:px-7">
            <h2 id="top-products-title" class="text-lg font-extrabold text-merso-navy">Produk Terlaris</h2>
            <p class="mt-1 text-xs text-slate-400">Dari snapshot transaksi (`order_items`), tanpa ongkir. Diurutkan dari quantity terbanyak.</p>
        </div>
        @if ($report['topProducts']->isEmpty())
            <div class="px-6 py-12 text-center text-sm text-slate-500">Tidak ada penjualan produk pada periode ini.</div>
        @else
            <div class="mt-4 overflow-x-auto">
                <table class="min-w-[720px] w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-sky-200/70 bg-merso-light/50 text-xs font-extrabold uppercase tracking-[0.12em] text-slate-500">
                            <th class="px-5 py-4">#</th><th class="px-4 py-4">Produk</th><th class="px-4 py-4">SKU (snapshot)</th><th class="px-4 py-4">Terjual</th><th class="px-4 py-4">Transaksi</th><th class="px-5 py-4 text-right">Pendapatan Produk</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($report['topProducts'] as $i => $row)
                            <tr class="transition hover:bg-merso-light/30">
                                <td class="px-5 py-3.5 font-bold text-slate-400">{{ $i + 1 }}</td>
                                <td class="px-4 py-3.5 font-bold text-merso-navy">{{ $row['product_name'] }}</td>
                                <td class="px-4 py-3.5 text-slate-600">{{ $row['product_sku'] }}</td>
                                <td class="px-4 py-3.5 font-semibold text-slate-600">{{ $num($row['quantity']) }}</td>
                                <td class="px-4 py-3.5 text-slate-600">{{ $num($row['transactions']) }}</td>
                                <td class="px-5 py-3.5 text-right font-extrabold text-merso-navy">{{ $rp($row['revenue']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="overflow-hidden rounded-[28px] border border-sky-200/70 glass-secondary shadow-[0_8px_30px_rgba(3,25,91,0.07)]" aria-labelledby="top-variants-title">
            <div class="px-6 pt-6 sm:px-7">
                <h2 id="top-variants-title" class="text-lg font-extrabold text-merso-navy">Varian Terlaris</h2>
                <p class="mt-1 text-xs text-slate-400">Dari snapshot varian saat transaksi.</p>
            </div>
            @if ($report['topVariants']->isEmpty())
                <div class="px-6 py-10 text-center text-sm text-slate-500">Tidak ada data varian pada periode ini.</div>
            @else
                <ul class="mt-4 divide-y divide-slate-100 px-6 pb-6 sm:px-7">
                    @foreach ($report['topVariants'] as $row)
                        <li class="flex items-center justify-between gap-3 py-3.5">
                            <div class="min-w-0">
                                <p class="truncate font-bold text-merso-navy">{{ $row['product_name'] }}</p>
                                <p class="truncate text-xs text-slate-500">{{ $row['variant_description'] }} · {{ $row['product_sku'] }}</p>
                            </div>
                            <div class="shrink-0 text-right">
                                <p class="font-extrabold text-merso-navy">{{ $rp($row['revenue']) }}</p>
                                <p class="text-xs text-slate-400">{{ $num($row['quantity']) }} terjual</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="overflow-hidden rounded-[28px] border border-sky-200/70 glass-secondary shadow-[0_8px_30px_rgba(3,25,91,0.07)]" aria-labelledby="top-categories-title">
            <div class="px-6 pt-6 sm:px-7">
                <h2 id="top-categories-title" class="text-lg font-extrabold text-merso-navy">Kategori Terlaris</h2>
                <p class="mt-1 text-xs text-slate-400">Lewat kategori produk saat ini; produk terhapus masuk “Tanpa Kategori”.</p>
            </div>
            @if ($report['topCategories']->isEmpty())
                <div class="px-6 py-10 text-center text-sm text-slate-500">Tidak ada data kategori pada periode ini.</div>
            @else
                <ul class="mt-4 divide-y divide-slate-100 px-6 pb-6 sm:px-7">
                    @foreach ($report['topCategories'] as $row)
                        <li class="flex items-center justify-between gap-3 py-3.5">
                            <div class="min-w-0">
                                <p class="truncate font-bold text-merso-navy">{{ $row['category_name'] }}</p>
                                <p class="text-xs text-slate-400">{{ $num($row['quantity']) }} item terjual</p>
                            </div>
                            <span class="shrink-0 font-extrabold text-merso-navy">{{ $rp($row['revenue']) }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    {{-- Inventori --}}
    <section class="mt-6 rounded-[28px] border border-sky-200/70 glass-secondary p-6 shadow-[0_8px_30px_rgba(3,25,91,0.07)] sm:p-7" aria-labelledby="inventory-title">
        <h2 id="inventory-title" class="text-lg font-extrabold text-merso-navy">Ringkasan Inventori</h2>
        <p class="mt-1 text-xs text-slate-400">Kondisi saat ini (tidak mengikuti filter tanggal).</p>
        <div class="mt-5 grid grid-cols-2 gap-3 text-center lg:grid-cols-5">
            @foreach ([
                ['Produk Aktif', $report['inventory']['activeProducts']],
                ['Produk Nonaktif', $report['inventory']['inactiveProducts']],
                ['Total Stok Produk Aktif', $report['inventory']['totalStock']],
                ['Varian Aktif', $report['inventory']['activeVariants']],
                ['Kategori', $report['inventory']['totalCategories']],
            ] as [$label, $value])
                <div class="rounded-2xl bg-merso-light/60 px-4 py-4">
                    <p class="text-xl font-extrabold text-merso-navy">{{ $num($value) }}</p>
                    <p class="mt-1 text-[11px] font-bold uppercase tracking-[0.1em] text-slate-500">{{ $label }}</p>
                </div>
            @endforeach
        </div>

        <div class="mt-6 grid gap-6 lg:grid-cols-2">
            <div>
                <h3 class="text-sm font-extrabold text-merso-navy">Stok Produk Menipis (≤ 10)</h3>
                @if ($report['inventory']['lowStockProducts']->isEmpty())
                    <p class="mt-3 rounded-2xl bg-merso-light/60 px-5 py-5 text-sm font-semibold text-merso-navy">Semua stok produk aktif aman.</p>
                @else
                    <ul class="mt-3 space-y-2">
                        @foreach ($report['inventory']['lowStockProducts'] as $product)
                            <li class="flex items-center justify-between gap-3 rounded-2xl border border-sky-200/70 px-4 py-3">
                                <span class="truncate text-sm font-bold text-merso-navy">{{ $product->name }}</span>
                                <span class="shrink-0 rounded-full px-2.5 py-1 text-[11px] font-extrabold {{ $product->stock <= 0 ? 'bg-red-100 text-red-700' : 'bg-merso-accent text-merso-navy' }}">Stok {{ $product->stock }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
            <div>
                <h3 class="text-sm font-extrabold text-merso-navy">Stok Varian Menipis (≤ 10)</h3>
                @if ($report['inventory']['lowStockVariants']->isEmpty())
                    <p class="mt-3 rounded-2xl bg-merso-light/60 px-5 py-5 text-sm font-semibold text-merso-navy">Semua stok varian aktif aman.</p>
                @else
                    <ul class="mt-3 space-y-2">
                        @foreach ($report['inventory']['lowStockVariants'] as $variant)
                            <li class="flex items-center justify-between gap-3 rounded-2xl border border-sky-200/70 px-4 py-3">
                                <span class="truncate text-sm font-bold text-merso-navy">{{ $variant->product?->name ?? '—' }} <span class="font-semibold text-slate-400">({{ collect([$variant->size, $variant->color])->filter()->implode(' · ') ?: 'Tanpa varian' }})</span></span>
                                <span class="shrink-0 rounded-full px-2.5 py-1 text-[11px] font-extrabold {{ $variant->stock <= 0 ? 'bg-red-100 text-red-700' : 'bg-merso-accent text-merso-navy' }}">Stok {{ $variant->stock }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </section>
@endsection
