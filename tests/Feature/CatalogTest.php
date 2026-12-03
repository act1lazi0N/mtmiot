<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_lists_categories_and_new_products(): void
    {
        $category = Category::factory()->create(['name' => 'Cảm biến']);
        $product = Product::factory()->for($category)->create(['name' => 'Cảm biến DHT22']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Cảm biến')
            ->assertSee($product->name);
    }

    public function test_category_page_only_shows_products_of_that_category(): void
    {
        $sensors = Category::factory()->create();
        $boards = Category::factory()->create();
        $sensor = Product::factory()->for($sensors)->create(['name' => 'Cảm biến siêu âm HC-SR04']);
        $board = Product::factory()->for($boards)->create(['name' => 'Mạch ESP32 DevKit']);

        $this->get(route('categories.show', $sensors))
            ->assertOk()
            ->assertSee($sensor->name)
            ->assertDontSee($board->name);
    }

    public function test_search_matches_name_and_sku(): void
    {
        $esp = Product::factory()->create(['name' => 'Mạch ESP32 DevKit', 'sku' => 'HS0001']);
        $relay = Product::factory()->create(['name' => 'Module relay 1 kênh', 'sku' => 'HS0002']);

        $this->get(route('products.index', ['q' => 'esp32']))
            ->assertOk()
            ->assertSee($esp->name)
            ->assertDontSee($relay->name);

        $this->get(route('products.index', ['q' => 'HS0002']))
            ->assertSee($relay->name)
            ->assertDontSee($esp->name);
    }

    public function test_inactive_products_are_hidden_from_list_and_detail_page(): void
    {
        $hidden = Product::factory()->inactive()->create(['name' => 'Sản phẩm đã ẩn']);

        $this->get(route('products.index'))->assertDontSee($hidden->name);
        $this->get(route('products.show', $hidden))->assertNotFound();
    }

    public function test_in_stock_filter_hides_out_of_stock_products(): void
    {
        $available = Product::factory()->create(['name' => 'Còn hàng ABC']);
        $soldOut = Product::factory()->outOfStock()->create(['name' => 'Hết hàng XYZ']);

        $this->get(route('products.index', ['in_stock' => 1]))
            ->assertSee($available->name)
            ->assertDontSee($soldOut->name);
    }

    public function test_sorting_by_price_ascending(): void
    {
        Product::factory()->create(['name' => 'Đắt tiền', 'price' => 900_000]);
        Product::factory()->create(['name' => 'Rẻ tiền', 'price' => 10_000]);

        $this->get(route('products.index', ['sort' => 'price_asc']))
            ->assertSeeInOrder(['Rẻ tiền', 'Đắt tiền']);
    }

    public function test_malformed_query_parameters_do_not_crash_the_listing(): void
    {
        Product::factory()->create();

        $this->get('/san-pham?q[]=x&sort[]=y')->assertOk();
        $this->get('/san-pham?sort=drop_table')->assertOk();
    }

    public function test_product_page_shows_price_stock_and_description(): void
    {
        $product = Product::factory()->onSale()->create([
            'price' => 125_000,
            'stock' => 7,
            'description' => '<p>Điện áp hoạt động 3.3V</p>',
        ]);

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('125.000₫')
            ->assertSee('Còn 7 sản phẩm')
            ->assertSee('<p>Điện áp hoạt động 3.3V</p>', escape: false);
    }

    public function test_out_of_stock_product_shows_sold_out_status(): void
    {
        $product = Product::factory()->outOfStock()->create();

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('Hết hàng');
    }
}
