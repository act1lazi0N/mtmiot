<x-layouts.admin title="Sản phẩm">
    {{-- Bộ lọc gửi bằng GET để giữ trên URL khi chuyển trang --}}
    <form method="GET" action="{{ route('admin.products.index') }}" class="flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 bg-white p-3">
        <div class="min-w-48 flex-1">
            <label for="q" class="form-label">Tìm kiếm</label>
            <input id="q" type="search" name="q" value="{{ $search }}" placeholder="Tên hoặc mã SKU" class="form-input py-2">
        </div>
        <div>
            <label for="category" class="form-label">Danh mục</label>
            <select id="category" name="category" class="form-input w-auto py-2">
                <option value="">Tất cả</option>
                @foreach ($categories as $option)
                    <option value="{{ $option->id }}" @selected($categoryId === $option->id)>{{ $option->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="status" class="form-label">Trạng thái</label>
            <select id="status" name="status" class="form-input w-auto py-2">
                <option value="">Tất cả</option>
                @foreach ($statuses as $value => $label)
                    <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn-primary py-2">Lọc</button>
        @if ($search !== '' || $status !== '' || $categoryId !== null)
            <a href="{{ route('admin.products.index') }}" class="btn-secondary py-2">Bỏ lọc</a>
        @endif
    </form>

    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-slate-500">{{ $products->total() }} sản phẩm</p>
        <a href="{{ route('admin.products.create') }}" class="btn-primary py-2">Thêm sản phẩm</a>
    </div>

    @if ($products->isEmpty())
        <div class="rounded-xl border border-dashed border-slate-300 bg-white p-10 text-center text-slate-600">
            Không có sản phẩm phù hợp.
        </div>
    @else
        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-slate-600">
                    <tr>
                        <th scope="col" class="px-4 py-3"><span class="sr-only">Ảnh</span></th>
                        <th scope="col" class="px-4 py-3 font-medium">Sản phẩm</th>
                        <th scope="col" class="px-4 py-3 font-medium">Danh mục</th>
                        <th scope="col" class="px-4 py-3 text-right font-medium">Giá</th>
                        <th scope="col" class="px-4 py-3 text-right font-medium">Tồn kho</th>
                        <th scope="col" class="px-4 py-3 font-medium">Trạng thái</th>
                        <th scope="col" class="px-4 py-3"><span class="sr-only">Thao tác</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($products as $product)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-2">
                                <x-product-image :src="$product->imageUrl()" :alt="$product->name" class="size-12 rounded-md border border-slate-200 bg-white" />
                            </td>
                            <td class="px-4 py-3">
                                <a href="{{ route('admin.products.edit', $product) }}" class="font-medium hover:text-brand-700">{{ $product->name }}</a>
                                @if ($product->sku)
                                    <p class="font-mono text-xs text-slate-500">{{ $product->sku }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-slate-600">{{ $product->category?->name }}</td>
                            <td class="px-4 py-3 text-right whitespace-nowrap"><x-price :value="$product->price" /></td>
                            <td @class(['px-4 py-3 text-right', 'font-semibold text-red-600' => ! $product->isInStock()])>{{ $product->stock }}</td>
                            <td class="px-4 py-3">
                                @if ($product->is_active)
                                    <span class="rounded-full bg-brand-50 px-2 py-0.5 text-xs font-medium text-brand-800">Đang bán</span>
                                @else
                                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600">Đang ẩn</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('admin.products.edit', $product) }}" class="btn-secondary px-3 py-1.5">Sửa</a>
                                    <form method="POST" action="{{ route('admin.products.destroy', $product) }}" onsubmit="return confirm('Xóa sản phẩm này?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-secondary px-3 py-1.5 text-red-600 hover:bg-red-50">Xóa</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div>{{ $products->links() }}</div>
    @endif
</x-layouts.admin>
