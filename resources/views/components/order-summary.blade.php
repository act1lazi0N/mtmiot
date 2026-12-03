@props(['subtotal', 'shippingFee', 'total'])

<dl {{ $attributes->merge(['class' => 'space-y-2 text-sm']) }}>
    <div class="flex justify-between">
        <dt class="text-slate-600">Tạm tính</dt>
        <dd><x-price :value="$subtotal" /></dd>
    </div>
    <div class="flex justify-between">
        <dt class="text-slate-600">Phí giao hàng</dt>
        <dd>
            @if ($shippingFee === 0)
                <span class="font-medium text-brand-700">Miễn phí</span>
            @else
                <x-price :value="$shippingFee" />
            @endif
        </dd>
    </div>
    <div class="flex justify-between border-t border-slate-100 pt-2 text-base font-bold">
        <dt>Tổng cộng</dt>
        <dd><x-price :value="$total" class="text-brand-700" /></dd>
    </div>
</dl>
