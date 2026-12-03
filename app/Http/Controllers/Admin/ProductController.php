<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Support\HtmlSanitizer;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    /** @var array<string, string> Bộ lọc trạng thái: khóa trên URL => nhãn hiển thị. */
    public const STATUSES = [
        'active' => 'Đang bán',
        'hidden' => 'Đang ẩn',
        'out_of_stock' => 'Hết hàng',
    ];

    public function __construct(private HtmlSanitizer $sanitizer) {}

    public function index(Request $request): View
    {
        // Tham số trên URL có thể bị sửa tay, nên chỉ nhận chuỗi.
        $rawSearch = $request->query('q');
        $search = is_string($rawSearch) ? trim(mb_substr($rawSearch, 0, 100)) : '';
        $rawStatus = $request->query('status');
        $status = is_string($rawStatus) && isset(self::STATUSES[$rawStatus]) ? $rawStatus : '';
        $rawCategory = $request->query('category');
        $categoryId = is_string($rawCategory) && ctype_digit($rawCategory) ? (int) $rawCategory : null;

        $products = Product::query()
            ->with(['primaryImage', 'category'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%");
                });
            })
            ->when($categoryId, fn ($query) => $query->where('category_id', $categoryId))
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'hidden', fn ($query) => $query->where('is_active', false))
            ->when($status === 'out_of_stock', fn ($query) => $query->where('stock', 0))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.products.index', [
            'products' => $products,
            'categories' => $this->categoryOptions(),
            'search' => $search,
            'status' => $status,
            'statuses' => self::STATUSES,
            'categoryId' => $categoryId,
        ]);
    }

    public function create(): View
    {
        return view('admin.products.create', [
            'product' => new Product(['is_active' => true, 'stock' => 0]),
            'categories' => $this->categoryOptions(),
        ]);
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $product = DB::transaction(function () use ($request): Product {
            $product = Product::create($this->productAttributes($request));
            $this->storeImages($product, $request->file('images', []));

            return $product;
        });

        return redirect()->route('admin.products.edit', $product)
            ->with('status', "Đã thêm sản phẩm \"{$product->name}\".");
    }

    public function edit(Product $product): View
    {
        $product->load('images');

        return view('admin.products.edit', [
            'product' => $product,
            'categories' => $this->categoryOptions(),
        ]);
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        DB::transaction(function () use ($request, $product): void {
            $product->update($this->productAttributes($request));
            $this->storeImages($product, $request->file('images', []));
        });

        return redirect()->route('admin.products.edit', $product)
            ->with('status', 'Đã lưu thay đổi.');
    }

    /**
     * Xóa mềm: giữ lại ảnh vì đơn hàng cũ vẫn có thể hiển thị sản phẩm này.
     */
    public function destroy(Product $product): RedirectResponse
    {
        $product->delete();

        return redirect()->route('admin.products.index')
            ->with('status', "Đã xóa sản phẩm \"{$product->name}\".");
    }

    /**
     * Xóa một ảnh của sản phẩm (cả file trên disk lẫn bản ghi).
     */
    public function destroyImage(Product $product, ProductImage $image): RedirectResponse
    {
        Storage::disk('public')->delete($image->path);
        $image->delete();

        return redirect()->route('admin.products.edit', $product)
            ->with('status', 'Đã xóa ảnh.');
    }

    /**
     * Lọc HTML mô tả; mô tả ngắn để trống thì lấy từ mô tả chi tiết.
     *
     * @return array<string, mixed>
     */
    private function productAttributes(ProductRequest $request): array
    {
        $attributes = $request->safe()->except('images');
        $attributes['description'] = $this->sanitizer->clean($attributes['description'] ?? null);

        $shortDescription = trim((string) ($attributes['short_description'] ?? ''));
        $attributes['short_description'] = $shortDescription !== ''
            ? $shortDescription
            : ($this->sanitizer->excerpt($attributes['description']) ?: null);

        return $attributes;
    }

    /**
     * Lưu ảnh tải lên vào disk "public", nối tiếp sau ảnh cuối cùng.
     *
     * @param  array<int, UploadedFile>|UploadedFile  $files
     */
    private function storeImages(Product $product, array|UploadedFile $files): void
    {
        $files = is_array($files) ? $files : [$files];
        $sortOrder = (int) $product->images()->max('sort_order');

        foreach ($files as $file) {
            $product->images()->create([
                'path' => $file->store('products', 'public'),
                'sort_order' => ++$sortOrder,
            ]);
        }
    }

    /**
     * @return Collection<int, Category>
     */
    private function categoryOptions(): Collection
    {
        return Category::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'name']);
    }
}
