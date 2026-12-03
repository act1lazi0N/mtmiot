<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\Product;
use App\Support\Cart;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index(Request $request): View
    {
        return view('cart.index', ['cart' => Cart::for($request->user())]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer'],
            'quantity' => ['required', 'integer', 'min:1', 'max:'.config('shop.max_quantity_per_item')],
        ]);

        $product = Product::active()->findOrFail($validated['product_id']);

        if (! $product->isInStock()) {
            return back()->withErrors(['quantity' => 'Sản phẩm này đã hết hàng.']);
        }

        $item = $request->user()->cartItems()->firstOrNew(['product_id' => $product->id]);
        $wanted = $item->quantity + $validated['quantity'];
        $item->quantity = min($wanted, $product->stock, config('shop.max_quantity_per_item'));
        $item->save();

        $message = $item->quantity < $wanted
            ? "Kho chỉ còn {$product->stock} sản phẩm, giỏ hàng đã được đặt ở mức tối đa {$item->quantity}."
            : 'Đã thêm “'.$product->name.'” vào giỏ hàng.';

        return back()->with('status', $message);
    }

    public function update(Request $request, CartItem $cartItem): RedirectResponse
    {
        $this->ensureOwnedBy($request, $cartItem);

        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:'.config('shop.max_quantity_per_item')],
        ]);

        $stock = $cartItem->product?->stock ?? 0;
        if ($validated['quantity'] > $stock) {
            return back()->withErrors(['cart' => "“{$cartItem->product?->name}” chỉ còn {$stock} sản phẩm."]);
        }

        $cartItem->update(['quantity' => $validated['quantity']]);

        return back()->with('status', 'Đã cập nhật số lượng.');
    }

    public function destroy(Request $request, CartItem $cartItem): RedirectResponse
    {
        $this->ensureOwnedBy($request, $cartItem);

        $cartItem->delete();

        return back()->with('status', 'Đã xóa sản phẩm khỏi giỏ hàng.');
    }

    /** Trả 404 (không phải 403) để không lộ việc dòng giỏ hàng của người khác có tồn tại. */
    private function ensureOwnedBy(Request $request, CartItem $cartItem): void
    {
        abort_unless($cartItem->user_id === $request->user()->id, 404);
    }
}
