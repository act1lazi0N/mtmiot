<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * Lấy dữ liệu mẫu từ hshop.vn theo config/hshop.php.
 *
 * Kết quả:
 *   storage/app/scraped/hshop/products.json   (danh mục + sản phẩm, HTML mô tả còn thô)
 *   storage/app/scraped/hshop/images/*        (ảnh sản phẩm)
 *
 * Lệnh này KHÔNG ghi vào database. Dữ liệu được nạp vào DB bằng `php artisan db:seed`.
 * Chạy lại lệnh sẽ bỏ qua các ảnh đã tải.
 */
#[Signature('hshop:scrape {--no-images : Chỉ lấy dữ liệu, không tải ảnh}')]
#[Description('Lấy 80 sản phẩm mẫu từ hshop.vn vào storage/app/scraped/hshop')]
class ScrapeHshop extends Command
{
    /** @var array<string, true> Sản phẩm đã lấy (theo alias), tránh trùng giữa các collection. */
    private array $seen = [];

    public function handle(): int
    {
        $config = config('hshop');
        $outputDir = $config['output_dir'];
        $imageDir = $outputDir.'/images';
        File::ensureDirectoryExists($imageDir);

        $categories = [];
        $products = [];

        foreach ($config['categories'] as $category) {
            $categories[] = [
                'slug' => $category['slug'],
                'name' => $category['name'],
                'description' => $category['description'],
            ];

            $target = array_sum($category['sources']);
            $count = 0;
            $this->line("<comment>{$category['name']}</comment> (cần {$target})");

            // Lấy theo nguồn chính trước, thiếu bao nhiêu thì bù từ nguồn dự phòng.
            $plan = $category['sources'];
            foreach ($category['fallback'] ?? [] as $handle) {
                $plan[$handle] = null;
            }

            foreach ($plan as $handle => $wanted) {
                $wanted ??= $target - $count;
                if ($wanted <= 0) {
                    break;
                }

                $picked = $this->pickFromCollection($handle, $wanted, $config, $category['exclude'] ?? []);
                $this->line(sprintf('  %-45s %d/%d', $handle, count($picked), $wanted));

                foreach ($picked as $item) {
                    $products[] = $this->mapProduct($item, $category['slug'], $config);
                }
                $count += count($picked);
            }

            if ($count < $target) {
                $this->warn('  Thiếu '.($target - $count)." sản phẩm: thêm handle vào 'fallback' trong config/hshop.php");
            }
        }

        $this->newLine();
        $this->info('Đã chọn '.count($products).' sản phẩm.');

        if (! $this->option('no-images')) {
            $products = $this->downloadImages($products, $imageDir, $config);
        }

        File::put(
            $outputDir.'/products.json',
            json_encode([
                'source' => $config['base_url'],
                'scraped_at' => now()->toIso8601String(),
                'categories' => $categories,
                'products' => $products,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        );

        $this->info("Đã lưu {$outputDir}/products.json");
        $this->line('Bước tiếp theo: php artisan db:seed');

        return self::SUCCESS;
    }

    /**
     * Đọc lần lượt các trang của một collection, lấy đủ $wanted sản phẩm còn hàng,
     * có ảnh, chưa được chọn ở collection khác và tên không chứa từ khóa bị loại.
     *
     * @param  list<string>  $excludeKeywords
     * @return list<array<string, mixed>>
     */
    private function pickFromCollection(string $handle, int $wanted, array $config, array $excludeKeywords = []): array
    {
        $picked = [];

        for ($page = 1; $page <= $config['max_pages'] && count($picked) < $wanted; $page++) {
            $this->pause($config['delay_ms']);

            try {
                $response = $this->http($config)
                    ->get("{$config['base_url']}/collections/{$handle}/products.json", ['page' => $page])
                    ->throw();
            } catch (Throwable $e) {
                $this->warn("  Không đọc được {$handle} trang {$page}: {$e->getMessage()}");
                break;
            }

            $items = $response->json('products') ?? [];
            if ($items === []) {
                break;
            }

            foreach ($items as $item) {
                $alias = $item['alias'] ?? null;
                if (! $alias || isset($this->seen[$alias])) {
                    continue;
                }
                if (! ($item['available'] ?? false) || empty($item['images']) || (int) ($item['price'] ?? 0) <= 0) {
                    continue;
                }
                // hshop có xếp nhầm danh mục (ví dụ màn hình nằm trong "mach-rf"), nên lọc theo tên.
                if (Str::contains($item['name'] ?? '', $excludeKeywords, ignoreCase: true)) {
                    continue;
                }

                $this->seen[$alias] = true;
                $picked[] = $item;

                if (count($picked) >= $wanted) {
                    break;
                }
            }
        }

        return $picked;
    }

    /** @return array<string, mixed> */
    private function mapProduct(array $item, string $categorySlug, array $config): array
    {
        $variant = $item['variants'][0] ?? [];
        $price = (int) round((float) $item['price']);
        $compareAt = (int) round((float) ($variant['compare_at_price'] ?? 0));
        $stock = (int) ($variant['inventory_quantity'] ?? 0);

        return [
            'source_id' => $item['id'],
            'slug' => $item['alias'],
            'name' => trim($item['name']),
            'category' => $categorySlug,
            'brand' => $item['vendor'] ?: null,
            'sku' => trim((string) ($variant['sku'] ?? '')) ?: null,
            'price' => $price,
            'compare_at_price' => $compareAt > $price ? $compareAt : null,
            'stock' => max(0, min($stock, $config['max_stock'])),
            'tags' => array_values($item['tags'] ?? []),
            'content_html' => $item['content'] ?? '',
            'source_url' => $config['base_url'].'/'.$item['alias'],
            'image_urls' => array_slice($item['images'], 0, $config['max_images']),
            'images' => [],
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $products
     * @return list<array<string, mixed>>
     */
    private function downloadImages(array $products, string $imageDir, array $config): array
    {
        $total = array_sum(array_map(fn ($p) => count($p['image_urls']), $products));
        $this->info("Tải {$total} ảnh (bỏ qua ảnh đã có)...");
        $bar = $this->output->createProgressBar($total);

        foreach ($products as &$product) {
            foreach ($product['image_urls'] as $i => $url) {
                $ext = strtolower(pathinfo(parse_url($url, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION));
                $ext = in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true) ? $ext : 'jpg';
                $filename = "{$product['slug']}-".($i + 1).".{$ext}";
                $target = "{$imageDir}/{$filename}";

                if (! File::exists($target)) {
                    $this->pause($config['image_delay_ms']);

                    try {
                        $response = $this->http($config)->get($url)->throw();
                        if (! str_starts_with((string) $response->header('Content-Type'), 'image/')) {
                            throw new \RuntimeException('không phải file ảnh');
                        }
                        File::put($target, $response->body());
                    } catch (Throwable $e) {
                        $this->newLine();
                        $this->warn("  Bỏ qua ảnh {$url}: {$e->getMessage()}");
                        $bar->advance();

                        continue;
                    }
                }

                $product['images'][] = $filename;
                $bar->advance();
            }
        }
        unset($product);

        $bar->finish();
        $this->newLine();

        return $products;
    }

    private function http(array $config): PendingRequest
    {
        return Http::withUserAgent($config['user_agent'])
            ->timeout(20)
            ->retry(2, 2000, throw: false);
    }

    private function pause(int $ms): void
    {
        usleep($ms * 1000);
    }
}
