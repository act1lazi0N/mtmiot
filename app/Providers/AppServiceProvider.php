<?php

namespace App\Providers;

use App\Models\Category;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Menu danh mục trên header dùng ở mọi trang có layout chung.
        View::composer('components.layouts.app', function ($view): void {
            $view->with('navCategories', Category::orderBy('sort_order')->get(['id', 'name', 'slug']));
            $view->with('cartCount', (int) auth()->user()?->cartItems()->sum('quantity'));
        });
    }
}
