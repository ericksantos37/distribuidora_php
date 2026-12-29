<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->role(UserRole::Admin)->create());
    }

    public function test_category_crud(): void
    {
        $id = $this->postJson('/api/admin/categories', ['name' => 'Águas'])
            ->assertCreated()->assertJsonPath('data.slug', 'aguas')->json('data.id');

        $this->getJson("/api/admin/categories/{$id}")->assertOk()->assertJsonPath('data.products_count', 0);
        $this->putJson("/api/admin/categories/{$id}", ['name' => 'Águas'])->assertOk();
        $this->putJson("/api/admin/categories/{$id}", ['name' => 'Águas e Sucos'])->assertOk()
            ->assertJsonPath('data.name', 'Águas e Sucos')
            ->assertJsonPath('data.slug', 'aguas');
        $this->getJson('/api/admin/categories')->assertOk()->assertJsonCount(1, 'data');
        $this->deleteJson("/api/admin/categories/{$id}")->assertNoContent();
        $this->assertDatabaseEmpty('categories');
    }

    public function test_category_name_must_be_unique(): void
    {
        Category::factory()->create(['name' => 'Vinhos']);

        $this->postJson('/api/admin/categories', ['name' => 'Vinhos'])->assertJsonValidationErrors('name');
    }

    public function test_category_with_products_cannot_be_deleted(): void
    {
        $product = Product::factory()->create();

        $this->deleteJson("/api/admin/categories/{$product->category_id}")->assertConflict();
        $this->assertDatabaseCount('categories', 1);
    }

    public function test_product_crud(): void
    {
        $category = Category::factory()->create();
        $data = ['category_id' => $category->id, 'name' => 'Cerveja Pilsen', 'volume_ml' => 350, 'price' => 4.5];

        $id = $this->postJson('/api/admin/products', $data)->assertCreated()
            ->assertJsonPath('data.slug', 'cerveja-pilsen')
            ->assertJsonPath('data.price', '4.50')
            ->assertJsonPath('data.stock', 0)
            ->assertJsonPath('data.is_active', true)
            ->assertJsonPath('data.category.id', $category->id)
            ->json('data.id');

        $this->patchJson("/api/admin/products/{$id}", ['stock' => 30, 'is_active' => false])->assertOk()
            ->assertJsonPath('data.stock', 30)
            ->assertJsonPath('data.name', 'Cerveja Pilsen');

        // Inativo: some do catálogo público, mas continua na administração.
        $this->getJson('/api/products')->assertJsonPath('meta.total', 0);
        $this->getJson('/api/admin/products')->assertJsonPath('meta.total', 1);
        $this->getJson("/api/admin/products/{$id}")->assertOk();

        $this->deleteJson("/api/admin/products/{$id}")->assertNoContent();
        $this->getJson("/api/admin/products/{$id}")->assertNotFound();
    }

    public function test_products_can_be_filtered_by_status(): void
    {
        Product::factory()->create(['name' => 'Normal']);
        Product::factory()->create(['name' => 'Inativo', 'is_active' => false]);
        Product::factory()->create(['name' => 'Esgotado', 'stock' => 0]);
        $names = fn (string $status) => $this->getJson("/api/admin/products?status={$status}")->assertOk()->json('data.*.name');

        $this->assertSame(['Esgotado', 'Normal'], $names('active'));
        $this->assertSame(['Inativo'], $names('inactive'));
        $this->assertSame(['Esgotado'], $names('out_of_stock'));
        $this->getJson('/api/admin/products?status=x')->assertJsonValidationErrors('status');
    }

    public function test_products_with_the_same_name_get_different_slugs(): void
    {
        $data = ['category_id' => Category::factory()->create()->id, 'name' => 'Gin', 'volume_ml' => 750, 'price' => 80];

        $this->postJson('/api/admin/products', $data)->assertJsonPath('data.slug', 'gin');
        $this->postJson('/api/admin/products', $data)->assertJsonPath('data.slug', 'gin-2');
    }

    public function test_invalid_product_data_is_rejected(): void
    {
        $this->postJson('/api/admin/products', [])
            ->assertJsonValidationErrors(['category_id', 'name', 'volume_ml', 'price']);

        $product = Product::factory()->create();
        $this->patchJson("/api/admin/products/{$product->id}", ['price' => -1, 'stock' => -5, 'category_id' => 999, 'name' => null])
            ->assertJsonValidationErrors(['price', 'stock', 'category_id', 'name']);
    }
}
