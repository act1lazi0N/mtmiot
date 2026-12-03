<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CatalogAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->admin = User::factory()->admin()->create();
    }

    /**
     * @return array<string, mixed>
     */
    private function productPayload(Category $category, array $overrides = []): array
    {
        return array_merge([
            'category_id' => $category->id,
            'name' => 'Mạch ESP32 DevKit V1',
            'slug' => '',
            'sku' => 'ESP32-01',
            'brand' => 'Espressif',
            'price' => 120000,
            'compare_at_price' => '',
            'stock' => 15,
            'is_active' => '1',
            'short_description' => '',
            'description' => '<p>Mạch Wi-Fi + Bluetooth.</p>',
        ], $overrides);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $product = Product::factory()->create();

        $this->get(route('admin.categories.index'))->assertRedirect(route('login'));
        $this->get(route('admin.products.index'))->assertRedirect(route('login'));
        $this->delete(route('admin.products.destroy', $product))->assertRedirect(route('login'));
    }

    public function test_non_admin_is_forbidden(): void
    {
        $customer = User::factory()->create();
        $category = Category::factory()->create();
        $product = Product::factory()->for($category)->create();

        $this->actingAs($customer)->get(route('admin.categories.index'))->assertForbidden();
        $this->actingAs($customer)->post(route('admin.categories.store'), ['name' => 'X'])->assertForbidden();
        $this->actingAs($customer)->get(route('admin.products.index'))->assertForbidden();
        $this->actingAs($customer)->post(route('admin.products.store'), $this->productPayload($category))->assertForbidden();
        $this->actingAs($customer)->delete(route('admin.products.destroy', $product))->assertForbidden();

        $this->assertDatabaseCount('categories', 1);
        $this->assertNotSoftDeleted($product);
    }

    public function test_category_index_lists_categories_with_product_count(): void
    {
        $category = Category::factory()->create(['name' => 'Cảm biến']);
        Product::factory()->count(3)->for($category)->create();

        $this->actingAs($this->admin)->get(route('admin.categories.index'))
            ->assertOk()
            ->assertSee('Cảm biến')
            ->assertSee($category->slug);

        $this->actingAs($this->admin)->get(route('admin.categories.create'))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.categories.edit', $category))->assertOk();
    }

    public function test_admin_can_create_category_with_auto_slug(): void
    {
        Category::factory()->create(['name' => 'Cảm biến', 'slug' => 'cam-bien']);

        $this->actingAs($this->admin)->post(route('admin.categories.store'), [
            'name' => 'Cảm biến',
            'slug' => '',
            'description' => 'Nhiệt độ, độ ẩm',
            'sort_order' => '',
        ])->assertRedirect(route('admin.categories.index'))->assertSessionHas('status');

        $this->assertDatabaseHas('categories', ['slug' => 'cam-bien-2', 'sort_order' => 0]);
    }

    public function test_category_slug_must_be_unique(): void
    {
        Category::factory()->create(['slug' => 'mach-dieu-khien']);

        $this->actingAs($this->admin)->post(route('admin.categories.store'), [
            'name' => 'Mạch',
            'slug' => 'mach-dieu-khien',
            'sort_order' => 1,
        ])->assertSessionHasErrors('slug');
    }

    public function test_admin_can_update_category_keeping_its_slug(): void
    {
        $category = Category::factory()->create(['slug' => 'module']);

        $this->actingAs($this->admin)->put(route('admin.categories.update', $category), [
            'name' => 'Module mở rộng',
            'slug' => 'module',
            'description' => '',
            'sort_order' => 5,
        ])->assertRedirect(route('admin.categories.index'))->assertSessionHasNoErrors();

        $category->refresh();
        $this->assertSame('Module mở rộng', $category->name);
        $this->assertSame('module', $category->slug);
        $this->assertSame(5, $category->sort_order);
    }

    public function test_admin_can_delete_empty_category(): void
    {
        $category = Category::factory()->create();

        $this->actingAs($this->admin)->delete(route('admin.categories.destroy', $category))
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('status');

        $this->assertModelMissing($category);
    }

    public function test_category_with_products_cannot_be_deleted(): void
    {
        $category = Category::factory()->create();
        Product::factory()->for($category)->create();

        $this->actingAs($this->admin)
            ->from(route('admin.categories.index'))
            ->delete(route('admin.categories.destroy', $category))
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHasErrors('admin');

        $this->assertModelExists($category);
    }

    public function test_category_with_only_soft_deleted_products_cannot_be_deleted(): void
    {
        $category = Category::factory()->create();
        Product::factory()->for($category)->create()->delete();

        $this->actingAs($this->admin)
            ->delete(route('admin.categories.destroy', $category))
            ->assertSessionHasErrors('admin');

        $this->assertModelExists($category);
    }

    public function test_product_index_filters_by_search_category_and_status(): void
    {
        $sensors = Category::factory()->create();
        $boards = Category::factory()->create();
        $dht = Product::factory()->for($sensors)->create(['name' => 'Cảm biến DHT22', 'sku' => 'SEN-001']);
        $esp = Product::factory()->for($boards)->create(['name' => 'Mạch ESP32', 'sku' => 'BRD-001']);
        $hidden = Product::factory()->for($boards)->inactive()->create(['name' => 'Mạch cũ đã ẩn']);
        $soldOut = Product::factory()->for($sensors)->outOfStock()->create(['name' => 'Cảm biến hết hàng']);

        $this->actingAs($this->admin)->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee($dht->name)
            ->assertSee($hidden->name);

        $this->actingAs($this->admin)->get(route('admin.products.index', ['q' => 'BRD-001']))
            ->assertSee($esp->name)
            ->assertDontSee($dht->name);

        $this->actingAs($this->admin)->get(route('admin.products.index', ['category' => $sensors->id]))
            ->assertSee($dht->name)
            ->assertDontSee($esp->name);

        $this->actingAs($this->admin)->get(route('admin.products.index', ['status' => 'hidden']))
            ->assertSee($hidden->name)
            ->assertDontSee($esp->name);

        $this->actingAs($this->admin)->get(route('admin.products.index', ['status' => 'out_of_stock']))
            ->assertSee($soldOut->name)
            ->assertDontSee($dht->name);

        $this->actingAs($this->admin)->get(route('admin.products.index', ['q' => ['x'], 'status' => ['y']]))
            ->assertOk();
    }

    public function test_admin_can_create_product_with_images(): void
    {
        Storage::fake('public');
        $category = Category::factory()->create();

        $this->actingAs($this->admin)->get(route('admin.products.create'))
            ->assertOk()
            ->assertSee($category->name)
            ->assertSee('enctype="multipart/form-data"', false);

        $response = $this->actingAs($this->admin)->post(route('admin.products.store'), $this->productPayload($category, [
            'images' => [
                UploadedFile::fake()->image('a.jpg', 400, 400),
                UploadedFile::fake()->image('b.png', 400, 400),
            ],
        ]));

        $product = Product::firstWhere('sku', 'ESP32-01');
        $this->assertNotNull($product);
        $response->assertRedirect(route('admin.products.edit', $product))->assertSessionHas('status');

        $this->assertSame('mach-esp32-devkit-v1', $product->slug);
        $this->assertSame(120000, $product->price);
        $this->assertTrue($product->is_active);
        $this->assertSame('Mạch Wi-Fi + Bluetooth.', $product->short_description);

        $images = $product->images;
        $this->assertCount(2, $images);
        $this->assertSame([1, 2], $images->pluck('sort_order')->all());
        foreach ($images as $image) {
            $this->assertStringStartsWith('products/', $image->path);
            Storage::disk('public')->assertExists($image->path);
        }

        $this->actingAs($this->admin)->get(route('admin.products.edit', $product))
            ->assertOk()
            ->assertSee('data-editor', false);
    }

    public function test_product_description_is_sanitized(): void
    {
        $category = Category::factory()->create();

        $this->actingAs($this->admin)->post(route('admin.products.store'), $this->productPayload($category, [
            'description' => '<p onclick="alert(1)">An toàn</p><script>alert("xss")</script>',
        ]))->assertSessionHasNoErrors();

        $description = Product::firstWhere('sku', 'ESP32-01')->description;
        $this->assertStringContainsString('An toàn', $description);
        $this->assertStringNotContainsString('<script', $description);
        $this->assertStringNotContainsString('onclick', $description);
    }

    public function test_compare_at_price_must_be_greater_than_price(): void
    {
        $category = Category::factory()->create();

        $this->actingAs($this->admin)->post(route('admin.products.store'), $this->productPayload($category, [
            'price' => 100000,
            'compare_at_price' => 100000,
        ]))->assertSessionHasErrors('compare_at_price');

        $this->assertDatabaseCount('products', 0);

        $this->actingAs($this->admin)->post(route('admin.products.store'), $this->productPayload($category, [
            'price' => 100000,
            'compare_at_price' => 130000,
        ]))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('products', ['sku' => 'ESP32-01', 'compare_at_price' => 130000]);
    }

    public function test_duplicate_sku_is_rejected_even_for_soft_deleted_products(): void
    {
        $category = Category::factory()->create();
        Product::factory()->create(['sku' => 'DUP-1']);
        Product::factory()->create(['sku' => 'DUP-2'])->delete();

        $this->actingAs($this->admin)->post(route('admin.products.store'), $this->productPayload($category, ['sku' => 'DUP-1']))
            ->assertSessionHasErrors('sku');
        $this->actingAs($this->admin)->post(route('admin.products.store'), $this->productPayload($category, ['sku' => 'DUP-2']))
            ->assertSessionHasErrors('sku');
    }

    public function test_auto_slug_skips_soft_deleted_products(): void
    {
        $category = Category::factory()->create();
        Product::factory()->create(['slug' => 'mach-esp32-devkit-v1'])->delete();

        $this->actingAs($this->admin)->post(route('admin.products.store'), $this->productPayload($category))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('products', ['sku' => 'ESP32-01', 'slug' => 'mach-esp32-devkit-v1-2']);
    }

    public function test_update_keeps_own_sku_and_slug(): void
    {
        $product = Product::factory()->create(['sku' => 'KEEP-1', 'slug' => 'giu-nguyen', 'short_description' => 'Cũ']);

        $this->actingAs($this->admin)->put(route('admin.products.update', $product), $this->productPayload($product->category, [
            'name' => 'Tên mới',
            'slug' => 'giu-nguyen',
            'sku' => 'KEEP-1',
            'price' => 99000,
            'is_active' => '0',
            'short_description' => 'Mô tả ngắn mới',
        ]))->assertRedirect(route('admin.products.edit', 'giu-nguyen'))->assertSessionHasNoErrors();

        $product->refresh();
        $this->assertSame('Tên mới', $product->name);
        $this->assertSame('KEEP-1', $product->sku);
        $this->assertSame(99000, $product->price);
        $this->assertFalse($product->is_active);
        $this->assertSame('Mô tả ngắn mới', $product->short_description);
    }

    public function test_product_images_are_limited_to_eight(): void
    {
        Storage::fake('public');
        $product = Product::factory()->create();
        foreach (range(1, 7) as $order) {
            $product->images()->create(['path' => "products/old-{$order}.jpg", 'sort_order' => $order]);
        }

        $this->actingAs($this->admin)->put(route('admin.products.update', $product), $this->productPayload($product->category, [
            'sku' => $product->sku,
            'images' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')],
        ]))->assertSessionHasErrors('images');

        $this->assertSame(7, $product->images()->count());

        $this->actingAs($this->admin)->put(route('admin.products.update', $product), $this->productPayload($product->category, [
            'sku' => $product->sku,
            'images' => [UploadedFile::fake()->image('a.jpg')],
        ]))->assertSessionHasNoErrors();

        $this->assertSame(8, $product->images()->count());
        $this->assertSame(8, $product->images()->max('sort_order'));
    }

    public function test_non_image_upload_is_rejected(): void
    {
        Storage::fake('public');
        $category = Category::factory()->create();

        $this->actingAs($this->admin)->post(route('admin.products.store'), $this->productPayload($category, [
            'images' => [UploadedFile::fake()->create('virus.php', 10, 'application/x-php')],
        ]))->assertSessionHasErrors('images.0');

        $this->assertDatabaseCount('products', 0);
    }

    public function test_destroy_soft_deletes_product_and_keeps_images(): void
    {
        Storage::fake('public');
        $product = Product::factory()->create();
        $image = $product->images()->create([
            'path' => UploadedFile::fake()->image('a.jpg')->store('products', 'public'),
            'sort_order' => 1,
        ]);

        $this->actingAs($this->admin)->delete(route('admin.products.destroy', $product))
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('status');

        $this->assertSoftDeleted($product);
        $this->assertModelExists($image);
        Storage::disk('public')->assertExists($image->path);
    }

    public function test_destroy_image_removes_file_and_row(): void
    {
        Storage::fake('public');
        $product = Product::factory()->create();
        $image = $product->images()->create([
            'path' => UploadedFile::fake()->image('a.jpg')->store('products', 'public'),
            'sort_order' => 1,
        ]);

        $this->actingAs($this->admin)->delete(route('admin.products.images.destroy', [$product, $image]))
            ->assertRedirect(route('admin.products.edit', $product))
            ->assertSessionHas('status');

        $this->assertModelMissing($image);
        Storage::disk('public')->assertMissing($image->path);
    }

    public function test_destroy_image_of_another_product_returns_404(): void
    {
        Storage::fake('public');
        $product = Product::factory()->create();
        $other = Product::factory()->create();
        $image = $other->images()->create([
            'path' => UploadedFile::fake()->image('a.jpg')->store('products', 'public'),
            'sort_order' => 1,
        ]);

        $this->actingAs($this->admin)->delete(route('admin.products.images.destroy', [$product, $image]))
            ->assertNotFound();

        $this->assertModelExists($image);
        Storage::disk('public')->assertExists($image->path);
    }
}
