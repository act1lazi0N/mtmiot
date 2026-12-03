<x-layouts.admin :title="'Đơn '.$order->code">
    <nav class="text-sm text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('admin.orders.index') }}" class="hover:text-brand-700">Đơn hàng</a>
        <span class="mx-1">/</span>
        <span class="text-slate-800">{{ $order->code }}</span>
    </nav>

    <div class="flex flex-wrap items-center gap-3">
        <h2 class="text-2xl font-bold">Đơn {{ $order->code }}</h2>
        <x-order-status :status="$order->status" />
        <span class="text-sm text-slate-500">Đặt lúc {{ $order->created_at->format('H:i d/m/Y') }}</span>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <section class="rounded-xl border border-slate-200 bg-white lg:col-span-2" aria-labelledby="items-heading">
            <h3 id="items-heading" class="border-b border-slate-100 px-5 py-4 font-semibold">Sản phẩm</h3>
            <ul class="divide-y divide-slate-100">
                @foreach ($order->items as $item)
                    <li class="flex gap-4 px-5 py-4">
                        <x-product-image :src="$item->product?->imageUrl()" :alt="$item->product_name" class="size-16 shrink-0 rounded-lg border border-slate-100" />
                        <div class="min-w-0 flex-1">
                            {{-- Tên và giá lấy theo lúc đặt hàng --}}
                            @if ($item->product && ! $item->product->trashed())
                                <a href="{{ route('admin.products.edit', $item->product) }}" class="line-clamp-2 text-sm font-medium hover:text-brand-700">{{ $item->product_name }}</a>
                            @else
                                <span class="line-clamp-2 text-sm font-medium">{{ $item->product_name }}</span>
                                <span class="text-xs text-slate-400">Sản phẩm đã xóa</span>
                            @endif
                            <p class="mt-1 text-xs text-slate-500">
                                <x-price :value="$item->unit_price" /> × {{ $item->quantity }}
                                @if ($item->product_sku) · Mã {{ $item->product_sku }} @endif
                            </p>
                        </div>
                        <x-price :value="$item->line_total" class="shrink-0 text-sm font-semibold" />
                    </li>
                @endforeach
            </ul>
        </section>

        <div class="space-y-6">
            <section class="rounded-xl border border-slate-200 bg-white p-5" aria-labelledby="status-heading">
                <h3 id="status-heading" class="font-semibold">Xử lý đơn</h3>
                @if ($order->status->nextStatuses() === [])
                    <p class="mt-3 text-sm text-slate-600">Đơn đã đóng, không đổi trạng thái được nữa.</p>
                @else
                    <div class="mt-3 flex flex-wrap gap-2">
                        @foreach ($order->status->nextStatuses() as $next)
                            @if ($next === \App\Enums\OrderStatus::Cancelled)
                                <form method="POST" action="{{ route('admin.orders.status', $order) }}" onsubmit="return confirm('Hủy đơn {{ $order->code }}? Tồn kho sẽ được hoàn lại.')">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="{{ $next->value }}">
                                    <button type="submit" class="btn-secondary text-red-600">Hủy đơn</button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('admin.orders.status', $order) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="{{ $next->value }}">
                                    <button type="submit" class="btn-primary">
                                        {{ $next === \App\Enums\OrderStatus::Completed ? 'Hoàn tất' : 'Chuyển sang '.$next->label() }}
                                    </button>
                                </form>
                            @endif
                        @endforeach
                    </div>
                    @error('status')
                        <p class="form-error mt-2">{{ $message }}</p>
                    @enderror
                @endif
            </section>

            <section class="rounded-xl border border-slate-200 bg-white p-5" aria-labelledby="account-heading">
                <h3 id="account-heading" class="font-semibold">Tài khoản đặt</h3>
                @if ($order->user)
                    <dl class="mt-3 space-y-1 text-sm">
                        <div><dt class="sr-only">Tên</dt><dd class="font-medium">{{ $order->user->name }}</dd></div>
                        <div><dt class="sr-only">Email</dt><dd class="text-slate-600">{{ $order->user->email }}</dd></div>
                    </dl>
                @else
                    <p class="mt-3 text-sm text-slate-500">Tài khoản không còn tồn tại.</p>
                @endif
            </section>

            <section class="rounded-xl border border-slate-200 bg-white p-5" aria-labelledby="shipping-heading">
                <h3 id="shipping-heading" class="font-semibold">Giao đến</h3>
                <dl class="mt-3 space-y-1 text-sm">
                    <div><dt class="sr-only">Người nhận</dt><dd class="font-medium">{{ $order->recipient_name }}</dd></div>
                    <div><dt class="sr-only">Số điện thoại</dt><dd>{{ $order->phone }}</dd></div>
                    <div><dt class="sr-only">Địa chỉ</dt><dd class="text-slate-600">{{ $order->address }}</dd></div>
                    @if ($order->note)
                        <div class="pt-2"><dt class="text-slate-500">Ghi chú</dt><dd>{{ $order->note }}</dd></div>
                    @endif
                </dl>
            </section>

            <section class="rounded-xl border border-slate-200 bg-white p-5" aria-labelledby="payment-heading">
                <h3 id="payment-heading" class="font-semibold">Thanh toán khi nhận hàng</h3>
                <x-order-summary :subtotal="$order->subtotal" :shipping-fee="$order->shipping_fee" :total="$order->total" class="mt-3" />
            </section>
        </div>
    </div>
</x-layouts.admin>
