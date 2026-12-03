<x-layouts.app :title="$product->name">
    <nav class="text-sm text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('home') }}" class="hover:text-brand-700">Trang chủ</a>
        <span class="mx-1">/</span>
        <a href="{{ route('categories.show', $product->category) }}" class="hover:text-brand-700">{{ $product->category->name }}</a>
        <span class="mx-1">/</span>
        <span class="text-slate-800">{{ $product->name }}</span>
    </nav>

    <div class="mt-4 grid gap-8 rounded-md border border-slate-200 bg-white p-4 sm:p-6 lg:grid-cols-2">
        {{-- Ảnh sản phẩm --}}
        <div data-gallery>
            <div class="aspect-square overflow-hidden rounded-md border border-slate-100 bg-white p-4">
                <x-product-image :src="$product->images->first()?->url()" :alt="$product->name" eager class="size-full" data-gallery-main />
            </div>
            @if ($product->images->count() > 1)
                <div class="mt-3 flex gap-2">
                    @foreach ($product->images as $image)
                        <button type="button" data-gallery-thumb="{{ $image->url() }}"
                                class="size-20 overflow-hidden rounded-lg border-2 bg-white p-1 {{ $loop->first ? 'border-brand-600' : 'border-slate-200 hover:border-brand-500' }}"
                                aria-label="Xem ảnh {{ $loop->iteration }}">
                            <img src="{{ $image->url() }}" alt="" class="size-full object-contain" loading="lazy">
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Thông tin mua hàng --}}
        <div class="flex flex-col">
            <h1 class="text-2xl leading-snug font-extrabold sm:text-3xl">{{ $product->name }}</h1>

            <dl class="mt-3 flex flex-wrap gap-x-6 gap-y-1 text-sm text-slate-600">
                @if ($product->sku)
                    <div><dt class="inline">Mã SP:</dt> <dd class="inline font-medium text-slate-800">{{ $product->sku }}</dd></div>
                @endif
                @if ($product->brand)
                    <div><dt class="inline">Thương hiệu:</dt> <dd class="inline font-medium text-slate-800">{{ $product->brand }}</dd></div>
                @endif
                <div>
                    <dt class="inline">Tình trạng:</dt>
                    <dd @class(['inline font-semibold', 'text-brand-700' => $product->isInStock(), 'text-red-600' => ! $product->isInStock()])>
                        {{ $product->isInStock() ? 'Còn '.$product->stock.' sản phẩm' : 'Hết hàng' }}
                    </dd>
                </div>
            </dl>

            <div class="mt-5 flex flex-wrap items-baseline gap-3 rounded-md bg-slate-50 p-4">
                <x-price :value="$product->price" class="text-3xl font-extrabold text-slate-900" />
                @if ($product->isOnSale())
                    <x-price :value="$product->compare_at_price" class="text-lg text-slate-400 line-through" />
                    <span class="rounded-md bg-red-600 px-2 py-0.5 text-sm font-semibold text-white">
                        -{{ round(100 - $product->price * 100 / $product->compare_at_price) }}%
                    </span>
                @endif
            </div>

            @if ($product->short_description)
                <p class="mt-5 text-sm leading-relaxed text-slate-700">{{ $product->short_description }}</p>
            @endif

            {{-- Khách chưa đăng nhập bấm nút sẽ được chuyển sang trang đăng nhập, xong quay lại đây --}}
            <form method="POST" action="{{ route('cart.store') }}" class="mt-6 flex flex-wrap items-end gap-3">
                @csrf
                <input type="hidden" name="product_id" value="{{ $product->id }}">
                <div>
                    <label for="quantity" class="form-label">Số lượng</label>
                    <input id="quantity" type="number" name="quantity" min="1"
                           max="{{ max(1, min($product->stock, config('shop.max_quantity_per_item'))) }}"
                           value="{{ old('quantity', 1) }}" class="form-input w-24" @disabled(! $product->isInStock())>
                </div>
                <button type="submit" class="btn-primary flex-1 sm:flex-none" @disabled(! $product->isInStock())>
                    {{ $product->isInStock() ? 'Thêm vào giỏ hàng' : 'Hết hàng' }}
                </button>
                @error('quantity')
                    <p class="form-error w-full">{{ $message }}</p>
                @enderror
            </form>

            <ul class="mt-6 space-y-1 border-t border-slate-100 pt-4 text-sm text-slate-600">
                <li>Thanh toán khi nhận hàng (COD)</li>
                <li>Danh mục: <a href="{{ route('categories.show', $product->category) }}" class="text-brand-700 hover:underline">{{ $product->category->name }}</a></li>
            </ul>
        </div>
    </div>

    @if ($product->description)
        <section class="mt-6 rounded-md border border-slate-200 bg-white p-4 sm:p-6" aria-labelledby="description-heading">
            <h2 id="description-heading" class="text-lg font-bold">Mô tả sản phẩm</h2>
            {{-- Nội dung đã được lọc bằng App\Support\HtmlSanitizer trước khi lưu --}}
            <div class="rich-content mt-4">{!! $product->description !!}</div>
        </section>
    @endif

    @if ($relatedProducts->isNotEmpty())
        <section class="mt-8" aria-labelledby="related-heading">
            <h2 id="related-heading" class="text-xl font-bold">Sản phẩm cùng danh mục</h2>
            <div class="mt-4 grid grid-cols-2 gap-4 md:grid-cols-4">
                @foreach ($relatedProducts as $related)
                    <x-product-card :product="$related" />
                @endforeach
            </div>
        </section>
    @endif
</x-layouts.app>
