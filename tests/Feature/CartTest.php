<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_sent_to_login_when_adding_to_cart(): void
    {
        $product = Product::factory()->create();

        $this->post(route('cart.store'), ['product_id' => $product->id, 'quantity' => 1])
            ->assertRedirect(route('login'));

        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_adding_same_product_twice_increases_quantity(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 10]);

        $this->actingAs($user)->post(route('cart.store'), ['product_id' => $product->id, 'quantity' => 2]);
        $this->actingAs($user)->post(route('cart.store'), ['product_id' => $product->id, 'quantity' => 3])
            ->assertSessionHas('status');

        $this->assertDatabaseHas('cart_items', ['user_id' => $user->id, 'product_id' => $product->id, 'quantity' => 5]);
        $this->assertDatabaseCount('cart_items', 1);
    }

    public function test_quantity_is_capped_at_available_stock(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 3]);

        $this->actingAs($user)->post(route('cart.store'), ['product_id' => $product->id, 'quantity' => 8]);

        $this->assertDatabaseHas('cart_items', ['product_id' => $product->id, 'quantity' => 3]);
    }

    public function test_out_of_stock_or_hidden_products_cannot_be_added(): void
    {
        $user = User::factory()->create();
        $soldOut = Product::factory()->outOfStock()->create();
        $hidden = Product::factory()->inactive()->create();

        $this->actingAs($user)->post(route('cart.store'), ['product_id' => $soldOut->id, 'quantity' => 1])
            ->assertSessionHasErrors('quantity');
        $this->actingAs($user)->post(route('cart.store'), ['product_id' => $hidden->id, 'quantity' => 1])
            ->assertNotFound();

        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_user_can_update_and_remove_cart_items(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 10]);
        $item = $user->cartItems()->create(['product_id' => $product->id, 'quantity' => 1]);

        $this->actingAs($user)->patch(route('cart.update', $item), ['quantity' => 4]);
        $this->assertSame(4, $item->fresh()->quantity);

        $this->actingAs($user)->patch(route('cart.update', $item), ['quantity' => 50])
            ->assertSessionHasErrors('cart');
        $this->assertSame(4, $item->fresh()->quantity);

        $this->actingAs($user)->delete(route('cart.destroy', $item));
        $this->assertModelMissing($item);
    }

    public function test_user_cannot_touch_another_users_cart_item(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $item = $owner->cartItems()->create(['product_id' => Product::factory()->create()->id, 'quantity' => 1]);

        $this->actingAs($intruder)->patch(route('cart.update', $item), ['quantity' => 5])->assertNotFound();
        $this->actingAs($intruder)->delete(route('cart.destroy', $item))->assertNotFound();

        $this->assertModelExists($item);
        $this->assertSame(1, $item->fresh()->quantity);
    }

    public function test_cart_page_shows_items_totals_and_shipping_fee(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['name' => 'Module relay 5V', 'price' => 40_000]);
        $user->cartItems()->create(['product_id' => $product->id, 'quantity' => 2]);

        $this->actingAs($user)->get(route('cart.index'))
            ->assertOk()
            ->assertSee('Module relay 5V')
            ->assertSee('80.000₫')
            ->assertSee('30.000₫')
            ->assertSee('110.000₫');
    }
}
