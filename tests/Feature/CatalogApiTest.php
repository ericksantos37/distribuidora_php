<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_categories_count_only_active_products(): void
    {
        $category = Category::factory()->create();
        Product::factory()->for($category)->create();
        Product::factory()->for($category)->create(['is_active' => false]);

        $this->getJson('/api/categories')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.products_count', 1);
    }

    public function test_products_are_paginated_and_hide_inactive(): void
    {
        Product::factory(3)->create();
        Product::factory()->create(['is_active' => false]);

        $this->getJson('/api/products?per_page=2')->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 3);
    }

    public function test_products_can_be_filtered_by_category_and_search(): void
    {
        $beers = Category::factory()->create(['slug' => 'cervejas']);
        Product::factory()->for($beers)->create(['name' => 'Pilsen', 'slug' => 'pilsen', 'brand' => 'Serra']);
        Product::factory()->for($beers)->create(['name' => 'Stout', 'slug' => 'stout', 'brand' => 'Outra']);
        Product::factory()->create(['name' => 'Suco', 'slug' => 'suco', 'brand' => 'Serra']);

        $this->getJson('/api/products?category=cervejas')->assertJsonPath('meta.total', 2);
        $this->getJson('/api/products?search=serra')->assertJsonPath('meta.total', 2);
        $this->getJson('/api/products?category=cervejas&search=serra')
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.slug', 'pilsen');
    }

    public function test_invalid_page_size_is_rejected(): void
    {
        $this->getJson('/api/products?per_page=1000')->assertJsonValidationErrors('per_page');
    }

    public function test_product_details_are_available_by_slug(): void
    {
        Product::factory()->create(['slug' => 'pilsen', 'price' => 42.9, 'stock' => 0]);
        Product::factory()->create(['slug' => 'oculto', 'is_active' => false]);

        $this->getJson('/api/products/pilsen')->assertOk()
            ->assertJsonPath('data.price', '42.90')
            ->assertJsonPath('data.in_stock', false)
            ->assertJsonStructure(['data' => ['category' => ['name', 'slug']]]);
        $this->getJson('/api/products/oculto')->assertNotFound();
    }

    public function test_seeder_can_run_twice_without_duplicates(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('categories', 6);
        $this->assertDatabaseCount('products', 10);
    }
}
