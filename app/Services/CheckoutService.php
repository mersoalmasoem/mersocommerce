<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ShippingMethod;
use App\Models\User;
use App\Models\StockMovement;
use App\Models\UserAddress;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class CheckoutService
{
    public function __construct(
        private readonly CartService $cartService,
        private readonly StockMovementService $stockMovements,
    ) {}

    public function placeOrder(User $user, int $addressId, int $shippingMethodId, int $paymentMethodId, ?string $notes): Order
    {
        return DB::transaction(function () use ($user, $addressId, $shippingMethodId, $paymentMethodId, $notes) {
            $cart = $this->cartService->currentCart(true);

            /** @var Cart $lockedCart */
            $lockedCart = Cart::query()->lockForUpdate()->findOrFail($cart->id);

            $cartItems = CartItem::query()
                ->with(['product.category', 'variant'])
                ->where('cart_id', $lockedCart->id)
                ->lockForUpdate()
                ->orderBy('id')
                ->get();

            if ($cartItems->isEmpty()) {
                throw ValidationException::withMessages([
                    'cart' => 'Keranjang belanja kosong. Tambahkan produk terlebih dahulu.',
                ]);
            }

            $address = UserAddress::query()
                ->where('user_id', $user->id)
                ->find($addressId);

            if (! $address) {
                throw ValidationException::withMessages([
                    'user_address_id' => 'Alamat pengiriman tidak valid atau bukan milik kamu.',
                ]);
            }

            $shippingMethod = ShippingMethod::query()
                ->active()
                ->lockForUpdate()
                ->find($shippingMethodId);

            if (! $shippingMethod) {
                throw ValidationException::withMessages([
                    'shipping_method_id' => 'Metode pengiriman tidak aktif atau tidak ditemukan.',
                ]);
            }

            $paymentMethod = PaymentMethod::query()
                ->active()
                ->lockForUpdate()
                ->find($paymentMethodId);

            if (! $paymentMethod) {
                throw ValidationException::withMessages([
                    'payment_method_id' => 'Metode pembayaran tidak aktif atau tidak ditemukan.',
                ]);
            }

            // Metode aktif tetapi belum terkonfigurasi (mis. rekening/QRIS kosong)
            // tidak boleh dipakai — pemeriksaan ini di server, bukan hanya dropdown UI.
            if (! $paymentMethod->is_configured) {
                throw ValidationException::withMessages([
                    'payment_method_id' => 'Metode pembayaran yang dipilih belum dikonfigurasi oleh admin.',
                ]);
            }

            $lines = [];
            $subtotal = 0.0;

            foreach ($cartItems as $item) {
                $productName = $item->product?->name ?? 'Produk';

                // Kunci baris produk agar stok tidak berubah di tengah proses (cegah overselling).
                $product = Product::query()
                    ->with('category')
                    ->lockForUpdate()
                    ->find($item->product_id);

                if (! $product || ! $product->is_active || ! $product->category?->is_active) {
                    throw ValidationException::withMessages([
                        'cart' => "Produk {$productName} tidak lagi tersedia dan tidak dapat dipesan.",
                    ]);
                }

                // Produk yang memiliki varian (termasuk yang seluruhnya nonaktif)
                // tidak pernah memakai bucket stok utama — item tanpa varian untuk
                // produk seperti itu ditolak, bukan diam-diam memakai stok utama.
                if (! $item->product_variant_id && $product->variants()->exists()) {
                    throw ValidationException::withMessages([
                        'cart' => "Produk {$productName} memiliki varian. Silakan pilih varian yang tersedia terlebih dahulu.",
                    ]);
                }

                $variant = null;
                if ($item->product_variant_id) {
                    $variant = ProductVariant::query()
                        ->lockForUpdate()
                        ->find($item->product_variant_id);

                    if (! $variant || ! $variant->is_active || (int) $variant->product_id !== $product->id) {
                        throw ValidationException::withMessages([
                            'cart' => "Varian {$productName} tidak lagi tersedia dan tidak dapat dipesan.",
                        ]);
                    }
                }

                $stock = $variant ? $variant->stock : $product->stock;

                if ($item->quantity > $stock) {
                    throw ValidationException::withMessages([
                        'quantity' => "Stok {$productName} tidak mencukupi. Tersisa {$stock}, diminta {$item->quantity}.",
                    ]);
                }

                // Harga selalu dihitung ulang dari database, bukan dari keranjang/browser.
                $unitPrice = (float) ($variant?->price ?? $product->price);
                $lineSubtotal = $unitPrice * $item->quantity;
                $subtotal += $lineSubtotal;

                // Pengurangan stok dilakukan sesudah pesanan dibuat (di bawah) melalui
                // StockMovementService agar tercatat di ledger dalam transaksi yang sama.
                // Baris produk/varian yang terkunci di sini menahan stok hingga komit.

                $variantDescription = collect([
                    $variant?->size ? 'Ukuran '.$variant->size : null,
                    $variant?->color ? 'Warna '.$variant->color : null,
                ])->filter()->implode(' · ');

                $lines[] = [
                    'product_id' => $product->id,
                    'product_variant_id' => $variant?->id,
                    'product_name' => $product->name,
                    'product_sku' => $variant?->sku ?? $product->sku,
                    'variant_description' => $variantDescription !== '' ? $variantDescription : null,
                    'unit_price' => $unitPrice,
                    'quantity' => $item->quantity,
                    'subtotal' => $lineSubtotal,
                ];
            }

            $shippingCost = (float) $shippingMethod->cost;
            $discountAmount = 0.0;
            $totalAmount = $subtotal + $shippingCost - $discountAmount;

            $orderNumber = Order::generateOrderNumber();

            // QRIS disalin ke folder milik pesanan ini agar snapshot tetap tersedia
            // meskipun gambar QRIS pada metode pembayaran nantinya diganti/dihapus.
            $qrisSnapshotPath = null;
            if ($paymentMethod->qris_image && Storage::disk('public')->exists($paymentMethod->qris_image)) {
                $qrisSnapshotPath = 'payment-qris/'.$orderNumber.'-'.basename($paymentMethod->qris_image);
            }

            $order = Order::create([
                'order_number' => $orderNumber,
                'user_id' => $user->id,
                'user_address_id' => $address->id,
                'recipient_name' => $address->recipient_name,
                'recipient_phone' => $address->phone,
                'shipping_address' => $address->address_line,
                'province' => $address->province,
                'city' => $address->city,
                'district' => $address->district,
                'village' => $address->village,
                'postal_code' => $address->postal_code,
                'subtotal' => $subtotal,
                'shipping_cost' => $shippingCost,
                'discount_amount' => $discountAmount,
                'total_amount' => $totalAmount,
                'shipping_method_id' => $shippingMethod->id,
                'payment_method_id' => $paymentMethod->id,
                // Snapshot metode: perubahan metode di masa depan tidak mengubah pesanan ini.
                'payment_method_name' => $paymentMethod->name,
                'payment_method_code' => $paymentMethod->code,
                'payment_type' => $paymentMethod->effective_type,
                'bank_name' => $paymentMethod->bank_name,
                'payment_account_number' => $paymentMethod->account_number,
                'payment_account_name' => $paymentMethod->account_name,
                'payment_instructions' => $paymentMethod->instructions,
                'qris_image' => $qrisSnapshotPath,
                'shipping_method_name' => $shippingMethod->name,
                'shipping_courier_name' => $shippingMethod->courier_name,
                'shipping_service_name' => $shippingMethod->service_name,
                'shipping_estimated_delivery' => $shippingMethod->estimated_delivery,
                'payment_status' => 'pending',
                'order_status' => 'pending',
                'notes' => $notes,
            ]);

            foreach ($lines as $line) {
                $order->items()->create($line);
            }

            // Catat pengurangan stok per item ke bucket yang sama dengan penjualan.
            // Kegagalan ledger di sini me-rollback seluruh checkout (pesanan, stok, keranjang).
            foreach ($lines as $line) {
                if ($line['product_variant_id']) {
                    $this->stockMovements->applyToVariant(
                        $line['product_variant_id'],
                        -$line['quantity'],
                        StockMovement::TYPE_SALE_OUT,
                        'Penjualan melalui checkout',
                        $user,
                        $order,
                    );
                } else {
                    $this->stockMovements->applyToProduct(
                        $line['product_id'],
                        -$line['quantity'],
                        StockMovement::TYPE_SALE_OUT,
                        'Penjualan melalui checkout',
                        $user,
                        $order,
                    );
                }
            }

            if ($qrisSnapshotPath !== null
                && ! Storage::disk('public')->copy($paymentMethod->qris_image, $qrisSnapshotPath)) {
                $order->update(['qris_image' => null]);
            }

            // Keranjang hanya dikosongkan setelah seluruh pesanan berhasil dibuat.
            CartItem::query()->where('cart_id', $lockedCart->id)->delete();

            return $order->fresh(['items', 'shippingMethod', 'paymentMethod']);
        });
    }
}
