<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

/**
 * Trang thống kê. Doanh thu chỉ tính đơn đã hoàn tất.
 */
class DashboardController extends Controller
{
    /** Số ngày hiển thị trên biểu đồ doanh thu. */
    private const CHART_DAYS = 30;

    /** Ngưỡng tồn kho được coi là sắp hết. */
    private const LOW_STOCK = 5;

    public function __invoke(): View
    {
        $completed = Order::query()->where('status', OrderStatus::Completed);

        $statusCounts = Order::query()
            ->toBase()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $lowStockQuery = Product::query()->active()->where('stock', '<=', self::LOW_STOCK);

        return view('admin.dashboard', [
            'revenueThisMonth' => (int) (clone $completed)->where('created_at', '>=', now()->startOfMonth())->sum('total'),
            'revenueAllTime' => (int) (clone $completed)->sum('total'),
            'statusCounts' => collect(OrderStatus::cases())
                ->mapWithKeys(fn (OrderStatus $status) => [$status->value => (int) ($statusCounts[$status->value] ?? 0)]),
            'customerCount' => User::query()->where('role', UserRole::Customer)->count(),
            'lowStockCount' => (clone $lowStockQuery)->count(),
            'lowStockProducts' => $lowStockQuery->orderBy('stock')->orderBy('name')->limit(10)->get(['id', 'name', 'slug', 'sku', 'stock']),
            'dailyRevenue' => $this->dailyRevenue(),
            'topProducts' => $this->topProducts(),
            'recentOrders' => Order::query()->latest('id')->limit(5)->get(),
        ]);
    }

    /**
     * Doanh thu theo ngày trong 30 ngày gần nhất; ngày không có đơn = 0.
     *
     * @return Collection<string, int> khóa là ngày dạng Y-m-d
     */
    private function dailyRevenue(): Collection
    {
        $start = today()->subDays(self::CHART_DAYS - 1);

        // DATE() chạy được trên cả MySQL/MariaDB và SQLite.
        $totals = Order::query()
            ->toBase()
            ->where('status', OrderStatus::Completed->value)
            ->where('created_at', '>=', $start)
            ->selectRaw('DATE(created_at) as day, SUM(total) as revenue')
            ->groupByRaw('DATE(created_at)')
            ->pluck('revenue', 'day');

        return collect(range(0, self::CHART_DAYS - 1))
            ->mapWithKeys(function (int $offset) use ($start, $totals) {
                $day = $start->copy()->addDays($offset)->toDateString();

                return [$day => (int) ($totals[$day] ?? 0)];
            });
    }

    /**
     * 5 sản phẩm bán chạy nhất (theo số lượng) trong các đơn đã hoàn tất.
     * Gom theo tên đã chụp lại trong đơn nên sản phẩm đã xóa vẫn được tính.
     *
     * @return Collection<int, object{product_name: string, quantity: int, revenue: int}>
     */
    private function topProducts(): Collection
    {
        return OrderItem::query()
            ->toBase()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.status', OrderStatus::Completed->value)
            ->selectRaw('order_items.product_name, SUM(order_items.quantity) as quantity, SUM(order_items.line_total) as revenue')
            ->groupBy('order_items.product_name')
            ->orderByDesc('quantity')
            ->orderByDesc('revenue')
            ->limit(5)
            ->get()
            ->map(fn (object $row) => (object) [
                'product_name' => $row->product_name,
                'quantity' => (int) $row->quantity,
                'revenue' => (int) $row->revenue,
            ]);
    }
}
