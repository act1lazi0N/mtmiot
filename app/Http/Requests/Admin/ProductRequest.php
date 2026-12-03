<?php

namespace App\Http\Requests\Admin;

use App\Models\Product;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Dùng chung cho tạo mới và cập nhật sản phẩm.
 */
class ProductRequest extends FormRequest
{
    /** Số ảnh tối đa của một sản phẩm (gồm cả ảnh đã có). */
    public const MAX_IMAGES = 8;

    /**
     * Route đã nằm sau middleware "admin".
     */
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    /**
     * Slug và SKU so trùng cả với sản phẩm đã xóa mềm vì unique index trong DB vẫn tính các dòng đó.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $product = $this->currentProduct();

        return [
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')],
            'name' => ['required', 'string', 'max:255'],
            'slug' => [
                'required', 'string', 'max:255', 'alpha_dash:ascii',
                Rule::unique('products', 'slug')->ignore($product),
            ],
            'sku' => ['nullable', 'string', 'max:50', Rule::unique('products', 'sku')->ignore($product)],
            'brand' => ['nullable', 'string', 'max:100'],
            'price' => ['required', 'integer', 'min:0', 'max:2000000000'],
            'compare_at_price' => ['nullable', 'integer', 'max:2000000000', 'gt:price'],
            'stock' => ['required', 'integer', 'min:0', 'max:1000000'],
            'is_active' => ['boolean'],
            'short_description' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:200000'],
            'images' => ['nullable', 'array', 'max:'.self::MAX_IMAGES],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /**
     * Tổng số ảnh (đã có + tải lên thêm) không vượt quá giới hạn.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $existing = $this->currentProduct()?->images()->count() ?? 0;
                $files = $this->file('images');
                $uploading = is_array($files) ? count($files) : 0;

                if ($uploading > 0 && $existing + $uploading > self::MAX_IMAGES) {
                    $validator->errors()->add(
                        'images',
                        'Mỗi sản phẩm tối đa '.self::MAX_IMAGES.' ảnh, hiện đã có '.$existing.' ảnh.',
                    );
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'category_id' => 'danh mục',
            'name' => 'tên sản phẩm',
            'slug' => 'đường dẫn',
            'sku' => 'mã SKU',
            'brand' => 'thương hiệu',
            'price' => 'giá bán',
            'compare_at_price' => 'giá gốc',
            'stock' => 'tồn kho',
            'is_active' => 'trạng thái',
            'short_description' => 'mô tả ngắn',
            'description' => 'mô tả chi tiết',
            'images' => 'ảnh',
            'images.*' => 'ảnh',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'slug.alpha_dash' => 'Đường dẫn chỉ gồm chữ không dấu, số và dấu gạch ngang.',
            'compare_at_price.gt' => 'Giá gốc phải lớn hơn giá bán.',
        ];
    }

    /**
     * Chuẩn hóa dữ liệu: slug để trống thì tạo từ tên, SKU rỗng thì lưu null.
     */
    protected function prepareForValidation(): void
    {
        $slug = is_string($this->slug) ? Str::slug($this->slug) : '';
        $name = is_string($this->name) ? trim($this->name) : '';

        if ($slug === '' && $name !== '') {
            $slug = $this->uniqueSlug(Str::slug($name) ?: 'san-pham');
        }

        $this->merge([
            'name' => $name,
            'slug' => $slug,
            'sku' => is_string($this->sku) && trim($this->sku) !== '' ? trim($this->sku) : null,
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    /**
     * Thêm hậu tố -2, -3... nếu slug đã có sản phẩm khác dùng (kể cả đã xóa mềm).
     */
    private function uniqueSlug(string $base): string
    {
        $slug = $base;
        $suffix = 2;

        while (Product::withTrashed()
            ->where('slug', $slug)
            ->when($this->currentProduct(), fn ($query, Product $product) => $query->whereKeyNot($product->getKey()))
            ->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }

    private function currentProduct(): ?Product
    {
        $product = $this->route('product');

        return $product instanceof Product ? $product : null;
    }
}
