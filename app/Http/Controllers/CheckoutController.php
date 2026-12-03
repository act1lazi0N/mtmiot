<?php

namespace App\Http\Controllers;

use App\Actions\Orders\PlaceOrder;
use App\Http\Requests\CheckoutRequest;
use App\Support\Cart;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        $cart = Cart::for($request->user());

        if ($cart->isEmpty()) {
            return redirect()->route('cart.index')->with('status', 'Giỏ hàng đang trống, hãy chọn sản phẩm trước.');
        }

        return view('checkout.create', [
            'cart' => $cart,
            'user' => $request->user(),
        ]);
    }

    public function store(CheckoutRequest $request, PlaceOrder $placeOrder): RedirectResponse
    {
        $order = $placeOrder->handle($request->user(), $request->validated());

        return redirect()
            ->route('orders.show', $order)
            ->with('status', "Đặt hàng thành công! Mã đơn của bạn là {$order->code}.");
    }
}
