<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Support\HtmlSanitizer;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * Nạp danh mục và sản phẩm từ storage/app/scraped/hshop/products.json
 * (tạo bằng `php artisan hshop:scrape`). Chạy lại nhiều lần không bị nhân đôi dữ liệu.
 */
class CatalogSeeder extends Seeder
{
    public function run(HtmlSanitizer $sanitizer): void
    {
        $dir = config('hshop.output_dir');
        $file = $dir.'/products.json';

        if (! File::exists($file)) {
            $this->command?->warn("Không thấy {$file}. Hãy chạy `php artisan hshop:scrape` trước rồi seed lại.");

            return;
        }

        $data = json_decode(File::get($file), true, flags: JSON_THROW_ON_ERROR);
        $disk = Storage::disk('public');

        DB::transaction(function () use ($data, $dir, $disk, $sanitizer) {
            $categoryIds = [];
            foreach ($data['categories'] as $i => $c) {
                $category = Category::updateOrCreate(
                    ['slug' => $c['slug']],
                    ['name' => $c['name'], 'description' => $c['description'], 'sort_order' => $i + 1],
                );
                $categoryIds[$c['slug']] = $category->id;
            }

            $usedSkus = [];
            foreach ($data['products'] as $p) {
                // SKU phải duy nhất; bỏ trống nếu bị trùng hoặc không có.
                $sku = $p['sku'];
                if ($sku === null || isset($usedSkus[$sku])) {
                    $sku = null;
                } else {
                    $usedSkus[$sku] = true;
                }

                $description = $sanitizer->clean($p['content_html'], stripLinks: true);

                $product = Product::withTrashed()->updateOrCreate(
                    ['slug' => $p['slug']],
                    [
                        'category_id' => $categoryIds[$p['category']],
                        'name' => $p['name'],
                        'sku' => $sku,
                        'brand' => $p['brand'],
                        'short_description' => $sanitizer->excerpt($description) ?: null,
                        'description' => $description,
                        'price' => $p['price'],
                        'compare_at_price' => $p['compare_at_price'],
                        'stock' => $p['stock'],
                        'is_active' => true,
                        'source_url' => $p['source_url'],
                        'deleted_at' => null,
                    ],
                );

                // Thay toàn bộ ảnh bằng bộ ảnh đã tải về.
                $product->images()->delete();
                foreach ($p['images'] as $order => $filename) {
                    $source = "{$dir}/images/{$filename}";
                    if (! File::exists($source)) {
                        continue;
                    }
                    $path = "products/{$filename}";
                    $disk->put($path, File::get($source));
                    $product->images()->create(['path' => $path, 'sort_order' => $order]);
                }
            }
        });

        $this->command?->info(sprintf(
            'Đã nạp %d danh mục, %d sản phẩm, %d ảnh.',
            count($data['categories']),
            count($data['products']),
            array_sum(array_map(fn ($p) => count($p['images']), $data['products'])),
        ));
    }
}
