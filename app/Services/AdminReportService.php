<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AdminReportService
{
    public const PRESETS = [
        'today' => 'Hari Ini',
        'last_7_days' => '7 Hari Terakhir',
        'last_30_days' => '30 Hari Terakhir',
        'this_month' => 'Bulan Ini',
        'last_month' => 'Bulan Lalu',
        'this_year' => 'Tahun Ini',
        'custom' => 'Kustom',
    ];

    /** Batas maksimum rentang tanggal yang diizinkan (termasuk kedua ujung). */
    private const MAX_RANGE_DAYS = 366;

    /**
     * Normalisasi input periode menjadi rentang [from, to] (startOfDay..endOfDay).
     *
     * @return array{from: Carbon, to: Carbon, preset: string, label: string}
     */
    public function resolvePeriod(?string $preset, ?string $dateFrom, ?string $dateTo): array
    {
        $preset = $preset && array_key_exists($preset, self::PRESETS) ? $preset : 'last_30_days';
        $now = Carbon::now();

        if ($preset === 'custom') {
            $from = $dateFrom ? Carbon::parse($dateFrom)->startOfDay() : $now->copy()->subDays(29)->startOfDay();
            $to = $dateTo ? Carbon::parse($dateTo)->endOfDay() : $now->copy()->endOfDay();

            if ($from->gt($to)) {
                [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
            }

            if ($from->copy()->startOfDay()->diffInDays($to->copy()->startOfDay()) >= self::MAX_RANGE_DAYS) {
                $to = $from->copy()->addDays(self::MAX_RANGE_DAYS - 1)->endOfDay();
            }
        } else {
            [$from, $to] = match ($preset) {
                'today' => [$now->copy()->startOfDay(), $now->copy()->endOfDay()],
                'last_7_days' => [$now->copy()->subDays(6)->startOfDay(), $now->copy()->endOfDay()],
                'this_month' => [$now->copy()->startOfMonth()->startOfDay(), $now->copy()->endOfMonth()->endOfDay()],
                'last_month' => [$now->copy()->subMonthNoOverflow()->startOfMonth()->startOfDay(), $now->copy()->subMonthNoOverflow()->endOfMonth()->endOfDay()],
                'this_year' => [$now->copy()->startOfYear()->startOfDay(), $now->copy()->endOfYear()->endOfDay()],
                default => [$now->copy()->subDays(29)->startOfDay(), $now->copy()->endOfDay()], // last_30_days
            };
        }

        return [
            'from' => $from,
            'to' => $to,
            'preset' => $preset,
            'label' => self::PRESETS[$preset],
        ];
    }

    /**
     * Bangun seluruh data laporan untuk rentang tanggal terpilih.
     *
     * Metrik uang & penjualan memakai scope revenueEligible dan difilter berdasarkan
     * tanggal pendapatan COALESCE(payment_verified_at, created_at).
     * Statistik operasional (pesanan dibuat, breakdown status) memakai orders.created_at.
     *
     * @return array<string, mixed>
     */
    public function buildReport(Carbon $from, Carbon $to): array
    {
        $kpis = $this->buildKpis($from, $to);

        return [
            'from' => $from,
            'to' => $to,
            'revenueTotal' => $kpis['revenueTotal'],
            'productSales' => $kpis['productSales'],
            'shippingReceived' => $kpis['shippingReceived'],
            'discountTotal' => $kpis['discountTotal'],
            'paidOrderCount' => $kpis['paidOrderCount'],
            'averageOrderValue' => $kpis['paidOrderCount'] > 0
                ? $kpis['revenueTotal'] / $kpis['paidOrderCount']
                : 0.0,
            'itemsSold' => $kpis['itemsSold'],
            'uniqueCustomers' => $kpis['uniqueCustomers'],
            'ordersCreated' => $this->ordersCreatedCount($from, $to),
            'comparison' => $this->buildComparison($from, $to, $kpis),
            'trend' => $this->buildDailyTrend($from, $to),
            'paymentStatusBreakdown' => $this->buildStatusBreakdown($from, $to, 'payment_status'),
            'orderStatusBreakdown' => $this->buildStatusBreakdown($from, $to, 'order_status'),
            'paymentMethods' => $this->buildMethodBreakdown($from, $to, 'payment'),
            'shippingMethods' => $this->buildMethodBreakdown($from, $to, 'shipping'),
            'topProducts' => $this->buildTopProducts($from, $to),
            'topVariants' => $this->buildTopVariants($from, $to),
            'topCategories' => $this->buildTopCategories($from, $to),
            'inventory' => $this->buildInventorySummary(),
        ];
    }

    /** Query kanonis pendapatan dalam rentang tanggal pendapatan. */
    private function revenueQuery(Carbon $from, Carbon $to): Builder
    {
        return Order::query()
            ->revenueEligible()
            ->whereBetween(DB::raw('COALESCE(orders.payment_verified_at, orders.created_at)'), [$from, $to]);
    }

    /** @return array<string, mixed> */
    private function buildKpis(Carbon $from, Carbon $to): array
    {
        $row = $this->revenueQuery($from, $to)
            ->selectRaw('COUNT(*) as paid_order_count')
            ->selectRaw('COALESCE(SUM(total_amount), 0) as revenue_total')
            ->selectRaw('COALESCE(SUM(subtotal), 0) as product_sales')
            ->selectRaw('COALESCE(SUM(shipping_cost), 0) as shipping_received')
            ->selectRaw('COALESCE(SUM(discount_amount), 0) as discount_total')
            ->selectRaw('COUNT(DISTINCT user_id) as unique_customers')
            ->first();

        $itemsSold = (int) DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.payment_status', 'paid')
            ->where('orders.order_status', '!=', 'cancelled')
            ->whereBetween(DB::raw('COALESCE(orders.payment_verified_at, orders.created_at)'), [$from, $to])
            ->sum('order_items.quantity');

        return [
            'paidOrderCount' => (int) ($row->paid_order_count ?? 0),
            'revenueTotal' => (float) ($row->revenue_total ?? 0),
            'productSales' => (float) ($row->product_sales ?? 0),
            'shippingReceived' => (float) ($row->shipping_received ?? 0),
            'discountTotal' => (float) ($row->discount_total ?? 0),
            'uniqueCustomers' => (int) ($row->unique_customers ?? 0),
            'itemsSold' => $itemsSold,
        ];
    }

    private function ordersCreatedCount(Carbon $from, Carbon $to): int
    {
        return (int) Order::query()->whereBetween('created_at', [$from, $to])->count();
    }

    /**
     * Rentang periode sebelumnya yang durasinya sama persis dengan periode terpilih,
     * tepat mendahului tanggal mulai periode terpilih.
     *
     * @return array{from: Carbon, to: Carbon}
     */
    public function previousPeriod(Carbon $from, Carbon $to): array
    {
        $durationDays = (int) $from->copy()->startOfDay()->diffInDays($to->copy()->startOfDay());
        $previousTo = $from->copy()->subDay()->endOfDay();

        return [
            'from' => $previousTo->copy()->startOfDay()->subDays($durationDays),
            'to' => $previousTo,
        ];
    }

    /**
     * Perbandingan metrik pendapatan terhadap periode sebelumnya berdurasi sama.
     * Persentase menjadi null bila nilai periode sebelumnya nol (hindari pembagian nol).
     *
     * @param  array<string, mixed>  $currentKpis  Hasil buildKpis() periode terpilih (dipakai ulang, tidak dihitung ulang)
     * @return array<string, mixed>
     */
    private function buildComparison(Carbon $from, Carbon $to, array $currentKpis): array
    {
        $previous = $this->previousPeriod($from, $to);
        $previousKpis = $this->buildKpis($previous['from'], $previous['to']);

        return [
            'previousFrom' => $previous['from'],
            'previousTo' => $previous['to'],
            'revenue' => $this->comparisonMetric((float) $currentKpis['revenueTotal'], (float) $previousKpis['revenueTotal']),
            'transactions' => $this->comparisonMetric((int) $currentKpis['paidOrderCount'], (int) $previousKpis['paidOrderCount']),
            'itemsSold' => $this->comparisonMetric((int) $currentKpis['itemsSold'], (int) $previousKpis['itemsSold']),
        ];
    }

    /**
     * Satu metrik perbandingan: nilai kini vs sebelumnya, selisih absolut,
     * persentase perubahan (null bila sebelumnya nol), dan arah perubahan.
     *
     * @return array{current: mixed, previous: mixed, change: float, percent: ?float, direction: string}
     */
    private function comparisonMetric(int|float $current, int|float $previous): array
    {
        $change = (float) $current - (float) $previous;

        if ((float) $previous === 0.0) {
            return [
                'current' => $current,
                'previous' => $previous,
                'change' => $change,
                'percent' => null,
                'direction' => (float) $current === 0.0 ? 'none' : 'new',
            ];
        }

        return [
            'current' => $current,
            'previous' => $previous,
            'change' => $change,
            'percent' => $change / (float) $previous * 100,
            'direction' => $change > 0 ? 'up' : ($change < 0 ? 'down' : 'flat'),
        ];
    }

    /**
     * Baris penjualan harian untuk export Excel — sumber yang sama dengan tren halaman.
     * Hari tanpa transaksi tetap disertakan dengan nilai nol.
     *
     * @return Collection<int, array{date: string, orders: int, revenue: float, product_sales: float, shipping_cost: float, discount_amount: float}>
     */
    public function salesExportRows(Carbon $from, Carbon $to): Collection
    {
        return $this->buildDailySales($from, $to);
    }

    /**
     * Seluruh produk terlaris dalam periode untuk export Excel (tanpa batas Top 10 halaman).
     *
     * @return Collection<int, array{product_name: string, product_sku: string, quantity: int, revenue: float, transactions: int}>
     */
    public function topProductsForExport(Carbon $from, Carbon $to): Collection
    {
        return $this->buildTopProducts($from, $to, null);
    }

    /**
     * Produk terlaris terbatas untuk dashboard (jendela yang sama dengan tren harian).
     *
     * @return Collection<int, array{product_name: string, product_sku: string, quantity: int, revenue: float, transactions: int}>
     */
    public function topProductsBetween(Carbon $from, Carbon $to, int $limit = 5): Collection
    {
        return $this->buildTopProducts($from, $to, $limit);
    }

    /**
     * Ringkasan inventori yang sama dengan halaman laporan, dipakai ulang dashboard.
     *
     * @return array<string, mixed>
     */
    public function inventorySummary(): array
    {
        return $this->buildInventorySummary();
    }

    /**
     * Tren pendapatan harian; hari tanpa transaksi tetap muncul dengan nilai 0.
     *
     * @return Collection<int, array{date: string, revenue: float, orders: int}>
     */
    private function buildDailyTrend(Carbon $from, Carbon $to): Collection
    {
        return $this->buildDailySales($from, $to)
            ->map(fn (array $day) => [
                'date' => $day['date'],
                'revenue' => $day['revenue'],
                'orders' => $day['orders'],
            ]);
    }

    /**
     * Agregasi penjualan harian (scope revenueEligible, tanggal pendapatan verifikasi/fallback).
     * Semua kolom terpilih adalah agregat atau ekspresi pada kolom GROUP BY (aman untuk ONLY_FULL_GROUP_BY).
     *
     * @return Collection<int, array{date: string, orders: int, revenue: float, product_sales: float, shipping_cost: float, discount_amount: float}>
     */
    private function buildDailySales(Carbon $from, Carbon $to): Collection
    {
        $rows = $this->revenueQuery($from, $to)
            ->selectRaw('DATE(COALESCE(orders.payment_verified_at, orders.created_at)) as revenue_date')
            ->selectRaw('COUNT(*) as orders')
            ->selectRaw('COALESCE(SUM(orders.total_amount), 0) as revenue')
            ->selectRaw('COALESCE(SUM(orders.subtotal), 0) as product_sales')
            ->selectRaw('COALESCE(SUM(orders.shipping_cost), 0) as shipping_cost')
            ->selectRaw('COALESCE(SUM(orders.discount_amount), 0) as discount_amount')
            ->groupBy('revenue_date')
            ->get()
            ->keyBy('revenue_date');

        $sales = collect();

        foreach (CarbonPeriod::create($from->copy()->startOfDay(), $to->copy()->startOfDay()) as $day) {
            $key = $day->format('Y-m-d');
            $row = $rows->get($key);

            $sales->push([
                'date' => $key,
                'orders' => $row ? (int) $row->orders : 0,
                'revenue' => $row ? (float) $row->revenue : 0.0,
                'product_sales' => $row ? (float) $row->product_sales : 0.0,
                'shipping_cost' => $row ? (float) $row->shipping_cost : 0.0,
                'discount_amount' => $row ? (float) $row->discount_amount : 0.0,
            ]);
        }

        return $sales;
    }

    /**
     * Breakdown berdasarkan tanggal pesanan dibuat (orders.created_at).
     * Nominal pada breakdown status adalah nilai pesanan pada status tersebut,
     * bukan pendapatan — hanya baris paid yang masuk pendapatan.
     *
     * @return Collection<int, array{status: string, label: string, orders: int, amount: float}>
     */
    private function buildStatusBreakdown(Carbon $from, Carbon $to, string $column): Collection
    {
        $labels = $column === 'payment_status'
            ? ['pending' => 'Menunggu Pembayaran', 'paid' => 'Lunas', 'failed' => 'Gagal', 'refunded' => 'Dikembalikan']
            : ['pending' => 'Pesanan Dibuat', 'processing' => 'Sedang Diproses', 'shipped' => 'Dikirim', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan'];

        $rows = Order::query()
            ->whereBetween('created_at', [$from, $to])
            ->selectRaw("{$column} as status")
            ->selectRaw('COUNT(*) as orders')
            ->selectRaw('COALESCE(SUM(total_amount), 0) as amount')
            ->groupBy($column)
            ->get()
            ->keyBy('status');

        return collect($labels)->map(function (string $label, string $status) use ($rows) {
            $row = $rows->get($status);

            return [
                'status' => $status,
                'label' => $label,
                'orders' => $row ? (int) $row->orders : 0,
                'amount' => $row ? (float) $row->amount : 0.0,
            ];
        })->values();
    }

    /**
     * Breakdown pendapatan lunas per metode pembayaran / pengiriman.
     *
     * @return Collection<int, array{name: string, orders: int, revenue: float}>
     */
    private function buildMethodBreakdown(Carbon $from, Carbon $to, string $type): Collection
    {
        $foreignKey = $type === 'payment' ? 'orders.payment_method_id' : 'orders.shipping_method_id';
        $table = $type === 'payment' ? 'payment_methods' : 'shipping_methods';

        return $this->revenueQuery($from, $to)
            ->leftJoin($table, "{$table}.id", '=', $foreignKey)
            ->selectRaw("COALESCE({$table}.name, 'Tanpa Metode') as name")
            ->selectRaw('COUNT(orders.id) as orders')
            ->selectRaw('COALESCE(SUM(orders.total_amount), 0) as revenue')
            ->groupBy($foreignKey, "{$table}.name")
            ->orderByDesc('revenue')
            ->get()
            ->map(fn ($row) => [
                'name' => (string) $row->name,
                'orders' => (int) $row->orders,
                'revenue' => (float) $row->revenue,
            ]);
    }

    /**
     * Produk terlaris dari snapshot order_items (nama & SKU saat transaksi),
     * digrup per produk agar varian-varian sebuah produk tergabung.
     *
     * @return Collection<int, array{product_name: string, product_sku: string, quantity: int, revenue: float, transactions: int}>
     */
    private function buildTopProducts(Carbon $from, Carbon $to, ?int $limit = 10): Collection
    {
        $query = $this->revenueItemsQuery($from, $to)
            ->selectRaw('MAX(order_items.product_name) as product_name')
            ->selectRaw('order_items.product_sku as product_sku')
            ->selectRaw('COALESCE(SUM(order_items.quantity), 0) as quantity')
            ->selectRaw('COALESCE(SUM(order_items.subtotal), 0) as revenue')
            ->selectRaw('COUNT(DISTINCT orders.id) as transactions')
            ->groupBy('order_items.product_id', 'order_items.product_sku')
            ->orderByDesc('quantity')
            ->orderByDesc('revenue');

        if ($limit !== null) {
            $query->limit($limit);
        }

        return $query->get()
            ->map(fn ($row) => [
                'product_name' => (string) $row->product_name,
                'product_sku' => (string) $row->product_sku,
                'quantity' => (int) $row->quantity,
                'revenue' => (float) $row->revenue,
                'transactions' => (int) $row->transactions,
            ]);
    }

    /**
     * Varian terlaris dari snapshot order_items (variant_description saat transaksi).
     *
     * @return Collection<int, array{product_name: string, variant_description: string, product_sku: string, quantity: int, revenue: float}>
     */
    private function buildTopVariants(Carbon $from, Carbon $to): Collection
    {
        return $this->revenueItemsQuery($from, $to)
            ->selectRaw('MAX(order_items.product_name) as product_name')
            ->selectRaw('COALESCE(order_items.variant_description, \'Tanpa Varian\') as variant_description')
            ->selectRaw('order_items.product_sku as product_sku')
            ->selectRaw('COALESCE(SUM(order_items.quantity), 0) as quantity')
            ->selectRaw('COALESCE(SUM(order_items.subtotal), 0) as revenue')
            ->groupBy('order_items.product_variant_id', 'order_items.variant_description', 'order_items.product_sku')
            ->orderByDesc('quantity')
            ->orderByDesc('revenue')
            ->limit(10)
            ->get()
            ->map(fn ($row) => [
                'product_name' => (string) $row->product_name,
                'variant_description' => (string) $row->variant_description,
                'product_sku' => (string) $row->product_sku,
                'quantity' => (int) $row->quantity,
                'revenue' => (float) $row->revenue,
            ]);
    }

    /**
     * Kategori terlaris lewat produk saat ini (order_items tidak menyimpan kategori).
     * Item dari produk yang sudah terhapus masuk grup "Tanpa Kategori".
     *
     * @return Collection<int, array{category_name: string, quantity: int, revenue: float}>
     */
    private function buildTopCategories(Carbon $from, Carbon $to): Collection
    {
        return $this->revenueItemsQuery($from, $to)
            ->leftJoin('products', 'products.id', '=', 'order_items.product_id')
            ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
            ->selectRaw("COALESCE(categories.name, 'Tanpa Kategori') as category_name")
            ->selectRaw('COALESCE(SUM(order_items.quantity), 0) as quantity')
            ->selectRaw('COALESCE(SUM(order_items.subtotal), 0) as revenue')
            ->groupBy('categories.id', 'categories.name')
            ->orderByDesc('revenue')
            ->get()
            ->map(fn ($row) => [
                'category_name' => (string) $row->category_name,
                'quantity' => (int) $row->quantity,
                'revenue' => (float) $row->revenue,
            ]);
    }

    /**
     * Join order_items → orders yang hanya mencakup pesanan pendapatan dalam periode.
     *
     * Sengaja TIDAK memilih orders.id secara langsung: kolom tersebut tidak ada di
     * GROUP BY query pemanggil sehingga melanggar ONLY_FULL_GROUP_BY di MariaDB/MySQL.
     * Pemanggil yang membutuhkan id pesanan harus mengagregasikannya, mis. COUNT(DISTINCT orders.id).
     */
    private function revenueItemsQuery(Carbon $from, Carbon $to): Builder
    {
        return Order::query()
            ->revenueEligible()
            ->whereBetween(DB::raw('COALESCE(orders.payment_verified_at, orders.created_at)'), [$from, $to])
            ->join('order_items', 'order_items.order_id', '=', 'orders.id');
    }

    /** @return array<string, mixed> */
    private function buildInventorySummary(): array
    {
        // Total stok dihitung dari bucket operasional yang benar:
        // produk tanpa varian memakai stok utama, produk bervarian memakai
        // jumlah stok seluruh bucket variannya — stok utama basi produk
        // bervarian tidak dihitung. Hanya produk aktif yang dihitung.
        $operationalStock = (int) Product::query()->active()->doesntHave('variants')->sum('stock')
            + (int) ProductVariant::query()
                ->whereHas('product', fn (Builder $query) => $query->active())
                ->sum('stock');

        return [
            'activeProducts' => (int) Product::query()->active()->count(),
            'inactiveProducts' => (int) Product::query()->where('is_active', false)->count(),
            'totalStock' => $operationalStock,
            'activeVariants' => (int) ProductVariant::query()->active()->count(),
            'totalCategories' => (int) Category::query()->count(),
            // Daftar stok menipis produk hanya untuk produk tanpa varian;
            // stok menipis produk bervarian ditampilkan per varian di bawahnya.
            'lowStockProducts' => Product::query()
                ->with('category')
                ->active()
                ->doesntHave('variants')
                ->where('stock', '<=', 10)
                ->orderBy('stock')
                ->orderBy('name')
                ->limit(5)
                ->get(),
            'lowStockVariants' => ProductVariant::query()
                ->with('product')
                ->active()
                ->where('stock', '<=', 10)
                ->orderBy('stock')
                ->limit(5)
                ->get(),
        ];
    }
}
