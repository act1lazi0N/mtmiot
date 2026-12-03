<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Hủy đơn và hoàn lại tồn kho. Dùng cho cả khách (đơn đang chờ xử lý) và admin.
 */
class CancelOrder
{
    /**
     * @throws ValidationException
     */
    public function handle(Order $order): Order
    {
        return DB::transaction(function () use ($order) {
            // Đọc lại đơn có khóa để hai lần bấm hủy liên tiếp không hoàn kho hai lần.
            $order = Order::whereKey($order->getKey())->lockForUpdate()->firstOrFail();

            if (! $order->status->canTransitionTo(OrderStatus::Cancelled)) {
                throw ValidationException::withMessages([
                    'order' => "Đơn hàng đang ở trạng thái “{$order->status->label()}”, không thể hủy.",
                ]);
            }

            foreach ($order->items as $item) {
                if ($item->product_id) {
                    Product::withTrashed()->whereKey($item->product_id)->increment('stock', $item->quantity);
                }
            }

            $order->update(['status' => OrderStatus::Cancelled]);

            return $order;
        });
    }
}
