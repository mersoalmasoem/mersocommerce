<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\AdminOrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(private readonly AdminOrderService $orderService) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->input('q', ''));
        $orderStatus = trim((string) $request->input('order_status', ''));
        $paymentStatus = trim((string) $request->input('payment_status', ''));
        $dateFrom = trim((string) $request->input('date_from', ''));
        $dateTo = trim((string) $request->input('date_to', ''));

        $orders = Order::query()
            ->with(['user', 'paymentMethod', 'shippingMethod'])
            ->withSum('items as items_quantity', 'quantity')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('order_number', 'like', "%{$search}%")
                        ->orWhere('recipient_name', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($userQuery) => $userQuery
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%"));
                });
            })
            ->when($orderStatus !== '', fn ($query) => $query->where('order_status', $orderStatus))
            ->when($paymentStatus !== '', fn ($query) => $query->where('payment_status', $paymentStatus))
            ->when($dateFrom !== '', fn ($query) => $query->whereDate('created_at', '>=', $dateFrom))
            ->when($dateTo !== '', fn ($query) => $query->whereDate('created_at', '<=', $dateTo))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.orders.index', [
            'orders' => $orders,
            'search' => $search,
            'selectedOrderStatus' => $orderStatus,
            'selectedPaymentStatus' => $paymentStatus,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
        ]);
    }

    public function show(Order $order): View
    {
        $order->load([
            'user',
            'items.product',
            'items.variant',
            'shippingMethod',
            'paymentMethod',
            'paymentVerifiedBy',
            'statusHistories.changer',
        ]);

        return view('admin.orders.show', compact('order'));
    }

    public function verifyPayment(Request $request, Order $order): RedirectResponse
    {
        $this->orderService->verifyPayment($order, $request->user());

        return redirect()->route('admin.orders.show', $order->order_number)
            ->with('success', "Pembayaran pesanan {$order->order_number} berhasil diverifikasi lunas.");
    }

    public function rejectPayment(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $this->orderService->rejectPayment($order, $request->user(), $validated['reason']);

        return redirect()->route('admin.orders.show', $order->order_number)
            ->with('success', "Pembayaran pesanan {$order->order_number} ditolak dan dicatat alasannya.");
    }

    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'order_status' => ['required', 'string', Rule::in(['processing', 'shipped', 'completed', 'cancelled'])],
            'courier_name' => ['required_if:order_status,shipped', 'nullable', 'string', 'max:255'],
            'tracking_number' => ['required_if:order_status,shipped', 'nullable', 'string', 'max:255'],
            'reason' => ['required_if:order_status,cancelled', 'nullable', 'string', 'min:5', 'max:500'],
        ]);

        $this->orderService->updateOrderStatus($order, $request->user(), $validated['order_status'], $validated);

        $labels = [
            'processing' => 'mulai diproses',
            'shipped' => 'ditandai dikirim',
            'completed' => 'diselesaikan',
            'cancelled' => 'dibatalkan (stok dikembalikan)',
        ];

        return redirect()->route('admin.orders.show', $order->order_number)
            ->with('success', "Pesanan {$order->order_number} berhasil {$labels[$validated['order_status']]}.");
    }
}
