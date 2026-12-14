<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\ProductSeeder;
use Database\Seeders\ProductVariantSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShoppingCartTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CategorySeeder::class);
        $this->seed(ProductSeeder::class);
        $this->seed(ProductVariantSeeder::class);
    }

    private function product(string $slug): Product
    {
        return Product::where('slug', $slug)->firstOrFail();
    }

    private function variant(string $sku): ProductVariant
    {
        return ProductVariant::where('sku', $sku)->firstOrFail();
    }

    public function test_empty_cart_page_shows_empty_state(): void
    {
        $this->get('/cart')
            ->assertOk()
            ->assertSee('Keranjangmu masih kosong');
    }

    public function test_guest_can_add_product_without_variant_and_quantity_accumulates(): void
    {
        $mug = $this->product('mug-keramik-bandung');

        $this->post('/cart/items', ['product_id' => $mug->id, 'quantity' => 2])
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('success');

        $this->post('/cart/items', ['product_id' => $mug->id, 'quantity' => 1])
            ->assertRedirect(route('cart.index'));

        $this->assertSame(1, CartItem::count());
        $item = CartItem::firstOrFail();
        $this->assertSame(3, $item->quantity);
        $this->assertSame('45000.00', (string) $item->unit_price);
        $this->assertNotNull($item->cart->session_id);
        $this->assertNull($item->cart->user_id);
    }

    public function test_guest_can_add_variant_and_price_comes_from_database_not_request(): void
    {
        $kaos = $this->product('kaos-merso-signature');
        $xl = $this->variant('MRS-APR-001-XL');

        $this->post('/cart/items', [
            'product_id' => $kaos->id,
            'variant_id' => $xl->id,
            'quantity' => 2,
            'unit_price' => 1, // harus diabaikan server
        ])->assertRedirect(route('cart.index'));

        $item = CartItem::firstOrFail();
        $this->assertSame($xl->id, $item->product_variant_id);
        $this->assertSame('99000.00', (string) $item->unit_price);
    }

    public function test_adding_variant_product_without_variant_is_rejected(): void
    {
        $kaos = $this->product('kaos-merso-signature');

        $this->post('/cart/items', ['product_id' => $kaos->id, 'quantity' => 1])
            ->assertSessionHasErrors('variant_id');

        $this->assertSame(0, CartItem::count());
    }

    public function test_adding_more_than_stock_is_rejected(): void
    {
        $kaos = $this->product('kaos-merso-signature');
        $xl = $this->variant('MRS-APR-001-XL'); // stok 6

        $this->post('/cart/items', [
            'product_id' => $kaos->id,
            'variant_id' => $xl->id,
            'quantity' => 7,
        ])->assertSessionHasErrors('quantity');

        $this->assertSame(0, CartItem::count());
    }

    public function test_adding_out_of_stock_product_is_rejected(): void
    {
        $pouch = $this->product('pouch-serbaguna-merso'); // stok 0

        $this->post('/cart/items', ['product_id' => $pouch->id, 'quantity' => 1])
            ->assertSessionHasErrors('quantity');

        $this->assertSame(0, CartItem::count());
    }

    public function test_quantity_must_be_at_least_one(): void
    {
        $mug = $this->product('mug-keramik-bandung');

        $this->post('/cart/items', ['product_id' => $mug->id, 'quantity' => 0])
            ->assertSessionHasErrors('quantity');

        $this->assertSame(0, CartItem::count());
    }

    public function test_quantity_can_be_updated_and_validated_against_stock(): void
    {
        $mug = $this->product('mug-keramik-bandung');
        $this->post('/cart/items', ['product_id' => $mug->id, 'quantity' => 2]);
        $item = CartItem::firstOrFail();

        $this->put("/cart/items/{$item->id}", ['quantity' => 4])
            ->assertRedirect(route('cart.index'));
        $this->assertSame(4, $item->refresh()->quantity);

        $this->put("/cart/items/{$item->id}", ['quantity' => 999])
            ->assertSessionHasErrors('quantity');
        $this->assertSame(4, $item->refresh()->quantity);
    }

    public function test_cart_item_can_be_removed(): void
    {
        $mug = $this->product('mug-keramik-bandung');
        $this->post('/cart/items', ['product_id' => $mug->id, 'quantity' => 1]);
        $item = CartItem::firstOrFail();

        $this->delete("/cart/items/{$item->id}")
            ->assertRedirect(route('cart.index'));

        $this->assertSame(0, CartItem::count());

        $this->get('/cart')->assertSee('Keranjangmu masih kosong');
    }

    public function test_cart_page_shows_subtotal_and_total_from_stored_prices(): void
    {
        $mug = $this->product('mug-keramik-bandung');
        $kaos = $this->product('kaos-merso-signature');
        $xl = $this->variant('MRS-APR-001-XL');

        $this->post('/cart/items', ['product_id' => $mug->id, 'quantity' => 2]);
        $this->post('/cart/items', ['product_id' => $kaos->id, 'variant_id' => $xl->id, 'quantity' => 1]);

        $this->get('/cart')
            ->assertOk()
            ->assertSee('Mug Keramik Bandung')
            ->assertSee('Ukuran XL')
            ->assertSee('Rp99.000')
            ->assertSee('Rp189.000'); // 2×45.000 + 99.000
    }

    public function test_inactive_product_in_cart_is_marked_unavailable_and_excluded_from_total(): void
    {
        $mug = $this->product('mug-keramik-bandung');
        $this->post('/cart/items', ['product_id' => $mug->id, 'quantity' => 1]);

        $mug->update(['is_active' => false]);

        $this->get('/cart')
            ->assertOk()
            ->assertSee('Produk tidak tersedia')
            ->assertSee('Rp0');
    }

    public function test_guest_cart_is_merged_into_user_cart_after_login(): void
    {
        $mug = $this->product('mug-keramik-bandung');
        $user = User::factory()->create();

        $this->post('/cart/items', ['product_id' => $mug->id, 'quantity' => 2]);
        $this->assertSame(1, Cart::count());

        $this->actingAs($user)->get('/cart')->assertOk();

        $userCart = Cart::where('user_id', $user->id)->firstOrFail();
        $this->assertSame(2, $userCart->items()->sum('quantity'));
        $this->assertSame(1, Cart::count()); // keranjang guest lama terhapus setelah digabung
    }

    public function test_updating_another_users_cart_item_returns_not_found(): void
    {
        $mug = $this->product('mug-keramik-bandung');
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($owner)->post('/cart/items', ['product_id' => $mug->id, 'quantity' => 1]);
        $item = CartItem::firstOrFail();

        $this->actingAs($other)
            ->put("/cart/items/{$item->id}", ['quantity' => 5])
            ->assertNotFound();

        $this->assertSame(1, $item->refresh()->quantity);
    }
}
