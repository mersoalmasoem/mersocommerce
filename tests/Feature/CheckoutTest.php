<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ShippingMethod;
use App\Models\User;
use App\Models\UserAddress;
use Database\Seeders\CategorySeeder;
use Database\Seeders\PaymentMethodSeeder;
use Database\Seeders\ProductSeeder;
use Database\Seeders\ProductVariantSeeder;
use Database\Seeders\ShippingMethodSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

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

        $this->user = User::factory()->create();
        $this->address = $this->user->addresses()->create([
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
        $this->shipping = ShippingMethod::where('name', 'Ekspedisi Reguler (Contoh)')->firstOrFail();
        $this->payment = PaymentMethod::where('code', 'transfer_bank')->firstOrFail();
        // Checkout kini menolak metode aktif yang belum terkonfigurasi (Stage 8A);
        // fixture ini memang dimaksudkan sebagai metode transfer yang dapat dipakai.
        $this->payment->update([
            'bank_name' => 'BCA',
            'account_number' => '111222333',
            'account_name' => 'MERSO',
        ]);
    }

    private function addToCart(Product $product, int $quantity = 1, ?ProductVariant $variant = null): CartItem
    {
        $payload = ['product_id' => $product->id, 'quantity' => $quantity];
        if ($variant) {
            $payload['variant_id'] = $variant->id;
        }

        $this->actingAs($this->user)->post('/cart/items', $payload)->assertRedirect(route('cart.index'));

        return CartItem::firstOrFail();
    }

    private function checkoutPayload(array $overrides = []): array
    {
        return array_merge([
            'user_address_id' => $this->address->id,
            'shipping_method_id' => $this->shipping->id,
            'payment_method_id' => $this->payment->id,
            'notes' => 'Tolong dikemas rapi.',
        ], $overrides);
    }

    public function test_guest_is_redirected_to_login_from_checkout(): void
    {
        $this->get('/checkout')->assertRedirect(route('login'));
    }

    public function test_empty_cart_redirects_away_from_checkout(): void
    {
        $this->actingAs($this->user)
            ->get('/checkout')
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('error');

        $this->actingAs($this->user)
            ->post('/checkout', $this->checkoutPayload())
            ->assertSessionHasErrors('cart');

        $this->assertSame(0, Order::count());
    }

    public function test_checkout_page_shows_items_address_methods_and_server_totals(): void
    {
        $mug = Product::where('slug', 'mug-keramik-bandung')->firstOrFail();
        $this->addToCart($mug, 2);

        // Checkout hanya menampilkan metode pembayaran aktif yang sudah terkonfigurasi.
        $this->payment->update([
            'bank_name' => 'BCA',
            'account_number' => '1234567890',
            'account_name' => 'MERSO',
        ]);

        $this->actingAs($this->user)
            ->get('/checkout')
            ->assertOk()
            ->assertSee('Mug Keramik Bandung')
            ->assertSee('Budi Santoso')
            ->assertSee('Ekspedisi Reguler (Contoh)')
            ->assertSee('Transfer Bank Manual')
            ->assertSee('BCA')
            ->assertDontSee('Belum Dikonfigurasi')
            ->assertSee('Rp90.000');
    }

    public function test_successful_checkout_creates_order_snapshots_decrements_stock_and_clears_cart(): void
    {
        $mug = Product::where('slug', 'mug-keramik-bandung')->firstOrFail();
        $stockBefore = $mug->stock;
        $this->addToCart($mug, 2);

        $response = $this->actingAs($this->user)
            ->post('/checkout', $this->checkoutPayload([
                // Nilai dari browser harus diabaikan server.
                'total_amount' => 1,
                'subtotal' => 1,
                'shipping_cost' => 0,
            ]));

        $order = Order::firstOrFail();
        $response->assertRedirect(route('orders.show', $order->order_number));

        $this->assertSame($this->user->id, $order->user_id);
        $this->assertSame('Budi Santoso', $order->recipient_name);
        $this->assertSame('Jl. Ir. H. Juanda No. 1', $order->shipping_address);
        $this->assertSame('Bandung', $order->city);
        $this->assertSame('pending', $order->order_status);
        $this->assertSame('pending', $order->payment_status);
        $this->assertSame('90000.00', (string) $order->subtotal);
        $this->assertSame('25000.00', (string) $order->shipping_cost);
        $this->assertSame('0.00', (string) $order->discount_amount);
        $this->assertSame('115000.00', (string) $order->total_amount);
        $this->assertNotEmpty($order->order_number);
        $this->assertSame('Tolong dikemas rapi.', $order->notes);

        $item = $order->items()->firstOrFail();
        $this->assertSame('Mug Keramik Bandung', $item->product_name);
        $this->assertSame('MRS-TUM-002', $item->product_sku);
        $this->assertSame(2, $item->quantity);
        $this->assertSame('45000.00', (string) $item->unit_price);
        $this->assertSame('90000.00', (string) $item->subtotal);

        $this->assertSame($stockBefore - 2, $mug->refresh()->stock);
        $this->assertSame(0, CartItem::count());
        $this->assertSame(1, Cart::count()); // keranjang tetap ada, hanya item dikosongkan
    }

    public function test_checkout_with_variant_decrements_variant_stock_and_snapshots_variant(): void
    {
        $kaos = Product::where('slug', 'kaos-merso-signature')->firstOrFail();
        $xl = ProductVariant::where('sku', 'MRS-APR-001-XL')->firstOrFail();
        $this->addToCart($kaos, 1, $xl);

        $this->actingAs($this->user)
            ->post('/checkout', $this->checkoutPayload())
            ->assertRedirect(route('orders.show', Order::firstOrFail()->order_number));

        $item = Order::firstOrFail()->items()->firstOrFail();
        $this->assertSame('Ukuran XL', $item->variant_description);
        $this->assertSame('MRS-APR-001-XL', $item->product_sku);
        $this->assertSame('99000.00', (string) $item->unit_price);
        $this->assertSame(5, $xl->refresh()->stock); // 6 - 1
    }

    public function test_checkout_revalidates_stock_and_rolls_back_everything_on_failure(): void
    {
        $mug = Product::where('slug', 'mug-keramik-bandung')->firstOrFail();
        $kaos = Product::where('slug', 'kaos-merso-signature')->firstOrFail();
        $xl = ProductVariant::where('sku', 'MRS-APR-001-XL')->firstOrFail(); // stok 6

        $this->addToCart($mug, 1);
        // Item kedua melebihi stok langsung melalui database (mensimulasikan perubahan stok).
        $cart = Cart::firstOrFail();
        $cart->items()->create([
            'product_id' => $kaos->id,
            'product_variant_id' => $xl->id,
            'quantity' => 99,
            'unit_price' => 99000,
        ]);

        $mugStockBefore = $mug->refresh()->stock;

        $this->actingAs($this->user)
            ->post('/checkout', $this->checkoutPayload())
            ->assertSessionHasErrors('quantity');

        $this->assertSame(0, Order::count());
        $this->assertSame($mugStockBefore, $mug->refresh()->stock); // decrement mug ikut rollback
        $this->assertSame(6, $xl->refresh()->stock);
        $this->assertSame(2, CartItem::count()); // keranjang tidak dikosongkan
    }

    public function test_checkout_rejects_another_users_address(): void
    {
        $mug = Product::where('slug', 'mug-keramik-bandung')->firstOrFail();
        $this->addToCart($mug, 1);
        $stockBefore = $mug->refresh()->stock;

        $otherAddress = User::factory()->create()->addresses()->create([
            'recipient_name' => 'Orang Lain',
            'phone' => '081200000000',
            'province' => 'Jawa Barat',
            'city' => 'Sumedang',
            'district' => 'Jatinangor',
            'village' => 'Cipacing',
            'address_line' => 'Jl. Raya Cipacing No. 10',
            'is_primary' => true,
        ]);

        $this->actingAs($this->user)
            ->post('/checkout', $this->checkoutPayload(['user_address_id' => $otherAddress->id]))
            ->assertSessionHasErrors('user_address_id');

        $this->assertSame(0, Order::count());
        $this->assertSame($stockBefore, $mug->refresh()->stock);
        $this->assertSame(1, CartItem::count());
    }

    public function test_checkout_rejects_inactive_shipping_and_payment_methods(): void
    {
        $mug = Product::where('slug', 'mug-keramik-bandung')->firstOrFail();
        $this->addToCart($mug, 1);

        $inactiveShipping = ShippingMethod::where('is_active', false)->firstOrFail();
        $this->actingAs($this->user)
            ->post('/checkout', $this->checkoutPayload(['shipping_method_id' => $inactiveShipping->id]))
            ->assertSessionHasErrors('shipping_method_id');

        $cod = PaymentMethod::where('code', 'cod')->firstOrFail();
        $this->assertFalse($cod->is_active);
        $this->actingAs($this->user)
            ->post('/checkout', $this->checkoutPayload(['payment_method_id' => $cod->id]))
            ->assertSessionHasErrors('payment_method_id');

        $this->assertSame(0, Order::count());
        $this->assertSame(1, CartItem::count());
    }

    public function test_double_submit_does_not_create_duplicate_order(): void
    {
        $mug = Product::where('slug', 'mug-keramik-bandung')->firstOrFail();
        $this->addToCart($mug, 1);

        $this->actingAs($this->user)
            ->post('/checkout', $this->checkoutPayload())
            ->assertRedirect(route('orders.show', Order::firstOrFail()->order_number));

        // Klik/submit kedua dengan payload yang sama: keranjang sudah kosong.
        $this->actingAs($this->user)
            ->post('/checkout', $this->checkoutPayload())
            ->assertSessionHasErrors('cart');

        $this->assertSame(1, Order::count());
    }

    public function test_orders_are_listed_and_protected_from_other_customers(): void
    {
        $mug = Product::where('slug', 'mug-keramik-bandung')->firstOrFail();
        $this->addToCart($mug, 1);
        $this->actingAs($this->user)->post('/checkout', $this->checkoutPayload());
        $order = Order::firstOrFail();

        $this->actingAs($this->user)
            ->get('/orders')
            ->assertOk()
            ->assertSee($order->order_number);

        $this->actingAs($this->user)
            ->get('/orders/'.$order->order_number)
            ->assertOk()
            ->assertSee('Mug Keramik Bandung')
            ->assertSee('Menunggu Pembayaran')
            ->assertSee('Transfer Bank Manual')
            ->assertSee('Setelah melakukan pembayaran, konfirmasikan pembayaran kepada Admin MERSO untuk proses verifikasi.')
            ->assertSee('Bandung');

        $other = User::factory()->create();
        $this->actingAs($other)
            ->get('/orders/'.$order->order_number)
            ->assertNotFound();

        $this->actingAs($other)
            ->get('/orders')
            ->assertOk()
            ->assertDontSee($order->order_number);
    }

    public function test_checkout_without_any_address_shows_warning(): void
    {
        $userWithoutAddress = User::factory()->create();
        $mug = Product::where('slug', 'mug-keramik-bandung')->firstOrFail();

        $this->actingAs($userWithoutAddress)
            ->post('/cart/items', ['product_id' => $mug->id, 'quantity' => 1]);

        $this->actingAs($userWithoutAddress)
            ->get('/checkout')
            ->assertOk()
            ->assertSee('Kamu belum memiliki alamat pengiriman');
    }
}
