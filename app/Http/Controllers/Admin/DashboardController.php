<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use App\Services\AdminReportService;
use Carbon\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(AdminReportService $reports): View
    {
        // Satu agregat orders menggantikan empat query terpisah pada implementasi sebelumnya.
        // Pendapatan memakai definisi yang sama dengan laporan: lunas dan bukan cancelled.
        $orderStats = Order::query()
            ->selectRaw('COUNT(*) as total_orders')
            ->selectRaw("COALESCE(SUM(CASE WHEN payment_status = 'paid' AND order_status <> 'cancelled' THEN total_amount ELSE 0 END), 0) as revenue_total")
            ->selectRaw("SUM(CASE WHEN payment_status = 'paid' AND order_status <> 'cancelled' THEN 1 ELSE 0 END) as paid_order_count")
            ->selectRaw("SUM(CASE WHEN payment_status = 'pending' AND order_status <> 'cancelled' THEN 1 ELSE 0 END) as pending_payment_orders")
            ->selectRaw("SUM(CASE WHEN order_status = 'processing' THEN 1 ELSE 0 END) as processing_orders")
            ->first();

        $totalRevenue = (float) ($orderStats->revenue_total ?? 0);

        // Angka inventori memakai ringkasan yang sama dengan halaman laporan.
        $inventory = $reports->inventorySummary();

        $stats = [
            'totalActiveProducts' => $inventory['activeProducts'],
            'totalCategories' => $inventory['totalCategories'],
            'totalOrders' => (int) ($orderStats->total_orders ?? 0),
            'paidOrderCount' => (int) ($orderStats->paid_order_count ?? 0),
            'pendingPaymentOrders' => (int) ($orderStats->pending_payment_orders ?? 0),
            'processingOrders' => (int) ($orderStats->processing_orders ?? 0),
            'totalCustomers' => User::query()->where('role', User::ROLE_CUSTOMER)->count(),
            'totalStock' => $inventory['totalStock'],
            'totalRevenue' => $totalRevenue,
            'formattedRevenue' => 'Rp'.number_format($totalRevenue, 0, ',', '.'),
        ];

        // Grafik harian dan produk terlaris memakai jendela 30 hari terakhir
        // berdasarkan tanggal pendapatan (verifikasi, fallback tanggal pesanan).
        $trendTo = Carbon::now()->endOfDay();
        $trendFrom = Carbon::now()->subDays(29)->startOfDay();

        $dailySales = $reports->salesExportRows($trendFrom, $trendTo);
        $trend = $dailySales->map(fn (array $day) => [
            'date' => $day['date'],
            'revenue' => $day['revenue'],
            'orders' => $day['orders'],
        ]);

        $recentOrders = Order::query()
            ->with(['user', 'items', 'paymentMethod'])
            ->latest()
            ->limit(5)
            ->get();

        return view('admin.dashboard', [
            'stats' => $stats,
            'recentOrders' => $recentOrders,
            'lowStockProducts' => $inventory['lowStockProducts'],
            'lowStockVariants' => $inventory['lowStockVariants'],
            'trend' => $trend,
            'trendFrom' => $trendFrom,
            'trendTo' => $trendTo,
            'topProducts' => $reports->topProductsBetween($trendFrom, $trendTo, 5),
        ]);
    }
}
