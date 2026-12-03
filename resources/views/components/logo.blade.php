{{-- Chữ ký MTMIoT: khối vuông teal + chữ mono viết hoa. Logo riêng của shop, không dùng logo bên thứ ba. --}}
@props(['compact' => false])

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-3']) }}>
    @unless ($compact)
        <span class="grid size-8 place-items-center rounded-md bg-brand-600 text-white" aria-hidden="true">
            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M4 18V6l8 8 8-8v12" />
            </svg>
        </span>
    @endunless
    <span class="font-mono text-base font-bold tracking-[0.18em] text-brand-600">MTM<span class="text-slate-900">IOT</span></span>
</span>
