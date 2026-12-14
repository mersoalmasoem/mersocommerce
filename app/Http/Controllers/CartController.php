<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Services\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function __construct(private readonly CartService $cartService) {}

    public function index(): View
    {
        $cart = $this->cartService->currentCart(false);

        $items = $cart
            ? $cart->items()
                ->with(['product.category', 'product.images', 'variant'])
                ->get()
            : collect();

        $availableItems = $items->filter(fn (CartItem $item) => $item->is_available);

        $total = (float) $availableItems->sum(fn (CartItem $item) => $item->line_subtotal);

        return view('cart.index', [
            'cart' => $cart,
            'items' => $items,
            'availableItems' => $availableItems,
            'total' => $total,
            'formattedTotal' => 'Rp'.number_format($total, 0, ',', '.'),
            'hasUnavailableItems' => $items->count() !== $availableItems->count(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        // unit_price dari input pengguna sengaja diabaikan; harga diambil dari database di CartService.
        $this->cartService->addItem(
            (int) $validated['product_id'],
            isset($validated['variant_id']) ? (int) $validated['variant_id'] : null,
            (int) $validated['quantity'],
        );

        return redirect()
            ->route('cart.index')
            ->with('success', 'Produk berhasil ditambahkan ke keranjang.');
    }

    public function update(Request $request, CartItem $cartItem): RedirectResponse
    {
        $cart = $this->cartService->currentCart(false);
        abort_unless($cart && (int) $cartItem->cart_id === $cart->id, 404);

        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        $this->cartService->updateQuantity($cartItem, (int) $validated['quantity']);

        return redirect()
            ->route('cart.index')
            ->with('success', 'Jumlah produk berhasil diperbarui.');
    }

    public function destroy(CartItem $cartItem): RedirectResponse
    {
        $cart = $this->cartService->currentCart(false);
        abort_unless($cart && (int) $cartItem->cart_id === $cart->id, 404);

        $this->cartService->removeItem($cartItem);

        return redirect()
            ->route('cart.index')
            ->with('success', 'Produk berhasil dihapus dari keranjang.');
    }
}
