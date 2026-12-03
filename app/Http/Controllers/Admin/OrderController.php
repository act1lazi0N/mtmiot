<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Orders\CancelOrder;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateOrderStatusRequest;
use App\Models\Order;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $status = OrderStatus::tryFrom((string) $request->query('status'));
        $keyword = trim((string) $request->query('q'));

        $orders = Order::query()
            ->withCount('items')
            ->when($status, fn (Builder $query) => $query->where('status', $status))
            ->when($keyword !== '', function (Builder $query) use ($keyword): void {
                $like = '%'.$keyword.'%';
                $query->where(fn (Builder $q) => $q
                    ->where('code', 'like', $like)
                    ->orWhere('phone', 'like', $like)
                    ->orWhere('recipient_name', 'like', $like));
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        // Đếm số đơn theo từng trạng thái bằng một truy vấn GROUP BY.
        $counts = Order::query()
            ->toBase()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($total) => (int) $total);

        return view('admin.orders.index', [
            'orders' => $orders,
            'counts' => $counts,
            'totalCount' => $counts->sum(),
            'status' => $status,
            'keyword' => $keyword,
        ]);
    }

    public function show(Order $order): View
    {
        $order->load(['user', 'items.product.primaryImage']);

        return view('admin.orders.show', compact('order'));
    }

    public function updateStatus(UpdateOrderStatusRequest $request, Order $order, CancelOrder $cancelOrder): RedirectResponse
    {
        $target = $request->targetStatus();

        if ($target === OrderStatus::Cancelled) {
            try {
                $cancelOrder->handle($order);
            } catch (ValidationException $e) {
                return back()->withErrors(['admin' => $e->validator->errors()->first()]);
            }

            return back()->with('status', "Đã hủy đơn {$order->code}.");
        }

        $updated = DB::transaction(function () use ($order, $target): bool {
            // Khóa dòng và đọc lại trạng thái để hai thao tác cùng lúc không chuyển trùng.
            $locked = Order::whereKey($order->getKey())->lockForUpdate()->firstOrFail();

            if (! $locked->status->canTransitionTo($target)) {
                return false;
            }

            $locked->update(['status' => $target]);

            return true;
        });

        if (! $updated) {
            $current = $order->fresh()->status;

            return back()->withErrors([
                'admin' => "Đơn {$order->code} đang “{$current->label()}”, không thể chuyển sang “{$target->label()}”.",
            ]);
        }

        return back()->with('status', "Đơn {$order->code} đã chuyển sang “{$target->label()}”.");
    }
}
