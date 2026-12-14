<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\PaymentMethod;
use App\Models\ShippingMethod;
use App\Services\CartService;
use App\Services\CheckoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly CartService $cartService,
        private readonly CheckoutService $checkoutService,
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        $cart = $this->cartService->currentCart(false);

        $items = $cart
            ? $cart->items()->with(['product.category', 'variant.product'])->get()
            : collect();

        if ($items->isEmpty()) {
            return redirect()->route('cart.index')
                ->with('error', 'Keranjang belanja masih kosong. Tambahkan produk terlebih dahulu sebelum checkout.');
        }

        $availableItems = $items->filter(fn (CartItem $item) => $item->is_available);
        $hasUnavailableItems = $items->count() !== $availableItems->count();

        // Subtotal tampilan dihitung dari harga terkini di database agar sama dengan proses pemesanan.
        $subtotal = (float) $availableItems->sum(function (CartItem $item) {
            $unitPrice = (float) ($item->variant?->price ?? $item->product->price);

            return $unitPrice * $item->quantity;
        });

        $addresses = $request->user()->addresses()
            ->orderByDesc('is_primary')
            ->orderBy('id')
            ->get();

        return view('checkout.index', [
            'items' => $availableItems,
            'hasUnavailableItems' => $hasUnavailableItems,
            'subtotal' => $subtotal,
            'formattedSubtotal' => 'Rp'.number_format($subtotal, 0, ',', '.'),
            'addresses' => $addresses,
            'shippingMethods' => ShippingMethod::active()->orderBy('sort_order')->orderBy('cost')->orderBy('name')->get(),
            // Hanya metode pembayaran aktif yang sudah terkonfigurasi yang ditawarkan ke pelanggan.
            'paymentMethods' => PaymentMethod::active()
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get()
                ->filter(fn (PaymentMethod $method) => $method->is_configured)
                ->values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'user_address_id' => ['required', 'integer', 'exists:user_addresses,id'],
            'shipping_method_id' => ['required', 'integer', 'exists:shipping_methods,id'],
            'payment_method_id' => ['required', 'integer', 'exists:payment_methods,id'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        // Total, ongkir, dan harga selalu dihitung ulang di server (CheckoutService).
        $order = $this->checkoutService->placeOrder(
            $request->user(),
            (int) $validated['user_address_id'],
            (int) $validated['shipping_method_id'],
            (int) $validated['payment_method_id'],
            $validated['notes'] ?? null,
        );

        return redirect()->route('orders.show', $order->order_number)
            ->with('success', "Pesanan {$order->order_number} berhasil dibuat. Silakan selesaikan pembayaran sesuai metode yang dipilih.");
    }
}
