<?php

namespace Tests\Feature\Admin;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DemoOrderSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo(Carbon::parse('2026-11-20 15:00:00'));
        $this->admin = User::factory()->admin()->create();
    }

    /**
     * Tạo đơn trực tiếp (không qua giỏ hàng) với ngày đặt cố định.
     *
     * @param  list<array{0: Product, 1: int}>  $lines
     */
    private function makeOrder(OrderStatus $status, string $createdAt, array $lines, int $shippingFee = 30_000): Order
    {
        $subtotal = array_sum(array_map(fn (array $line) => $line[0]->price * $line[1], $lines));

        $order = new Order([
            'code' => 'MTM-TEST-'.(Order::count() + 1),
            'user_id' => User::factory()->create()->id,
            'recipient_name' => 'Người Nhận '.(Order::count() + 1),
            'phone' => '0912345678',
            'address' => '12 Nguyễn Trãi, Hà Nội',
            'status' => $status,
            'payment_method' => 'cod',
            'subtotal' => $subtotal,
            'shipping_fee' => $shippingFee,
            'total' => $subtotal + $shippingFee,
        ]);
        $order->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->save();

        foreach ($lines as [$product, $quantity]) {
            $order->items()->create([
                'product_id' => $product->id,
                'product_name' => $product->name,
                'product_sku' => $product->sku,
                'unit_price' => $product->price,
                'quantity' => $quantity,
                'line_total' => $product->price * $quantity,
            ]);
        }

        return $order;
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }

    public function test_customer_gets_403(): void
    {
        $this->actingAs(User::factory()->create())->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_empty_dashboard_renders(): void
    {
        $this->actingAs($this->admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Chưa có đơn hàng.')
            ->assertViewHas('revenueAllTime', 0)
            ->assertViewHas('dailyRevenue', fn ($daily) => $daily->count() === 30 && $daily->sum() === 0);
    }

    public function test_revenue_counts_only_completed_orders(): void
    {
        $product = Product::factory()->create(['price' => 100_000, 'stock' => 50]);

        $this->makeOrder(OrderStatus::Completed, '2026-11-18 09:00:00', [[$product, 2]]);   // 230.000, tháng này
        $this->makeOrder(OrderStatus::Completed, '2026-10-28 10:00:00', [[$product, 1]]);   // 130.000, tháng trước, trong 30 ngày
        $this->makeOrder(OrderStatus::Completed, '2026-10-05 10:00:00', [[$product, 6]], 0); // 600.000, ngoài 30 ngày
        $this->makeOrder(OrderStatus::Pending, '2026-11-19 09:00:00', [[$product, 3]]);
        $this->makeOrder(OrderStatus::Shipping, '2026-11-19 10:00:00', [[$product, 4]]);
        $this->makeOrder(OrderStatus::Cancelled, '2026-11-18 11:00:00', [[$product, 5]]);

        $response = $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertOk();

        $response->assertViewHas('revenueThisMonth', 230_000)
            ->assertViewHas('revenueAllTime', 960_000)
            ->assertSee('230.000₫')
            ->assertSee('960.000₫')
            ->assertViewHas('statusCounts', fn ($counts) => $counts->all() === [
                'pending' => 1, 'shipping' => 1, 'completed' => 3, 'cancelled' => 1,
            ])
            ->assertViewHas('dailyRevenue', function ($daily) {
                return $daily->count() === 30
                    && $daily->keys()->first() === '2026-10-22'
                    && $daily->keys()->last() === '2026-11-20'
                    && $daily['2026-11-18'] === 230_000
                    && $daily['2026-10-28'] === 130_000
                    && $daily['2026-11-19'] === 0
                    && $daily->sum() === 360_000;
            });
    }

    public function test_top_products_use_completed_order_items(): void
    {
        $sensor = Product::factory()->create(['name' => 'Cảm biến DHT22', 'price' => 50_000]);
        $board = Product::factory()->create(['name' => 'ESP32 DevKit', 'price' => 120_000]);
        $relay = Product::factory()->create(['name' => 'Relay hủy nhiều', 'price' => 20_000]);

        $this->makeOrder(OrderStatus::Completed, '2026-11-10 09:00:00', [[$sensor, 3], [$board, 1]]);
        $this->makeOrder(OrderStatus::Completed, '2026-11-12 09:00:00', [[$sensor, 2]]);
        $this->makeOrder(OrderStatus::Cancelled, '2026-11-12 10:00:00', [[$relay, 50]]);

        // Sản phẩm bị xóa sau khi bán vẫn được tính theo tên đã chụp lại.
        $board->delete();

        $this->actingAs($this->admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Cảm biến DHT22')
            ->assertSee('ESP32 DevKit')
            ->assertDontSee('Relay hủy nhiều')
            ->assertViewHas('topProducts', function ($top) {
                return $top->count() === 2
                    && $top[0]->product_name === 'Cảm biến DHT22'
                    && $top[0]->quantity === 5
                    && $top[0]->revenue === 250_000
                    && $top[1]->product_name === 'ESP32 DevKit';
            });
    }

    public function test_low_stock_lists_only_active_products_at_or_below_threshold(): void
    {
        $low = Product::factory()->create(['name' => 'Module sắp hết', 'stock' => 3]);
        $empty = Product::factory()->outOfStock()->create(['name' => 'Module hết sạch']);
        Product::factory()->create(['name' => 'Module còn nhiều', 'stock' => 6]);
        Product::factory()->inactive()->create(['name' => 'Module đã ẩn', 'stock' => 1]);

        $this->actingAs($this->admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('lowStockCount', 2)
            ->assertSee('Module sắp hết')
            ->assertSee(route('admin.products.edit', $low))
            ->assertSee(route('admin.products.edit', $empty))
            ->assertDontSee('Module còn nhiều')
            ->assertDontSee('Module đã ẩn');
    }

    public function test_recent_orders_link_to_admin_order_page(): void
    {
        $product = Product::factory()->create();
        $orders = collect(range(1, 6))
            ->map(fn (int $day) => $this->makeOrder(OrderStatus::Pending, "2026-11-0{$day} 09:00:00", [[$product, 1]]));

        $response = $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertOk();

        foreach ($orders->slice(1) as $order) {
            $response->assertSee(route('admin.orders.show', $order));
        }
        $response->assertDontSee(route('admin.orders.show', $orders->first()));
    }

    public function test_customer_count_excludes_admins(): void
    {
        User::factory()->count(3)->create();
        User::factory()->admin()->create();

        $this->actingAs($this->admin)->get(route('admin.dashboard'))
            ->assertViewHas('customerCount', 3);
    }

    public function test_demo_order_seeder_creates_consistent_history_without_touching_stock(): void
    {
        User::factory()->create(['email' => 'khach@mtmiot.test']);
        $products = Product::factory()->count(8)->create();
        Product::factory()->inactive()->create();
        $stockBefore = Product::pluck('stock', 'id')->all();

        $this->seed(DemoOrderSeeder::class);

        $this->assertSame(40, Order::count());
        $this->assertSame($stockBefore, Product::pluck('stock', 'id')->all());
        $this->assertSame(5, Order::distinct()->count('user_id'));
        $this->assertSame(40, Order::distinct()->count('code'));

        $statuses = Order::all()->countBy(fn (Order $order) => $order->status->value)->all();
        $this->assertSame(['cancelled' => 4, 'completed' => 24, 'pending' => 6, 'shipping' => 6], collect($statuses)->sortKeys()->all());

        Order::with('items')->get()->each(function (Order $order) use ($products) {
            $this->assertMatchesRegularExpression('/^MTM-\d{6}-[A-HJ-NP-Z2-9]{4}$/', $order->code);
            $this->assertSame($order->created_at->format('ymd'), substr($order->code, 4, 6));
            $this->assertTrue($order->created_at->between(now()->subDays(30), now()));
            $this->assertSame($order->subtotal + $order->shipping_fee, $order->total);
            $this->assertSame($order->subtotal, $order->items->sum('line_total'));
            $this->assertGreaterThanOrEqual(1, $order->items->count());
            $this->assertLessThanOrEqual(4, $order->items->count());

            foreach ($order->items as $item) {
                $this->assertContains($item->product_id, $products->pluck('id')->all());
                $this->assertSame($item->unit_price * $item->quantity, $item->line_total);
                $this->assertTrue($item->quantity >= 1 && $item->quantity <= 3);
            }
        });

        // Chạy lại không nhân đôi.
        $this->seed(DemoOrderSeeder::class);
        $this->assertSame(40, Order::count());
    }

    public function test_demo_order_seeder_is_deterministic(): void
    {
        Product::factory()->count(5)->create();

        $this->seed(DemoOrderSeeder::class);
        $first = Order::orderBy('id')->get(['code', 'total', 'status'])->toArray();

        Order::query()->each(fn (Order $order) => $order->delete());
        $this->seed(DemoOrderSeeder::class);

        $this->assertSame($first, Order::orderBy('id')->get(['code', 'total', 'status'])->toArray());
    }

    public function test_demo_order_seeder_does_nothing_without_products(): void
    {
        Product::factory()->inactive()->create();

        $this->seed(DemoOrderSeeder::class);

        $this->assertSame(0, Order::count());
    }
}
