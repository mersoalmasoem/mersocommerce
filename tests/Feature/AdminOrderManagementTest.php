<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ShippingMethod;
use App\Models\StockMovement;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\PaymentMethodSeeder;
use Database\Seeders\ProductSeeder;
use Database\Seeders\ProductVariantSeeder;
use Database\Seeders\ShippingMethodSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminOrderManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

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

        $this->superAdmin = $this->userWithRole(User::ROLE_SUPER_ADMIN);
        $this->shipping = ShippingMethod::where('name', 'Ekspedisi Reguler (Contoh)')->firstOrFail();
        $this->payment = PaymentMethod::where('code', 'transfer_bank')->firstOrFail();
        // Checkout kini menolak metode aktif yang belum terkonfigurasi (Stage 8A).
        $this->payment->update([
            'bank_name' => 'BCA',
            'account_number' => '111222333',
            'account_name' => 'MERSO',
        ]);
    }

    private function userWithRole(string $role, array $attributes = []): User
    {
        $user = User::factory()->create(array_merge([
            'password' => Hash::make('password123'),
        ], $attributes));
        $user->forceFill(['role' => $role])->save();

        return $user->refresh();
    }

    private function customerWithAddress(array $attributes = []): User
    {
        $customer = $this->userWithRole(User::ROLE_CUSTOMER, $attributes);
        $customer->addresses()->create([
            'recipient_name' => $customer->name,
            'phone' => '081234567890',
            'province' => 'Jawa Barat',
            'city' => 'Bandung',
            'district' => 'Coblong',
            'village' => 'Dago',
            'postal_code' => '40135',
            'address_line' => 'Jl. Ir. H. Juanda No. 1',
            'is_primary' => true,
        ]);

        return $customer;
    }

    /** Buat pesanan nyata lewat alur keranjang + checkout pelanggan. */
    private function createOrderViaCheckout(User $customer, array $cartItems): Order
    {
        $addressId = $customer->primaryAddress()->firstOrFail()->id;

        foreach ($cartItems as $item) {
            $payload = ['product_id' => $item['product']->id, 'quantity' => $item['quantity'] ?? 1];
            if (! empty($item['variant'])) {
                $payload['variant_id'] = $item['variant']->id;
            }
            $this->actingAs($customer)->post('/cart/items', $payload)->assertRedirect(route('cart.index'));
        }

        $this->actingAs($customer)->post('/checkout', [
            'user_address_id' => $addressId,
            'shipping_method_id' => $this->shipping->id,
            'payment_method_id' => $this->payment->id,
        ]);

        return Order::latest('id')->firstOrFail();
    }

    private function mugOrder(User $customer, int $quantity = 1): Order
    {
        $mug = Product::where('slug', 'mug-keramik-bandung')->firstOrFail();

        return $this->createOrderViaCheckout($customer, [
            ['product' => $mug, 'quantity' => $quantity],
        ]);
    }

    public function test_admin_can_list_orders_with_search_and_filters(): void
    {
        $customerA = $this->customerWithAddress(['name' => 'Pembeli Satu', 'email' => 'satu@example.com']);
        $customerB = $this->customerWithAddress(['name' => 'Pembeli Dua', 'email' => 'dua@example.com']);

        $orderA = $this->mugOrder($customerA);
        $orderB = $this->mugOrder($customerB);
        $orderB->forceFill(['created_at' => now()->subDays(10)])->save();

        $this->actingAs($this->superAdmin)
            ->get('/admin/orders')
            ->assertOk()
            ->assertSee($orderA->order_number)
            ->assertSee($orderB->order_number)
            ->assertSee('satu@example.com');

        // Pencarian email pelanggan
        $this->actingAs($this->superAdmin)
            ->get('/admin/orders?q=dua@example.com')
            ->assertOk()
            ->assertSee($orderB->order_number)
            ->assertDontSee($orderA->order_number);

        // Pencarian nomor pesanan
        $this->actingAs($this->superAdmin)
            ->get('/admin/orders?q='.$orderA->order_number)
            ->assertOk()
            ->assertSee($orderA->order_number)
            ->assertDontSee($orderB->order_number);

        // Filter status pembayaran
        $this->actingAs($this->superAdmin)
            ->get('/admin/orders?payment_status=pending')
            ->assertOk()
            ->assertSee($orderA->order_number);

        // Filter tanggal: hanya pesanan 10 hari lalu yang masuk rentang lama
        $this->actingAs($this->superAdmin)
            ->get('/admin/orders?date_from='.now()->subDays(20)->toDateString().'&date_to='.now()->subDays(5)->toDateString())
            ->assertOk()
            ->assertSee($orderB->order_number)
            ->assertDontSee($orderA->order_number);
    }

    public function test_admin_can_view_order_detail_with_snapshots(): void
    {
        $customer = $this->customerWithAddress(['name' => 'Pembeli Detail', 'email' => 'detail@example.com']);
        $order = $this->mugOrder($customer);

        $this->actingAs($this->superAdmin)
            ->get('/admin/orders/'.$order->order_number)
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('Mug Keramik Bandung')
            ->assertSee('MRS-TUM-002')
            ->assertSee('Jl. Ir. H. Juanda No. 1')
            ->assertSee('Bandung')
            ->assertSee('Transfer Bank Manual')
            ->assertSee('Ekspedisi Reguler (Contoh)')
            ->assertSee('fitur upload bukti pembayaran pelanggan belum tersedia');
    }

    public function test_admin_can_verify_payment_and_order_advances_to_processing(): void
    {
        $customer = $this->customerWithAddress();
        $order = $this->mugOrder($customer);
        $totalBefore = (string) $order->total_amount;

        $this->actingAs($this->superAdmin)
            ->post('/admin/orders/'.$order->order_number.'/verify-payment')
            ->assertRedirect(route('admin.orders.show', $order->order_number));

        $order->refresh();
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame('processing', $order->order_status);
        $this->assertNotNull($order->payment_verified_at);
        $this->assertSame($this->superAdmin->id, $order->payment_verified_by);
        $this->assertSame($totalBefore, (string) $order->total_amount);
        $this->assertSame(2, $order->statusHistories()->count()); // payment + order

        // Verifikasi kedua ditolak
        $this->actingAs($this->superAdmin)
            ->post('/admin/orders/'.$order->order_number.'/verify-payment')
            ->assertSessionHasErrors('payment_status');

        // Pelanggan melihat status lunas dan sedang diproses
        $this->actingAs($customer)
            ->get('/orders/'.$order->order_number)
            ->assertOk()
            ->assertSee('Lunas')
            ->assertSee('Sedang Diproses');
    }

    public function test_admin_can_reject_payment_with_reason_and_reverify_later(): void
    {
        $customer = $this->customerWithAddress();
        $order = $this->mugOrder($customer);

        // Alasan wajib
        $this->actingAs($this->superAdmin)
            ->post('/admin/orders/'.$order->order_number.'/reject-payment', ['reason' => ''])
            ->assertSessionHasErrors('reason');
        $this->assertSame('pending', $order->refresh()->payment_status);

        $this->actingAs($this->superAdmin)
            ->post('/admin/orders/'.$order->order_number.'/reject-payment', ['reason' => 'Bukti transfer tidak ditemukan di mutasi.'])
            ->assertRedirect(route('admin.orders.show', $order->order_number));

        $order->refresh();
        $this->assertSame('failed', $order->payment_status);
        $this->assertSame('Bukti transfer tidak ditemukan di mutasi.', $order->payment_rejection_reason);
        $this->assertSame('pending', $order->order_status);

        // Setelah pembayaran yang benar dikonfirmasi, admin dapat memverifikasi lagi.
        $this->actingAs($this->superAdmin)
            ->post('/admin/orders/'.$order->order_number.'/verify-payment')
            ->assertRedirect(route('admin.orders.show', $order->order_number));

        $order->refresh();
        $this->assertSame('paid', $order->payment_status);
        $this->assertNull($order->payment_rejection_reason);
    }

    public function test_invalid_order_status_transitions_are_rejected(): void
    {
        $customer = $this->customerWithAddress();
        $order = $this->mugOrder($customer);

        // Belum lunas tidak dapat diproses
        $this->actingAs($this->superAdmin)
            ->post('/admin/orders/'.$order->order_number.'/status', ['order_status' => 'processing'])
            ->assertSessionHasErrors('order_status');
        $this->assertSame('pending', $order->refresh()->order_status);

        // Tidak dapat langsung dikirim/diselesaikan dari pending
        $this->actingAs($this->superAdmin)
            ->post('/admin/orders/'.$order->order_number.'/status', [
                'order_status' => 'shipped', 'courier_name' => 'JNE', 'tracking_number' => 'RESI123',
            ])
            ->assertSessionHasErrors('order_status');

        $this->actingAs($this->superAdmin)
            ->post('/admin/orders/'.$order->order_number.'/status', ['order_status' => 'completed'])
            ->assertSessionHasErrors('order_status');

        $this->assertSame('pending', $order->refresh()->order_status);
        $this->assertSame(0, $order->statusHistories()->count());
    }

    public function test_admin_can_ship_order_with_courier_and_tracking_number(): void
    {
        $customer = $this->customerWithAddress();
        $order = $this->mugOrder($customer);

        $this->actingAs($this->superAdmin)
            ->post('/admin/orders/'.$order->order_number.'/verify-payment');
        $this->assertSame('processing', $order->refresh()->order_status);

        // Kurir dan resi wajib
        $this->actingAs($this->superAdmin)
            ->post('/admin/orders/'.$order->order_number.'/status', ['order_status' => 'shipped'])
            ->assertSessionHasErrors(['courier_name', 'tracking_number']);
        $this->assertNull($order->refresh()->tracking_number);

        $this->actingAs($this->superAdmin)
            ->post('/admin/orders/'.$order->order_number.'/status', [
                'order_status' => 'shipped',
                'courier_name' => 'JNE REG',
                'tracking_number' => 'MRS-RESI-001',
                'total_amount' => 1, // harus diabaikan
            ])
            ->assertRedirect(route('admin.orders.show', $order->order_number));

        $order->refresh();
        $this->assertSame('shipped', $order->order_status);
        $this->assertSame('JNE REG', $order->courier_name);
        $this->assertSame('MRS-RESI-001', $order->tracking_number);
        $this->assertNotNull($order->shipped_at);
        $this->assertSame('70000.00', (string) $order->total_amount);

        // Pelanggan melihat resi pada detail pesanannya.
        $this->actingAs($customer)
            ->get('/orders/'.$order->order_number)
            ->assertOk()
            ->assertSee('MRS-RESI-001');

        // Selesaikan dari shipped
        $this->actingAs($this->superAdmin)
            ->post('/admin/orders/'.$order->order_number.'/status', ['order_status' => 'completed'])
            ->assertRedirect(route('admin.orders.show', $order->order_number));
        $this->assertSame('completed', $order->refresh()->order_status);

        // Status akhir tidak dapat diubah lagi (termasuk dibatalkan).
        $this->actingAs($this->superAdmin)
            ->post('/admin/orders/'.$order->order_number.'/status', ['order_status' => 'cancelled', 'reason' => 'Alasan uji'])
            ->assertSessionHasErrors('order_status');
        $this->assertSame('completed', $order->refresh()->order_status);
    }

    public function test_shipped_order_cannot_be_cancelled_and_stock_is_not_restored(): void
    {
        $customer = $this->customerWithAddress();
        $mug = Product::where('slug', 'mug-keramik-bandung')->firstOrFail();
        $stockBefore = $mug->stock;

        $order = $this->mugOrder($customer, 2);
        $stockAfterCheckout = $mug->refresh()->stock;
        $this->assertSame($stockBefore - 2, $stockAfterCheckout);

        $this->actingAs($this->superAdmin)
            ->post('/admin/orders/'.$order->order_number.'/verify-payment');
        $this->actingAs($this->superAdmin)
            ->post('/admin/orders/'.$order->order_number.'/status', [
                'order_status' => 'shipped',
                'courier_name' => 'JNE REG',
                'tracking_number' => 'MRS-RESI-BATAL',
            ])->assertRedirect(route('admin.orders.show', $order->order_number));
        $this->assertSame('shipped', $order->refresh()->order_status);

        // Pembatalan hanya valid dari pending/processing; shipped tidak dapat dibatalkan.
        $this->actingAs($this->superAdmin)
            ->post('/admin/orders/'.$order->order_number.'/status', [
                'order_status' => 'cancelled',
                'reason' => 'Percobaan membatalkan pesanan yang sudah dikirim.',
            ])
            ->assertSessionHasErrors('order_status');

        $order->refresh();
        $this->assertSame('shipped', $order->order_status);
        $this->assertSame('paid', $order->payment_status);
        $this->assertNull($order->cancelled_at);
        $this->assertNull($order->stock_restored_at);
        $this->assertSame($stockAfterCheckout, $mug->refresh()->stock);
        $this->assertSame(0, StockMovement::where('type', StockMovement::TYPE_RETURN_IN)->where('order_id', $order->id)->count());
    }

    public function test_cancelling_paid_order_restores_stock_once_and_keeps_order_history(): void
    {
        $customer = $this->customerWithAddress();
        $mug = Product::where('slug', 'mug-keramik-bandung')->firstOrFail();
        $kaos = Product::where('slug', 'kaos-merso-signature')->firstOrFail();
        $xl = ProductVariant::where('sku', 'MRS-APR-001-XL')->firstOrFail();

        $mugStockBefore = $mug->stock;
        $variantStockBefore = $xl->stock;

        $order = $this->createOrderViaCheckout($customer, [
            ['product' => $mug, 'quantity' => 2],
            ['product' => $kaos, 'quantity' => 1, 'variant' => $xl],
        ]);

        $this->assertSame($mugStockBefore - 2, $mug->refresh()->stock);
        $this->assertSame($variantStockBefore - 1, $xl->refresh()->stock);

        $this->actingAs($this->superAdmin)
            ->post('/admin/orders/'.$order->order_number.'/verify-payment');

        // Alasan pembatalan wajib
        $this->actingAs($this->superAdmin)
            ->post('/admin/orders/'.$order->order_number.'/status', ['order_status' => 'cancelled', 'reason' => ''])
            ->assertSessionHasErrors('reason');

        $this->actingAs($this->superAdmin)
            ->post('/admin/orders/'.$order->order_number.'/status', [
                'order_status' => 'cancelled',
                'reason' => 'Stok varian bermasalah, pesanan dibatalkan admin.',
            ])
            ->assertRedirect(route('admin.orders.show', $order->order_number));

        $order->refresh();
        $this->assertSame('cancelled', $order->order_status);
        $this->assertSame('refunded', $order->payment_status);
        $this->assertNotNull($order->cancelled_at);
        $this->assertNotNull($order->stock_restored_at);
        $this->assertSame($mugStockBefore, $mug->refresh()->stock);
        $this->assertSame($variantStockBefore, $xl->refresh()->stock);
        $this->assertSame(2, $order->items()->count()); // item & total tidak berubah

        // Pembatalan kedua tidak terjadi dan stok tidak bertambah dua kali.
        $this->actingAs($this->superAdmin)
            ->post('/admin/orders/'.$order->order_number.'/status', ['order_status' => 'cancelled', 'reason' => 'Percobaan kedua'])
            ->assertSessionHasErrors('order_status');
        $this->assertSame($mugStockBefore, $mug->refresh()->stock);
    }

    public function test_only_super_admin_can_manage_orders(): void
    {
        $customer = $this->customerWithAddress();
        $order = $this->mugOrder($customer);

        $superAdmin = $this->userWithRole(User::ROLE_SUPER_ADMIN);

        foreach ([$customer] as $user) {
            $this->actingAs($user)->get('/admin/orders')->assertForbidden();
            $this->actingAs($user)->get('/admin/orders/'.$order->order_number)->assertForbidden();
            $this->actingAs($user)->post('/admin/orders/'.$order->order_number.'/verify-payment')->assertForbidden();
        }

        $this->assertSame('pending', $order->refresh()->payment_status);

        $this->actingAs($superAdmin)->get('/admin/orders')->assertOk();
        $this->actingAs($superAdmin)->get('/admin/orders/'.$order->order_number)->assertOk();
    }

    public function test_guest_is_redirected_to_admin_login_for_order_management(): void
    {
        $customer = $this->customerWithAddress();
        $order = $this->mugOrder($customer);
        $this->app['auth']->forgetGuards();

        $this->get('/admin/orders')->assertRedirect(route('admin.login'));
        $this->get('/admin/orders/'.$order->order_number)->assertRedirect(route('admin.login'));
        $this->post('/admin/orders/'.$order->order_number.'/verify-payment')->assertRedirect(route('admin.login'));
    }

    public function test_customer_order_pages_still_work_after_admin_actions(): void
    {
        $customer = $this->customerWithAddress();
        $order = $this->mugOrder($customer);

        $this->actingAs($customer)
            ->get('/orders')
            ->assertOk()
            ->assertSee($order->order_number);

        $this->actingAs($customer)
            ->get('/orders/'.$order->order_number)
            ->assertOk()
            ->assertSee('Mug Keramik Bandung')
            ->assertSee('Menunggu Pembayaran');
    }
}
