<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\Category;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class CategoryController extends Controller
{
    public function index(): View
    {
        $categories = Category::query()
            ->withCount('products')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('admin.categories.index', compact('categories'));
    }

    public function create(): View
    {
        return view('admin.categories.create', ['category' => new Category(['sort_order' => 0])]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        $category = Category::create($request->validated());

        return redirect()->route('admin.categories.index')
            ->with('status', "Đã thêm danh mục \"{$category->name}\".");
    }

    public function edit(Category $category): View
    {
        return view('admin.categories.edit', compact('category'));
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $category->update($request->validated());

        return redirect()->route('admin.categories.index')
            ->with('status', "Đã cập nhật danh mục \"{$category->name}\".");
    }

    /**
     * Không xóa danh mục còn sản phẩm, kể cả sản phẩm đã xóa mềm (khóa ngoại chặn ở DB).
     */
    public function destroy(Category $category): RedirectResponse
    {
        if ($category->products()->withTrashed()->exists()) {
            return back()->withErrors([
                'admin' => "Danh mục \"{$category->name}\" vẫn còn sản phẩm (kể cả sản phẩm đã xóa) nên không xóa được.",
            ]);
        }

        $category->delete();

        return redirect()->route('admin.categories.index')
            ->with('status', "Đã xóa danh mục \"{$category->name}\".");
    }
}
