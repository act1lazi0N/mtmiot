<?php

namespace App\Support;

use App\Models\CartItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/**
 * Tính toán giỏ hàng của một người dùng: tạm tính, phí ship, tổng tiền.
 */
class Cart
{
    /**
     * @param  Collection<int, CartItem>  $items
     */
    public function __construct(public readonly Collection $items) {}

    public static function for(User $user): self
    {
        return new self(
            $user->cartItems()
                ->with(['product' => fn ($query) => $query->withTrashed()->with('primaryImage')])
                ->oldest('id')
                ->get(),
        );
    }

    public function isEmpty(): bool
    {
        return $this->items->isEmpty();
    }

    public function count(): int
    {
        return (int) $this->items->sum('quantity');
    }

    public function subtotal(): int
    {
        return (int) $this->items->sum(fn (CartItem $item) => $item->lineTotal());
    }

    public function shippingFee(): int
    {
        return self::shippingFeeFor($this->subtotal());
    }

    public function total(): int
    {
        return $this->subtotal() + $this->shippingFee();
    }

    public static function shippingFeeFor(int $subtotal): int
    {
        return $subtotal >= config('shop.free_shipping_from') ? 0 : config('shop.shipping_fee');
    }

    /**
     * Những dòng không thể đặt hàng: sản phẩm đã ẩn/xóa, hết hàng hoặc vượt tồn kho.
     *
     * @return Collection<int, CartItem>
     */
    public function unavailableItems(): Collection
    {
        return $this->items->filter(fn (CartItem $item) => ! $item->isPurchasable());
    }
}
