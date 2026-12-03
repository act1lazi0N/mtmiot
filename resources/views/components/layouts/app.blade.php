@props(['title' => null])

@php
    // ?q[]=... (mảng) sẽ làm hỏng trang nếu in thẳng request('q'), nên chỉ nhận chuỗi.
    $headerSearch = is_string(request('q')) ? request('q') : '';
    $contact = config('shop.contact');
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title.' | ' : '' }}{{ config('app.name') }} - Linh kiện điện tử IoT</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col bg-white font-sans text-sm text-slate-900 antialiased">
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:top-2 focus:left-2 focus:z-50 focus:rounded-md focus:bg-white focus:px-3 focus:py-2">Bỏ qua tới nội dung</a>

    <header class="sticky top-0 z-30 bg-white shadow-[0_1px_0_var(--color-slate-200)]">
        <p class="bg-brand-600 px-4 py-1.5 text-center text-xs font-semibold text-white">
            Miễn phí giao hàng cho đơn từ <x-price :value="config('shop.free_shipping_from')" /> · Thanh toán khi nhận hàng
        </p>

        <div class="flex h-16 items-stretch">
            <a href="{{ route('home') }}" class="flex shrink-0 items-center px-4 sm:px-6" aria-label="MTMIoT - Trang chủ">
                <x-logo />
            </a>

            <form action="{{ route('products.index') }}" method="GET" role="search" class="relative my-auto hidden max-w-xl flex-1 md:block">
                <label for="header-search" class="sr-only">Tìm sản phẩm</label>
                <input id="header-search" type="search" name="q" value="{{ $headerSearch }}"
                       placeholder="Tìm ESP32, cảm biến, relay..."
                       class="block w-full rounded-full border border-transparent bg-slate-100 py-2.5 pr-11 pl-5 text-sm placeholder:text-slate-500 focus:border-brand-600 focus:bg-white focus:ring-2 focus:ring-brand-100 focus:outline-none">
                <button type="submit" class="absolute inset-y-0 right-1 grid w-10 place-items-center text-slate-600 hover:text-brand-600" aria-label="Tìm kiếm">
                    <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35M17 10.5a6.5 6.5 0 1 1-13 0 6.5 6.5 0 0 1 13 0Z"/></svg>
                </button>
            </form>

            <nav class="ml-auto flex items-center gap-1 px-3 font-semibold sm:gap-2 sm:px-6" aria-label="Tài khoản">
                @auth
                    <a href="{{ route('cart.index') }}" class="relative rounded-full p-2.5 hover:bg-slate-100" aria-label="Giỏ hàng, {{ $cartCount }} sản phẩm">
                        <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 0 0-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 0 0-16.536-1.84M7.5 14.25 5.106 5.272M6 20.25a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Zm12.75 0a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Z"/></svg>
                        @if ($cartCount > 0)
                            <span class="absolute top-0.5 right-0.5 grid min-w-5 place-items-center rounded-full bg-brand-600 px-1 text-[11px] leading-5 font-bold text-white">{{ $cartCount > 99 ? '99+' : $cartCount }}</span>
                        @endif
                    </a>
                    <details class="relative">
                        <summary class="flex cursor-pointer list-none items-center gap-2 rounded-full py-1.5 pr-3 pl-1.5 hover:bg-slate-100">
                            <span class="grid size-8 place-items-center rounded-full bg-slate-900 text-xs font-bold text-white">
                                {{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}
                            </span>
                            <span class="hidden max-w-32 truncate sm:inline">{{ auth()->user()->name }}</span>
                        </summary>
                        <div class="absolute right-0 mt-2 w-52 overflow-hidden rounded-md border border-slate-200 bg-white py-1 font-normal shadow-lg">
                            @if (auth()->user()->isAdmin())
                                <a href="{{ route('admin.dashboard') }}" class="block px-4 py-2.5 font-semibold text-brand-700 hover:bg-slate-50">Trang quản trị</a>
                            @endif
                            <a href="{{ route('orders.index') }}" class="block px-4 py-2.5 hover:bg-slate-50">Đơn hàng của tôi</a>
                            <a href="{{ route('cart.index') }}" class="block px-4 py-2.5 hover:bg-slate-50">Giỏ hàng</a>
                            <form method="POST" action="{{ route('logout') }}" class="border-t border-slate-100">
                                @csrf
                                <button type="submit" class="block w-full px-4 py-2.5 text-left hover:bg-slate-50">Đăng xuất</button>
                            </form>
                        </div>
                    </details>
                @else
                    <a href="{{ route('login') }}" class="flex items-center gap-2 rounded-full px-3 py-2 hover:bg-slate-100">
                        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z"/></svg>
                        Đăng nhập
                    </a>
                @endauth
            </nav>
        </div>

        <nav class="flex gap-6 overflow-x-auto border-t border-slate-100 px-4 text-[13px] font-bold [scrollbar-width:none] sm:px-6" aria-label="Danh mục">
            <a href="{{ route('products.index') }}"
               @class(['shrink-0 border-b-2 py-3 whitespace-nowrap', 'border-brand-600 text-brand-700' => request()->routeIs('products.index'), 'border-transparent text-slate-700 hover:text-brand-600' => ! request()->routeIs('products.index')])>
                Tất cả sản phẩm
            </a>
            @foreach ($navCategories as $navCategory)
                @php($isCurrent = request()->route('category')?->is($navCategory))
                <a href="{{ route('categories.show', $navCategory) }}"
                   @class(['shrink-0 border-b-2 py-3 whitespace-nowrap', 'border-brand-600 text-brand-700' => $isCurrent, 'border-transparent text-slate-700 hover:text-brand-600' => ! $isCurrent])>
                    {{ $navCategory->name }}
                </a>
            @endforeach
        </nav>
    </header>

    {{-- Ô tìm kiếm cho màn hình nhỏ --}}
    <form action="{{ route('products.index') }}" method="GET" role="search" class="border-b border-slate-200 bg-white px-4 py-2 md:hidden">
        <input type="search" name="q" value="{{ $headerSearch }}" placeholder="Tìm sản phẩm..." aria-label="Tìm sản phẩm"
               class="block w-full rounded-full bg-slate-100 px-5 py-2.5 text-sm placeholder:text-slate-500 focus:ring-2 focus:ring-brand-100 focus:outline-none">
    </form>

    @if (session('status'))
        <div class="mx-auto mt-4 w-full max-w-7xl px-4 sm:px-6">
            <div class="rounded-md border-l-4 border-brand-600 bg-brand-50 px-4 py-3 text-sm font-semibold text-brand-800" role="status">{{ session('status') }}</div>
        </div>
    @endif

    {{-- Lỗi nghiệp vụ không gắn với một ô nhập cụ thể (giỏ hàng, đơn hàng) --}}
    @if ($errors->hasAny(['cart', 'order']))
        <div class="mx-auto mt-4 w-full max-w-7xl px-4 sm:px-6">
            <div class="rounded-md border-l-4 border-red-600 bg-red-50 px-4 py-3 text-sm font-semibold text-red-700" role="alert">
                {{ $errors->first('cart') ?: $errors->first('order') }}
            </div>
        </div>
    @endif

    {{-- Banner tràn toàn chiều ngang (trang chủ) --}}
    {{ $hero ?? '' }}

    <main id="main" class="mx-auto w-full max-w-7xl flex-1 px-4 py-6 sm:px-6 sm:py-10">
        {{ $slot }}
    </main>

    <footer class="mt-12 bg-slate-100 text-slate-700">
        <div class="mx-auto max-w-7xl px-4 sm:px-6">
            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-300 py-6">
                <x-logo compact />
                <a href="tel:{{ preg_replace('/\s+/', '', $contact['hotline']) }}" class="btn-primary">Gọi {{ $contact['hotline'] }}</a>
            </div>

            <div class="grid gap-8 py-10 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <p class="label-mono text-slate-600">Liên hệ</p>
                    <ul class="mt-4 space-y-2">
                        <li><a href="mailto:{{ $contact['email'] }}" class="font-semibold text-brand-700 hover:underline">{{ $contact['email'] }}</a></li>
                        <li>{{ $contact['address'] }}</li>
                        <li>{{ $contact['hours'] }}</li>
                    </ul>
                </div>

                <nav aria-labelledby="footer-categories">
                    <p id="footer-categories" class="label-mono text-slate-600">Sản phẩm</p>
                    <ul class="mt-4 space-y-2">
                        @foreach ($navCategories as $footerCategory)
                            <li><a href="{{ route('categories.show', $footerCategory) }}" class="hover:text-brand-700">{{ $footerCategory->name }}</a></li>
                        @endforeach
                    </ul>
                </nav>

                <nav aria-labelledby="footer-support">
                    <p id="footer-support" class="label-mono text-slate-600">Hỗ trợ</p>
                    <ul class="mt-4 space-y-2">
                        <li><a href="{{ route('pages.guide') }}" class="hover:text-brand-700">Hướng dẫn mua hàng</a></li>
                        <li><a href="{{ route('pages.shipping') }}" class="hover:text-brand-700">Giao hàng và phí ship</a></li>
                        <li><a href="{{ route('pages.payment') }}" class="hover:text-brand-700">Thanh toán</a></li>
                        <li><a href="{{ route('pages.returns') }}" class="hover:text-brand-700">Đổi trả và bảo hành</a></li>
                    </ul>
                </nav>

                <nav aria-labelledby="footer-account">
                    <p id="footer-account" class="label-mono text-slate-600">Tài khoản</p>
                    <ul class="mt-4 space-y-2">
                        @auth
                            <li><a href="{{ route('orders.index') }}" class="hover:text-brand-700">Đơn hàng của tôi</a></li>
                            <li><a href="{{ route('cart.index') }}" class="hover:text-brand-700">Giỏ hàng</a></li>
                        @else
                            <li><a href="{{ route('login') }}" class="hover:text-brand-700">Đăng nhập</a></li>
                            <li><a href="{{ route('register') }}" class="hover:text-brand-700">Tạo tài khoản</a></li>
                        @endauth
                    </ul>
                    <p class="label-mono mt-6 text-slate-600">Thanh toán</p>
                    <p class="mt-2">Tiền mặt khi nhận hàng (COD).</p>
                </nav>
            </div>

            <div class="border-t border-slate-300 py-5 text-xs text-slate-600">
                <p>© {{ now()->year }} MTMIoT. Bảo lưu mọi quyền.</p>
            </div>
        </div>
    </footer>
</body>
</html>
