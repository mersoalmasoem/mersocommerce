<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CartService
{
    /**
     * Keranjang milik pengunjung saat ini.
     * - Sudah login: keranjang berdasarkan user_id (keranjang session digabung bila ada).
     * - Belum login: keranjang berdasarkan session (id keranjang disimpan di session,
     *   baris carts ditautkan ke session_id).
     */
    public function currentCart(bool $create = false): ?Cart
    {
        if (Auth::check()) {
            return $this->currentUserCart($create);
        }

        $cart = $this->cartBySession();

        if (! $cart && $create) {
            $cart = Cart::create([
                'user_id' => null,
                'session_id' => session()->getId(),
            ]);
            session(['cart_id' => $cart->id]);
        }

        return $cart;
    }

    private function currentUserCart(bool $create = false): ?Cart
    {
        $userCart = Cart::query()->where('user_id', Auth::id())->first();
        $sessionCart = $this->cartBySession();

        if ($sessionCart && ! $sessionCart->user_id) {
            if ($userCart && $userCart->isNot($sessionCart)) {
                $this->mergeCarts($sessionCart, $userCart);
                $sessionCart = $userCart;
            } elseif (! $userCart) {
                // Keranjang guest langsung menjadi keranjang user.
                $sessionCart->update(['user_id' => Auth::id()]);
                $userCart = $sessionCart;
            }
        }

        if (! $userCart && $create) {
            $userCart = Cart::create([
                'user_id' => Auth::id(),
                'session_id' => session()->getId(),
            ]);
        }

        if ($userCart) {
            session(['cart_id' => $userCart->id]);
        }

        return $userCart;
    }

    private function cartBySession(): ?Cart
    {
        $cartId = session('cart_id');

        if ($cartId) {
            $cart = Cart::find($cartId);
            if ($cart) {
                return $cart;
            }
        }

        $sessionId = session()->getId();
        if (! $sessionId) {
            return null;
        }

        $cart = Cart::query()->where('session_id', $sessionId)->latest('id')->first();

        if ($cart) {
            session(['cart_id' => $cart->id]);
        }

        return $cart;
    }

    /** Jumlah item untuk badge header (tanpa membuat keranjang baru). */
    public function badgeCount(): int
    {
        $cart = $this->currentCart(false);

        return $cart ? (int) $cart->items()->sum('quantity') : 0;
    }

    public function addItem(int $productId, ?int $variantId, int $quantity): CartItem
    {
        return DB::transaction(function () use ($productId, $variantId, $quantity) {
            $product = Product::query()
                ->with(['category', 'variants'])
                ->lockForUpdate()
                ->findOrFail($productId);

            if (! $product->is_active || ! $product->category?->is_active) {
                throw ValidationException::withMessages([
                    'quantity' => 'Produk tidak tersedia.',
                ]);
            }

            // Definisi produk bervarian konsisten di semua layer: kepemilikan
            // varian apa pun (termasuk nonaktif) berarti bucket utamanya tidak
            // boleh dipakai pelanggan.
            $hasVariants = $product->variants->isNotEmpty();

            if ($hasVariants && ! $variantId) {
                throw ValidationException::withMessages([
                    'variant_id' => 'Silakan pilih varian produk terlebih dahulu.',
                ]);
            }

            $variant = null;
            if ($variantId) {
                $variant = ProductVariant::query()
                    ->lockForUpdate()
                    ->findOrFail($variantId);

                if (! $variant->is_active || (int) $variant->product_id !== $product->id) {
                    throw ValidationException::withMessages([
                        'variant_id' => 'Varian produk tidak tersedia.',
                    ]);
                }
            }

            $stock = $variant ? $variant->stock : $product->stock;

            if ($stock <= 0) {
                throw ValidationException::withMessages([
                    'quantity' => 'Stok produk habis.',
                ]);
            }

            $cart = $this->currentCart(true);

            $itemQuery = CartItem::query()
                ->where('cart_id', $cart->id)
                ->where('product_id', $product->id);

            if ($variant) {
                $itemQuery->where('product_variant_id', $variant->id);
            } else {
                $itemQuery->whereNull('product_variant_id');
            }

            $existing = $itemQuery->lockForUpdate()->first();
            $newQuantity = ($existing?->quantity ?? 0) + $quantity;

            if ($newQuantity > $stock) {
                throw ValidationException::withMessages([
                    'quantity' => "Jumlah melebihi stok tersedia ({$stock}).",
                ]);
            }

            // Harga selalu diambil dari database, tidak pernah dari input pengguna.
            $unitPrice = $variant?->effective_price ?? $product->price;

            if ($existing) {
                $existing->update([
                    'quantity' => $newQuantity,
                    'unit_price' => $unitPrice,
                ]);

                return $existing->refresh();
            }

            return CartItem::create([
                'cart_id' => $cart->id,
                'product_id' => $product->id,
                'product_variant_id' => $variant?->id,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
            ]);
        });
    }

    public function updateQuantity(CartItem $item, int $quantity): CartItem
    {
        return DB::transaction(function () use ($item, $quantity) {
            $item = CartItem::query()
                ->with(['product.category', 'variant'])
                ->lockForUpdate()
                ->findOrFail($item->id);

            if (! $item->is_available) {
                throw ValidationException::withMessages([
                    'quantity' => 'Produk pada item ini tidak lagi tersedia.',
                ]);
            }

            $stock = $item->available_stock;

            if ($stock <= 0) {
                throw ValidationException::withMessages([
                    'quantity' => 'Stok produk habis.',
                ]);
            }

            if ($quantity > $stock) {
                throw ValidationException::withMessages([
                    'quantity' => "Jumlah melebihi stok tersedia ({$stock}).",
                ]);
            }

            $item->update(['quantity' => $quantity]);

            return $item->refresh();
        });
    }

    public function removeItem(CartItem $item): void
    {
        DB::transaction(function () use ($item) {
            CartItem::query()->lockForUpdate()->findOrFail($item->id)->delete();
        });
    }

    /** Gabungkan keranjang guest (session) ke keranjang user setelah login. */
    public function mergeCarts(Cart $guestCart, Cart $userCart): void
    {
        if ($guestCart->is($userCart)) {
            return;
        }

        DB::transaction(function () use ($guestCart, $userCart) {
            $guestItems = CartItem::query()
                ->with(['product.category', 'variant'])
                ->where('cart_id', $guestCart->id)
                ->lockForUpdate()
                ->get();

            foreach ($guestItems as $guestItem) {
                if (! $guestItem->is_available) {
                    continue;
                }

                $stock = $guestItem->available_stock;
                if ($stock <= 0) {
                    continue;
                }

                $existingQuery = CartItem::query()
                    ->where('cart_id', $userCart->id)
                    ->where('product_id', $guestItem->product_id);

                if ($guestItem->product_variant_id) {
                    $existingQuery->where('product_variant_id', $guestItem->product_variant_id);
                } else {
                    $existingQuery->whereNull('product_variant_id');
                }

                $existing = $existingQuery->lockForUpdate()->first();
                $mergedQuantity = min($stock, ($existing?->quantity ?? 0) + $guestItem->quantity);

                if ($existing) {
                    $existing->update(['quantity' => $mergedQuantity]);
                } else {
                    CartItem::create([
                        'cart_id' => $userCart->id,
                        'product_id' => $guestItem->product_id,
                        'product_variant_id' => $guestItem->product_variant_id,
                        'quantity' => $mergedQuantity,
                        'unit_price' => $guestItem->unit_price,
                    ]);
                }
            }

            CartItem::query()->where('cart_id', $guestCart->id)->delete();
            $guestCart->delete();

            session(['cart_id' => $userCart->id]);
        });
    }
}
