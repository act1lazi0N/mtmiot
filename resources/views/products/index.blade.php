@php
    $heading = $category?->name ?? ($search !== '' ? 'Kết quả tìm kiếm' : 'Tất cả sản phẩm');
    $formAction = $category ? route('categories.show', $category) : route('products.index');
@endphp

<x-layouts.app :title="$heading">
    <x-slot:hero>
        <section class="bg-slate-100">
            <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 sm:py-14">
                <nav class="label-mono text-slate-500" aria-label="Breadcrumb">
                    <a href="{{ route('home') }}" class="hover:text-brand-700">Trang chủ</a>
                    <span class="mx-1">/</span>
                    <span class="text-slate-700">{{ $heading }}</span>
                </nav>
                <h1 class="mt-3 text-3xl font-extrabold sm:text-4xl">{{ $heading }}</h1>
                @if ($search !== '')
                    <p class="mt-2 text-slate-600">Từ khóa “<span class="font-semibold text-slate-900">{{ $search }}</span>”: {{ $products->total() }} sản phẩm</p>
                @elseif ($category?->description)
                    <p class="mt-2 max-w-2xl text-slate-600">{{ $category->description }}</p>
                @endif
            </div>
        </section>
    </x-slot:hero>

    {{-- Bộ lọc: gửi bằng GET nên giữ được trên URL, chia sẻ link vẫn ra đúng kết quả --}}
    <form method="GET" action="{{ $formAction }}" class="flex flex-wrap items-center gap-3 border-b border-slate-200 pb-4">
        @if ($search !== '')
            <input type="hidden" name="q" value="{{ $search }}">
        @endif
        <label for="sort" class="text-sm text-slate-600">Sắp xếp</label>
        <select id="sort" name="sort" class="form-input w-auto py-2" onchange="this.form.submit()">
            @foreach ($sorts as $value => $label)
                <option value="{{ $value }}" @selected($sort === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <label class="flex items-center gap-2 text-sm text-slate-700">
            <input type="checkbox" name="in_stock" value="1" class="size-4 accent-brand-600" @checked($inStockOnly) onchange="this.form.submit()">
            Chỉ hiện hàng còn
        </label>
        <noscript><button type="submit" class="btn-secondary py-2">Lọc</button></noscript>
        <span class="ml-auto text-sm text-slate-500">{{ $products->total() }} sản phẩm</span>
    </form>

    @if ($products->isEmpty())
        <div class="mt-8 rounded-md border border-dashed border-slate-300 bg-white p-10 text-center">
            <p class="font-medium">Không tìm thấy sản phẩm phù hợp.</p>
            <p class="mt-1 text-sm text-slate-600">Thử từ khóa khác như “ESP32”, “relay” hoặc “cảm biến”.</p>
            <a href="{{ route('products.index') }}" class="btn-secondary mt-4">Xem tất cả sản phẩm</a>
        </div>
    @else
        <div class="mt-5 grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-4">
            @foreach ($products as $product)
                <x-product-card :product="$product" />
            @endforeach
        </div>

        <div class="mt-8">
            {{ $products->links() }}
        </div>
    @endif
</x-layouts.app>
