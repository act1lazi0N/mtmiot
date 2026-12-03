<x-layouts.admin title="Thống kê">
    @php
        $statusColors = [
            'pending' => 'text-amber-700',
            'shipping' => 'text-sky-700',
            'completed' => 'text-brand-700',
            'cancelled' => 'text-slate-500',
        ];
        $maxRevenue = max(1, $dailyRevenue->max());
        $chartTotal = $dailyRevenue->sum();
        $money = fn (int $value): string => number_format($value, 0, ',', '.').'₫';
    @endphp

    {{-- Thẻ số liệu --}}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-xl border border-slate-200 bg-white p-4">
            <p class="text-sm text-slate-500">Doanh thu tháng {{ now()->format('m/Y') }}</p>
            <p class="mt-1 text-2xl font-bold text-brand-700"><x-price :value="$revenueThisMonth" /></p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4">
            <p class="text-sm text-slate-500">Tổng doanh thu</p>
            <p class="mt-1 text-2xl font-bold"><x-price :value="$revenueAllTime" /></p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4">
            <p class="text-sm text-slate-500">Khách hàng</p>
            <p class="mt-1 text-2xl font-bold">{{ number_format($customerCount, 0, ',', '.') }}</p>
        </div>
        <a href="#sap-het-hang" class="rounded-xl border border-slate-200 bg-white p-4 hover:border-brand-500">
            <p class="text-sm text-slate-500">Sản phẩm sắp hết (≤ 5)</p>
            <p @class(['mt-1 text-2xl font-bold', 'text-red-600' => $lowStockCount > 0])>{{ $lowStockCount }}</p>
        </a>
    </div>

    <div class="rounded-xl border border-slate-200 bg-white p-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="font-semibold">Đơn hàng theo trạng thái</h2>
            <a href="{{ route('admin.orders.index') }}" class="text-sm text-brand-700 hover:underline">Xem tất cả</a>
        </div>
        <dl class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-4">
            @foreach (\App\Enums\OrderStatus::cases() as $status)
                <div class="rounded-lg bg-slate-50 px-3 py-2">
                    <dt class="text-xs text-slate-500">{{ $status->label() }}</dt>
                    <dd class="text-xl font-bold {{ $statusColors[$status->value] }}">{{ $statusCounts[$status->value] }}</dd>
                </div>
            @endforeach
        </dl>
    </div>

    {{-- Biểu đồ doanh thu 30 ngày: cột HTML, chiều cao theo % ngày cao nhất --}}
    <section class="rounded-xl border border-slate-200 bg-white p-4" aria-labelledby="chart-title">
        <div class="flex flex-wrap items-baseline justify-between gap-2">
            <h2 id="chart-title" class="font-semibold">Doanh thu 30 ngày qua</h2>
            <p class="text-sm text-slate-500">Tổng: <span class="font-semibold text-slate-900">{{ $money($chartTotal) }}</span></p>
        </div>

        <div class="mt-4 flex h-48 items-end gap-0.5 border-b border-slate-200 sm:gap-1" aria-hidden="true">
            @foreach ($dailyRevenue as $day => $amount)
                @php $label = \Illuminate\Support\Carbon::parse($day)->format('d/m').': '.$money($amount); @endphp
                <div class="group flex h-full flex-1 items-end" title="{{ $label }}">
                    <div @class([
                            'w-full rounded-t',
                            'bg-brand-500 group-hover:bg-brand-700' => $amount > 0,
                            'bg-slate-200' => $amount === 0,
                        ])
                        style="height: {{ $amount > 0 ? max(2, round($amount / $maxRevenue * 100, 1)) : 1 }}%"></div>
                </div>
            @endforeach
        </div>
        <div class="mt-1 flex justify-between text-xs text-slate-500" aria-hidden="true">
            <span>{{ \Illuminate\Support\Carbon::parse($dailyRevenue->keys()->first())->format('d/m') }}</span>
            <span>{{ \Illuminate\Support\Carbon::parse($dailyRevenue->keys()->last())->format('d/m') }}</span>
        </div>

        <details class="mt-3 text-sm">
            <summary class="cursor-pointer text-slate-600 hover:text-slate-900">Xem số liệu theo ngày</summary>
            <div class="mt-2 max-h-64 overflow-y-auto rounded-lg border border-slate-200">
                <table class="w-full text-left">
                    <caption class="sr-only">Doanh thu theo ngày, 30 ngày qua</caption>
                    <thead class="sticky top-0 bg-slate-50 text-slate-600">
                        <tr>
                            <th scope="col" class="px-3 py-2 font-medium">Ngày</th>
                            <th scope="col" class="px-3 py-2 text-right font-medium">Doanh thu</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($dailyRevenue->reverse() as $day => $amount)
                            <tr>
                                <td class="px-3 py-1.5">{{ \Illuminate\Support\Carbon::parse($day)->format('d/m/Y') }}</td>
                                <td class="px-3 py-1.5 text-right">{{ $money($amount) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </details>
    </section>

    <div class="grid gap-4 xl:grid-cols-2">
        {{-- Bán chạy --}}
        <section class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <h2 class="px-4 pt-4 pb-3 font-semibold">Bán chạy nhất</h2>
            @if ($topProducts->isEmpty())
                <p class="px-4 pb-4 text-sm text-slate-500">Chưa có đơn hoàn tất.</p>
            @else
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-slate-600">
                        <tr>
                            <th scope="col" class="px-4 py-2 font-medium">Sản phẩm</th>
                            <th scope="col" class="px-4 py-2 text-right font-medium">Đã bán</th>
                            <th scope="col" class="px-4 py-2 text-right font-medium">Doanh thu</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($topProducts as $row)
                            <tr>
                                <td class="px-4 py-2">{{ $row->product_name }}</td>
                                <td class="px-4 py-2 text-right">{{ $row->quantity }}</td>
                                <td class="px-4 py-2 text-right whitespace-nowrap"><x-price :value="$row->revenue" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>

        {{-- Đơn mới --}}
        <section class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <div class="flex items-center justify-between px-4 pt-4 pb-3">
                <h2 class="font-semibold">Đơn mới nhất</h2>
                <a href="{{ route('admin.orders.index') }}" class="text-sm text-brand-700 hover:underline">Xem tất cả</a>
            </div>
            @if ($recentOrders->isEmpty())
                <p class="px-4 pb-4 text-sm text-slate-500">Chưa có đơn hàng.</p>
            @else
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-slate-600">
                        <tr>
                            <th scope="col" class="px-4 py-2 font-medium">Mã đơn</th>
                            <th scope="col" class="px-4 py-2 font-medium">Người nhận</th>
                            <th scope="col" class="px-4 py-2 text-right font-medium">Tổng tiền</th>
                            <th scope="col" class="px-4 py-2 font-medium">Trạng thái</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($recentOrders as $order)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-2 whitespace-nowrap">
                                    <a href="{{ route('admin.orders.show', $order) }}" class="font-semibold text-brand-700 hover:underline">{{ $order->code }}</a>
                                    <div class="text-xs text-slate-500">{{ $order->created_at->format('d/m H:i') }}</div>
                                </td>
                                <td class="px-4 py-2">{{ $order->recipient_name }}</td>
                                <td class="px-4 py-2 text-right whitespace-nowrap"><x-price :value="$order->total" /></td>
                                <td class="px-4 py-2"><x-order-status :status="$order->status" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>
    </div>

    {{-- Sắp hết hàng --}}
    <section id="sap-het-hang" class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <div class="flex items-center justify-between px-4 pt-4 pb-3">
            <h2 class="font-semibold">Sắp hết hàng</h2>
            @if ($lowStockCount > $lowStockProducts->count())
                <span class="text-sm text-slate-500">Hiện {{ $lowStockProducts->count() }}/{{ $lowStockCount }} sản phẩm</span>
            @endif
        </div>
        @if ($lowStockProducts->isEmpty())
            <p class="px-4 pb-4 text-sm text-slate-500">Không có sản phẩm nào sắp hết.</p>
        @else
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-slate-600">
                    <tr>
                        <th scope="col" class="px-4 py-2 font-medium">Sản phẩm</th>
                        <th scope="col" class="px-4 py-2 font-medium">SKU</th>
                        <th scope="col" class="px-4 py-2 text-right font-medium">Tồn kho</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($lowStockProducts as $product)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-2">
                                <a href="{{ route('admin.products.edit', $product) }}" class="text-brand-700 hover:underline">{{ $product->name }}</a>
                            </td>
                            <td class="px-4 py-2 text-slate-600">{{ $product->sku ?? '—' }}</td>
                            <td @class(['px-4 py-2 text-right font-semibold', 'text-red-600' => $product->stock === 0, 'text-amber-700' => $product->stock > 0])>{{ $product->stock }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>
</x-layouts.admin>
