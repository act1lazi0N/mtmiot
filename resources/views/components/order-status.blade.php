@props(['status'])

@php
    $color = match ($status) {
        \App\Enums\OrderStatus::Pending => 'bg-amber-100 text-amber-800',
        \App\Enums\OrderStatus::Shipping => 'bg-sky-100 text-sky-800',
        \App\Enums\OrderStatus::Completed => 'bg-brand-100 text-brand-800',
        \App\Enums\OrderStatus::Cancelled => 'bg-slate-200 text-slate-700',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {$color}"]) }}>
    {{ $status->label() }}
</span>
