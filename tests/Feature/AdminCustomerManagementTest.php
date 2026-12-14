<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Tests\TestCase;

class AdminCustomerManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = $this->userWithRole(User::ROLE_SUPER_ADMIN);
    }

    private function userWithRole(string $role, array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $user->forceFill(['role' => $role])->save();

        return $user->refresh();
    }

    /** @param array<string, mixed> $overrides */
    private function makeCustomer(array $overrides = []): User
    {
        $customer = User::factory()->create(array_merge([
            'phone' => '081234567890',
        ], $overrides));
        $customer->forceFill(['role' => User::ROLE_CUSTOMER])->save();

        if (isset($overrides['created_at'])) {
            $customer->forceFill(['created_at' => $overrides['created_at']])->save();
        }

        return $customer->refresh();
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
            'order_number' => 'MRS-CUST-'.Str::upper(Str::random(8)),
            'user_id' => $customer->id,
            'recipient_name' => $customer->name,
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

    public function test_only_super_admin_can_access_customer_list_and_detail(): void
    {
        $customer = $this->makeCustomer();

        $this->get('/admin/customers')->assertRedirect(route('admin.login'));
        $this->get('/admin/customers/'.$customer->id)->assertRedirect(route('admin.login'));

        $this->actingAs($customer)->get('/admin/customers')->assertForbidden();
        $this->actingAs($customer)->get('/admin/customers/'.$customer->id)->assertForbidden();

        $this->actingAs($this->superAdmin)
            ->get('/admin/customers')->assertOk()->assertSee('Daftar Pelanggan');

        $this->actingAs($this->superAdmin)
            ->get('/admin/customers/'.$customer->id)->assertOk()->assertSee($customer->name);

        // Akun super admin sendiri bukan pelanggan dan tidak tampil di daftar/detail pelanggan.
        $this->actingAs($this->superAdmin)
            ->get('/admin/customers/'.$this->superAdmin->id)->assertNotFound();

        $this->actingAs($this->superAdmin)
            ->get('/admin')->assertOk()->assertSee('Pelanggan');
    }

    public function test_customer_list_summary_only_counts_paid_not_cancelled_orders(): void
    {
        $customer = $this->makeCustomer(['name' => 'Budi Belanja', 'email' => 'budi@example.com']);
        $now = Carbon::now();

        $this->makeOrder($customer, [
            'subtotal' => 100000, 'shipping_cost' => 10000, 'total_amount' => 110000,
            'payment_status' => 'paid', 'order_status' => 'completed',
            'created_at' => $now->copy()->subDays(5), 'payment_verified_at' => $now->copy()->subDays(4),
        ]);
        $this->makeOrder($customer, [
            'subtotal' => 50000, 'total_amount' => 50000,
            'payment_status' => 'paid', 'order_status' => 'processing',
            'created_at' => $now->copy()->subDays(2), 'payment_verified_at' => $now->copy()->subDays(2),
        ]);
        // Semua ini tidak boleh masuk transaksi lunas / total belanja.
        $this->makeOrder($customer, [
            'subtotal' => 999000, 'total_amount' => 999000,
            'payment_status' => 'paid', 'order_status' => 'cancelled',
            'created_at' => $now->copy()->subDays(3), 'payment_verified_at' => $now->copy()->subDays(3),
        ]);
        $this->makeOrder($customer, [
            'subtotal' => 77000, 'total_amount' => 77000,
            'payment_status' => 'refunded', 'order_status' => 'cancelled',
            'created_at' => $now->copy()->subDays(1),
        ]);
        $this->makeOrder($customer, [
            'subtotal' => 33000, 'total_amount' => 33000,
            'payment_status' => 'pending', 'order_status' => 'pending',
            'created_at' => $now, // pesanan terakhir secara created_at (semua status)
        ]);

        $response = $this->actingAs($this->superAdmin)->get('/admin/customers')->assertOk();
        $row = $response->viewData('customers')->firstWhere('id', $customer->id);

        $this->assertSame(2, (int) $row->paid_orders_count);
        $this->assertSame(160000.0, (float) $row->paid_total_spending);
        $this->assertSame(5, (int) $row->orders_count);
        // Tanggal terakhir mengikuti created_at pesanan pending hari ini, bukan verifikasi lunas.
        $this->assertSame($now->toDateString(), Carbon::parse($row->last_transaction_at)->toDateString());

        $response->assertSee('Rp160.000');

        $detail = $this->actingAs($this->superAdmin)
            ->get('/admin/customers/'.$customer->id)->assertOk();
        $summary = $detail->viewData('summary');

        $this->assertSame(5, $summary['ordersCount']);
        $this->assertSame(2, $summary['paidOrdersCount']);
        $this->assertSame(160000.0, $summary['paidTotalSpending']);
        $this->assertSame($now->toDateString(), $summary['lastTransactionAt']->toDateString());
    }

    public function test_customer_search_by_name_email_and_phone_preserves_query_in_pagination(): void
    {
        $this->makeCustomer(['name' => 'Sari Wulandari', 'email' => 'sari@example.com', 'phone' => '081111222333']);
        $this->makeCustomer(['name' => 'Rina Marlina', 'email' => 'rina@example.com', 'phone' => '084444555666']);

        for ($i = 1; $i <= 16; $i++) {
            $this->makeCustomer([
                'name' => 'Pelanggan Umum '.$i,
                'email' => 'umum'.$i.'@example.com',
                'phone' => '0890000000'.$i,
            ]);
        }

        $this->actingAs($this->superAdmin)
            ->get(route('admin.customers.index', ['q' => 'Sari']))
            ->assertOk()->assertSee('Sari Wulandari')->assertDontSee('Rina Marlina');

        $this->actingAs($this->superAdmin)
            ->get(route('admin.customers.index', ['q' => 'rina@example.com']))
            ->assertOk()->assertSee('Rina Marlina')->assertDontSee('Sari Wulandari');

        $this->actingAs($this->superAdmin)
            ->get(route('admin.customers.index', ['q' => '084444']))
            ->assertOk()->assertSee('Rina Marlina')->assertDontSee('Sari Wulandari');

        // 18 pelanggan: halaman pertama 15, kata pencarian tetap terbawa di tautan halaman.
        $page = $this->actingAs($this->superAdmin)->get(route('admin.customers.index'))->assertOk();
        $this->assertCount(15, $page->viewData('customers'));
        $this->assertSame(18, $page->viewData('customers')->total());

        $filtered = $this->actingAs($this->superAdmin)
            ->get(route('admin.customers.index', ['q' => 'Pelanggan Umum']))
            ->assertOk();

        // Tautan halaman berikutnya mempertahankan kata pencarian pada query string-nya.
        $this->assertSame(1, preg_match('/href="([^"]*\/admin\/customers[^"]*page=2[^"]*)"/', $filtered->getContent(), $matches));
        parse_str((string) parse_url(html_entity_decode($matches[1]), PHP_URL_QUERY), $pageParams);
        $this->assertSame('Pelanggan Umum', $pageParams['q'] ?? null);
        $this->assertSame(16, $filtered->viewData('customers')->total());
    }

    public function test_customer_detail_shows_only_own_addresses_and_orders(): void
    {
        $customer = $this->makeCustomer(['name' => 'Budi Detail', 'email' => 'budi.detail@example.com']);
        $other = $this->makeCustomer(['name' => 'Orang Lain', 'email' => 'lain@example.com']);

        $customer->addresses()->create([
            'recipient_name' => 'Budi Detail',
            'phone' => '081200000000',
            'province' => 'Jawa Barat',
            'city' => 'Bandung',
            'district' => 'Coblong',
            'village' => 'Dago',
            'postal_code' => '40135',
            'address_line' => 'Jl. Alamat Budi No. 1',
            'is_primary' => true,
        ]);
        $other->addresses()->create([
            'recipient_name' => 'Orang Lain',
            'phone' => '081299999999',
            'province' => 'Jawa Barat',
            'city' => 'Bogor',
            'district' => 'Bogor Tengah',
            'village' => 'Babakan',
            'address_line' => 'Jl. Alamat Orang Lain No. 9',
            'is_primary' => true,
        ]);

        $ownOrder = $this->makeOrder($customer, [
            'order_number' => 'MRS-OWN-001',
            'subtotal' => 45000, 'total_amount' => 45000,
            'payment_status' => 'paid', 'order_status' => 'completed',
            'payment_method_name' => 'Transfer BCA Lama',
            'created_at' => Carbon::now()->subDay(), 'payment_verified_at' => Carbon::now()->subDay(),
        ], [
            ['quantity' => 2, 'unit_price' => 22500],
        ]);
        $otherOrder = $this->makeOrder($other, [
            'order_number' => 'MRS-OTHER-001',
            'subtotal' => 99000, 'total_amount' => 99000,
            'payment_status' => 'paid', 'order_status' => 'completed',
            'created_at' => Carbon::now()->subDay(), 'payment_verified_at' => Carbon::now()->subDay(),
        ]);

        $response = $this->actingAs($this->superAdmin)
            ->get('/admin/customers/'.$customer->id)
            ->assertOk()
            ->assertSee('Jl. Alamat Budi No. 1')
            ->assertSee('MRS-OWN-001')
            ->assertSee('Transfer BCA Lama')
            ->assertSee(route('admin.orders.show', $ownOrder->order_number), false)
            ->assertDontSee('Jl. Alamat Orang Lain No. 9')
            ->assertDontSee('MRS-OTHER-001');

        $this->assertSame(1, $response->viewData('orders')->total());
    }

    public function test_customer_without_orders_or_addresses_can_be_opened(): void
    {
        $customer = $this->makeCustomer(['name' => 'Baru Sekali', 'email' => 'baru@example.com']);

        $response = $this->actingAs($this->superAdmin)
            ->get('/admin/customers/'.$customer->id)
            ->assertOk()
            ->assertSee('Pelanggan belum memiliki alamat tersimpan.')
            ->assertSee('Pelanggan belum pernah membuat pesanan.');

        $summary = $response->viewData('summary');
        $this->assertSame(0, $summary['ordersCount']);
        $this->assertSame(0, $summary['paidOrdersCount']);
        $this->assertSame(0.0, $summary['paidTotalSpending']);
        $this->assertNull($summary['lastTransactionAt']);

        $this->actingAs($this->superAdmin)
            ->get('/admin/customers')
            ->assertOk()
            ->assertSee('Baru Sekali')
            ->assertSee('Belum pernah transaksi');
    }

    public function test_customer_detail_does_not_expose_credential_fields(): void
    {
        $customer = $this->makeCustomer(['name' => 'Aman Sekali', 'email' => 'aman@example.com']);

        $response = $this->actingAs($this->superAdmin)
            ->get('/admin/customers/'.$customer->id)
            ->assertOk();

        $response->assertDontSee($customer->password);
        $response->assertDontSee($customer->remember_token ?? 'remember-token-value');
    }

    private function downloadSheet($response): Worksheet
    {
        $path = tempnam(sys_get_temp_dir(), 'merso-customers-').'.xlsx';
        file_put_contents($path, $response->streamedContent());

        try {
            return IOFactory::load($path)->getActiveSheet();
        } finally {
            @unlink($path);
        }
    }

    private function paidOrder(User $customer, float $total, Carbon $verifiedAt): Order
    {
        return $this->makeOrder($customer, [
            'subtotal' => $total, 'total_amount' => $total,
            'payment_status' => 'paid', 'order_status' => 'completed',
            'created_at' => $verifiedAt->copy()->subDay(),
            'payment_verified_at' => $verifiedAt,
        ]);
    }

    public function test_joined_date_range_filter_includes_boundaries_and_normalizes_reversed_dates(): void
    {
        $now = Carbon::now();
        $inRange = $this->makeCustomer(['name' => 'Di Dalam Rentang', 'email' => 'in@example.com', 'created_at' => $now->copy()->subDays(5)]);
        $this->makeCustomer(['name' => 'Terlalu Lama', 'email' => 'old@example.com', 'created_at' => $now->copy()->subDays(20)]);
        $this->makeCustomer(['name' => 'Baru Sekali Lagi', 'email' => 'new@example.com', 'created_at' => $now->copy()->subDay()]);

        $from = $now->copy()->subDays(10)->toDateString();
        $to = $now->copy()->subDays(1)->toDateString();

        $this->actingAs($this->superAdmin)
            ->get(route('admin.customers.index', ['joined_from' => $from, 'joined_to' => $to]))
            ->assertOk()
            ->assertSee('Di Dalam Rentang')
            ->assertSee('Baru Sekali Lagi')
            ->assertDontSee('Terlalu Lama');

        // Rentang terbalik dinormalisasi dengan menukar tanggal.
        $this->actingAs($this->superAdmin)
            ->get(route('admin.customers.index', ['joined_from' => $to, 'joined_to' => $from]))
            ->assertOk()
            ->assertSee('Di Dalam Rentang')
            ->assertDontSee('Terlalu Lama');

        $this->assertNotNull($inRange);
    }

    public function test_paid_status_filters_with_and_without_paid_transactions(): void
    {
        $now = Carbon::now();
        $withPaid = $this->makeCustomer(['name' => 'Pernah Lunas', 'email' => 'lunas@example.com']);
        $this->paidOrder($withPaid, 50000, $now->copy()->subDay());

        $pendingOnly = $this->makeCustomer(['name' => 'Hanya Pending', 'email' => 'pending@example.com']);
        $this->makeOrder($pendingOnly, [
            'subtotal' => 30000, 'total_amount' => 30000,
            'payment_status' => 'pending', 'order_status' => 'pending',
            'created_at' => $now->copy()->subDay(),
        ]);

        $cancelledPaidOnly = $this->makeCustomer(['name' => 'Hanya Batal Lunas', 'email' => 'batal@example.com']);
        $this->makeOrder($cancelledPaidOnly, [
            'subtotal' => 70000, 'total_amount' => 70000,
            'payment_status' => 'paid', 'order_status' => 'cancelled',
            'created_at' => $now->copy()->subDay(), 'payment_verified_at' => $now->copy()->subDay(),
        ]);

        $never = $this->makeCustomer(['name' => 'Belum Pernah Pesan', 'email' => 'never@example.com']);

        $this->actingAs($this->superAdmin)
            ->get(route('admin.customers.index', ['paid_filter' => 'with_paid']))
            ->assertOk()
            ->assertSee('Pernah Lunas')
            ->assertDontSee('Hanya Pending')
            ->assertDontSee('Hanya Batal Lunas')
            ->assertDontSee('Belum Pernah Pesan');

        $this->actingAs($this->superAdmin)
            ->get(route('admin.customers.index', ['paid_filter' => 'without_paid']))
            ->assertOk()
            ->assertSee('Hanya Pending')
            ->assertSee('Hanya Batal Lunas')
            ->assertSee('Belum Pernah Pesan')
            ->assertDontSee('lunas@example.com');
    }

    public function test_sorting_by_spending_and_transactions_including_customers_without_paid_orders(): void
    {
        $now = Carbon::now();

        $a = $this->makeCustomer(['name' => 'Pelanggan A', 'email' => 'a@example.com', 'created_at' => $now->copy()->subDays(4)]);
        $this->paidOrder($a, 100000, $now->copy()->subDays(3));

        $b = $this->makeCustomer(['name' => 'Pelanggan B', 'email' => 'b@example.com', 'created_at' => $now->copy()->subDays(3)]);
        $this->paidOrder($b, 100000, $now->copy()->subDays(3));
        $this->paidOrder($b, 100000, $now->copy()->subDays(2));
        $this->paidOrder($b, 100000, $now->copy()->subDays(1));

        $c = $this->makeCustomer(['name' => 'Pelanggan C', 'email' => 'c@example.com', 'created_at' => $now->copy()->subDays(2)]);
        $this->makeOrder($c, [
            'subtotal' => 999000, 'total_amount' => 999000,
            'payment_status' => 'pending', 'order_status' => 'pending',
            'created_at' => $now->copy()->subDay(),
        ]);

        $d = $this->makeCustomer(['name' => 'Pelanggan D', 'email' => 'd@example.com', 'created_at' => $now->copy()->subDay()]);
        $this->paidOrder($d, 25000, $now->copy()->subDay());
        $this->paidOrder($d, 25000, $now->copy()->subDay());

        $idsFor = function (string $sort) {
            $response = $this->actingAs($this->superAdmin)
                ->get(route('admin.customers.index', ['sort' => $sort]))
                ->assertOk();

            return $response->viewData('customers')->getCollection()->pluck('id')->map(fn ($id) => (int) $id)->all();
        };

        $this->assertSame([$b->id, $a->id, $d->id, $c->id], $idsFor('spending_desc'));
        $this->assertSame([$c->id, $d->id, $a->id, $b->id], $idsFor('spending_asc'));
        $this->assertSame([$b->id, $d->id, $a->id, $c->id], $idsFor('transactions_desc'));
        $this->assertSame([$c->id, $a->id, $d->id, $b->id], $idsFor('transactions_asc'));
        // Default/newest tetap berdasarkan tanggal bergabung terbaru.
        $this->assertSame([$d->id, $c->id, $b->id, $a->id], $idsFor('newest'));
    }

    public function test_summary_cards_follow_filters_and_match_report_total(): void
    {
        $now = Carbon::now();

        $sari = $this->makeCustomer(['name' => 'Sari Lunas', 'email' => 'sari-lunas@example.com']);
        $this->paidOrder($sari, 110000, $now->copy()->subDay());
        $this->makeOrder($sari, [
            'subtotal' => 999000, 'total_amount' => 999000,
            'payment_status' => 'refunded', 'order_status' => 'cancelled',
            'created_at' => $now->copy()->subDay(),
        ]);

        $budi = $this->makeCustomer(['name' => 'Budi Pending', 'email' => 'budi-pending@example.com']);
        $this->makeOrder($budi, [
            'subtotal' => 33000, 'total_amount' => 33000,
            'payment_status' => 'pending', 'order_status' => 'pending',
            'created_at' => $now->copy()->subDay(),
        ]);

        $this->makeCustomer(['name' => 'Citra Baru', 'email' => 'citra@example.com']);

        $all = $this->actingAs($this->superAdmin)->get('/admin/customers')->assertOk();
        $summary = $all->viewData('summary');

        $this->assertSame(3, $summary['total']);
        $this->assertSame(1, $summary['withPaid']);
        $this->assertSame(2, $summary['withoutPaid']);
        $this->assertSame(110000.0, $summary['paidRevenue']);

        // Konsisten dengan total pendapatan AdminReportService untuk populasi yang sama.
        $report = app(\App\Services\AdminReportService::class)
            ->buildReport(Carbon::parse('2000-01-01')->startOfDay(), Carbon::now()->endOfDay());
        $this->assertSame($report['revenueTotal'], $summary['paidRevenue']);

        // Ringkasan mengikuti filter pencarian yang aktif.
        $filtered = $this->actingAs($this->superAdmin)
            ->get(route('admin.customers.index', ['q' => 'Budi']))->assertOk();
        $filteredSummary = $filtered->viewData('summary');

        $this->assertSame(1, $filteredSummary['total']);
        $this->assertSame(0, $filteredSummary['withPaid']);
        $this->assertSame(1, $filteredSummary['withoutPaid']);
        $this->assertSame(0.0, $filteredSummary['paidRevenue']);
    }

    public function test_pagination_preserves_all_active_filters(): void
    {
        $now = Carbon::now();

        for ($i = 1; $i <= 16; $i++) {
            $customer = $this->makeCustomer([
                'name' => 'Filter Lengkap '.$i,
                'email' => 'lengkap'.$i.'@example.com',
                'created_at' => $now->copy()->subDays(5),
            ]);
            $this->paidOrder($customer, 10000, $now->copy()->subDay());
        }

        $params = [
            'q' => 'Filter Lengkap',
            'joined_from' => $now->copy()->subDays(10)->toDateString(),
            'joined_to' => $now->toDateString(),
            'paid_filter' => 'with_paid',
            'sort' => 'spending_desc',
        ];

        $response = $this->actingAs($this->superAdmin)
            ->get(route('admin.customers.index', $params))
            ->assertOk();

        $this->assertSame(16, $response->viewData('customers')->total());
        $this->assertCount(15, $response->viewData('customers'));

        $this->assertSame(1, preg_match('/href="([^"]*\/admin\/customers[^"]*page=2[^"]*)"/', $response->getContent(), $matches));
        parse_str((string) parse_url(html_entity_decode($matches[1]), PHP_URL_QUERY), $pageParams);

        $this->assertSame('Filter Lengkap', $pageParams['q'] ?? null);
        $this->assertSame($params['joined_from'], $pageParams['joined_from'] ?? null);
        $this->assertSame($params['joined_to'], $pageParams['joined_to'] ?? null);
        $this->assertSame('with_paid', $pageParams['paid_filter'] ?? null);
        $this->assertSame('spending_desc', $pageParams['sort'] ?? null);
    }

    public function test_customer_export_is_accessible_only_to_super_admin_and_not_captured_by_detail_route(): void
    {
        $customer = $this->makeCustomer(['name' => 'Export Aman', 'email' => 'export-aman@example.com']);

        $this->get('/admin/customers/export')->assertRedirect(route('admin.login'));

        $this->actingAs($customer)->get('/admin/customers/export')->assertForbidden();

        $response = $this->actingAs($this->superAdmin)
            ->get('/admin/customers/export')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $this->assertStringContainsString('pelanggan-', $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('.xlsx', $response->headers->get('Content-Disposition'));

        // Route detail tetap bekerja untuk pelanggan biasa setelah route export terdaftar.
        $this->actingAs($this->superAdmin)
            ->get('/admin/customers/'.$customer->id)
            ->assertOk()
            ->assertSee('Export Aman');
    }

    public function test_customer_export_applies_same_search_filters_and_sorting_as_the_list(): void
    {
        $now = Carbon::now();

        for ($i = 1; $i <= 17; $i++) {
            $customer = $this->makeCustomer([
                'name' => 'Export Lolos '.$i,
                'email' => 'lolos'.$i.'@example.com',
                'phone' => '0812000000'.$i,
                'created_at' => $now->copy()->subDays(5),
            ]);
            $this->paidOrder($customer, 10000 * $i, $now->copy()->subDay());
        }

        $excluded = $this->makeCustomer([
            'name' => 'Export Tersaring',
            'email' => 'tersaring@example.com',
            'created_at' => $now->copy()->subDays(30),
        ]);
        $this->paidOrder($excluded, 999000, $now->copy()->subDay());

        $pendingOnly = $this->makeCustomer([
            'name' => 'Export Lolos Tanpa Lunas',
            'email' => 'lolos-tanpa-lunas@example.com',
            'created_at' => $now->copy()->subDays(5),
        ]);
        $this->makeOrder($pendingOnly, [
            'subtotal' => 5000, 'total_amount' => 5000,
            'payment_status' => 'pending', 'order_status' => 'pending',
            'created_at' => $now->copy()->subDay(),
        ]);

        $response = $this->actingAs($this->superAdmin)->get(route('admin.customers.export', [
            'q' => 'Export Lolos',
            'joined_from' => $now->copy()->subDays(10)->toDateString(),
            'joined_to' => $now->toDateString(),
            'paid_filter' => 'with_paid',
            'sort' => 'spending_desc',
        ]))->assertOk();

        $sheet = $this->downloadSheet($response);

        $this->assertSame('Pelanggan', $sheet->getTitle());
        $this->assertSame(
            ['Nama', 'Email', 'Telepon', 'Tanggal Bergabung', 'Jumlah Transaksi Lunas', 'Total Belanja Lunas', 'Tanggal Pesanan Terakhir'],
            $sheet->rangeToArray('A1:G1', null, true, false)[0],
        );
        $this->assertSame('A1:G1', $sheet->getAutoFilter()->getRange());
        $this->assertSame('A2', $sheet->getFreezePane());
        $this->assertSame('FF303489', $sheet->getCell('A1')->getStyle()->getFill()->getStartColor()->getARGB());
        $this->assertTrue($sheet->getCell('A1')->getStyle()->getFont()->getBold());

        // 17 baris hasil filter (bukan hanya halaman pertama berisi 15), terurut total belanja tertinggi.
        $this->assertSame(18, $sheet->getHighestRow());
        $this->assertSame('Export Lolos 17', $sheet->getCell('A2')->getValue());
        $this->assertEquals(170000.0, (float) $sheet->getCell('F2')->getValue());
        $this->assertSame('Export Lolos 1', $sheet->getCell('A18')->getValue());

        $emails = array_column($sheet->rangeToArray('B2:B18', null, true, false), 0);
        $this->assertNotContains('tersaring@example.com', $emails);
        $this->assertNotContains('lolos-tanpa-lunas@example.com', $emails);

        // Telepon & email tetap teks (format @ dan tipe string) sehingga nol di awal tidak hilang.
        $this->assertSame('@', $sheet->getCell('C2')->getStyle()->getNumberFormat()->getFormatCode());
        $this->assertSame('s', $sheet->getCell('C2')->getDataType());
        $this->assertStringStartsWith('0812', (string) $sheet->getCell('C2')->getValue());

        // Tanggal bergabung adalah sel tanggal Excel asli dengan format terbaca.
        $joined = (float) $sheet->getCell('D2')->getValue();
        $this->assertSame(
            $now->copy()->subDays(5)->toDateString(),
            ExcelDate::excelToDateTimeObject($joined)->format('Y-m-d'),
        );
        $this->assertStringContainsString('yyyy', $sheet->getCell('D2')->getStyle()->getNumberFormat()->getFormatCode());
        $this->assertStringContainsString('Rp', $sheet->getCell('F2')->getStyle()->getNumberFormat()->getFormatCode());

        // Tanggal pesanan terakhir mengikuti created_at pesanan (bukan verifikasi).
        $last = (float) $sheet->getCell('G2')->getValue();
        $this->assertSame(
            $now->copy()->subDays(2)->toDateString(),
            ExcelDate::excelToDateTimeObject($last)->format('Y-m-d'),
        );
    }

    public function test_customer_export_with_empty_result_contains_only_headers(): void
    {
        $this->makeCustomer(['name' => 'Ada Pelanggan', 'email' => 'ada@example.com']);

        $response = $this->actingAs($this->superAdmin)
            ->get(route('admin.customers.export', ['q' => 'tidak-ada-hasil']))
            ->assertOk();

        $sheet = $this->downloadSheet($response);

        $this->assertSame('Pelanggan', $sheet->getTitle());
        $this->assertSame(1, $sheet->getHighestRow());
        $this->assertSame('Nama', $sheet->getCell('A1')->getValue());
        $this->assertSame('A1:G1', $sheet->getAutoFilter()->getRange());
    }
}
