<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $role, array $attributes = []): User
    {
        $user = User::factory()->create(array_merge([
            'password' => Hash::make('password123'),
        ], $attributes));
        $user->forceFill(['role' => $role])->save();

        return $user->refresh();
    }

    public function test_guest_is_redirected_to_admin_login_from_dashboard(): void
    {
        $this->get('/admin')->assertRedirect(route('admin.login'));
        $this->get('/admin/products')->assertRedirect(route('admin.login'));
    }

    public function test_customer_cannot_access_admin_dashboard_and_areas(): void
    {
        $customer = $this->userWithRole(User::ROLE_CUSTOMER);

        $this->actingAs($customer)->get('/admin')->assertForbidden();
        $this->actingAs($customer)->get('/admin/products')->assertForbidden();
        $this->actingAs($customer)->get('/admin/orders')->assertForbidden();
        $this->actingAs($customer)->get('/admin/reports')->assertForbidden();
    }

    public function test_super_admin_can_access_all_admin_areas(): void
    {
        $admin = $this->userWithRole(User::ROLE_SUPER_ADMIN);

        $this->actingAs($admin)->get('/admin')->assertOk();
        $this->actingAs($admin)->get('/admin/products')->assertOk()->assertSee('Kelola Produk');
        $this->actingAs($admin)->get('/admin/categories')->assertOk()->assertSee('Kelola Kategori');
        $this->actingAs($admin)->get('/admin/orders')->assertOk()->assertSee('Kelola Pesanan');
        $this->actingAs($admin)->get('/admin/payment-methods')->assertOk()->assertSee('Metode Pembayaran');
        $this->actingAs($admin)->get('/admin/shipping-methods')->assertOk()->assertSee('Metode Pengiriman');
        $this->actingAs($admin)->get('/admin/reports')->assertOk()->assertSee('Laporan');
    }

    public function test_customer_cannot_access_any_admin_area_including_methods_and_reports(): void
    {
        $customer = $this->userWithRole(User::ROLE_CUSTOMER);

        foreach (['/admin', '/admin/products', '/admin/categories', '/admin/orders', '/admin/reports', '/admin/payment-methods', '/admin/shipping-methods'] as $url) {
            $this->actingAs($customer)->get($url)->assertForbidden();
        }
    }

    public function test_sidebar_shows_all_menus_for_super_admin(): void
    {
        $this->actingAs($this->userWithRole(User::ROLE_SUPER_ADMIN))
            ->get('/admin')
            ->assertOk()
            ->assertSee('Kelola Produk')
            ->assertSee('Kelola Kategori')
            ->assertSee('Kelola Pesanan')
            ->assertSee('Metode Pembayaran')
            ->assertSee('Metode Pengiriman')
            ->assertSee('Laporan & Statistik', false);
    }

    public function test_admin_can_login_and_logout_via_admin_login(): void
    {
        $admin = $this->userWithRole(User::ROLE_SUPER_ADMIN, ['email' => 'admin@example.com']);

        $this->post('/admin/login', ['email' => 'admin@example.com', 'password' => 'password123'])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);

        $this->post('/admin/logout')->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    public function test_admin_login_ignores_customer_intended_url(): void
    {
        $admin = $this->userWithRole(User::ROLE_SUPER_ADMIN, ['email' => 'admin-intended@example.com']);

        $this->withSession(['url.intended' => 'http://localhost/account'])
            ->post('/admin/login', ['email' => 'admin-intended@example.com', 'password' => 'password123'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_admin_login_honors_admin_intended_url(): void
    {
        $admin = $this->userWithRole(User::ROLE_SUPER_ADMIN, ['email' => 'admin-deep-link@example.com']);

        $this->withSession(['url.intended' => 'http://localhost/admin/products'])
            ->post('/admin/login', ['email' => 'admin-deep-link@example.com', 'password' => 'password123'])
            ->assertRedirect('http://localhost/admin/products');

        $this->assertAuthenticatedAs($admin);
    }

    public function test_customer_credentials_are_rejected_at_admin_login(): void
    {
        $this->userWithRole(User::ROLE_CUSTOMER, ['email' => 'pelanggan@example.com']);

        $this->post('/admin/login', ['email' => 'pelanggan@example.com', 'password' => 'password123'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_wrong_admin_password_is_rejected(): void
    {
        $this->userWithRole(User::ROLE_SUPER_ADMIN, ['email' => 'admin2@example.com']);

        $this->post('/admin/login', ['email' => 'admin2@example.com', 'password' => 'salah-password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_admin_login_ignores_checkout_intended_url(): void
    {
        $admin = $this->userWithRole(User::ROLE_SUPER_ADMIN, ['email' => 'admin-checkout-intended@example.com']);

        $this->withSession(['url.intended' => 'http://localhost/checkout'])
            ->post('/admin/login', ['email' => 'admin-checkout-intended@example.com', 'password' => 'password123'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_logged_in_customer_can_switch_to_super_admin_via_admin_login(): void
    {
        $customer = $this->userWithRole(User::ROLE_CUSTOMER, ['email' => 'pelanggan-lama@example.com']);
        $admin = $this->userWithRole(User::ROLE_SUPER_ADMIN, ['email' => 'admin-switch@example.com']);

        // Sesi customer lama tidak lagi dialihkan ke /account dari halaman login admin.
        $this->actingAs($customer)
            ->get('/admin/login')
            ->assertOk()
            ->assertViewIs('admin.login');

        $this->actingAs($customer)
            ->post('/admin/login', ['email' => 'admin-switch@example.com', 'password' => 'password123'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_logged_in_admin_is_redirected_from_admin_login_to_dashboard(): void
    {
        $admin = $this->userWithRole(User::ROLE_SUPER_ADMIN);

        $this->actingAs($admin)
            ->get('/admin/login')
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_user_cannot_change_own_role_via_profile_update(): void
    {
        $admin = $this->userWithRole(User::ROLE_SUPER_ADMIN, ['email' => 'own@example.com']);

        $this->actingAs($admin)
            ->put('/account/profile', [
                'name' => $admin->name,
                'email' => 'own@example.com',
                'phone' => null,
                'role' => 'super_admin',
            ])
            ->assertRedirect(route('account'));

        $this->assertSame(User::ROLE_SUPER_ADMIN, $admin->refresh()->role);
    }

    public function test_dashboard_shows_statistics_from_database(): void
    {
        $this->seed(CategorySeeder::class);
        $this->seed(ProductSeeder::class);

        $admin = $this->userWithRole(User::ROLE_SUPER_ADMIN);
        $customer = $this->userWithRole(User::ROLE_CUSTOMER);
        $category = Category::where('slug', 'apparel')->firstOrFail();

        $lowStock = Product::create([
            'category_id' => $category->id,
            'name' => 'Produk Stok Menipis',
            'slug' => 'produk-stok-menipis',
            'sku' => 'MRS-TEST-001',
            'price' => 10000,
            // Stok 0 agar masuk daftar stok menipis meski produk ber-varian seed kini berstok utama 0.
            'stock' => 0,
            'is_active' => true,
        ]);

        Order::create([
            'order_number' => 'MRS-TEST-PAID',
            'user_id' => $customer->id,
            'recipient_name' => 'Pelanggan Uji',
            'recipient_phone' => '081200000000',
            'shipping_address' => 'Jl. Uji No. 1',
            'province' => 'Jawa Barat',
            'city' => 'Bandung',
            'district' => 'Coblong',
            'village' => 'Dago',
            'subtotal' => 100000,
            'shipping_cost' => 10000,
            'discount_amount' => 0,
            'total_amount' => 110000,
            'payment_status' => 'paid',
            'order_status' => 'processing',
        ]);

        Order::create([
            'order_number' => 'MRS-TEST-PENDING',
            'user_id' => $customer->id,
            'recipient_name' => 'Pelanggan Uji',
            'recipient_phone' => '081200000000',
            'shipping_address' => 'Jl. Uji No. 1',
            'province' => 'Jawa Barat',
            'city' => 'Bandung',
            'district' => 'Coblong',
            'village' => 'Dago',
            'subtotal' => 50000,
            'shipping_cost' => 0,
            'discount_amount' => 0,
            'total_amount' => 50000,
            'payment_status' => 'pending',
            'order_status' => 'pending',
        ]);

        $expectedStock = Product::active()->sum('stock');

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertViewHas('stats.totalActiveProducts', 20) // 19 seed + 1 produk uji
            ->assertViewHas('stats.totalCategories', 6)
            ->assertViewHas('stats.totalOrders', 2)
            ->assertViewHas('stats.pendingPaymentOrders', 1)
            ->assertViewHas('stats.processingOrders', 1)
            ->assertViewHas('stats.totalCustomers', 1)
            ->assertViewHas('stats.totalStock', $expectedStock)
            ->assertViewHas('stats.totalRevenue', 110000.0)
            ->assertSee('Produk Stok Menipis')
            ->assertSee('MRS-TEST-PAID');
    }

    public function test_super_admin_can_be_created_via_interactive_command(): void
    {
        $this->artisan('merso:create-super-admin', ['email' => 'root@example.com'])
            ->expectsQuestion('Nama super admin', 'Root Admin')
            ->expectsQuestion('Password super admin', 'password-rahasia123')
            ->expectsQuestion('Konfirmasi password super admin', 'password-rahasia123')
            ->assertExitCode(0);

        $user = User::where('email', 'root@example.com')->firstOrFail();
        $this->assertSame(User::ROLE_SUPER_ADMIN, $user->role);
        $this->assertTrue(Hash::check('password-rahasia123', $user->password));
    }
}
