<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = 'Module '.fake()->unique()->bothify('??-###');

        return [
            'category_id' => Category::factory(),
            'name' => $name,
            'slug' => Str::slug($name),
            'sku' => fake()->unique()->bothify('MTM####'),
            'brand' => fake()->randomElement(['Espressif', 'Arduino', 'Waveshare', null]),
            'short_description' => fake()->sentence(),
            'description' => '<p>'.fake()->paragraph().'</p>',
            'price' => fake()->numberBetween(10, 500) * 1000,
            'compare_at_price' => null,
            'stock' => fake()->numberBetween(1, 100),
            'is_active' => true,
        ];
    }

    public function outOfStock(): static
    {
        return $this->state(fn () => ['stock' => 0]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }

    public function onSale(): static
    {
        return $this->state(fn (array $attributes) => [
            'compare_at_price' => (int) ($attributes['price'] * 1.3),
        ]);
    }
}
