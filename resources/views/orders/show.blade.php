<x-layouts.app :title="'Đơn '.$order->code">
    <nav class="text-sm text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('orders.index') }}" class="hover:text-brand-700">Đơn hàng của tôi</a>
        <span class="mx-1">/</span>
        <span class="text-slate-800">{{ $order->code }}</span>
    </nav>

    <div class="mt-3 flex flex-wrap items-center gap-3">
        <h1 class="text-2xl font-bold">Đơn {{ $order->code }}</h1>
        <x-order-status :status="$order->status" />
        <span class="text-sm text-slate-500">Đặt lúc {{ $order->created_at->format('H:i d/m/Y') }}</span>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <section class="rounded-md border border-slate-200 bg-white lg:col-span-2" aria-labelledby="items-heading">
            <h2 id="items-heading" class="border-b border-slate-100 px-5 py-4 font-semibold">Sản phẩm</h2>
            <ul class="divide-y divide-slate-100">
                @foreach ($order->items as $item)
                    <li class="flex gap-4 px-5 py-4">
                        <x-product-image :src="$item->product?->imageUrl()" :alt="$item->product_name" class="size-16 shrink-0 rounded-lg border border-slate-100" />
                        <div class="min-w-0 flex-1">
                            {{-- Hiển thị tên đã lưu lúc đặt, vì sản phẩm có thể đã đổi tên hoặc bị xóa --}}
                            @if ($item->product && $item->product->is_active && ! $item->product->trashed())
                                <a href="{{ route('products.show', $item->product) }}" class="line-clamp-2 text-sm font-medium hover:text-brand-700">{{ $item->product_name }}</a>
                            @else
                                <span class="line-clamp-2 text-sm font-medium">{{ $item->product_name }}</span>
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
            <section class="rounded-md border border-slate-200 bg-white p-5" aria-labelledby="shipping-heading">
                <h2 id="shipping-heading" class="font-semibold">Giao đến</h2>
                <dl class="mt-3 space-y-1 text-sm">
                    <div><dt class="sr-only">Người nhận</dt><dd class="font-medium">{{ $order->recipient_name }}</dd></div>
                    <div><dt class="sr-only">Số điện thoại</dt><dd>{{ $order->phone }}</dd></div>
                    <div><dt class="sr-only">Địa chỉ</dt><dd class="text-slate-600">{{ $order->address }}</dd></div>
                    @if ($order->note)
                        <div class="pt-2"><dt class="text-slate-500">Ghi chú</dt><dd>{{ $order->note }}</dd></div>
                    @endif
                </dl>
            </section>

            <section class="rounded-md border border-slate-200 bg-white p-5" aria-labelledby="payment-heading">
                <h2 id="payment-heading" class="font-semibold">Thanh toán khi nhận hàng</h2>
                <x-order-summary :subtotal="$order->subtotal" :shipping-fee="$order->shipping_fee" :total="$order->total" class="mt-3" />
            </section>

            @can('cancel', $order)
                <form method="POST" action="{{ route('orders.cancel', $order) }}" onsubmit="return confirm('Bạn chắc chắn muốn hủy đơn {{ $order->code }}?')">
                    @csrf
                    <button type="submit" class="btn-secondary w-full text-red-600">Hủy đơn hàng</button>
                </form>
            @endcan
        </div>
    </div>
</x-layouts.app>
