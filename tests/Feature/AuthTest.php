<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_register_and_is_logged_in_with_hashed_password(): void
    {
        $response = $this->post('/register', [
            'name' => 'Pelanggan Baru',
            'email' => 'baru@example.com',
            'phone' => '081234567890',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('account'));
        $this->assertAuthenticated();

        $user = User::where('email', 'baru@example.com')->firstOrFail();
        $this->assertSame('Pelanggan Baru', $user->name);
        $this->assertSame('081234567890', $user->phone);
        $this->assertTrue(Hash::check('password123', $user->password));
        $this->assertNotSame('password123', $user->password);
    }

    public function test_registration_requires_valid_data(): void
    {
        $existing = User::factory()->create(['email' => 'taken@example.com']);

        $this->post('/register', [
            'name' => '',
            'email' => 'taken@example.com',
            'password' => 'short',
            'password_confirmation' => 'different',
        ])->assertSessionHasErrors(['name', 'email', 'password']);

        $this->assertGuest();
        $this->assertSame($existing->id, User::where('email', 'taken@example.com')->value('id'));
    }

    public function test_user_can_login_and_logout(): void
    {
        $user = User::factory()->create([
            'email' => 'login@example.com',
            'password' => Hash::make('password123'),
        ]);

        $this->post('/login', ['email' => 'login@example.com', 'password' => 'password123'])
            ->assertRedirect(route('account'));
        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect(route('home'));
        $this->assertGuest();
    }

    public function test_super_admin_login_redirects_to_admin_dashboard(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin-login@example.com',
            'password' => Hash::make('password123'),
        ]);
        $admin->forceFill(['role' => User::ROLE_SUPER_ADMIN])->save();

        $this->post('/login', ['email' => 'admin-login@example.com', 'password' => 'password123'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin->refresh());
    }

    public function test_login_regenerates_session_id(): void
    {
        $user = User::factory()->create([
            'email' => 'session@example.com',
            'password' => Hash::make('password123'),
        ]);

        $this->get('/login');
        $before = session()->getId();

        $this->post('/login', ['email' => 'session@example.com', 'password' => 'password123'])
            ->assertRedirect(route('account'));

        $this->assertNotSame($before, session()->getId());
        $this->assertAuthenticatedAs($user);
    }

    public function test_role_without_admin_privilege_cannot_access_admin_dashboard(): void
    {
        $user = User::factory()->create([
            'email' => 'staff@example.com',
            'password' => Hash::make('password123'),
        ]);
        $user->forceFill(['role' => 'staff'])->save();

        $this->post('/login', ['email' => 'staff@example.com', 'password' => 'password123'])
            ->assertRedirect(route('account'));

        $this->assertAuthenticatedAs($user);
        $this->get('/admin')->assertForbidden();
    }

    public function test_authenticated_super_admin_is_redirected_from_login_page(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => User::ROLE_SUPER_ADMIN])->save();

        $this->actingAs($admin)->get('/login')->assertRedirect(route('admin.dashboard'));
    }

    public function test_login_with_wrong_password_is_rejected(): void
    {
        User::factory()->create([
            'email' => 'gagal@example.com',
            'password' => Hash::make('password123'),
        ]);

        $this->post('/login', ['email' => 'gagal@example.com', 'password' => 'wrong-password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_is_rate_limited_after_five_attempts(): void
    {
        User::factory()->create([
            'email' => 'limit@example.com',
            'password' => Hash::make('password123'),
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'limit@example.com', 'password' => 'wrong-password'])
                ->assertSessionHasErrors('email');
        }

        $this->post('/login', ['email' => 'limit@example.com', 'password' => 'wrong-password'])
            ->assertStatus(429);

        $this->assertGuest();
    }

    public function test_customer_login_ignores_admin_intended_url(): void
    {
        $user = User::factory()->create([
            'email' => 'intended@example.com',
            'password' => Hash::make('password123'),
        ]);

        $this->withSession(['url.intended' => 'http://localhost/admin'])
            ->post('/login', ['email' => 'intended@example.com', 'password' => 'password123'])
            ->assertRedirect(route('account'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_guest_is_redirected_to_login_when_accessing_account(): void
    {
        $this->get('/account')->assertRedirect(route('login'));
    }

    public function test_authenticated_user_cannot_access_guest_pages(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/login')->assertRedirect(route('account'));
        $this->get('/register')->assertRedirect(route('account'));
    }

    public function test_user_can_request_password_reset_and_reset_password(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'reset@example.com',
            'password' => Hash::make('password-lama123'),
        ]);

        $this->post('/forgot-password', ['email' => 'reset@example.com'])
            ->assertRedirect()
            ->assertSessionHas('success');

        Notification::assertSentTo($user, ResetPassword::class);

        $token = Password::broker()->createToken($user);

        $this->get('/reset-password/'.$token.'?email=reset@example.com')
            ->assertOk()
            ->assertSee('Buat Password Baru');

        $this->post('/reset-password', [
            'token' => $token,
            'email' => 'reset@example.com',
            'password' => 'password-baru123',
            'password_confirmation' => 'password-baru123',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Auth::attempt(['email' => 'reset@example.com', 'password' => 'password-baru123']));
    }
}
