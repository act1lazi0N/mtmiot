@props(['product'])

<article class="group flex flex-col rounded-md border border-slate-200 bg-white transition hover:border-slate-400 hover:shadow-[0_4px_16px_rgb(23_30_33/0.08)]">
    <a href="{{ route('products.show', $product) }}" class="relative block aspect-square p-5">
        <x-product-image :src="$product->imageUrl()" :alt="$product->name" class="size-full transition group-hover:scale-[1.03]" />
        @if ($product->isOnSale())
            <span class="label-mono absolute top-3 left-3 rounded bg-red-600 px-2 py-1 text-white">
                -{{ round(100 - $product->price * 100 / $product->compare_at_price) }}%
            </span>
        @endif
        @unless ($product->isInStock())
            <span class="label-mono absolute top-3 right-3 rounded bg-slate-900 px-2 py-1 text-white">Hết hàng</span>
        @endunless
    </a>

    <div class="flex flex-1 flex-col gap-1.5 px-4 pb-4">
        @if ($product->brand)
            <p class="label-mono truncate text-slate-500">{{ $product->brand }}</p>
        @endif
        <h3 class="line-clamp-2 min-h-10 font-bold leading-snug text-slate-900 group-hover:text-brand-700">
            <a href="{{ route('products.show', $product) }}">{{ $product->name }}</a>
        </h3>
        <div class="mt-auto flex flex-wrap items-baseline gap-x-2 pt-2">
            <x-price :value="$product->price" class="text-base font-extrabold" />
            @if ($product->isOnSale())
                <x-price :value="$product->compare_at_price" class="text-xs text-slate-500 line-through" />
            @endif
        </div>

        <form method="POST" action="{{ route('cart.store') }}" class="pt-2">
            @csrf
            <input type="hidden" name="product_id" value="{{ $product->id }}">
            <input type="hidden" name="quantity" value="1">
            <button type="submit" class="btn-secondary w-full py-2" @disabled(! $product->isInStock())>
                {{ $product->isInStock() ? 'Thêm vào giỏ' : 'Hết hàng' }}
            </button>
        </form>
    </div>
</article>
