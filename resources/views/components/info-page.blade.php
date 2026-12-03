@props(['title'])

<x-layouts.app :title="$title">
    <nav class="text-sm text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('home') }}" class="hover:text-brand-700">Trang chủ</a>
        <span class="mx-1">/</span>
        <span class="text-slate-800">{{ $title }}</span>
    </nav>

    <article class="mx-auto mt-4 max-w-3xl rounded-md border border-slate-200 bg-white p-6 sm:p-8">
        <h1 class="text-2xl font-bold">{{ $title }}</h1>
        <div class="rich-content mt-5">
            {{ $slot }}
        </div>
        <p class="mt-8 border-t border-slate-100 pt-4 text-sm text-slate-600">
            Cần hỗ trợ thêm? Gọi <span class="font-semibold text-slate-900">{{ config('shop.contact.hotline') }}</span>
            hoặc email {{ config('shop.contact.email') }} ({{ config('shop.contact.hours') }}).
        </p>
    </article>
</x-layouts.app>
