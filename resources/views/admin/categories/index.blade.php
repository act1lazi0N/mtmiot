<x-layouts.admin title="Danh mục">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-slate-500">{{ $categories->count() }} danh mục</p>
        <a href="{{ route('admin.categories.create') }}" class="btn-primary py-2">Thêm danh mục</a>
    </div>

    @if ($categories->isEmpty())
        <div class="rounded-xl border border-dashed border-slate-300 bg-white p-10 text-center text-slate-600">
            Chưa có danh mục nào.
        </div>
    @else
        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-slate-600">
                    <tr>
                        <th scope="col" class="px-4 py-3 font-medium">Tên</th>
                        <th scope="col" class="px-4 py-3 font-medium">Đường dẫn</th>
                        <th scope="col" class="px-4 py-3 text-right font-medium">Sản phẩm</th>
                        <th scope="col" class="px-4 py-3 text-right font-medium">Thứ tự</th>
                        <th scope="col" class="px-4 py-3"><span class="sr-only">Thao tác</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($categories as $category)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-medium">{{ $category->name }}</td>
                            <td class="px-4 py-3 font-mono text-xs text-slate-500">{{ $category->slug }}</td>
                            <td class="px-4 py-3 text-right">{{ $category->products_count }}</td>
                            <td class="px-4 py-3 text-right">{{ $category->sort_order }}</td>
                            <td class="px-4 py-3">
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('admin.categories.edit', $category) }}" class="btn-secondary px-3 py-1.5">Sửa</a>
                                    <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" onsubmit="return confirm('Xóa danh mục này?')">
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
    @endif
</x-layouts.admin>
