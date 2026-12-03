<x-layouts.app title="Giỏ hàng">
    <h1 class="text-2xl font-bold">Giỏ hàng</h1>

    @error('quantity')
        <p class="mt-3 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">{{ $message }}</p>
    @enderror

    @if ($cart->isEmpty())
        <div class="mt-6 rounded-md border border-dashed border-slate-300 bg-white p-10 text-center">
            <p class="font-medium">Giỏ hàng đang trống.</p>
            <a href="{{ route('products.index') }}" class="btn-primary mt-4">Xem sản phẩm</a>
        </div>
    @else
        <div class="mt-6 grid gap-6 lg:grid-cols-3">
            <ul class="divide-y divide-slate-100 rounded-md border border-slate-200 bg-white lg:col-span-2">
                @foreach ($cart->items as $item)
                    @php($product = $item->product)
                    <li class="flex gap-4 p-4">
                        <x-product-image :src="$product->imageUrl()" :alt="$product->name" class="size-20 shrink-0 rounded-lg border border-slate-100" />

                        <div class="flex min-w-0 flex-1 flex-col gap-2">
                            <div class="flex justify-between gap-3">
                                @if ($product->is_active && ! $product->trashed())
                                    <a href="{{ route('products.show', $product) }}" class="line-clamp-2 text-sm font-medium hover:text-brand-700">{{ $product->name }}</a>
                                @else
                                    <span class="line-clamp-2 text-sm font-medium text-slate-500">{{ $product->name }}</span>
                                @endif
                                <x-price :value="$item->lineTotal()" class="shrink-0 font-semibold" />
                            </div>
                            <p class="text-xs text-slate-500">Đơn giá <x-price :value="$product->price" /></p>

                            @unless ($item->isPurchasable())
                                <p class="text-xs font-medium text-red-600">
                                    @if (! $product->is_active || $product->trashed())
                                        Sản phẩm đã ngừng bán, vui lòng xóa khỏi giỏ.
                                    @elseif (! $product->isInStock())
                                        Sản phẩm đã hết hàng.
                                    @else
                                        Chỉ còn {{ $product->stock }} sản phẩm, vui lòng giảm số lượng.
                                    @endif
                                </p>
                            @endunless

                            <div class="flex flex-wrap items-center gap-3">
                                <form method="POST" action="{{ route('cart.update', $item) }}" class="flex items-center gap-2">
                                    @csrf
                                    @method('PATCH')
                                    <label for="qty-{{ $item->id }}" class="sr-only">Số lượng</label>
                                    <input id="qty-{{ $item->id }}" type="number" name="quantity" min="1"
                                           max="{{ config('shop.max_quantity_per_item') }}" value="{{ $item->quantity }}" class="form-input w-20 py-1.5">
                                    <button type="submit" class="btn-secondary px-3 py-1.5">Cập nhật</button>
                                </form>
                                <form method="POST" action="{{ route('cart.destroy', $item) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-sm text-red-600 hover:underline">Xóa</button>
                                </form>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>

            <aside class="h-fit rounded-md border border-slate-200 bg-white p-5">
                <h2 class="font-semibold">Tóm tắt</h2>
                <x-order-summary :subtotal="$cart->subtotal()" :shipping-fee="$cart->shippingFee()" :total="$cart->total()" class="mt-4" />

                @if ($cart->unavailableItems()->isNotEmpty())
                    <p class="mt-4 text-sm text-red-600">Hãy xử lý các sản phẩm được đánh dấu đỏ trước khi đặt hàng.</p>
                    <button type="button" class="btn-primary mt-4 w-full" disabled>Tiến hành đặt hàng</button>
                @else
                    <a href="{{ route('checkout.create') }}" class="btn-primary mt-4 w-full">Tiến hành đặt hàng</a>
                @endif
                <a href="{{ route('products.index') }}" class="mt-3 block text-center text-sm text-brand-700 hover:underline">Tiếp tục mua sắm</a>
            </aside>
        </div>
    @endif
</x-layouts.app>
