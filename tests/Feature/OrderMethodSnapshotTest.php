<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\ShippingMethod;
use App\Models\User;
use App\Models\UserAddress;
use Database\Seeders\CategorySeeder;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OrderMethodSnapshotTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private UserAddress $address;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->seed(CategorySeeder::class);
        $this->seed(ProductSeeder::class);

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

        $this->product = Product::where('slug', 'mug-keramik-bandung')->firstOrFail();
    }

    private function makeBankPayment(array $overrides = []): PaymentMethod
    {
        return PaymentMethod::create(array_merge([
            'name' => 'Transfer BCA Lama',
            'code' => 'transfer_bca_lama',
            'type' => 'bank_transfer',
            'description' => 'Transfer bank manual.',
            'bank_name' => 'BCA',
            'account_number' => '111122223333',
            'account_name' => 'MERSO Lama',
            'instructions' => 'Instruksi pembayaran lama.',
            'is_active' => true,
        ], $overrides));
    }

    private function makeShipping(array $overrides = []): ShippingMethod
    {
        return ShippingMethod::create(array_merge([
            'name' => 'JNE REG Lama',
            'courier_name' => 'JNE',
            'service_name' => 'REG',
            'description' => 'Layanan reguler lama.',
            'cost' => 25000,
            'estimated_delivery' => '2-3 hari kerja (lama)',
            'is_active' => true,
        ], $overrides));
    }

    private function checkoutWith(PaymentMethod $payment, ShippingMethod $shipping, int $quantity = 2): Order
    {
        $this->actingAs($this->user)->post('/cart/items', [
            'product_id' => $this->product->id,
            'quantity' => $quantity,
        ])->assertRedirect(route('cart.index'));

        $this->actingAs($this->user)->post('/checkout', [
            'user_address_id' => $this->address->id,
            'shipping_method_id' => $shipping->id,
            'payment_method_id' => $payment->id,
        ])->assertRedirect();

        return Order::latest('id')->firstOrFail();
    }

    public function test_checkout_stores_payment_and_shipping_snapshots_without_changing_totals(): void
    {
        $payment = $this->makeBankPayment();
        $shipping = $this->makeShipping();

        $order = $this->checkoutWith($payment, $shipping, 2);

        // Perhitungan checkout tidak berubah: 2 x 45000 + ongkir 25000.
        $this->assertSame(90000.0, (float) $order->subtotal);
        $this->assertSame(25000.0, (float) $order->shipping_cost);
        $this->assertSame(115000.0, (float) $order->total_amount);

        $this->assertSame('Transfer BCA Lama', $order->payment_method_name);
        $this->assertSame('transfer_bca_lama', $order->payment_method_code);
        $this->assertSame('bank_transfer', $order->payment_type);
        $this->assertSame('BCA', $order->bank_name);
        $this->assertSame('111122223333', $order->payment_account_number);
        $this->assertSame('MERSO Lama', $order->payment_account_name);
        $this->assertSame('Instruksi pembayaran lama.', $order->payment_instructions);

        $this->assertSame('JNE REG Lama', $order->shipping_method_name);
        $this->assertSame('JNE', $order->shipping_courier_name);
        $this->assertSame('REG', $order->shipping_service_name);
        $this->assertSame('2-3 hari kerja (lama)', $order->shipping_estimated_delivery);
    }

    public function test_changing_methods_after_checkout_does_not_change_existing_order(): void
    {
        $payment = $this->makeBankPayment();
        $shipping = $this->makeShipping();

        $order = $this->checkoutWith($payment, $shipping);

        $payment->update([
            'name' => 'Transfer BCA Baru',
            'bank_name' => 'BRI',
            'account_number' => '999988887777',
            'account_name' => 'MERSO Baru',
            'instructions' => 'Instruksi pembayaran baru.',
        ]);
        $shipping->update([
            'name' => 'JNE YES Baru',
            'courier_name' => 'JNE',
            'service_name' => 'YES',
            'cost' => 99000,
            'estimated_delivery' => '1 hari kerja (baru)',
        ]);

        $fresh = $order->refresh();

        $this->assertSame('Transfer BCA Lama', $fresh->payment_method_name);
        $this->assertSame('BCA', $fresh->bank_name);
        $this->assertSame('111122223333', $fresh->payment_account_number);
        $this->assertSame('Instruksi pembayaran lama.', $fresh->payment_instructions);
        $this->assertSame('JNE REG Lama', $fresh->shipping_method_name);
        $this->assertSame('REG', $fresh->shipping_service_name);
        $this->assertSame('2-3 hari kerja (lama)', $fresh->shipping_estimated_delivery);
        $this->assertSame(25000.0, (float) $fresh->shipping_cost);
        $this->assertSame(115000.0, (float) $fresh->total_amount);

        // Halaman detail pelanggan menampilkan snapshot lama, bukan nilai metode terkini.
        $this->actingAs($this->user)
            ->get(route('orders.show', $order->order_number))
            ->assertOk()
            ->assertSee('Transfer BCA Lama')
            ->assertSee('111122223333')
            ->assertSee('Instruksi pembayaran lama.')
            ->assertSee('JNE REG Lama')
            ->assertSee('2-3 hari kerja (lama)')
            ->assertDontSee('Instruksi pembayaran baru.')
            ->assertDontSee('999988887777');

        // Halaman detail admin juga menampilkan snapshot lama.
        $admin = User::factory()->create();
        $admin->forceFill(['role' => User::ROLE_SUPER_ADMIN])->save();

        $this->actingAs($admin)
            ->get(route('admin.orders.show', $order->order_number))
            ->assertOk()
            ->assertSee('Transfer BCA Lama')
            ->assertSee('JNE REG Lama')
            ->assertDontSee('Transfer BCA Baru')
            ->assertDontSee('JNE YES Baru');
    }

    public function test_qris_snapshot_is_a_copy_independent_from_the_active_method_image(): void
    {
        Storage::disk('public')->put('payment-methods/qris-utama.png', 'isi-qris-utama');

        $payment = $this->makeBankPayment([
            'name' => 'QRIS Lama',
            'code' => 'qris_lama',
            'type' => 'qris',
            'bank_name' => null,
            'account_number' => null,
            'account_name' => null,
            'instructions' => 'Pindai QRIS lama.',
            'qris_image' => 'payment-methods/qris-utama.png',
        ]);
        $shipping = $this->makeShipping();

        $order = $this->checkoutWith($payment, $shipping, 1);

        $this->assertNotNull($order->qris_image);
        $this->assertStringStartsWith('payment-qris/', $order->qris_image);
        $this->assertNotSame('payment-methods/qris-utama.png', $order->qris_image);
        $this->assertTrue(Storage::disk('public')->exists($order->qris_image));
        $this->assertSame('isi-qris-utama', Storage::disk('public')->get($order->qris_image));

        // Ganti gambar aktif metode, lalu hapus file lama milik metode.
        Storage::disk('public')->put('payment-methods/qris-baru.png', 'isi-qris-baru');
        $payment->update(['qris_image' => 'payment-methods/qris-baru.png']);
        Storage::disk('public')->delete('payment-methods/qris-utama.png');

        $fresh = $order->refresh();

        // Snapshot pesanan tetap utuh dan file salinannya tidak ikut terhapus.
        $this->assertTrue(Storage::disk('public')->exists($fresh->qris_image));
        $this->assertSame('isi-qris-utama', Storage::disk('public')->get($fresh->qris_image));
        $this->assertNotNull($fresh->qris_image_url);

        $this->actingAs($this->user)
            ->get(route('orders.show', $order->order_number))
            ->assertOk()
            ->assertSee(basename($fresh->qris_image));
    }

    public function test_legacy_order_without_snapshot_falls_back_to_method_relation(): void
    {
        $payment = $this->makeBankPayment();
        $shipping = $this->makeShipping();

        // Simulasi pesanan lama sebelum adanya kolom snapshot: semua kolom snapshot null.
        $order = Order::create([
            'order_number' => 'MRS-LEGACY-001',
            'user_id' => $this->user->id,
            'user_address_id' => $this->address->id,
            'recipient_name' => 'Budi Santoso',
            'recipient_phone' => '081234567890',
            'shipping_address' => 'Jl. Ir. H. Juanda No. 1',
            'province' => 'Jawa Barat',
            'city' => 'Bandung',
            'district' => 'Coblong',
            'village' => 'Dago',
            'postal_code' => '40135',
            'subtotal' => 45000,
            'shipping_cost' => 25000,
            'discount_amount' => 0,
            'total_amount' => 70000,
            'shipping_method_id' => $shipping->id,
            'payment_method_id' => $payment->id,
            'payment_status' => 'pending',
            'order_status' => 'pending',
        ]);

        $this->actingAs($this->user)
            ->get(route('orders.show', $order->order_number))
            ->assertOk()
            ->assertSee('Transfer BCA Lama')
            ->assertSee('111122223333')
            ->assertSee('JNE REG Lama')
            ->assertSee('2-3 hari kerja (lama)');
    }

    public function test_order_still_displays_when_its_methods_have_been_removed(): void
    {
        $payment = $this->makeBankPayment();
        $shipping = $this->makeShipping();

        $order = Order::create([
            'order_number' => 'MRS-LEGACY-002',
            'user_id' => $this->user->id,
            'recipient_name' => 'Budi Santoso',
            'recipient_phone' => '081234567890',
            'shipping_address' => 'Jl. Ir. H. Juanda No. 1',
            'province' => 'Jawa Barat',
            'city' => 'Bandung',
            'district' => 'Coblong',
            'village' => 'Dago',
            'subtotal' => 45000,
            'shipping_cost' => 25000,
            'discount_amount' => 0,
            'total_amount' => 70000,
            'shipping_method_id' => $shipping->id,
            'payment_method_id' => $payment->id,
            'payment_status' => 'pending',
            'order_status' => 'pending',
        ]);

        // FK nullOnDelete: menghapus metode membuat relasi pesanan menjadi null.
        $payment->delete();
        $shipping->delete();

        $this->actingAs($this->user)
            ->get(route('orders.show', $order->order_number))
            ->assertOk()
            ->assertSee('MRS-LEGACY-002')
            ->assertSee('Rp70.000');
    }
}
