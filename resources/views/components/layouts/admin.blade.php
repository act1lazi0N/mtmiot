@props(['title' => null])

@php
    $navItems = [
        ['route' => 'admin.dashboard', 'match' => 'admin.dashboard', 'label' => 'Thống kê'],
        ['route' => 'admin.orders.index', 'match' => 'admin.orders.*', 'label' => 'Đơn hàng'],
        ['route' => 'admin.products.index', 'match' => 'admin.products.*', 'label' => 'Sản phẩm'],
        ['route' => 'admin.categories.index', 'match' => 'admin.categories.*', 'label' => 'Danh mục'],
        ['route' => 'admin.users.index', 'match' => 'admin.users.*', 'label' => 'Người dùng'],
    ];
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title.' | ' : '' }}Quản trị {{ config('app.name') }}</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/admin.js'])
</head>
<body class="min-h-screen bg-slate-100 font-sans text-slate-900 antialiased">
    <div class="flex min-h-screen flex-col md:flex-row">
        <aside class="shrink-0 bg-slate-900 text-slate-300 md:w-60">
            <div class="flex items-center justify-between px-5 py-4">
                <a href="{{ route('admin.dashboard') }}" class="text-lg font-bold text-white">MTM<span class="text-brand-500">IoT</span> <span class="text-xs font-medium text-slate-400">Admin</span></a>
            </div>
            <nav class="flex gap-1 overflow-x-auto px-3 pb-3 text-sm md:flex-col md:overflow-visible" aria-label="Quản trị">
                @foreach ($navItems as $item)
                    <a href="{{ route($item['route']) }}"
                       @class([
                           'shrink-0 rounded-lg px-3 py-2 whitespace-nowrap',
                           'bg-brand-600 font-semibold text-white' => request()->routeIs($item['match']),
                           'hover:bg-slate-800 hover:text-white' => ! request()->routeIs($item['match']),
                       ])>{{ $item['label'] }}</a>
                @endforeach
                <a href="{{ route('home') }}" class="shrink-0 rounded-lg px-3 py-2 whitespace-nowrap hover:bg-slate-800 hover:text-white md:mt-4">← Về cửa hàng</a>
            </nav>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="flex items-center justify-between gap-4 border-b border-slate-200 bg-white px-4 py-3 sm:px-6">
                <h1 class="text-lg font-bold">{{ $title ?? 'Quản trị' }}</h1>
                <div class="flex items-center gap-3 text-sm">
                    <span class="hidden text-slate-600 sm:inline">{{ auth()->user()->name }}</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="text-slate-600 hover:text-red-600">Đăng xuất</button>
                    </form>
                </div>
            </header>

            <main class="flex-1 space-y-4 p-4 sm:p-6">
                @if (session('status'))
                    <div class="rounded-lg border border-brand-100 bg-brand-50 px-4 py-3 text-sm text-brand-800" role="status">{{ session('status') }}</div>
                @endif
                @if ($errors->has('admin'))
                    <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">{{ $errors->first('admin') }}</div>
                @endif

                {{ $slot }}
            </main>
        </div>
    </div>
</body>
</html>
