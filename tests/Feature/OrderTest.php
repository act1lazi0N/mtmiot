<?php

namespace Tests\Feature;

use App\Actions\Orders\PlaceOrder;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    private function placeOrderFor(User $user, Product $product, int $quantity = 1): Order
    {
        $user->cartItems()->create(['product_id' => $product->id, 'quantity' => $quantity]);

        return app(PlaceOrder::class)->handle($user, [
            'recipient_name' => $user->name,
            'phone' => '0912345678',
            'address' => '12 Nguyễn Trãi, Hà Nội',
        ]);
    }

    public function test_user_sees_only_their_own_orders(): void
    {
        $me = User::factory()->create();
        $other = User::factory()->create();
        $mine = $this->placeOrderFor($me, Product::factory()->create());
        $theirs = $this->placeOrderFor($other, Product::factory()->create());

        $this->actingAs($me)->get(route('orders.index'))
            ->assertOk()
            ->assertSee($mine->code)
            ->assertDontSee($theirs->code);

        $this->actingAs($me)->get(route('orders.show', $mine))->assertOk();
        $this->actingAs($me)->get(route('orders.show', $theirs))->assertForbidden();
    }

    public function test_order_page_keeps_snapshot_after_product_is_renamed_or_deleted(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['name' => 'Tên lúc đặt hàng']);
        $order = $this->placeOrderFor($user, $product);

        $product->update(['name' => 'Tên mới']);
        $product->delete();

        $this->actingAs($user)->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Tên lúc đặt hàng')
            ->assertDontSee('Tên mới');
    }

    public function test_user_can_cancel_pending_order_and_stock_is_restored(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 10]);
        $order = $this->placeOrderFor($user, $product, 4);
        $this->assertSame(6, $product->fresh()->stock);

        $this->actingAs($user)->post(route('orders.cancel', $order))->assertSessionHas('status');

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame(10, $product->fresh()->stock);
    }

    public function test_cancelling_twice_does_not_restore_stock_twice(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 10]);
        $order = $this->placeOrderFor($user, $product, 4);

        $this->actingAs($user)->post(route('orders.cancel', $order));
        $this->actingAs($user)->post(route('orders.cancel', $order))->assertForbidden();

        $this->assertSame(10, $product->fresh()->stock);
    }

    public function test_user_cannot_cancel_order_that_is_already_shipping(): void
    {
        $user = User::factory()->create();
        $order = $this->placeOrderFor($user, Product::factory()->create());
        $order->update(['status' => OrderStatus::Shipping]);

        $this->actingAs($user)->post(route('orders.cancel', $order))->assertForbidden();
        $this->assertSame(OrderStatus::Shipping, $order->fresh()->status);
    }

    public function test_user_cannot_cancel_someone_elses_order(): void
    {
        $owner = User::factory()->create();
        $order = $this->placeOrderFor($owner, Product::factory()->create());

        $this->actingAs(User::factory()->create())->post(route('orders.cancel', $order))->assertForbidden();
        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
    }
}
