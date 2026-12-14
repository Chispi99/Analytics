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
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = ucfirst(fake()->unique()->sentence(3, false));
        $price = fake()->randomFloat(2, 15, 650);

        return [
            'category_id' => Category::factory(),
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(1000, 9999),
            'sku' => strtoupper(fake()->unique()->bothify('SKU-####-??')),
            'brand' => fake()->randomElement(['NovaTech', 'Aether', 'Lumix', 'Veloce', 'Kroma']),
            'description' => fake()->paragraph(3),
            'price' => $price,
            'compare_at_price' => fake()->boolean(35) ? round($price * 1.2, 2) : null,
            'stock' => fake()->numberBetween(5, 50),
            'image_url' => null,
            'is_active' => true,
            'is_featured' => fake()->boolean(25),
        ];
    }
}
