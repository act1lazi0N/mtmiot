<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    /** @var array{recipient_name: string, phone: string, address: string, note: string} */
    private array $shipping = [
        'recipient_name' => 'Trần Thị B',
        'phone' => '0912 345 678',
        'address' => '12 Nguyễn Trãi, Quận 1, TP.HCM',
        'note' => 'Giao giờ hành chính',
    ];

    public function test_empty_cart_redirects_back_to_cart_page(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('checkout.create'))
            ->assertRedirect(route('cart.index'));
    }

    public function test_placing_an_order_snapshots_prices_decrements_stock_and_clears_cart(): void
    {
        $user = User::factory()->create();
        $esp = Product::factory()->create(['price' => 120_000, 'stock' => 10, 'sku' => 'ESP-01']);
        $relay = Product::factory()->create(['price' => 25_000, 'stock' => 5]);
        $user->cartItems()->create(['product_id' => $esp->id, 'quantity' => 2]);
        $user->cartItems()->create(['product_id' => $relay->id, 'quantity' => 1]);

        $response = $this->actingAs($user)->post(route('checkout.store'), $this->shipping);

        $order = Order::firstOrFail();
        $response->assertRedirect(route('orders.show', $order));

        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertSame('0912345678', $order->phone);
        $this->assertSame(265_000, $order->subtotal);
        $this->assertSame(30_000, $order->shipping_fee);
        $this->assertSame(295_000, $order->total);
        $this->assertMatchesRegularExpression('/^MTM-\d{6}-[A-Z0-9]{4}$/', $order->code);

        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id, 'product_name' => $esp->name, 'product_sku' => 'ESP-01',
            'unit_price' => 120_000, 'quantity' => 2, 'line_total' => 240_000,
        ]);
        $this->assertSame(8, $esp->fresh()->stock);
        $this->assertSame(4, $relay->fresh()->stock);
        $this->assertDatabaseCount('cart_items', 0);
        $this->assertSame('0912345678', $user->fresh()->phone);
    }

    public function test_orders_from_free_shipping_threshold_have_no_shipping_fee(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['price' => 500_000, 'stock' => 5]);
        $user->cartItems()->create(['product_id' => $product->id, 'quantity' => 1]);

        $this->actingAs($user)->post(route('checkout.store'), $this->shipping);

        $this->assertSame(0, Order::firstOrFail()->shipping_fee);
    }

    public function test_order_is_rejected_when_stock_dropped_below_cart_quantity(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 5]);
        $user->cartItems()->create(['product_id' => $product->id, 'quantity' => 3]);
        $product->update(['stock' => 2]); // người khác vừa mua mất

        $this->actingAs($user)->post(route('checkout.store'), $this->shipping)
            ->assertSessionHasErrors('cart');

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(2, $product->fresh()->stock);
        $this->assertDatabaseCount('cart_items', 1);
    }

    public function test_shipping_information_is_validated(): void
    {
        $user = User::factory()->create();
        $user->cartItems()->create(['product_id' => Product::factory()->create()->id, 'quantity' => 1]);

        $this->actingAs($user)
            ->post(route('checkout.store'), ['recipient_name' => '', 'phone' => '12345', 'address' => ''])
            ->assertSessionHasErrors(['recipient_name', 'phone', 'address']);

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_checkout_page_prefills_saved_phone_and_address(): void
    {
        $user = User::factory()->create(['phone' => '0987654321', 'address' => '1 Lê Lợi, Huế']);
        $user->cartItems()->create(['product_id' => Product::factory()->create()->id, 'quantity' => 1]);

        $this->actingAs($user)->get(route('checkout.create'))
            ->assertOk()
            ->assertSee('0987654321')
            ->assertSee('1 Lê Lợi, Huế');
    }
}
