<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Support\Cart;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Tạo đơn COD từ giỏ hàng: kiểm tra lại tồn kho, trừ kho, chụp lại giá, xóa giỏ.
 * Tất cả chạy trong một transaction nên không có trường hợp trừ kho mà không có đơn.
 */
class PlaceOrder
{
    /**
     * @param  array{recipient_name: string, phone: string, address: string, note?: string|null}  $shipping
     *
     * @throws ValidationException
     */
    public function handle(User $user, array $shipping): Order
    {
        return DB::transaction(function () use ($user, $shipping) {
            $cartItems = $user->cartItems()->get();

            if ($cartItems->isEmpty()) {
                throw ValidationException::withMessages(['cart' => 'Giỏ hàng của bạn đang trống.']);
            }

            // Khóa các dòng sản phẩm để hai người đặt cùng lúc không trừ quá tồn kho.
            $products = Product::whereKey($cartItems->pluck('product_id'))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $lines = [];
            foreach ($cartItems as $item) {
                $product = $products->get($item->product_id);

                if (! $product || ! $product->is_active) {
                    throw ValidationException::withMessages(['cart' => 'Có sản phẩm trong giỏ đã ngừng bán. Vui lòng xóa khỏi giỏ.']);
                }
                if ($product->stock < $item->quantity) {
                    throw ValidationException::withMessages([
                        'cart' => "“{$product->name}” chỉ còn {$product->stock} sản phẩm. Vui lòng cập nhật số lượng.",
                    ]);
                }

                $lines[] = [$product, $item->quantity];
            }

            $subtotal = array_sum(array_map(fn (array $line) => $line[0]->price * $line[1], $lines));
            $shippingFee = Cart::shippingFeeFor($subtotal);

            $order = $user->orders()->create([
                'code' => $this->newCode(),
                'recipient_name' => $shipping['recipient_name'],
                'phone' => $shipping['phone'],
                'address' => $shipping['address'],
                'note' => $shipping['note'] ?? null,
                'status' => OrderStatus::Pending,
                'payment_method' => 'cod',
                'subtotal' => $subtotal,
                'shipping_fee' => $shippingFee,
                'total' => $subtotal + $shippingFee,
            ]);

            foreach ($lines as [$product, $quantity]) {
                $order->items()->create([
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'product_sku' => $product->sku,
                    'unit_price' => $product->price,
                    'quantity' => $quantity,
                    'line_total' => $product->price * $quantity,
                ]);
                $product->decrement('stock', $quantity);
            }

            $user->cartItems()->delete();

            // Lần sau đặt hàng được điền sẵn số điện thoại và địa chỉ.
            $user->fill(['phone' => $shipping['phone'], 'address' => $shipping['address']])->save();

            return $order;
        });
    }

    /**
     * Mã đơn dạng MTM-251125-7KQ2, dễ đọc khi khách gọi hỏi đơn.
     * Bỏ các ký tự dễ nhầm khi đọc qua điện thoại: I/1, O/0.
     */
    private function newCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

        do {
            $suffix = '';
            for ($i = 0; $i < 4; $i++) {
                $suffix .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $code = 'MTM-'.now()->format('ymd').'-'.$suffix;
        } while (Order::where('code', $code)->exists());

        return $code;
    }
}
