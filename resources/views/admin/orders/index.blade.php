<x-layouts.admin title="Đơn hàng">
    {{-- Số đơn theo trạng thái; bấm để lọc nhanh --}}
    <nav class="flex flex-wrap gap-2 text-sm" aria-label="Lọc theo trạng thái">
        <a href="{{ route('admin.orders.index', array_filter(['q' => $keyword])) }}"
           @class([
               'rounded-full border px-3 py-1',
               'border-brand-600 bg-brand-600 font-semibold text-white' => ! $status,
               'border-slate-200 bg-white text-slate-700 hover:border-brand-300' => $status,
           ])>Tất cả <span class="ml-1 opacity-80">{{ $totalCount }}</span></a>
        @foreach (\App\Enums\OrderStatus::cases() as $case)
            <a href="{{ route('admin.orders.index', array_filter(['status' => $case->value, 'q' => $keyword])) }}"
               @class([
                   'rounded-full border px-3 py-1',
                   'border-brand-600 bg-brand-600 font-semibold text-white' => $status === $case,
                   'border-slate-200 bg-white text-slate-700 hover:border-brand-300' => $status !== $case,
               ])>{{ $case->label() }} <span class="ml-1 opacity-80">{{ $counts[$case->value] ?? 0 }}</span></a>
        @endforeach
    </nav>

    <form method="GET" action="{{ route('admin.orders.index') }}" class="flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 bg-white p-4">
        <div class="min-w-56 flex-1">
            <label for="q" class="form-label">Tìm kiếm</label>
            <input type="search" id="q" name="q" value="{{ $keyword }}" placeholder="Mã đơn, số điện thoại, tên người nhận" class="form-input">
        </div>
        <div>
            <label for="status" class="form-label">Trạng thái</label>
            <select id="status" name="status" class="form-input">
                <option value="">Tất cả</option>
                @foreach (\App\Enums\OrderStatus::cases() as $case)
                    <option value="{{ $case->value }}" @selected($status === $case)>{{ $case->label() }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn-primary">Lọc</button>
        @if ($status || $keyword !== '')
            <a href="{{ route('admin.orders.index') }}" class="btn-secondary">Xóa lọc</a>
        @endif
    </form>

    @if ($orders->isEmpty())
        <div class="rounded-xl border border-dashed border-slate-300 bg-white p-10 text-center text-slate-600">
            Không có đơn hàng nào.
        </div>
    @else
        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-slate-600">
                    <tr>
                        <th scope="col" class="px-4 py-3 font-medium">Mã đơn</th>
                        <th scope="col" class="px-4 py-3 font-medium">Ngày đặt</th>
                        <th scope="col" class="px-4 py-3 font-medium">Khách hàng</th>
                        <th scope="col" class="px-4 py-3 text-center font-medium">Số SP</th>
                        <th scope="col" class="px-4 py-3 text-right font-medium">Tổng tiền</th>
                        <th scope="col" class="px-4 py-3 font-medium">Trạng thái</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($orders as $order)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <a href="{{ route('admin.orders.show', $order) }}" class="font-semibold text-brand-700 hover:underline">{{ $order->code }}</a>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-slate-600">{{ $order->created_at->format('d/m/Y H:i') }}</td>
                            <td class="px-4 py-3">
                                <div class="font-medium">{{ $order->recipient_name }}</div>
                                <div class="text-xs text-slate-500">{{ $order->phone }}</div>
                            </td>
                            <td class="px-4 py-3 text-center text-slate-600">{{ $order->items_count }}</td>
                            <td class="px-4 py-3 text-right font-medium whitespace-nowrap"><x-price :value="$order->total" /></td>
                            <td class="px-4 py-3"><x-order-status :status="$order->status" /></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div>{{ $orders->links() }}</div>
    @endif
</x-layouts.admin>
