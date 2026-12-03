<?php

namespace App\Http\Requests\Admin;

use App\Models\Category;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Dùng chung cho tạo mới và cập nhật danh mục.
 */
class CategoryRequest extends FormRequest
{
    /**
     * Route đã nằm sau middleware "admin".
     */
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => [
                'required', 'string', 'max:255', 'alpha_dash:ascii',
                Rule::unique('categories', 'slug')->ignore($this->currentCategory()),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'tên danh mục',
            'slug' => 'đường dẫn',
            'description' => 'mô tả',
            'sort_order' => 'thứ tự',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'slug.alpha_dash' => 'Đường dẫn chỉ gồm chữ không dấu, số và dấu gạch ngang.',
        ];
    }

    /**
     * Slug để trống thì tạo từ tên; thứ tự để trống thì là 0.
     */
    protected function prepareForValidation(): void
    {
        $slug = is_string($this->slug) ? Str::slug($this->slug) : '';
        $name = is_string($this->name) ? trim($this->name) : '';

        if ($slug === '' && $name !== '') {
            $slug = $this->uniqueSlug(Str::slug($name) ?: 'danh-muc');
        }

        $this->merge([
            'name' => $name,
            'slug' => $slug,
            'sort_order' => $this->filled('sort_order') ? $this->sort_order : 0,
        ]);
    }

    /**
     * Thêm hậu tố -2, -3... nếu slug đã có danh mục khác dùng.
     */
    private function uniqueSlug(string $base): string
    {
        $slug = $base;
        $suffix = 2;

        while (Category::query()
            ->where('slug', $slug)
            ->when($this->currentCategory(), fn ($query, Category $category) => $query->whereKeyNot($category->getKey()))
            ->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }

    private function currentCategory(): ?Category
    {
        $category = $this->route('category');

        return $category instanceof Category ? $category : null;
    }
}
