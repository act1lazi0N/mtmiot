<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $categories = Category::query()
            ->orderBy('sort_order')
            ->withCount(['products' => fn ($query) => $query->active()])
            ->with(['products' => fn ($query) => $query->active()->with('primaryImage')->latest('id')->limit(1)])
            ->get();

        $newProducts = Product::active()->with('primaryImage')->latest('id')->limit(8)->get();

        $saleProducts = Product::active()
            ->with('primaryImage')
            ->whereColumn('compare_at_price', '>', 'price')
            ->latest('id')
            ->limit(4)
            ->get();

        return view('home', compact('categories', 'newProducts', 'saleProducts'));
    }
}
