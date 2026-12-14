<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->input('q', ''));

        $customers = User::query()
            ->where('role', User::ROLE_CUSTOMER)
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->with('primaryAddress')
            ->withCount([
                'orders as orders_count',
                'orders as paid_orders_count' => fn ($query) => $query->revenueEligible(),
            ])
            ->withSum([
                'orders as paid_total_spending' => fn ($query) => $query->revenueEligible(),
            ], 'total_amount')
            ->withMax('orders as last_transaction_at', 'created_at')
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.customers.index', [
            'customers' => $customers,
            'search' => $search,
        ]);
    }

    public function show(User $user): View
    {
        abort_unless($user->isCustomer(), 404);

        $addresses = $user->addresses()
            ->orderByDesc('is_primary')
            ->orderBy('id')
            ->get();

        $paidOrders = $user->orders()->revenueEligible();

        $lastTransactionAt = $user->orders()->max('created_at');

        $summary = [
            'ordersCount' => $user->orders()->count(),
            'paidOrdersCount' => (clone $paidOrders)->count(),
            'paidTotalSpending' => (float) ((clone $paidOrders)->sum('total_amount') ?? 0),
            // Terakhir berdasarkan created_at semua pesanan (bukan hanya yang lunas) — dilabeli eksplisit di tampilan.
            'lastTransactionAt' => $lastTransactionAt ? Carbon::parse($lastTransactionAt) : null,
        ];

        $orders = $user->orders()
            ->with(['paymentMethod', 'shippingMethod'])
            ->withSum('items as items_quantity', 'quantity')
            ->latest()
            ->paginate(10);

        return view('admin.customers.show', [
            'customer' => $user,
            'addresses' => $addresses,
            'orders' => $orders,
            'summary' => $summary,
        ]);
    }
}
