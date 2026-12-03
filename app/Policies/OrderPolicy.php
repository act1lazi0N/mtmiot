<?php

namespace App\Policies;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    /** Khách chỉ xem được đơn của mình; admin xem được mọi đơn. */
    public function view(User $user, Order $order): bool
    {
        return $user->isAdmin() || $order->user_id === $user->id;
    }

    /** Khách tự hủy được đơn của mình khi đơn còn ở trạng thái chờ xử lý. */
    public function cancel(User $user, Order $order): bool
    {
        return $order->user_id === $user->id && $order->status === OrderStatus::Pending;
    }
}
