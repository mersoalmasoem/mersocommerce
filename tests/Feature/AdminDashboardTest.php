<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = User::factory()->create();
        $this->superAdmin->forceFill(['role' => User::ROLE_SUPER_ADMIN])->save();

        $this->customer = User::factory()->create();
    }

    /** @param array<string, mixed> $overrides */
    private function makeOrder(array $overrides = [], array $items = []): Order
    {
        $createdAt = $overrides['created_at'] ?? null;
        $verifiedAt = $overrides['payment_verified_at'] ?? null;
        unset($overrides['created_at'], $overrides['payment_verified_at']);

        $subtotal = $overrides['subtotal'] ?? 0;
        $shipping = $overrides['shipping_cost'] ?? 0;
        $discount = $overrides['discount_amount'] ?? 0;

        $order = Order::create(array_merge([
            'order_number' => 'MRS-DASH-'.Str::upper(Str::random(8)),
            'user_id' => $this->customer->id,
            'recipient_name' => 'Pelanggan Uji',
            'recipient_phone' => '081200000000',
            'shipping_address' => 'Jl. Uji No. 1',
            'province' => 'Jawa Barat',
            'city' => 'Bandung',
            'district' => 'Coblong',
            'village' => 'Dago',
            'subtotal' => $subtotal,
            'shipping_cost' => $shipping,
            'discount_amount' => $discount,
            'total_amount' => $subtotal + $shipping - $discount,
            'payment_status' => 'pending',
            'order_status' => 'pending',
        ], $overrides));

        $order->forceFill(array_filter([
            'created_at' => $createdAt,
            'payment_verified_at' => $verifiedAt,
        ], fn ($value) => $value !== null))->save();

        foreach ($items as $item) {
            $quantity = $item['quantity'] ?? 1;
            $unitPrice = $item['unit_price'] ?? 0;
            OrderItem::create(array_merge([
                'order_id' => $order->id,
                'product_name' => 'Produk Uji',
                'product_sku' => 'SKU-UJI',
                'unit_price' => $unitPrice,
                'quantity' => $quantity,
                'subtotal' => $unitPrice * $quantity,
            ], $item));
        }

        return $order->refresh();
    }

    public function test_guest_and_customer_cannot_access_dashboard(): void
    {
        $this->get('/admin')->assertRedirect(route('admin.login'));

        $this->actingAs($this->customer)->get('/admin')->assertForbidden();

        $this->actingAs($this->superAdmin)->get('/admin')->assertOk();
    }

    public function test_revenue_and_paid_count_only_include_paid_not_cancelled_orders(): void
    {
        $now = Carbon::now();

        $this->makeOrder([
            'subtotal' => 100000, 'shipping_cost' => 10000, 'total_amount' => 110000,
            'payment_status' => 'paid', 'order_status' => 'processing',
            'created_at' => $now->copy()->subDays(3), 'payment_verified_at' => $now->copy()->subDays(2),
        ]);
        $this->makeOrder([
            'subtotal' => 50000, 'shipping_cost' => 5000, 'total_amount' => 55000,
            'payment_status' => 'paid', 'order_status' => 'completed',
            'created_at' => $now->copy()->subDay(), 'payment_verified_at' => $now->copy()->subDay(),
        ]);
        // Anomali paid+cancelled, refunded, pending, failed: semuanya terabaikan dari pendapatan.
        $this->makeOrder([
            'subtotal' => 999000, 'total_amount' => 999000,
            'payment_status' => 'paid', 'order_status' => 'cancelled',
            'created_at' => $now->copy()->subDay(), 'payment_verified_at' => $now->copy()->subDay(),
        ]);
        $this->makeOrder([
            'subtotal' => 77000, 'total_amount' => 77000,
            'payment_status' => 'refunded', 'order_status' => 'cancelled',
            'created_at' => $now->copy()->subDay(),
        ]);
        $this->makeOrder([
            'subtotal' => 33000, 'total_amount' => 33000,
            'payment_status' => 'pending', 'order_status' => 'pending',
            'created_at' => $now->copy()->subDay(),
        ]);
        // Pending tetapi sudah cancelled: bukan lagi "menunggu pembayaran" yang dapat ditindaklanjuti.
        $this->makeOrder([
            'subtotal' => 44000, 'total_amount' => 44000,
            'payment_status' => 'pending', 'order_status' => 'cancelled',
            'created_at' => $now->copy()->subDay(),
        ]);

        $response = $this->actingAs($this->superAdmin)->get('/admin')->assertOk();

        $stats = $response->viewData('stats');
        $this->assertSame(165000.0, $stats['totalRevenue']);
        $this->assertSame(2, $stats['paidOrderCount']);
        $this->assertSame(1, $stats['pendingPaymentOrders']);
        $this->assertSame(1, $stats['processingOrders']);
        $this->assertSame(6, $stats['totalOrders']);

        $response->assertSee('Rp165.000');
    }

    public function test_kpi_cards_link_to_filtered_admin_pages(): void
    {
        $response = $this->actingAs($this->superAdmin)->get('/admin')->assertOk();

        $response->assertSee(route('admin.orders.index', ['payment_status' => 'pending']), false);
        $response->assertSee(route('admin.orders.index', ['order_status' => 'processing']), false);
        $response->assertSee(route('admin.products.index'), false);
        $response->assertSee(route('admin.categories.index'), false);
        $response->assertSee(route('admin.reports.index'), false);
    }

    public function test_daily_trend_covers_last_30_days_with_zero_fill_and_fallback_date(): void
    {
        $now = Carbon::now();

        $this->makeOrder([
            'subtotal' => 30000, 'total_amount' => 30000,
            'payment_status' => 'paid', 'order_status' => 'completed',
            'created_at' => $now->copy()->subDays(7), 'payment_verified_at' => $now->copy()->subDays(2),
        ]);
        // Fallback created_at bila payment_verified_at kosong.
        $this->makeOrder([
            'subtotal' => 20000, 'total_amount' => 20000,
            'payment_status' => 'paid', 'order_status' => 'completed',
            'created_at' => $now->copy()->subDays(1), 'payment_verified_at' => null,
        ]);
        // Di luar jendela 30 hari: tidak masuk tren.
        $this->makeOrder([
            'subtotal' => 40000, 'total_amount' => 40000,
            'payment_status' => 'paid', 'order_status' => 'completed',
            'created_at' => $now->copy()->subDays(40), 'payment_verified_at' => $now->copy()->subDays(40),
        ]);

        $response = $this->actingAs($this->superAdmin)->get('/admin')->assertOk();
        $view = $response->viewData();

        $this->assertSame(30, $view['trend']->count());
        $this->assertSame($now->copy()->subDays(29)->toDateString(), $view['trend']->first()['date']);

        $byDate = $view['trend']->keyBy('date');
        $this->assertSame(30000.0, $byDate[$now->copy()->subDays(2)->toDateString()]['revenue']);
        $this->assertSame(20000.0, $byDate[$now->copy()->subDay()->toDateString()]['revenue']);
        $this->assertSame(0.0, $byDate[$now->copy()->subDays(10)->toDateString()]['revenue']);
        $this->assertSame(50000.0, (float) $view['trend']->sum('revenue'));

        $response->assertSee('Tren Pendapatan Harian');
    }

    public function test_top_products_panel_uses_snapshot_and_excludes_unpaid_and_old_orders(): void
    {
        $now = Carbon::now();

        $this->makeOrder([
            'subtotal' => 200000, 'total_amount' => 200000,
            'payment_status' => 'paid', 'order_status' => 'completed',
            'created_at' => $now->copy()->subDay(), 'payment_verified_at' => $now->copy()->subDay(),
        ], [
            ['product_name' => 'Kaos Snapshot Lama', 'product_sku' => 'SKU-LAMA', 'unit_price' => 50000, 'quantity' => 2],
            ['product_name' => 'Mug Snapshot', 'product_sku' => 'SKU-MUG', 'unit_price' => 100000, 'quantity' => 1],
        ]);

        $this->makeOrder([
            'subtotal' => 900000, 'total_amount' => 900000,
            'payment_status' => 'pending', 'order_status' => 'pending',
            'created_at' => $now->copy()->subDay(),
        ], [
            ['product_name' => 'Produk Pending', 'product_sku' => 'SKU-PENDING', 'unit_price' => 900000, 'quantity' => 99],
        ]);

        $this->makeOrder([
            'subtotal' => 50000, 'total_amount' => 50000,
            'payment_status' => 'paid', 'order_status' => 'completed',
            'created_at' => $now->copy()->subDays(40), 'payment_verified_at' => $now->copy()->subDays(40),
        ], [
            ['product_name' => 'Produk Lama Sekali', 'product_sku' => 'SKU-OLD', 'unit_price' => 50000, 'quantity' => 50],
        ]);

        $response = $this->actingAs($this->superAdmin)->get('/admin')->assertOk();
        $top = $response->viewData('topProducts');

        $this->assertSame('Kaos Snapshot Lama', $top->first()['product_name']);
        $this->assertSame(2, $top->first()['quantity']);
        $this->assertSame(100000.0, $top->first()['revenue']);

        $response->assertSee('Produk Terlaris');
        $response->assertSee('Kaos Snapshot Lama');
        $response->assertDontSee('SKU-PENDING');
        $response->assertDontSee('SKU-OLD');
    }

    public function test_low_stock_panel_includes_active_variants(): void
    {
        $category = Category::create(['name' => 'Apparel', 'slug' => 'apparel', 'is_active' => true]);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Kaos Varian Uji',
            'slug' => 'kaos-varian-uji',
            'sku' => 'SKU-VAR-01',
            'price' => 50000,
            'stock' => 50,
            'is_active' => true,
        ]);
        ProductVariant::create([
            'product_id' => $product->id,
            'size' => 'L',
            'color' => 'Navy',
            'sku' => 'SKU-VAR-01-L',
            'price' => null,
            'stock' => 2,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->superAdmin)->get('/admin')->assertOk();

        $response->assertSee('Kaos Varian Uji');
        $response->assertSee('SKU-VAR-01-L');
        $this->assertTrue($response->viewData('lowStockVariants')->contains('sku', 'SKU-VAR-01-L'));
    }

    public function test_recent_orders_link_to_detail_and_show_snapshot_payment_method(): void
    {
        $payment = PaymentMethod::create([
            'name' => 'Transfer BCA Baru', 'code' => 'transfer_baru', 'type' => 'bank_transfer',
            'bank_name' => 'BCA', 'account_number' => '999', 'account_name' => 'MERSO Baru', 'is_active' => true,
        ]);

        $order = $this->makeOrder([
            'subtotal' => 45000, 'total_amount' => 45000,
            'payment_status' => 'pending', 'order_status' => 'pending',
            'payment_method_id' => $payment->id,
            'payment_method_name' => 'Transfer BCA Lama',
            'shipping_method_name' => 'JNE REG Lama',
            'created_at' => Carbon::now(),
        ]);

        $response = $this->actingAs($this->superAdmin)->get('/admin')->assertOk();

        $response->assertSee(route('admin.orders.show', $order->order_number), false);
        $response->assertSee('Transfer BCA Lama');
        $response->assertSee('JNE REG Lama');
        $response->assertDontSee('Transfer BCA Baru');
    }

    public function test_dashboard_empty_states_render_without_orders(): void
    {
        $response = $this->actingAs($this->superAdmin)->get('/admin')->assertOk();

        $response->assertSee('Belum ada penjualan pada 30 hari terakhir.');
        $response->assertSee('Belum ada produk terlaris pada 30 hari terakhir.');
        $response->assertSee('Belum ada pesanan yang tercatat.');
        $response->assertSee('Semua stok varian aktif aman.');

        $this->assertSame(0.0, $response->viewData('stats')['totalRevenue']);
        $this->assertSame(0, $response->viewData('stats')['paidOrderCount']);
        $this->assertTrue($response->viewData('topProducts')->isEmpty());
    }
}
