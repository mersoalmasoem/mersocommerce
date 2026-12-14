<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Product;
use App\Models\User;
use App\Models\UserAddress;
use Database\Seeders\CategorySeeder;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    private function addressPayload(array $overrides = []): array
    {
        return array_merge([
            'recipient_name' => 'Budi Santoso',
            'phone' => '081234567890',
            'province' => 'Jawa Barat',
            'city' => 'Bandung',
            'district' => 'Coblong',
            'village' => 'Dago',
            'postal_code' => '40135',
            'address_line' => 'Jl. Ir. H. Juanda No. 1',
        ], $overrides);
    }

    public function test_account_page_shows_profile_and_addresses(): void
    {
        $user = User::factory()->create(['name' => 'Sinta Dewi', 'phone' => '0811111111']);
        $user->addresses()->create($this->addressPayload(['is_primary' => true]));

        $this->actingAs($user)
            ->get('/account')
            ->assertOk()
            ->assertSee('Sinta Dewi')
            ->assertSee('Alamat Pengiriman')
            ->assertSee('Alamat Utama')
            ->assertSee('Jl. Ir. H. Juanda No. 1');
    }

    public function test_user_can_update_profile(): void
    {
        $user = User::factory()->create(['email' => 'lama@example.com']);

        $this->actingAs($user)
            ->put('/account/profile', [
                'name' => 'Nama Baru',
                'email' => 'baru@example.com',
                'phone' => '089876543210',
            ])
            ->assertRedirect(route('account'));

        $user->refresh();
        $this->assertSame('Nama Baru', $user->name);
        $this->assertSame('baru@example.com', $user->email);
        $this->assertSame('089876543210', $user->phone);
    }

    public function test_user_cannot_use_another_users_email(): void
    {
        $user = User::factory()->create();
        User::factory()->create(['email' => 'dipakai@example.com']);

        $this->actingAs($user)
            ->put('/account/profile', [
                'name' => $user->name,
                'email' => 'dipakai@example.com',
                'phone' => null,
            ])
            ->assertSessionHasErrors('email');
    }

    public function test_user_can_change_password_with_current_password(): void
    {
        $user = User::factory()->create(['password' => Hash::make('password-lama123')]);

        $this->actingAs($user)
            ->put('/account/password', [
                'current_password' => 'password-salah',
                'password' => 'password-baru123',
                'password_confirmation' => 'password-baru123',
            ])
            ->assertSessionHasErrors('current_password');

        $this->actingAs($user)
            ->put('/account/password', [
                'current_password' => 'password-lama123',
                'password' => 'password-baru123',
                'password_confirmation' => 'password-baru123',
            ])
            ->assertRedirect(route('account'));

        $this->assertTrue(Hash::check('password-baru123', $user->refresh()->password));
        $this->assertFalse(Hash::check('password-lama123', $user->password));
    }

    public function test_first_address_becomes_primary_and_only_one_primary_is_kept(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/account/addresses', $this->addressPayload())
            ->assertRedirect(route('account'));

        $first = $user->addresses()->firstOrFail();
        $this->assertTrue($first->is_primary);

        $this->actingAs($user)
            ->post('/account/addresses', $this->addressPayload([
                'recipient_name' => 'Ani Lestari',
                'address_line' => 'Jl. Asia Afrika No. 8',
                'is_primary' => '1',
            ]))
            ->assertRedirect(route('account'));

        $this->assertSame(1, $user->addresses()->where('is_primary', true)->count());
        $this->assertSame('Ani Lestari', $user->primaryAddress()->firstOrFail()->recipient_name);
        $this->assertFalse($first->refresh()->is_primary);
    }

    public function test_address_can_be_edited_deleted_and_primary_promoted(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/account/addresses', $this->addressPayload());
        $this->actingAs($user)->post('/account/addresses', $this->addressPayload([
            'recipient_name' => 'Ani Lestari',
            'address_line' => 'Jl. Asia Afrika No. 8',
        ]));

        $first = $user->addresses()->orderBy('id')->firstOrFail();
        $second = $user->addresses()->orderByDesc('id')->firstOrFail();

        // Edit alamat kedua dan jadikan utama
        $this->actingAs($user)
            ->put("/account/addresses/{$second->id}", $this->addressPayload([
                'recipient_name' => 'Ani Lestari',
                'address_line' => 'Jl. Asia Afrika No. 88',
                'is_primary' => '1',
            ]))
            ->assertRedirect(route('account'));

        $this->assertSame('Jl. Asia Afrika No. 88', $second->refresh()->address_line);
        $this->assertTrue($second->is_primary);
        $this->assertFalse($first->refresh()->is_primary);

        // Hapus alamat utama: alamat tertua menjadi utama berikutnya
        $this->actingAs($user)
            ->delete("/account/addresses/{$second->id}")
            ->assertRedirect(route('account'));

        $this->assertSame(1, $user->addresses()->count());
        $this->assertTrue($first->refresh()->is_primary);
    }

    public function test_user_cannot_access_another_users_address(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $address = $owner->addresses()->create($this->addressPayload(['is_primary' => true]));

        $this->actingAs($other)
            ->get("/account/addresses/{$address->id}/edit")
            ->assertNotFound();

        $this->actingAs($other)
            ->put("/account/addresses/{$address->id}", $this->addressPayload(['recipient_name' => 'Diretas']))
            ->assertNotFound();

        $this->actingAs($other)
            ->delete("/account/addresses/{$address->id}")
            ->assertNotFound();

        $this->assertSame('Budi Santoso', $address->refresh()->recipient_name);
    }

    public function test_guest_cart_is_merged_when_logging_in_via_login_form(): void
    {
        $this->seed(CategorySeeder::class);
        $this->seed(ProductSeeder::class);

        $user = User::factory()->create([
            'email' => 'pembeli@example.com',
            'password' => Hash::make('password123'),
        ]);
        $mug = Product::where('slug', 'mug-keramik-bandung')->firstOrFail();

        // Tambah sebagai guest, lalu login lewat form asli
        $this->post('/cart/items', ['product_id' => $mug->id, 'quantity' => 2])
            ->assertRedirect(route('cart.index'));
        $this->assertSame(1, Cart::count());

        $this->post('/login', ['email' => 'pembeli@example.com', 'password' => 'password123'])
            ->assertRedirect(route('account'));

        $this->assertAuthenticatedAs($user);
        $userCart = Cart::where('user_id', $user->id)->firstOrFail();
        $this->assertSame(2, $userCart->items()->sum('quantity'));
        $this->assertSame(1, Cart::count());
        $this->assertTrue(Auth::check());
    }
}
