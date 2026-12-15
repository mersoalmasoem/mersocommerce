<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ShippingMethod;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\UserAddress;
use App\Services\StockMovementService;
use Database\Seeders\CategorySeeder;
use Database\Seeders\PaymentMethodSeeder;
use Database\Seeders\ProductSeeder;
use Database\Seeders\ProductVariantSeeder;
use Database\Seeders\ShippingMethodSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class StockLedgerIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private User $superAdmin;

    private UserAddress $address;

    private ShippingMethod $shipping;

    private PaymentMethod $payment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CategorySeeder::class);
        $this->seed(ProductSeeder::class);
        $this->seed(ProductVariantSeeder::class);
        $this->seed(ShippingMethodSeeder::class);
        $this->seed(PaymentMethodSeeder::class);

        $this->customer = User::factory()->create();
        $this->address = $this->customer->addresses()->create([
            'recipient_name' => 'Budi Santoso',
            'phone' => '081234567890',
            'province' => 'Jawa Barat',
            'city' => 'Bandung',
            'district' => 'Coblong',
            'village' => 'Dago',
            'postal_code' => '40135',
            'address_line' => 'Jl. Ir. H. Juanda No. 1',
            'is_primary' => true,
        ]);

        $this->superAdmin = User::factory()->create();
        $this->superAdmin->forceFill(['role' => User::ROLE_SUPER_ADMIN])->save();

        $this->shipping = ShippingMethod::where('name', 'Ekspedisi Reguler (Contoh)')->firstOrFail();
        $this->payment = PaymentMethod::where('code', 'transfer_bank')->firstOrFail();
        // Checkout kini menolak metode aktif yang belum terkonfigurasi (Stage 8A).
        $this->payment->update([
            'bank_name' => 'BCA',
            'account_number' => '111222333',
            'account_name' => 'MERSO',
        ]);
    }

    private function addToCart(Product $product, int $quantity = 1, ?ProductVariant $variant = null): void
    {
        $payload = ['product_id' => $product->id, 'quantity' => $quantity];
        if ($variant) {
            $payload['variant_id'] = $variant->id;
        }

        $this->actingAs($this->customer)->post('/cart/items', $payload)->assertRedirect(route('cart.index'));
    }

    private function checkout(): Order
    {
        $this->actingAs($this->customer)->post('/checkout', [
            'user_address_id' => $this->address->id,
            'shipping_method_id' => $this->shipping->id,
            'payment_method_id' => $this->payment->id,
        ])->assertRedirect();

        return Order::latest('id')->firstOrFail();
    }

    private function bindFailingStockService(): void
    {
        $this->app->instance(StockMovementService::class, new class extends StockMovementService
        {
            public function applyToProduct(int $productId, int $delta, string $type, ?string $reason = null, ?User $actor = null, ?Order $order = null): StockMovement
            {
                throw new RuntimeException('Kegagalan ledger yang dipaksakan.');
            }

            public function applyToVariant(int $variantId, int $delta, string $type, ?string $reason = null, ?User $actor = null, ?Order $order = null): StockMovement
            {
                throw new RuntimeException('Kegagalan ledger yang dipaksakan.');
            }
        });
    }

    public function test_checkout_without_variant_records_sale_out_on_product_bucket(): void
    {
        $mug = Product::where('slug', 'mug-keramik-bandung')->firstOrFail();
        $stockBefore = $mug->stock;

        $this->addToCart($mug, 2);
        $order = $this->checkout();

        $movement = StockMovement::where('order_id', $order->id)->firstOrFail();

        $this->assertSame(StockMovement::TYPE_SALE_OUT, $movement->type);
        $this->assertSame($mug->id, $movement->product_id);
        $this->assertNull($movement->product_variant_id);
        $this->assertSame(-2, $movement->quantity_change);
        $this->assertSame($stockBefore, $movement->stock_before);
        $this->assertSame($stockBefore - 2, $movement->stock_after);
        $this->assertSame($order->order_number, $movement->order_number);
        $this->assertSame($this->customer->id, $movement->user_id);
        $this->assertStringContainsString('Penjualan melalui checkout', $movement->reason);
        $this->assertSame($stockBefore - 2, $mug->refresh()->stock);
    }

    public function test_checkout_with_variant_records_sale_out_on_variant_bucket_only(): void
    {
        $kaos = Product::where('slug', 'kaos-merso-signature')->firstOrFail();
        $xl = ProductVariant::where('sku', 'MRS-APR-001-XL')->firstOrFail();
        $mainStockBefore = $kaos->stock;
        $variantStockBefore = $xl->stock;

        $this->addToCart($kaos, 1, $xl);
        $order = $this->checkout();

        $movement = StockMovement::where('order_id', $order->id)->firstOrFail();

        $this->assertSame(StockMovement::TYPE_SALE_OUT, $movement->type);
        $this->assertSame($kaos->id, $movement->product_id);
        $this->assertSame($xl->id, $movement->product_variant_id);
        $this->assertSame('MRS-APR-001-XL', $movement->variant_sku);
        $this->assertSame(-1, $movement->quantity_change);
        $this->assertSame($variantStockBefore, $movement->stock_before);
        $this->assertSame($variantStockBefore - 1, $movement->stock_after);

        $this->assertSame($variantStockBefore - 1, $xl->refresh()->stock);
        $this->assertSame($mainStockBefore, $kaos->refresh()->stock);
    }

    public function test_checkout_rolls_back_order_stock_and_cart_when_ledger_insert_fails(): void
    {
        $mug = Product::where('slug', 'mug-keramik-bandung')->firstOrFail();
        $stockBefore = $mug->stock;

        $this->addToCart($mug, 2);
        $this->bindFailingStockService();

        $this->actingAs($this->customer)->post('/checkout', [
            'user_address_id' => $this->address->id,
            'shipping_method_id' => $this->shipping->id,
            'payment_method_id' => $this->payment->id,
        ])->assertStatus(500);

        $this->assertSame(0, Order::count());
        $this->assertSame(0, StockMovement::where('type', StockMovement::TYPE_SALE_OUT)->count());
        $this->assertSame($stockBefore, $mug->refresh()->stock);
        $this->assertSame(1, CartItem::count());
    }

    public function test_cancellation_records_return_in_on_the_same_buckets(): void
    {
        $mug = Product::where('slug', 'mug-keramik-bandung')->firstOrFail();
        $kaos = Product::where('slug', 'kaos-merso-signature')->firstOrFail();
        $xl = ProductVariant::where('sku', 'MRS-APR-001-XL')->firstOrFail();
        $mugBefore = $mug->stock;
        $kaosMainBefore = $kaos->stock;
        $variantBefore = $xl->stock;

        $this->addToCart($mug, 2);
        $this->addToCart($kaos, 1, $xl);
        $order = $this->checkout();

        $this->actingAs($this->superAdmin)
            ->post('/admin/orders/'.$order->order_number.'/verify-payment')
            ->assertRedirect(route('admin.orders.show', $order->order_number));

        $this->actingAs($this->superAdmin)
            ->post('/admin/orders/'.$order->order_number.'/status', [
                'order_status' => 'cancelled',
                'reason' => 'Stok varian bermasalah, pesanan dibatalkan admin.',
            ])
            ->assertRedirect(route('admin.orders.show', $order->order_number));

        $returns = StockMovement::where('type', StockMovement::TYPE_RETURN_IN)
            ->where('order_id', $order->id)->get();

        $this->assertCount(2, $returns);
        $this->assertTrue($returns->contains(fn ($m) => $m->product_variant_id === null && $m->quantity_change === 2));
        $this->assertTrue($returns->contains(fn ($m) => $m->product_variant_id === $xl->id && $m->quantity_change === 1));
        $this->assertTrue($returns->every(fn ($m) => $m->user_id === $this->superAdmin->id
            && $m->order_number === $order->order_number
            && str_contains((string) $m->reason, 'Pengembalian stok')));

        $this->assertSame($mugBefore, $mug->refresh()->stock);
        $this->assertSame($variantBefore, $xl->refresh()->stock);
        $this->assertSame($kaosMainBefore, $kaos->refresh()->stock);
        $this->assertNotNull($order->refresh()->stock_restored_at);
    }

    public function test_repeated_cancellation_does_not_restore_stock_twice(): void
    {
        $mug = Product::where('slug', 'mug-keramik-bandung')->firstOrFail();
        $stockBefore = $mug->stock;

        $this->addToCart($mug, 2);
        $order = $this->checkout();

        $this->actingAs($this->superAdmin)
            ->post('/admin/orders/'.$order->order_number.'/status', [
                'order_status' => 'cancelled',
                'reason' => 'Pembatalan pertama.',
            ])->assertRedirect(route('admin.orders.show', $order->order_number));

        $this->actingAs($this->superAdmin)
            ->post('/admin/orders/'.$order->order_number.'/status', [
                'order_status' => 'cancelled',
                'reason' => 'Percobaan kedua.',
            ])->assertSessionHasErrors('order_status');

        $this->assertSame($stockBefore, $mug->refresh()->stock);
        $this->assertSame(1, StockMovement::where('type', StockMovement::TYPE_RETURN_IN)->count());
        $this->assertSame(1, StockMovement::where('type', StockMovement::TYPE_SALE_OUT)->count());
    }

    public function test_cancellation_rolls_back_status_and_stock_when_ledger_insert_fails(): void
    {
        $mug = Product::where('slug', 'mug-keramik-bandung')->firstOrFail();
        $stockBefore = $mug->stock;

        $this->addToCart($mug, 2);
        $order = $this->checkout();
        $stockAfterCheckout = $mug->refresh()->stock;

        $this->bindFailingStockService();

        $this->actingAs($this->superAdmin)
            ->post('/admin/orders/'.$order->order_number.'/status', [
                'order_status' => 'cancelled',
                'reason' => 'Pembatalan yang gagal dicatat.',
            ])->assertStatus(500);

        $order->refresh();
        $this->assertSame('pending', $order->order_status);
        $this->assertNull($order->stock_restored_at);
        $this->assertSame($stockAfterCheckout, $mug->refresh()->stock);
        $this->assertSame($stockBefore - 2, $stockAfterCheckout);
        $this->assertSame(0, StockMovement::where('type', StockMovement::TYPE_RETURN_IN)->count());
        $this->assertSame(1, StockMovement::where('type', StockMovement::TYPE_SALE_OUT)->count());
    }
}
