<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'product_id', 'quantity'])]
class CartItem extends Model
{
    protected function casts(): array
    {
        return ['quantity' => 'integer'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function lineTotal(): int
    {
        return $this->product->price * $this->quantity;
    }

    /** Sản phẩm còn bán và còn đủ hàng cho số lượng trong giỏ. */
    public function isPurchasable(): bool
    {
        $product = $this->product;

        return $product !== null
            && ! $product->trashed()
            && $product->is_active
            && $product->stock >= $this->quantity;
    }
}
