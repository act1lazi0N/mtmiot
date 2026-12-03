<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('/san-pham', [ProductController::class, 'index'])->name('products.index');
Route::get('/san-pham/{product}', [ProductController::class, 'show'])->name('products.show');
Route::get('/danh-muc/{category}', [ProductController::class, 'index'])->name('categories.show');

Route::view('/huong-dan-mua-hang', 'pages.guide')->name('pages.guide');
Route::view('/giao-hang', 'pages.shipping')->name('pages.shipping');
Route::view('/thanh-toan-cod', 'pages.payment')->name('pages.payment');
Route::view('/doi-tra-bao-hanh', 'pages.returns')->name('pages.returns');

Route::middleware('auth')->group(function () {
    Route::get('/gio-hang', [CartController::class, 'index'])->name('cart.index');
    Route::post('/gio-hang', [CartController::class, 'store'])->name('cart.store');
    Route::patch('/gio-hang/{cartItem}', [CartController::class, 'update'])->name('cart.update');
    Route::delete('/gio-hang/{cartItem}', [CartController::class, 'destroy'])->name('cart.destroy');

    Route::get('/thanh-toan', [CheckoutController::class, 'create'])->name('checkout.create');
    Route::post('/thanh-toan', [CheckoutController::class, 'store'])->name('checkout.store');

    Route::get('/don-hang', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/don-hang/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('/don-hang/{order}/huy', [OrderController::class, 'cancel'])->name('orders.cancel');
});

/*
| Khu vực quản trị. Tất cả route đều cần đăng nhập + role admin.
*/
Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {
    Route::get('/', Admin\DashboardController::class)->name('dashboard');

    Route::resource('categories', Admin\CategoryController::class)->except(['show']);

    Route::resource('products', Admin\ProductController::class)->except(['show']);
    Route::delete('products/{product}/images/{image}', [Admin\ProductController::class, 'destroyImage'])
        ->scopeBindings()
        ->name('products.images.destroy');

    Route::get('orders', [Admin\OrderController::class, 'index'])->name('orders.index');
    Route::get('orders/{order}', [Admin\OrderController::class, 'show'])->name('orders.show');
    Route::patch('orders/{order}/status', [Admin\OrderController::class, 'updateStatus'])->name('orders.status');

    Route::get('users', [Admin\UserController::class, 'index'])->name('users.index');
    Route::patch('users/{user}/lock', [Admin\UserController::class, 'toggleLock'])->name('users.lock');
});
