<x-layouts.app title="Đặt hàng">
    <nav class="text-sm text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('cart.index') }}" class="hover:text-brand-700">Giỏ hàng</a>
        <span class="mx-1">/</span>
        <span class="text-slate-800">Đặt hàng</span>
    </nav>
    <h1 class="mt-3 text-2xl font-bold">Thông tin giao hàng</h1>

    <form method="POST" action="{{ route('checkout.store') }}" class="mt-6 grid gap-6 lg:grid-cols-3">
        @csrf

        <div class="space-y-4 rounded-md border border-slate-200 bg-white p-5 lg:col-span-2">
            <div>
                <label for="recipient_name" class="form-label">Người nhận</label>
                <input id="recipient_name" type="text" name="recipient_name" value="{{ old('recipient_name', $user->name) }}" required maxlength="100" autocomplete="name"
                       class="form-input" @error('recipient_name') aria-invalid="true" aria-describedby="recipient_name-error" @enderror>
                @error('recipient_name')
                    <p id="recipient_name-error" class="form-error">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="phone" class="form-label">Số điện thoại</label>
                <input id="phone" type="tel" name="phone" value="{{ old('phone', $user->phone) }}" required autocomplete="tel" placeholder="0912345678"
                       class="form-input" @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror>
                @error('phone')
                    <p id="phone-error" class="form-error">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="address" class="form-label">Địa chỉ nhận hàng</label>
                <input id="address" type="text" name="address" value="{{ old('address', $user->address) }}" required maxlength="255" autocomplete="street-address"
                       placeholder="Số nhà, đường, phường/xã, quận/huyện, tỉnh/thành"
                       class="form-input" @error('address') aria-invalid="true" aria-describedby="address-error" @enderror>
                @error('address')
                    <p id="address-error" class="form-error">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="note" class="form-label">Ghi chú <span class="font-normal text-slate-500">(không bắt buộc)</span></label>
                <textarea id="note" name="note" rows="3" maxlength="500" class="form-input"
                          @error('note') aria-invalid="true" aria-describedby="note-error" @enderror>{{ old('note') }}</textarea>
                @error('note')
                    <p id="note-error" class="form-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="rounded-lg bg-slate-50 p-4 text-sm">
                <p class="font-medium">Phương thức thanh toán</p>
                <p class="mt-1 text-slate-600">Thanh toán khi nhận hàng (COD).</p>
            </div>
        </div>

        <aside class="h-fit rounded-md border border-slate-200 bg-white p-5">
            <h2 class="font-semibold">Đơn hàng ({{ $cart->count() }} sản phẩm)</h2>
            <ul class="mt-4 space-y-3 text-sm">
                @foreach ($cart->items as $item)
                    <li class="flex justify-between gap-3">
                        <span class="line-clamp-2">{{ $item->product->name }} <span class="text-slate-500">× {{ $item->quantity }}</span></span>
                        <x-price :value="$item->lineTotal()" class="shrink-0" />
                    </li>
                @endforeach
            </ul>
            <x-order-summary :subtotal="$cart->subtotal()" :shipping-fee="$cart->shippingFee()" :total="$cart->total()" class="mt-4 border-t border-slate-100 pt-4" />

            @if ($cart->unavailableItems()->isNotEmpty())
                <p class="mt-4 text-sm text-red-600">Một số sản phẩm không còn đủ hàng. <a href="{{ route('cart.index') }}" class="underline">Quay lại giỏ hàng</a> để cập nhật.</p>
                <button type="submit" class="btn-primary mt-4 w-full" disabled>Đặt hàng</button>
            @else
                <button type="submit" class="btn-primary mt-4 w-full">Đặt hàng</button>
            @endif
        </aside>
    </form>
</x-layouts.app>
