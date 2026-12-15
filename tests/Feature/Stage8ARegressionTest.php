<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Category;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ShippingMethod;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\UserAddress;
use App\Services\AdminReportService;
use App\Services\CartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Stage8ARegressionTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    private User $customer;

    private UserAddress $address;

    private Category $category;

    private ShippingMethod $shipping;

    private PaymentMethod $configuredPayment;

    private PaymentMethod $unconfiguredPayment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = $this->userWithRole(User::ROLE_SUPER_ADMIN);
        $this->customer = $this->userWithRole(User::ROLE_CUSTOMER);
        $this->address = $this->customer->addresses()->create([
            'recipient_name' => $this->customer->name,
            'phone' => '081234567890',
            'province' => 'Jawa Barat',
            'city' => 'Bandung',
            'district' => 'Coblong',
            'village' => 'Dago',
            'postal_code' => '40135',
            'address_line' => 'Jl. Ir. H. Juanda No. 1',
            'is_primary' => true,
        ]);

        $this->category = Category::create([
            'name' => 'Kategori Uji 8A',
            'slug' => 'kategori-uji-8a',
            'is_active' => true,
        ]);

        $this->shipping = ShippingMethod::create([
            'name' => 'Kurir Uji 8A',
            'code' => 'kurir-uji-8a',
            'courier_name' => 'JNE',
            'service_name' => 'REG',
            'cost' => 10000,
            'estimated_delivery' => '2-3 hari',
            'is_active' => true,
        ]);

        $this->configuredPayment = PaymentMethod::create([
            'name' => 'Transfer Terkonfigurasi 8A',
            'code' => 'transfer-terkonfigurasi-8a',
            'type' => 'bank_transfer',
            'bank_name' => 'BCA',
            'account_number' => '111222333',
            'account_name' => 'MERSO',
            'instructions' => 'Transfer sesuai instruksi.',
            'is_active' => true,
        ]);

        $this->unconfiguredPayment = PaymentMethod::create([
            'name' => 'Transfer Belum Diatur 8A',
            'code' => 'transfer-belum-8a',
            'type' => 'bank_transfer',
            'bank_name' => null,
            'account_number' => null,
            'account_name' => null,
            'instructions' => 'BELUM DIKONFIGURASI',
            'is_active' => true,
        ]);
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role])->save();

        return $user->refresh();
    }

    private function makeProduct(array $overrides = []): Product
    {
        return Product::create(array_merge([
            'category_id' => $this->category->id,
            'name' => 'Produk Uji 8A '.uniqid(),
            'slug' => 'produk-uji-8a-'.uniqid(),
            'sku' => 'MRS-8A-'.strtoupper(uniqid()),
            'price' => 10000,
            'stock' => 10,
            'is_active' => true,
            'is_featured' => false,
        ], $overrides));
    }

    private function makeVariant(Product $product, array $overrides = []): ProductVariant
    {
        return ProductVariant::create(array_merge([
            'product_id' => $product->id,
            'size' => 'L',
            'color' => 'Navy',
            'sku' => 'MRS-8A-V-'.strtoupper(uniqid()),
            'price' => null,
            'stock' => 10,
            'is_active' => true,
        ], $overrides));
    }

    private function checkoutPayload(array $overrides = []): array
    {
        return array_merge([
            'user_address_id' => $this->address->id,
            'shipping_method_id' => $this->shipping->id,
            'payment_method_id' => $this->configuredPayment->id,
            'notes' => 'Uji Stage 8A',
        ], $overrides);
    }

    private function buyViaCheckout(Product $product, ?ProductVariant $variant, int $quantity = 1): Order
    {
        $this->actingAs($this->customer);
        app(CartService::class)->addItem($product->id, $variant?->id, $quantity);

        $this->actingAs($this->customer)
            ->post(route('checkout.store'), $this->checkoutPayload())
            ->assertRedirect();

        return Order::latest('id')->firstOrFail();
    }

    // --- A. Validasi metode pembayaran ---

    public function test_active_but_unconfigured_payment_method_is_rejected_without_side_effects(): void
    {
        $product = $this->makeProduct(['stock' => 10]);

        $this->actingAs($this->customer);
        app(CartService::class)->addItem($product->id, null, 2);

        $this->actingAs($this->customer)
            ->post(route('checkout.store'), $this->checkoutPayload([
                'payment_method_id' => $this->unconfiguredPayment->id,
            ]))
            ->assertSessionHasErrors('payment_method_id');

        $this->assertSame(0, Order::count());
        $this->assertSame(10, $product->refresh()->stock);
        $this->assertSame(1, CartItem::count());
        $this->assertSame(2, CartItem::firstOrFail()->quantity);

        // Setelah metode dikonfigurasi, keranjang yang sama dapat dibeli.
        $this->unconfiguredPayment->update([
            'bank_name' => 'BCA',
            'account_number' => '999888777',
            'account_name' => 'MERSO',
        ]);

        $this->actingAs($this->customer)
            ->post(route('checkout.store'), $this->checkoutPayload([
                'payment_method_id' => $this->unconfiguredPayment->id,
            ]))
            ->assertRedirect();

        $this->assertSame(1, Order::count());
        $this->assertSame(8, $product->refresh()->stock);
    }

    // --- B. Konsistensi produk bervarian ---

    public function test_product_with_only_inactive_variants_cannot_be_added_to_cart_or_bought(): void
    {
        $product = $this->makeProduct(['name' => 'Produk Varian Nonaktif 8A', 'stock' => 50]);
        $variant = $this->makeVariant($product, ['stock' => 10, 'is_active' => false]);

        // Detail produk tidak menawarkan pembelian memakai stok utama.
        $this->actingAs($this->customer)
            ->get(route('products.show', $product->slug))
            ->assertOk()
            ->assertSee('Stok Habis')
            ->assertSee('Tidak ada varian aktif — produk tidak dapat dibeli')
            ->assertDontSee('Tambah ke Keranjang');

        // Tanpa varian maupun dengan varian nonaktif: keduanya ditolak.
        $this->actingAs($this->customer)
            ->post(route('cart.items.store'), ['product_id' => $product->id, 'quantity' => 1])
            ->assertSessionHasErrors('variant_id');

        $this->actingAs($this->customer)
            ->post(route('cart.items.store'), [
                'product_id' => $product->id,
                'variant_id' => $variant->id,
                'quantity' => 1,
            ])
            ->assertSessionHasErrors('variant_id');

        $this->assertSame(0, CartItem::count());

        // Item basi tanpa varian (dibuat langsung) juga ditolak saat checkout.
        $cart = app(CartService::class)->currentCart(true);
        CartItem::create([
            'cart_id' => $cart->id,
            'product_id' => $product->id,
            'product_variant_id' => null,
            'quantity' => 1,
            'unit_price' => $product->price,
        ]);

        $this->actingAs($this->customer)
            ->post(route('checkout.store'), $this->checkoutPayload())
            ->assertSessionHasErrors('cart');

        $this->assertSame(50, $product->refresh()->stock);
        $this->assertSame(10, $variant->refresh()->stock);
        $this->assertSame(0, Order::count());
    }

    public function test_admin_can_still_manage_stock_of_inactive_variant(): void
    {
        $product = $this->makeProduct(['stock' => 50]);
        $variant = $this->makeVariant($product, ['stock' => 10, 'is_active' => false]);

        $this->actingAs($this->superAdmin)
            ->post(route('admin.stock-movements.store'), [
                'type' => StockMovement::TYPE_MANUAL_IN,
                'product_id' => $product->id,
                'variant_id' => $variant->id,
                'quantity' => 2,
                'reason' => 'Stok varian nonaktif tetap dikelola admin',
            ])
            ->assertRedirect(route('admin.stock-movements.index'));

        $this->assertSame(12, $variant->refresh()->stock);
        $this->assertSame(50, $product->refresh()->stock);
        $this->assertDatabaseHas('stock_movements', [
            'product_variant_id' => $variant->id,
            'type' => StockMovement::TYPE_MANUAL_IN,
            'quantity_change' => 2,
            'stock_before' => 10,
            'stock_after' => 12,
        ]);
    }

    public function test_cancelling_order_restocks_variant_bucket_even_if_variant_now_inactive(): void
    {
        $product = $this->makeProduct(['stock' => 7]);
        $variant = $this->makeVariant($product, ['stock' => 10, 'is_active' => true]);

        $order = $this->buyViaCheckout($product, $variant, 3);
        $this->assertSame(7, $variant->refresh()->stock);

        $variant->update(['is_active' => false]);

        $this->actingAs($this->superAdmin)
            ->post(route('admin.orders.update-status', $order), [
                'order_status' => 'cancelled',
                'reason' => 'Pembatalan uji Stage 8A',
            ])
            ->assertRedirect();

        $this->assertSame('cancelled', $order->refresh()->order_status);
        $this->assertSame(10, $variant->refresh()->stock);
        $this->assertSame(7, $product->refresh()->stock);
        $this->assertDatabaseHas('stock_movements', [
            'product_variant_id' => $variant->id,
            'type' => StockMovement::TYPE_RETURN_IN,
            'quantity_change' => 3,
            'stock_before' => 7,
            'stock_after' => 10,
            'order_id' => $order->id,
        ]);
    }

    // --- C. Agregat stok operasional ---

    public function test_inventory_totals_use_operational_buckets_only(): void
    {
        $simple = $this->makeProduct(['name' => 'Produk Sederhana Stok 8A', 'stock' => 10]);
        $this->makeProduct(['name' => 'Produk Nonaktif Stok 8A', 'stock' => 999, 'is_active' => false]);

        $variantProduct = $this->makeProduct(['name' => 'Produk Varian Stok 8A', 'stock' => 0]);
        $this->makeVariant($variantProduct, ['stock' => 3, 'is_active' => true]);
        $this->makeVariant($variantProduct, ['sku' => 'MRS-8A-V-NONAKTIF', 'size' => 'XL', 'stock' => 4, 'is_active' => false]);

        $inactiveVariantProduct = $this->makeProduct(['stock' => 999, 'is_active' => false]);
        $this->makeVariant($inactiveVariantProduct, ['stock' => 500]);

        $summary = app(AdminReportService::class)->inventorySummary();

        // 10 (utama sederhana) + 3 + 4 (seluruh bucket varian produk aktif);
        // stok utama basi dan produk nonaktif tidak dihitung.
        $this->assertSame(17, $summary['totalStock']);
        $this->assertSame([$simple->id], $summary['lowStockProducts']->modelKeys());

        $dashboard = $this->actingAs($this->superAdmin)
            ->get(route('admin.dashboard'))
            ->assertOk();
        $this->assertSame(17, $dashboard->viewData('stats')['totalStock']);
        $this->assertSame([$simple->id], $dashboard->viewData('lowStockProducts')->modelKeys());

        $this->actingAs($this->superAdmin)
            ->get(route('admin.reports.index'))
            ->assertOk()
            ->assertViewHas('report.inventory.totalStock', 17);
    }

    // --- D. Homepage dari database ---

    public function test_homepage_uses_active_database_categories_with_active_product_counts(): void
    {
        $activeCategory = Category::create([
            'name' => 'Kategori Homepage Aktif',
            'slug' => 'kategori-homepage-aktif',
            'description' => 'Kategori dari database untuk homepage.',
            'is_active' => true,
        ]);
        $this->makeProduct(['category_id' => $activeCategory->id, 'is_active' => true]);
        $this->makeProduct(['category_id' => $activeCategory->id, 'is_active' => true]);
        $this->makeProduct(['category_id' => $activeCategory->id, 'is_active' => false]);

        Category::create([
            'name' => 'Kategori Homepage Nonaktif',
            'slug' => 'kategori-homepage-nonaktif',
            'is_active' => false,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Kategori Homepage Aktif')
            ->assertSee('2 produk')
            ->assertDontSee('Kategori Homepage Nonaktif');
    }

    public function test_homepage_without_featured_products_shows_empty_state_instead_of_dummy_products(): void
    {
        $this->makeProduct(['name' => 'Produk Biasa Tanpa Unggulan', 'is_featured' => false]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Belum ada produk unggulan saat ini.')
            ->assertSee('Produk Biasa Tanpa Unggulan')
            ->assertDontSee('Terjual 312')
            ->assertDontSee('Kaos MERSO Signature');
    }

    // --- E. Guard penolakan pembayaran pada pesanan cancelled ---

    public function test_rejecting_payment_of_cancelled_order_is_rejected_without_changes(): void
    {
        $product = $this->makeProduct(['stock' => 10]);
        $order = $this->buyViaCheckout($product, null, 1);

        $this->actingAs($this->superAdmin)
            ->post(route('admin.orders.update-status', $order), [
                'order_status' => 'cancelled',
                'reason' => 'Pembatalan uji guard pembayaran',
            ])
            ->assertRedirect();

        $order->refresh();
        $this->assertSame('cancelled', $order->order_status);
        $this->assertSame('pending', $order->payment_status);
        $historiesBefore = $order->statusHistories()->count();

        $this->actingAs($this->superAdmin)
            ->post(route('admin.orders.reject-payment', $order), [
                'reason' => 'Penolakan yang seharusnya ditolak guard',
            ])
            ->assertSessionHasErrors('payment_status');

        $order->refresh();
        $this->assertSame('pending', $order->payment_status);
        $this->assertSame($historiesBefore, $order->statusHistories()->count());
    }
}
