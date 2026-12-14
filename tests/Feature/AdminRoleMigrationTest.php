<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminRoleMigrationTest extends TestCase
{
    use RefreshDatabase;

    private function userWithLegacyRole(string $role, string $email): User
    {
        $user = User::factory()->create(['email' => $email]);
        $user->forceFill(['role' => $role])->save();

        return $user->refresh();
    }

    private function runRoleMigrationUp(): void
    {
        $migration = require database_path('migrations/2026_12_11_000020_simplify_admin_roles_to_super_admin.php');
        $migration->up();
    }

    public function test_migration_converts_legacy_admin_roles_to_super_admin(): void
    {
        $produk = $this->userWithLegacyRole('admin_produk', 'produk@example.com');
        $pesanan = $this->userWithLegacyRole('admin_pesanan', 'pesanan@example.com');
        $laporan = $this->userWithLegacyRole('admin_laporan', 'laporan@example.com');
        $customer = $this->userWithLegacyRole(User::ROLE_CUSTOMER, 'customer@example.com');
        $superAdmin = $this->userWithLegacyRole(User::ROLE_SUPER_ADMIN, 'super@example.com');
        $unknown = $this->userWithLegacyRole('manager_xyz', 'unknown@example.com');

        $totalBefore = User::count();

        $this->runRoleMigrationUp();

        $this->assertSame(User::ROLE_SUPER_ADMIN, $produk->refresh()->role);
        $this->assertSame(User::ROLE_SUPER_ADMIN, $pesanan->refresh()->role);
        $this->assertSame(User::ROLE_SUPER_ADMIN, $laporan->refresh()->role);
        $this->assertSame(User::ROLE_CUSTOMER, $customer->refresh()->role);
        $this->assertSame(User::ROLE_SUPER_ADMIN, $superAdmin->refresh()->role);

        // Role tak dikenal dinormalisasi menjadi customer (fail-closed).
        $this->assertSame(User::ROLE_CUSTOMER, $unknown->refresh()->role);

        // Tidak ada akun yang terhapus atau berubah identitasnya.
        $this->assertSame($totalBefore, User::count());
        $this->assertDatabaseHas('users', ['email' => 'produk@example.com']);
        $this->assertDatabaseHas('users', ['email' => 'unknown@example.com']);
    }

    public function test_migration_down_is_a_noop(): void
    {
        $admin = $this->userWithLegacyRole('admin_produk', 'down@example.com');
        $customer = $this->userWithLegacyRole(User::ROLE_CUSTOMER, 'down-customer@example.com');

        $migration = require database_path('migrations/2026_12_11_000020_simplify_admin_roles_to_super_admin.php');
        $migration->up();
        $migration->down();

        $this->assertSame(User::ROLE_SUPER_ADMIN, $admin->refresh()->role);
        $this->assertSame(User::ROLE_CUSTOMER, $customer->refresh()->role);
    }

    public function test_simplified_role_semantics_only_super_admin_is_admin(): void
    {
        $superAdmin = $this->userWithLegacyRole(User::ROLE_SUPER_ADMIN, 'only-super@example.com');
        $customer = $this->userWithLegacyRole(User::ROLE_CUSTOMER, 'only-customer@example.com');

        $this->assertTrue($superAdmin->isAdmin());
        $this->assertTrue($superAdmin->isSuperAdmin());
        $this->assertFalse($customer->isAdmin());
        $this->assertFalse($customer->isSuperAdmin());
        $this->assertTrue($customer->isCustomer());

        $this->assertSame('Super Admin', $superAdmin->role_label);
        $this->assertSame('Pelanggan', $customer->role_label);
    }
}
