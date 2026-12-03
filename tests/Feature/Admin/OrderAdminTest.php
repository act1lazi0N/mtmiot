<?php

namespace Tests\Feature\Admin;

use App\Actions\Orders\PlaceOrder;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    /**
     * @param  array<string, string>  $shipping
     */
    private function placeOrderFor(User $user, ?Product $product = null, int $quantity = 1, array $shipping = []): Order
    {
        $product ??= Product::factory()->create();
        $user->cartItems()->create(['product_id' => $product->id, 'quantity' => $quantity]);

        return app(PlaceOrder::class)->handle($user, array_merge([
            'recipient_name' => $user->name,
            'phone' => '0912345678',
            'address' => '12 Nguyễn Trãi, Hà Nội',
        ], $shipping));
    }

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $order = $this->placeOrderFor(User::factory()->create());

        $this->get(route('admin.orders.index'))->assertRedirect(route('login'));
        $this->get(route('admin.orders.show', $order))->assertRedirect(route('login'));
        $this->patch(route('admin.orders.status', $order), ['status' => 'shipping'])->assertRedirect(route('login'));
    }

    public function test_non_admin_gets_forbidden(): void
    {
        $customer = User::factory()->create();
        $order = $this->placeOrderFor($customer);

        $this->actingAs($customer)->get(route('admin.orders.index'))->assertForbidden();
        $this->actingAs($customer)->get(route('admin.orders.show', $order))->assertForbidden();
        $this->actingAs($customer)
            ->patch(route('admin.orders.status', $order), ['status' => OrderStatus::Shipping->value])
            ->assertForbidden();

        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
    }

    public function test_admin_sees_orders_of_all_users(): void
    {
        $first = $this->placeOrderFor(User::factory()->create());
        $second = $this->placeOrderFor(User::factory()->create());

        $this->actingAs($this->admin())->get(route('admin.orders.index'))
            ->assertOk()
            ->assertSee($first->code)
            ->assertSee($second->code)
            ->assertViewHas('counts', fn ($counts) => $counts[OrderStatus::Pending->value] === 2);
    }

    public function test_admin_can_filter_orders_by_status(): void
    {
        $pending = $this->placeOrderFor(User::factory()->create());
        $shipping = $this->placeOrderFor(User::factory()->create());
        $shipping->update(['status' => OrderStatus::Shipping]);

        $this->actingAs($this->admin())->get(route('admin.orders.index', ['status' => 'shipping']))
            ->assertOk()
            ->assertSee($shipping->code)
            ->assertDontSee($pending->code);
    }

    public function test_admin_can_search_orders_by_code_phone_and_name(): void
    {
        $alice = $this->placeOrderFor(User::factory()->create(), shipping: ['recipient_name' => 'Nguyễn Văn An', 'phone' => '0911111111']);
        $bob = $this->placeOrderFor(User::factory()->create(), shipping: ['recipient_name' => 'Trần Thị Bình', 'phone' => '0922222222']);
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.orders.index', ['q' => $alice->code]))
            ->assertOk()->assertSee($alice->code)->assertDontSee($bob->code);

        $this->actingAs($admin)->get(route('admin.orders.index', ['q' => '0922222222']))
            ->assertOk()->assertSee($bob->code)->assertDontSee($alice->code);

        $this->actingAs($admin)->get(route('admin.orders.index', ['q' => 'Văn An']))
            ->assertOk()->assertSee($alice->code)->assertDontSee($bob->code);
    }

    public function test_admin_can_view_order_detail(): void
    {
        $customer = User::factory()->create(['email' => 'khach@example.com']);
        $order = $this->placeOrderFor($customer, Product::factory()->create(['name' => 'Arduino Uno R3']));

        $this->actingAs($this->admin())->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('Arduino Uno R3')
            ->assertSee('khach@example.com')
            ->assertSee('Chuyển sang Đang giao')
            ->assertSee('Hủy đơn');
    }

    public function test_admin_moves_order_from_pending_to_shipping_to_completed(): void
    {
        $order = $this->placeOrderFor(User::factory()->create());
        $admin = $this->admin();

        $this->actingAs($admin)
            ->patch(route('admin.orders.status', $order), ['status' => OrderStatus::Shipping->value])
            ->assertRedirect()
            ->assertSessionHas('status');
        $this->assertSame(OrderStatus::Shipping, $order->fresh()->status);

        $this->actingAs($admin)
            ->patch(route('admin.orders.status', $order), ['status' => OrderStatus::Completed->value])
            ->assertSessionHas('status');
        $this->assertSame(OrderStatus::Completed, $order->fresh()->status);

        $this->actingAs($admin)->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('Đơn đã đóng');
    }

    public function test_pending_order_cannot_skip_to_completed(): void
    {
        $order = $this->placeOrderFor(User::factory()->create());

        $this->actingAs($this->admin())
            ->patch(route('admin.orders.status', $order), ['status' => OrderStatus::Completed->value])
            ->assertSessionHasErrors('admin');

        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
    }

    public function test_completed_order_cannot_go_back(): void
    {
        $order = $this->placeOrderFor(User::factory()->create());
        $order->update(['status' => OrderStatus::Completed]);
        $admin = $this->admin();

        foreach ([OrderStatus::Pending, OrderStatus::Shipping, OrderStatus::Cancelled] as $target) {
            $this->actingAs($admin)
                ->patch(route('admin.orders.status', $order), ['status' => $target->value])
                ->assertSessionHasErrors('admin');
        }

        $this->assertSame(OrderStatus::Completed, $order->fresh()->status);
    }

    public function test_admin_cancel_restores_stock_only_once(): void
    {
        $product = Product::factory()->create(['stock' => 10]);
        $order = $this->placeOrderFor(User::factory()->create(), $product, 3);
        $order->update(['status' => OrderStatus::Shipping]);
        $this->assertSame(7, $product->fresh()->stock);
        $admin = $this->admin();

        $this->actingAs($admin)
            ->patch(route('admin.orders.status', $order), ['status' => OrderStatus::Cancelled->value])
            ->assertSessionHas('status');
        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame(10, $product->fresh()->stock);

        $this->actingAs($admin)
            ->patch(route('admin.orders.status', $order), ['status' => OrderStatus::Cancelled->value])
            ->assertSessionHasErrors('admin');
        $this->assertSame(10, $product->fresh()->stock);
    }

    public function test_invalid_status_value_is_rejected(): void
    {
        $order = $this->placeOrderFor(User::factory()->create());

        $this->actingAs($this->admin())
            ->patch(route('admin.orders.status', $order), ['status' => 'refunded'])
            ->assertSessionHasErrors('status');

        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
    }
}
