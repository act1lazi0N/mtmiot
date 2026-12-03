@php
    // Sản phẩm đầu tiên lên banner, 3 sản phẩm kế tiếp vào 3 ô nổi bật.
    $spotlight = $saleProducts->concat($newProducts)->unique('id')->values();
    $heroProduct = $spotlight->first();
    $featured = $spotlight->slice(1, 3)->values();
@endphp

<x-layouts.app>
    <x-slot:hero>
        {{-- Banner tối --}}
        <section class="relative overflow-hidden bg-slate-900 text-white">
            <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_80%_30%,rgb(0_129_132/0.45),transparent_55%)]" aria-hidden="true"></div>
            <div class="relative mx-auto grid max-w-7xl items-center gap-10 px-4 py-16 sm:px-6 md:grid-cols-2 md:py-24">
                <div>
                    <p class="label-mono text-brand-500">Linh kiện cho dự án IoT</p>
                    <h1 class="mt-4 text-4xl leading-tight font-extrabold sm:text-5xl">Arduino, ESP32, cảm biến và module kết nối</h1>
                    <div class="mt-8 flex flex-wrap gap-3">
                        <a href="{{ route('products.index') }}" class="btn-primary">Xem sản phẩm</a>
                        @if ($categories->isNotEmpty())
                            <a href="{{ route('categories.show', $categories->first()) }}" class="btn-light">{{ $categories->first()->name }}</a>
                        @endif
                    </div>
                </div>
                @if ($heroProduct)
                    <a href="{{ route('products.show', $heroProduct) }}" class="mx-auto block w-full max-w-sm rounded-lg bg-white p-6 shadow-2xl transition hover:-translate-y-1">
                        <x-product-image :src="$heroProduct->imageUrl()" :alt="$heroProduct->name" eager class="aspect-square w-full" />
                        <p class="mt-3 line-clamp-1 text-center font-bold text-slate-900">{{ $heroProduct->name }}</p>
                    </a>
                @endif
            </div>
        </section>

        {{-- 3 ô sản phẩm nổi bật, xen kẽ nền sáng / tối --}}
        @if ($featured->count() === 3)
            <section class="grid md:grid-cols-3" aria-label="Sản phẩm nổi bật">
                @foreach ($featured as $item)
                    @php($dark = $loop->index === 1)
                    <div @class(['flex flex-col items-center px-6 py-10 text-center', 'bg-slate-800 text-white' => $dark, 'bg-slate-100' => ! $dark])>
                        <h2 class="line-clamp-2 min-h-14 max-w-xs text-xl font-bold">{{ $item->name }}</h2>
                        <x-price :value="$item->price" :class="'mt-1 font-semibold '.($dark ? 'text-slate-300' : 'text-slate-600')" />
                        <div class="my-6 size-40 rounded-md bg-white p-3">
                            <x-product-image :src="$item->imageUrl()" :alt="$item->name" class="size-full" />
                        </div>
                        <a href="{{ route('products.show', $item) }}" @class(['btn-light' => $dark, 'btn-secondary' => ! $dark])>Xem chi tiết</a>
                    </div>
                @endforeach
            </section>
        @endif
    </x-slot:hero>

    {{-- Danh mục --}}
    <section aria-labelledby="categories-heading">
        <div class="flex items-end justify-between gap-4">
            <h2 id="categories-heading" class="text-2xl font-extrabold sm:text-3xl">Danh mục sản phẩm</h2>
            <a href="{{ route('products.index') }}" class="btn-secondary hidden sm:inline-flex">Tất cả sản phẩm</a>
        </div>
        <div class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-7">
            @foreach ($categories as $category)
                <a href="{{ route('categories.show', $category) }}" class="group flex flex-col items-center rounded-md bg-slate-100 p-4 text-center transition hover:bg-brand-50">
                    <div class="aspect-square w-full rounded bg-white p-2">
                        <x-product-image :src="$category->products->first()?->imageUrl()" :alt="$category->name" class="size-full transition group-hover:scale-105" />
                    </div>
                    <span class="mt-3 text-sm leading-snug font-bold group-hover:text-brand-700">{{ $category->name }}</span>
                    <span class="label-mono mt-1 text-slate-500">{{ $category->products_count }} sản phẩm</span>
                </a>
            @endforeach
        </div>
    </section>

    @if ($saleProducts->isNotEmpty())
        <section class="mt-16" aria-labelledby="sale-heading">
            <p class="label-mono text-red-600">Giảm giá</p>
            <h2 id="sale-heading" class="mt-1 text-2xl font-extrabold sm:text-3xl">Đang giảm giá</h2>
            <div class="mt-6 grid grid-cols-2 gap-4 md:grid-cols-4">
                @foreach ($saleProducts as $product)
                    <x-product-card :product="$product" />
                @endforeach
            </div>
        </section>
    @endif

    <section class="mt-16" aria-labelledby="new-heading">
        <div class="flex items-end justify-between gap-4">
            <div>
                <p class="label-mono text-brand-600">Mới về</p>
                <h2 id="new-heading" class="mt-1 text-2xl font-extrabold sm:text-3xl">Sản phẩm mới</h2>
            </div>
            <a href="{{ route('products.index') }}" class="btn-secondary">Xem tất cả</a>
        </div>
        <div class="mt-6 grid grid-cols-2 gap-4 md:grid-cols-4">
            @foreach ($newProducts as $product)
                <x-product-card :product="$product" />
            @endforeach
        </div>
    </section>
</x-layouts.app>
