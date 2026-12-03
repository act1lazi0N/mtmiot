<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    /** @var array<string, string> Các kiểu sắp xếp: khóa trên URL => nhãn hiển thị. */
    public const SORTS = [
        'newest' => 'Mới nhất',
        'price_asc' => 'Giá tăng dần',
        'price_desc' => 'Giá giảm dần',
        'name' => 'Tên A-Z',
    ];

    /**
     * Danh sách sản phẩm: dùng chung cho "Tất cả sản phẩm", trang danh mục và kết quả tìm kiếm.
     */
    public function index(Request $request, ?Category $category = null): View
    {
        // Tham số trên URL có thể bị sửa tay (ví dụ ?q[]=x), nên chỉ nhận chuỗi.
        $rawSearch = $request->query('q');
        $search = is_string($rawSearch) ? trim(mb_substr($rawSearch, 0, 100)) : '';
        $rawSort = $request->query('sort');
        $sort = is_string($rawSort) && isset(self::SORTS[$rawSort]) ? $rawSort : 'newest';
        $inStockOnly = $request->boolean('in_stock');

        $products = Product::active()
            ->with('primaryImage')
            ->when($category, fn ($query) => $query->whereBelongsTo($category))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%")
                        ->orWhere('brand', 'like', "%{$search}%");
                });
            })
            ->when($inStockOnly, fn ($query) => $query->where('stock', '>', 0))
            ->when($sort === 'price_asc', fn ($query) => $query->orderBy('price'))
            ->when($sort === 'price_desc', fn ($query) => $query->orderByDesc('price'))
            ->when($sort === 'name', fn ($query) => $query->orderBy('name'))
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        return view('products.index', [
            'category' => $category,
            'products' => $products,
            'search' => $search,
            'sort' => $sort,
            'sorts' => self::SORTS,
            'inStockOnly' => $inStockOnly,
        ]);
    }

    public function show(Product $product): View
    {
        abort_unless($product->is_active, 404);

        $product->load(['images', 'category']);

        $relatedProducts = Product::active()
            ->with('primaryImage')
            ->whereBelongsTo($product->category)
            ->whereKeyNot($product->getKey())
            ->latest('id')
            ->limit(4)
            ->get();

        return view('products.show', compact('product', 'relatedProducts'));
    }
}
