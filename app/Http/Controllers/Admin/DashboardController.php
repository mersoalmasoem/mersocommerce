<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $totalRevenue = (float) Order::query()
            ->where('payment_status', 'paid')
            ->sum('total_amount');

        $stats = [
            'totalActiveProducts' => Product::active()->count(),
            'totalCategories' => Category::count(),
            'totalOrders' => Order::count(),
            'pendingPaymentOrders' => Order::query()->where('payment_status', 'pending')->count(),
            'processingOrders' => Order::query()->where('order_status', 'processing')->count(),
            'totalCustomers' => User::query()->where('role', User::ROLE_CUSTOMER)->count(),
            'totalStock' => (int) Product::active()->sum('stock'),
            'totalRevenue' => $totalRevenue,
            'formattedRevenue' => 'Rp'.number_format($totalRevenue, 0, ',', '.'),
        ];

        $recentOrders = Order::query()
            ->with(['user', 'items'])
            ->latest()
            ->limit(5)
            ->get();

        $lowStockProducts = Product::query()
            ->with('category')
            ->active()
            ->where('stock', '<=', 10)
            ->orderBy('stock')
            ->orderBy('name')
            ->limit(5)
            ->get();

        return view('admin.dashboard', compact('stats', 'recentOrders', 'lowStockProducts'));
    }
}
