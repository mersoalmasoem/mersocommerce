<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\ShippingMethod;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Tests\TestCase;

class AdminReportTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role])->save();

        return $user->refresh();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @param  array<int, array<string, mixed>>  $items
     */
    private function makeOrder(User $customer, array $overrides = [], array $items = []): Order
    {
        $createdAt = $overrides['created_at'] ?? null;
        $verifiedAt = $overrides['payment_verified_at'] ?? null;
        unset($overrides['created_at'], $overrides['payment_verified_at']);

        $subtotal = $overrides['subtotal'] ?? 0;
        $shipping = $overrides['shipping_cost'] ?? 0;
        $discount = $overrides['discount_amount'] ?? 0;

        $order = Order::create(array_merge([
            'order_number' => 'MRS-TEST-'.Str::upper(Str::random(8)),
            'user_id' => $customer->id,
            'recipient_name' => 'Pelanggan Uji',
            'recipient_phone' => '081200000000',
            'shipping_address' => 'Jl. Uji No. 1',
            'province' => 'Jawa Barat',
            'city' => 'Bandung',
            'district' => 'Coblong',
            'village' => 'Dago',
            'postal_code' => '40115',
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
            $this->makeItem($order, $item);
        }

        return $order->refresh();
    }

    /** @param array<string, mixed> $overrides */
    private function makeItem(Order $order, array $overrides = []): OrderItem
    {
        $quantity = $overrides['quantity'] ?? 1;
        $unitPrice = $overrides['unit_price'] ?? 0;

        return OrderItem::create(array_merge([
            'order_id' => $order->id,
            'product_name' => 'Produk Uji',
            'product_sku' => 'MRS-TEST-001',
            'unit_price' => $unitPrice,
            'quantity' => $quantity,
            'subtotal' => $unitPrice * $quantity,
        ], $overrides));
    }

    /** @param array<string, mixed> $params */
    private function reportFor(User $actor, array $params = []): array
    {
        $response = $this->actingAs($actor)
            ->get(route('admin.reports.index', $params))
            ->assertOk();

        return $response->viewData('report');
    }

    /** Baca ulang file XLSX dari streamed response export menjadi worksheet. */
    private function downloadSheet($response): Worksheet
    {
        $path = tempnam(sys_get_temp_dir(), 'merso-report-').'.xlsx';
        file_put_contents($path, $response->streamedContent());

        try {
            return IOFactory::load($path)->getActiveSheet();
        } finally {
            @unlink($path);
        }
    }

    /** @return array<int, string> */
    private function sheetHeaderRow(Worksheet $sheet): array
    {
        return $sheet->rangeToArray('A1:'.$sheet->getHighestColumn().'1', null, true, false)[0];
    }

    public function test_guest_is_redirected_to_admin_login(): void
    {
        $this->get('/admin/reports')->assertRedirect(route('admin.login'));
    }

    public function test_report_access_follows_role(): void
    {
        $this->actingAs($this->userWithRole(User::ROLE_CUSTOMER))
            ->get('/admin/reports')->assertForbidden();

        $this->actingAs($this->userWithRole(User::ROLE_ADMIN_PRODUK))
            ->get('/admin/reports')->assertForbidden();

        $this->actingAs($this->userWithRole(User::ROLE_ADMIN_PESANAN))
            ->get('/admin/reports')->assertForbidden();

        $this->actingAs($this->userWithRole(User::ROLE_ADMIN_LAPORAN))
            ->get('/admin/reports')
            ->assertOk()
            ->assertSee('Laporan & Statistik')
            ->assertSee('Tren Pendapatan Harian')
            ->assertDontSee('akan dibangun pada tahap berikutnya');

        $this->actingAs($this->userWithRole(User::ROLE_SUPER_ADMIN))
            ->get('/admin/reports')->assertOk();
    }

    public function test_revenue_only_counts_paid_and_not_cancelled_orders_in_period(): void
    {
        $customer = $this->userWithRole(User::ROLE_CUSTOMER);
        $admin = $this->userWithRole(User::ROLE_ADMIN_LAPORAN);
        $now = Carbon::now();

        $this->makeOrder($customer, [
            'subtotal' => 100000, 'shipping_cost' => 10000, 'total_amount' => 110000,
            'payment_status' => 'paid', 'order_status' => 'processing',
            'created_at' => $now->copy()->subDays(5),
            'payment_verified_at' => $now->copy()->subDays(2),
        ], [
            ['product_name' => 'Kaos Uji', 'product_sku' => 'SKU-KAOS', 'unit_price' => 50000, 'quantity' => 2],
        ]);

        $this->makeOrder($customer, [
            'subtotal' => 50000, 'shipping_cost' => 5000, 'total_amount' => 55000,
            'payment_status' => 'paid', 'order_status' => 'completed',
            'created_at' => $now->copy()->subDay(),
            'payment_verified_at' => $now->copy()->subDay(),
        ], [
            ['product_name' => 'Kaos Uji', 'product_sku' => 'SKU-KAOS', 'unit_price' => 50000, 'quantity' => 1],
        ]);

        // Anomali: paid tetapi cancelled — tidak boleh masuk pendapatan maupun penjualan.
        $this->makeOrder($customer, [
            'subtotal' => 900000, 'shipping_cost' => 99000, 'total_amount' => 999000,
            'payment_status' => 'paid', 'order_status' => 'cancelled',
            'created_at' => $now->copy()->subDay(),
            'payment_verified_at' => $now->copy()->subDay(),
        ], [
            ['product_name' => 'Produk Batal', 'product_sku' => 'SKU-BATAL', 'unit_price' => 99000, 'quantity' => 99],
        ]);

        $this->makeOrder($customer, [
            'subtotal' => 77000, 'total_amount' => 77000,
            'payment_status' => 'refunded', 'order_status' => 'cancelled',
            'created_at' => $now->copy()->subDay(),
            'payment_verified_at' => $now->copy()->subDays(3),
        ]);

        $this->makeOrder($customer, [
            'subtotal' => 33000, 'total_amount' => 33000,
            'payment_status' => 'pending', 'order_status' => 'pending',
            'created_at' => $now->copy()->subDay(),
        ]);

        $this->makeOrder($customer, [
            'subtotal' => 44000, 'total_amount' => 44000,
            'payment_status' => 'failed', 'order_status' => 'pending',
            'created_at' => $now->copy()->subDay(),
        ]);

        // Lunas tetapi terverifikasi di luar periode default 30 hari.
        $this->makeOrder($customer, [
            'subtotal' => 88000, 'total_amount' => 88000,
            'payment_status' => 'paid', 'order_status' => 'completed',
            'created_at' => $now->copy()->subDays(50),
            'payment_verified_at' => $now->copy()->subDays(40),
        ]);

        $report = $this->reportFor($admin);

        $this->assertSame(165000.0, $report['revenueTotal']);
        $this->assertSame(150000.0, $report['productSales']);
        $this->assertSame(15000.0, $report['shippingReceived']);
        $this->assertSame(2, $report['paidOrderCount']);
        $this->assertSame(82500.0, $report['averageOrderValue']);
        $this->assertSame(3, $report['itemsSold']);
        $this->assertSame(6, $report['ordersCreated']); // anomali paid+cancelled ikut terhitung sebagai pesanan dibuat
        $this->assertSame(165000.0, (float) $report['trend']->sum('revenue'));
        $this->assertSame(30, $report['trend']->count());

        // Breakdown status memakai tanggal pesanan dibuat, bukan pendapatan.
        $paymentBreakdown = collect($report['paymentStatusBreakdown'])->keyBy('status');
        // Breakdown status menghitung pesanan apa adanya (termasuk anomali paid+cancelled),
        // berbeda dengan KPI pendapatan yang mengecualikannya.
        $this->assertSame(3, $paymentBreakdown['paid']['orders']);
        $this->assertSame(1, $paymentBreakdown['refunded']['orders']);
        $this->assertSame(1, $paymentBreakdown['pending']['orders']);

        $this->assertSame('Kaos Uji', $report['topProducts']->first()['product_name']);
        $this->assertSame(3, $report['topProducts']->first()['quantity']);
        $this->assertSame(150000.0, $report['topProducts']->first()['revenue']);

        // Rentang kustom yang lebih lebar memasukkan pesanan 40 hari lalu.
        $wide = $this->reportFor($admin, [
            'period' => 'custom',
            'date_from' => $now->copy()->subDays(45)->toDateString(),
            'date_to' => $now->toDateString(),
        ]);

        $this->assertSame(253000.0, $wide['revenueTotal']);
        $this->assertSame(3, $wide['paidOrderCount']);
    }

    public function test_revenue_falls_back_to_created_at_when_verified_at_is_null(): void
    {
        $customer = $this->userWithRole(User::ROLE_CUSTOMER);
        $admin = $this->userWithRole(User::ROLE_ADMIN_LAPORAN);

        $this->makeOrder($customer, [
            'subtotal' => 20000, 'total_amount' => 20000,
            'payment_status' => 'paid', 'order_status' => 'processing',
            'created_at' => Carbon::now()->subDays(3),
            'payment_verified_at' => null,
        ]);

        $report = $this->reportFor($admin);

        $this->assertSame(20000.0, $report['revenueTotal']);
        $this->assertSame(1, $report['paidOrderCount']);
    }

    public function test_period_presets_filter_by_verified_date(): void
    {
        $customer = $this->userWithRole(User::ROLE_CUSTOMER);
        $admin = $this->userWithRole(User::ROLE_ADMIN_LAPORAN);
        $now = Carbon::now();

        foreach ([[0, 10000], [6, 20000], [20, 30000], [40, 40000]] as [$daysAgo, $amount]) {
            $this->makeOrder($customer, [
                'subtotal' => $amount, 'total_amount' => $amount,
                'payment_status' => 'paid', 'order_status' => 'completed',
                'created_at' => $now->copy()->subDays($daysAgo),
                'payment_verified_at' => $now->copy()->subDays($daysAgo),
            ]);
        }

        $this->assertSame(10000.0, $this->reportFor($admin, ['period' => 'today'])['revenueTotal']);
        $this->assertSame(30000.0, $this->reportFor($admin, ['period' => 'last_7_days'])['revenueTotal']);
        $this->assertSame(60000.0, $this->reportFor($admin, ['period' => 'last_30_days'])['revenueTotal']);
        $this->assertSame(100000.0, $this->reportFor($admin, ['period' => 'custom', 'date_from' => $now->copy()->subDays(45)->toDateString(), 'date_to' => $now->toDateString()])['revenueTotal']);
    }

    public function test_custom_range_with_reversed_dates_is_normalized(): void
    {
        $customer = $this->userWithRole(User::ROLE_CUSTOMER);
        $admin = $this->userWithRole(User::ROLE_ADMIN_LAPORAN);
        $now = Carbon::now();

        $this->makeOrder($customer, [
            'subtotal' => 15000, 'total_amount' => 15000,
            'payment_status' => 'paid', 'order_status' => 'completed',
            'created_at' => $now->copy()->subDay(),
            'payment_verified_at' => $now->copy()->subDay(),
        ]);

        $report = $this->reportFor($admin, [
            'period' => 'custom',
            'date_from' => $now->toDateString(),
            'date_to' => $now->copy()->subDays(2)->toDateString(),
        ]);

        $this->assertSame(15000.0, $report['revenueTotal']);
        $this->assertSame(3, $report['trend']->count());
    }

    public function test_daily_trend_zero_fills_missing_days(): void
    {
        $customer = $this->userWithRole(User::ROLE_CUSTOMER);
        $admin = $this->userWithRole(User::ROLE_ADMIN_LAPORAN);
        $now = Carbon::now();

        $this->makeOrder($customer, [
            'subtotal' => 25000, 'total_amount' => 25000,
            'payment_status' => 'paid', 'order_status' => 'completed',
            'created_at' => $now->copy()->subDays(2),
            'payment_verified_at' => $now->copy()->subDays(2),
        ]);

        $report = $this->reportFor($admin, [
            'period' => 'custom',
            'date_from' => $now->copy()->subDays(4)->toDateString(),
            'date_to' => $now->toDateString(),
        ]);

        $this->assertSame(5, $report['trend']->count());
        $this->assertSame([0.0, 0.0, 25000.0, 0.0, 0.0], $report['trend']->pluck('revenue')->all());
    }

    public function test_top_products_group_variants_and_use_snapshot_names(): void
    {
        $customer = $this->userWithRole(User::ROLE_CUSTOMER);
        $admin = $this->userWithRole(User::ROLE_ADMIN_LAPORAN);
        $category = Category::create(['name' => 'Apparel', 'slug' => 'apparel', 'is_active' => true]);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Nama Produk Terkini',
            'slug' => 'nama-produk-terkini',
            'sku' => 'SKU-CURRENT',
            'price' => 999999,
            'stock' => 10,
            'is_active' => true,
        ]);
        $now = Carbon::now();

        $order = $this->makeOrder($customer, [
            'subtotal' => 300000, 'total_amount' => 300000,
            'payment_status' => 'paid', 'order_status' => 'completed',
            'created_at' => $now->copy()->subDay(),
            'payment_verified_at' => $now->copy()->subDay(),
        ], [
            ['product_id' => $product->id, 'product_name' => 'Kaos Snapshot Lama', 'product_sku' => 'SKU-SNAPSHOT-L', 'variant_description' => 'Ukuran L', 'unit_price' => 50000, 'quantity' => 2],
            ['product_id' => $product->id, 'product_name' => 'Kaos Snapshot Lama', 'product_sku' => 'SKU-SNAPSHOT-M', 'variant_description' => 'Ukuran M', 'unit_price' => 100000, 'quantity' => 1],
            // Produk sudah terhapus (product_id null) — snapshot tetap menjadi sumber nama/SKU.
            ['product_id' => null, 'product_name' => 'Produk Terhapus', 'product_sku' => 'SKU-DELETED', 'unit_price' => 20000, 'quantity' => 5],
        ]);

        $report = $this->reportFor($admin);

        $bySku = $report['topProducts']->keyBy('product_sku');

        // Snapshot SKU varian memisahkan baris produk per varian; nama tetap snapshot lama.
        $this->assertSame('Kaos Snapshot Lama', $bySku['SKU-SNAPSHOT-L']['product_name']);
        $this->assertSame(2, $bySku['SKU-SNAPSHOT-L']['quantity']);
        $this->assertSame(100000.0, $bySku['SKU-SNAPSHOT-L']['revenue']);
        $this->assertSame(1, $bySku['SKU-SNAPSHOT-M']['quantity']);
        $this->assertSame(100000.0, $bySku['SKU-SNAPSHOT-M']['revenue']);

        $this->assertSame('Produk Terhapus', $bySku['SKU-DELETED']['product_name']);
        $this->assertSame(5, $bySku['SKU-DELETED']['quantity']);

        $variants = $report['topVariants']->keyBy('variant_description');
        $this->assertSame(2, $variants['Ukuran L']['quantity']);
        $this->assertSame(5, $variants['Tanpa Varian']['quantity']);
        $this->assertSame('Tanpa Varian', $report['topVariants']->first()['variant_description']);

        $this->assertNotNull($order);
    }

    public function test_top_categories_use_current_product_category(): void
    {
        $customer = $this->userWithRole(User::ROLE_CUSTOMER);
        $admin = $this->userWithRole(User::ROLE_ADMIN_LAPORAN);
        $apparel = Category::create(['name' => 'Apparel', 'slug' => 'apparel', 'is_active' => true]);
        $souvenir = Category::create(['name' => 'Souvenir', 'slug' => 'souvenir', 'is_active' => true]);

        $kaos = Product::create(['category_id' => $apparel->id, 'name' => 'Kaos', 'slug' => 'kaos', 'sku' => 'SKU-KAOS', 'price' => 50000, 'stock' => 5, 'is_active' => true]);
        $ganci = Product::create(['category_id' => $souvenir->id, 'name' => 'Gantungan', 'slug' => 'gantungan', 'sku' => 'SKU-GANCI', 'price' => 10000, 'stock' => 5, 'is_active' => true]);

        $now = Carbon::now();
        $this->makeOrder($customer, [
            'subtotal' => 120000, 'total_amount' => 120000,
            'payment_status' => 'paid', 'order_status' => 'completed',
            'created_at' => $now->copy()->subDay(),
            'payment_verified_at' => $now->copy()->subDay(),
        ], [
            ['product_id' => $kaos->id, 'product_name' => 'Kaos', 'product_sku' => 'SKU-KAOS', 'unit_price' => 50000, 'quantity' => 2],
            ['product_id' => $ganci->id, 'product_name' => 'Gantungan', 'product_sku' => 'SKU-GANCI', 'unit_price' => 10000, 'quantity' => 1],
            ['product_id' => null, 'product_name' => 'Produk Lama', 'product_sku' => 'SKU-LAMA', 'unit_price' => 5000, 'quantity' => 2],
        ]);

        $report = $this->reportFor($admin);
        $byCategory = $report['topCategories']->keyBy('category_name');

        $this->assertSame(100000.0, $byCategory['Apparel']['revenue']);
        $this->assertSame(10000.0, $byCategory['Souvenir']['revenue']);
        $this->assertSame(10000.0, $byCategory['Tanpa Kategori']['revenue']);
        $this->assertSame(2, $byCategory['Apparel']['quantity']);
    }

    public function test_payment_and_shipping_method_breakdown_only_counts_revenue_orders(): void
    {
        $customer = $this->userWithRole(User::ROLE_CUSTOMER);
        $admin = $this->userWithRole(User::ROLE_ADMIN_LAPORAN);
        $payment = PaymentMethod::create(['name' => 'Transfer Bank Manual', 'code' => 'transfer_bank', 'is_active' => true]);
        $shipping = ShippingMethod::create(['name' => 'Ambil di Toko', 'cost' => 0, 'is_active' => true]);
        $now = Carbon::now();

        $this->makeOrder($customer, [
            'subtotal' => 40000, 'total_amount' => 40000,
            'payment_status' => 'paid', 'order_status' => 'processing',
            'payment_method_id' => $payment->id, 'shipping_method_id' => $shipping->id,
            'created_at' => $now->copy()->subDay(),
            'payment_verified_at' => $now->copy()->subDay(),
        ]);

        $this->makeOrder($customer, [
            'subtotal' => 90000, 'total_amount' => 90000,
            'payment_status' => 'pending', 'order_status' => 'pending',
            'payment_method_id' => $payment->id, 'shipping_method_id' => $shipping->id,
            'created_at' => $now->copy()->subDay(),
        ]);

        $report = $this->reportFor($admin);

        $this->assertSame(40000.0, $report['paymentMethods']->first()['revenue']);
        $this->assertSame(1, $report['paymentMethods']->first()['orders']);
        $this->assertSame('Transfer Bank Manual', $report['paymentMethods']->first()['name']);
        $this->assertSame('Ambil di Toko', $report['shippingMethods']->first()['name']);
    }

    public function test_empty_report_renders_without_errors(): void
    {
        $admin = $this->userWithRole(User::ROLE_ADMIN_LAPORAN);

        $response = $this->actingAs($admin)->get(route('admin.reports.index'))->assertOk();
        $report = $response->viewData('report');

        $this->assertSame(0.0, $report['revenueTotal']);
        $this->assertSame(0.0, $report['productSales']);
        $this->assertSame(0, $report['paidOrderCount']);
        $this->assertSame(0.0, $report['averageOrderValue']);
        $this->assertSame(0, $report['itemsSold']);
        $this->assertTrue($report['topProducts']->isEmpty());
        $this->assertTrue($report['trend']->every(fn ($day) => $day['revenue'] === 0.0));

        $response->assertSee('Tidak ada penjualan produk pada periode ini.');
    }

    public function test_comparison_against_previous_period_of_equal_duration(): void
    {
        $customer = $this->userWithRole(User::ROLE_CUSTOMER);
        $admin = $this->userWithRole(User::ROLE_ADMIN_LAPORAN);
        $now = Carbon::now();

        // Periode terpilih (kustom 3 hari): now-2 .. now. Periode sebelumnya: now-5 .. now-3.
        $this->makeOrder($customer, [
            'subtotal' => 90000, 'shipping_cost' => 10000, 'total_amount' => 100000,
            'payment_status' => 'paid', 'order_status' => 'completed',
            'created_at' => $now->copy()->subDay(), 'payment_verified_at' => $now->copy()->subDay(),
        ], [
            ['product_name' => 'Kaos Uji', 'product_sku' => 'SKU-KAOS', 'unit_price' => 45000, 'quantity' => 2],
        ]);

        $this->makeOrder($customer, [
            'subtotal' => 50000, 'total_amount' => 50000,
            'payment_status' => 'paid', 'order_status' => 'completed',
            'created_at' => $now, 'payment_verified_at' => $now,
        ], [
            ['product_name' => 'Kaos Uji', 'product_sku' => 'SKU-KAOS', 'unit_price' => 50000, 'quantity' => 1],
        ]);

        // Periode sebelumnya: pendapatan 100.000, 1 transaksi, 2 item.
        $this->makeOrder($customer, [
            'subtotal' => 100000, 'total_amount' => 100000,
            'payment_status' => 'paid', 'order_status' => 'completed',
            'created_at' => $now->copy()->subDays(4), 'payment_verified_at' => $now->copy()->subDays(4),
        ], [
            ['product_name' => 'Kaos Uji', 'product_sku' => 'SKU-KAOS', 'unit_price' => 50000, 'quantity' => 2],
        ]);

        // Anomali paid+cancelled dan pending tidak boleh ikut di kedua periode.
        $this->makeOrder($customer, [
            'subtotal' => 999000, 'total_amount' => 999000,
            'payment_status' => 'paid', 'order_status' => 'cancelled',
            'created_at' => $now->copy()->subDays(4), 'payment_verified_at' => $now->copy()->subDays(4),
        ]);

        $response = $this->actingAs($admin)->get(route('admin.reports.index', [
            'period' => 'custom',
            'date_from' => $now->copy()->subDays(2)->toDateString(),
            'date_to' => $now->toDateString(),
        ]))->assertOk();

        $comparison = $response->viewData('report')['comparison'];

        $this->assertSame($now->copy()->subDays(5)->toDateString(), $comparison['previousFrom']->toDateString());
        $this->assertSame($now->copy()->subDays(3)->toDateString(), $comparison['previousTo']->toDateString());

        $this->assertSame(150000.0, $comparison['revenue']['current']);
        $this->assertSame(100000.0, $comparison['revenue']['previous']);
        $this->assertSame(50000.0, $comparison['revenue']['change']);
        $this->assertSame(50.0, $comparison['revenue']['percent']);
        $this->assertSame('up', $comparison['revenue']['direction']);

        $this->assertSame(100.0, $comparison['transactions']['percent']);
        $this->assertSame(50.0, $comparison['itemsSold']['percent']);

        $response->assertSee('+50,0%');
        $response->assertSee('+100,0%');
    }

    public function test_comparison_handles_empty_previous_period_without_division_by_zero(): void
    {
        $customer = $this->userWithRole(User::ROLE_CUSTOMER);
        $admin = $this->userWithRole(User::ROLE_ADMIN_LAPORAN);
        $now = Carbon::now();

        $this->makeOrder($customer, [
            'subtotal' => 20000, 'total_amount' => 20000,
            'payment_status' => 'paid', 'order_status' => 'completed',
            'created_at' => $now->copy()->subDay(), 'payment_verified_at' => $now->copy()->subDay(),
        ]);

        $response = $this->actingAs($admin)->get(route('admin.reports.index', [
            'period' => 'custom',
            'date_from' => $now->copy()->subDays(2)->toDateString(),
            'date_to' => $now->toDateString(),
        ]))->assertOk();

        $comparison = $response->viewData('report')['comparison'];

        $this->assertNull($comparison['revenue']['percent']);
        $this->assertSame('new', $comparison['revenue']['direction']);
        $this->assertNull($comparison['transactions']['percent']);
        $this->assertNull($comparison['itemsSold']['percent']);

        $response->assertSee('periode sebelumnya kosong');
    }

    public function test_comparison_with_both_periods_empty_has_no_percent(): void
    {
        $admin = $this->userWithRole(User::ROLE_ADMIN_LAPORAN);

        $comparison = $this->reportFor($admin)['comparison'];

        $this->assertNull($comparison['revenue']['percent']);
        $this->assertSame('none', $comparison['revenue']['direction']);
        $this->assertSame('none', $comparison['transactions']['direction']);
        $this->assertSame('none', $comparison['itemsSold']['direction']);
        $this->assertSame(0.0, $comparison['revenue']['change']);
    }

    public function test_sales_export_xlsx_follows_report_period_and_revenue_scope(): void
    {
        $customer = $this->userWithRole(User::ROLE_CUSTOMER);
        $admin = $this->userWithRole(User::ROLE_ADMIN_LAPORAN);
        $now = Carbon::now();

        $this->makeOrder($customer, [
            'subtotal' => 100000, 'shipping_cost' => 10000, 'total_amount' => 110000,
            'payment_status' => 'paid', 'order_status' => 'processing',
            'created_at' => $now->copy()->subDay(), 'payment_verified_at' => $now->copy()->subDay(),
        ], [
            ['product_name' => 'Kaos Uji', 'product_sku' => 'SKU-KAOS', 'unit_price' => 50000, 'quantity' => 2],
        ]);

        $this->makeOrder($customer, [
            'subtotal' => 999000, 'total_amount' => 999000,
            'payment_status' => 'pending', 'order_status' => 'pending',
            'created_at' => $now->copy()->subDay(),
        ]);

        $this->makeOrder($customer, [
            'subtotal' => 888000, 'total_amount' => 888000,
            'payment_status' => 'paid', 'order_status' => 'cancelled',
            'created_at' => $now->copy()->subDay(), 'payment_verified_at' => $now->copy()->subDay(),
        ]);

        $response = $this->actingAs($admin)->get(route('admin.reports.export.sales', [
            'period' => 'custom',
            'date_from' => $now->copy()->subDays(2)->toDateString(),
            'date_to' => $now->toDateString(),
        ]))->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $this->assertStringContainsString(
            'laporan-penjualan-'.$now->copy()->subDays(2)->format('Ymd').'-'.$now->format('Ymd').'.xlsx',
            $response->headers->get('Content-Disposition'),
        );

        $sheet = $this->downloadSheet($response);

        $this->assertSame('Laporan Penjualan', $sheet->getTitle());
        $this->assertSame(
            ['Tanggal', 'Transaksi Lunas', 'Pendapatan Total', 'Penjualan Produk', 'Ongkir', 'Diskon'],
            $this->sheetHeaderRow($sheet),
        );
        $this->assertSame(4, $sheet->getHighestRow()); // header + 3 hari (termasuk hari tanpa transaksi)
        $this->assertSame('A1:F1', $sheet->getAutoFilter()->getRange());
        $this->assertSame('A2', $sheet->getFreezePane());
        $this->assertGreaterThan(10, $sheet->getColumnDimension('A')->getWidth());

        // Header navy MERSO, teks putih tebal.
        $this->assertSame('FF303489', $sheet->getCell('A1')->getStyle()->getFill()->getStartColor()->getARGB());
        $this->assertTrue($sheet->getCell('A1')->getStyle()->getFont()->getBold());
        $this->assertSame('FFFFFFFF', $sheet->getCell('A1')->getStyle()->getFont()->getColor()->getARGB());

        // Baris berisi transaksi: kolom terpisah dan bertipe benar.
        $dateCell = $sheet->getCell('A3'); // urutan tanggal naik: now-2, now-1, now
        $this->assertSame($now->copy()->subDay()->toDateString(), ExcelDate::excelToDateTimeObject((float) $dateCell->getValue())->format('Y-m-d'));
        $this->assertStringContainsString('yyyy', $dateCell->getStyle()->getNumberFormat()->getFormatCode());
        $this->assertSame(1, (int) $sheet->getCell('B3')->getValue());
        $this->assertEquals(110000.0, (float) $sheet->getCell('C3')->getValue());
        $this->assertEquals(100000.0, (float) $sheet->getCell('D3')->getValue());
        $this->assertEquals(10000.0, (float) $sheet->getCell('E3')->getValue());
        $this->assertEquals(0.0, (float) $sheet->getCell('F3')->getValue());
        $this->assertStringContainsString('Rp', $sheet->getCell('C3')->getStyle()->getNumberFormat()->getFormatCode());

        // Hari tanpa transaksi tetap ada baris nol.
        $this->assertEquals(0.0, (float) $sheet->getCell('C4')->getValue());
    }

    public function test_top_products_export_xlsx_is_not_limited_to_ten_and_uses_snapshot(): void
    {
        $customer = $this->userWithRole(User::ROLE_CUSTOMER);
        $admin = $this->userWithRole(User::ROLE_ADMIN_LAPORAN);
        $now = Carbon::now();

        $items = [];
        for ($i = 1; $i <= 12; $i++) {
            $items[] = [
                'product_name' => 'Produk Snapshot '.$i,
                'product_sku' => 'SKU-SNAP-'.$i,
                'unit_price' => 1000,
                'quantity' => 13 - $i,
            ];
        }

        $this->makeOrder($customer, [
            'subtotal' => 78000, 'total_amount' => 78000,
            'payment_status' => 'paid', 'order_status' => 'completed',
            'created_at' => $now->copy()->subDay(), 'payment_verified_at' => $now->copy()->subDay(),
        ], $items);

        $this->makeOrder($customer, [
            'subtotal' => 500000, 'total_amount' => 500000,
            'payment_status' => 'pending', 'order_status' => 'pending',
            'created_at' => $now->copy()->subDay(),
        ], [
            ['product_name' => 'Produk Pending', 'product_sku' => 'SKU-PENDING', 'unit_price' => 500000, 'quantity' => 99],
        ]);

        // Halaman tetap Top 10...
        $this->assertCount(10, $this->reportFor($admin)['topProducts']);

        // ...tetapi export memuat seluruh produk terlaris dalam periode.
        $response = $this->actingAs($admin)->get(route('admin.reports.export.top-products', [
            'period' => 'last_30_days',
        ]))->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $this->assertStringContainsString('produk-terlaris-', $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('.xlsx', $response->headers->get('Content-Disposition'));

        $sheet = $this->downloadSheet($response);

        $this->assertSame('Produk Terlaris', $sheet->getTitle());
        $this->assertSame(
            ['Produk', 'SKU', 'Terjual', 'Transaksi', 'Pendapatan Produk'],
            $this->sheetHeaderRow($sheet),
        );
        $this->assertSame(13, $sheet->getHighestRow()); // header + 12 produk
        $this->assertSame('A1:E1', $sheet->getAutoFilter()->getRange());
        $this->assertSame('A2', $sheet->getFreezePane());

        // Baris pertama (terlaris): kolom terpisah, angka numerik asli.
        $this->assertSame('Produk Snapshot 1', $sheet->getCell('A2')->getValue());
        $this->assertSame('SKU-SNAP-1', $sheet->getCell('B2')->getValue());
        $this->assertSame(12, (int) $sheet->getCell('C2')->getValue());
        $this->assertEquals(12000.0, (float) $sheet->getCell('E2')->getValue());
        $this->assertStringContainsString('Rp', $sheet->getCell('E2')->getStyle()->getNumberFormat()->getFormatCode());

        // Baris terakhir sesuai urutan quantity menurun; produk pending tidak ikut.
        $this->assertSame('SKU-SNAP-12', $sheet->getCell('B13')->getValue());
        $this->assertGreaterThan(
            (int) $sheet->getCell('C13')->getValue(),
            (int) $sheet->getCell('C2')->getValue(),
        );
        $skus = array_column($sheet->rangeToArray('B2:B13', null, true, false), 0);
        $this->assertNotContains('SKU-PENDING', $skus);
    }

    public function test_exports_follow_the_same_role_access_as_the_report_page(): void
    {
        $this->get('/admin/reports/export/sales')->assertRedirect(route('admin.login'));
        $this->get('/admin/reports/export/top-products')->assertRedirect(route('admin.login'));

        $this->actingAs($this->userWithRole(User::ROLE_CUSTOMER))
            ->get('/admin/reports/export/sales')->assertForbidden();

        $this->actingAs($this->userWithRole(User::ROLE_ADMIN_PRODUK))
            ->get('/admin/reports/export/top-products')->assertForbidden();

        $this->actingAs($this->userWithRole(User::ROLE_ADMIN_PESANAN))
            ->get('/admin/reports/export/sales')->assertForbidden();

        $this->actingAs($this->userWithRole(User::ROLE_ADMIN_LAPORAN))
            ->get('/admin/reports/export/sales')->assertOk();

        $this->actingAs($this->userWithRole(User::ROLE_SUPER_ADMIN))
            ->get('/admin/reports/export/top-products')->assertOk();
    }

    public function test_exports_render_headers_for_empty_periods(): void
    {
        $admin = $this->userWithRole(User::ROLE_ADMIN_LAPORAN);

        $salesSheet = $this->downloadSheet($this->actingAs($admin)->get(route('admin.reports.export.sales'))->assertOk());
        $this->assertSame(
            ['Tanggal', 'Transaksi Lunas', 'Pendapatan Total', 'Penjualan Produk', 'Ongkir', 'Diskon'],
            $this->sheetHeaderRow($salesSheet),
        );
        $this->assertSame(31, $salesSheet->getHighestRow()); // header + 30 hari default, semuanya nol
        $this->assertEquals(0.0, (float) $salesSheet->getCell('C2')->getValue());

        $productsSheet = $this->downloadSheet($this->actingAs($admin)->get(route('admin.reports.export.top-products'))->assertOk());
        $this->assertSame(
            ['Produk', 'SKU', 'Terjual', 'Transaksi', 'Pendapatan Produk'],
            $this->sheetHeaderRow($productsSheet),
        );
        $this->assertSame(1, $productsSheet->getHighestRow()); // hanya header
        $this->assertSame('A1:E1', $productsSheet->getAutoFilter()->getRange());
    }
}
