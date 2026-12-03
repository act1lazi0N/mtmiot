<x-layouts.app title="Đơn hàng của tôi">
    <h1 class="text-2xl font-bold">Đơn hàng của tôi</h1>

    @if ($orders->isEmpty())
        <div class="mt-6 rounded-md border border-dashed border-slate-300 bg-white p-10 text-center">
            <p class="font-medium">Bạn chưa có đơn hàng nào.</p>
            <a href="{{ route('products.index') }}" class="btn-primary mt-4">Mua sắm ngay</a>
        </div>
    @else
        <div class="mt-6 overflow-x-auto rounded-md border border-slate-200 bg-white">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-slate-600">
                    <tr>
                        <th scope="col" class="px-4 py-3 font-medium">Mã đơn</th>
                        <th scope="col" class="px-4 py-3 font-medium">Ngày đặt</th>
                        <th scope="col" class="px-4 py-3 font-medium">Sản phẩm</th>
                        <th scope="col" class="px-4 py-3 text-right font-medium">Tổng tiền</th>
                        <th scope="col" class="px-4 py-3 font-medium">Trạng thái</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($orders as $order)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <a href="{{ route('orders.show', $order) }}" class="font-semibold text-brand-700 hover:underline">{{ $order->code }}</a>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-slate-600">{{ $order->created_at->format('d/m/Y H:i') }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $order->items_count }}</td>
                            <td class="px-4 py-3 text-right font-medium"><x-price :value="$order->total" /></td>
                            <td class="px-4 py-3"><x-order-status :status="$order->status" /></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-6">{{ $orders->links() }}</div>
    @endif
</x-layouts.app>
