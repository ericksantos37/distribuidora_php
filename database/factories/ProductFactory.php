<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Product> */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->words(3, true);

        return [
            'category_id' => Category::factory(),
            'name' => $name,
            'slug' => Str::slug($name),
            'volume_ml' => 350,
            'units_per_package' => 12,
            'price' => fake()->randomFloat(2, 5, 200),
            'stock' => 10,
            'is_alcoholic' => false,
            'is_active' => true,
        ];
    }
}
