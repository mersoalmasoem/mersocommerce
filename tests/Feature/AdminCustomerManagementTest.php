<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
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
}
