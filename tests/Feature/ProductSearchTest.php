<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductSearchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $waters = Category::factory()->create(['slug' => 'aguas']);
        $beers = Category::factory()->create(['slug' => 'cervejas']);

        Product::factory()->for($waters)->create(['name' => 'Água com Gás', 'brand' => 'Serra Azul']);
        Product::factory()->for($beers)->create(['name' => 'Pack de Cerveja', 'brand' => 'Serra Clara']);
        Product::factory()->for($beers)->create(['name' => 'Cerveja Pilsen', 'brand' => 'Serra Clara']);
        Product::factory()->for($beers)->create(['name' => 'Cerveja Antiga', 'is_active' => false]);
    }

    private function names(string $url): array
    {
        return $this->getJson($url)->assertOk()->json('data.*.name');
    }

    public function test_search_accepts_partial_names_ignoring_accents_case_and_word_order(): void
    {
        $this->assertSame(['Cerveja Pilsen', 'Pack de Cerveja'], $this->names('/api/products?search=cerv'));

        foreach (['agua', 'ÁGUA', 'água', 'gás águ', 'azul agua'] as $term) {
            $this->assertSame(['Água com Gás'], $this->names('/api/products?search='.urlencode($term)), $term);
        }
    }

    public function test_search_by_name_inside_a_category(): void
    {
        $this->assertCount(3, $this->names('/api/products?search=serra'));
        $this->assertSame(['Água com Gás'], $this->names('/api/products?search=serra&category=aguas'));
        $this->assertSame([], $this->names('/api/products?search=pilsen&category=aguas'));
    }

    public function test_symbols_are_not_treated_as_wildcards(): void
    {
        $this->assertSame([], $this->names('/api/products?search=%25'));
        $this->assertSame([], $this->names('/api/products?search=_'));
    }

    public function test_suggestions_show_names_starting_with_the_term_first(): void
    {
        Product::factory()->create(['name' => 'Barril para Cerveja']);

        $this->assertSame(
            ['Cerveja Pilsen', 'Barril para Cerveja', 'Pack de Cerveja'],
            $this->names('/api/products/suggestions?search=cer')
        );
        $this->assertSame(['Cerveja Pilsen', 'Pack de Cerveja'], $this->names('/api/products/suggestions?search=cer&category=cervejas'));
        $this->getJson('/api/products/suggestions')->assertJsonValidationErrors('search');
    }

    public function test_suggestions_are_limited(): void
    {
        Product::factory(10)->sequence(fn ($sequence) => ['name' => "Suco {$sequence->index}"])->create();

        $this->assertCount(8, $this->names('/api/products/suggestions?search=suco'));
    }

    public function test_search_follows_name_changes(): void
    {
        Product::where('name', 'Cerveja Pilsen')->sole()->update(['name' => 'Chope Claro']);

        $this->assertSame(['Chope Claro'], $this->names('/api/products?search=chop'));
        $this->assertSame([], $this->names('/api/products?search=pilsen'));
    }

    public function test_admin_search_includes_inactive_products(): void
    {
        Sanctum::actingAs(User::factory()->role(UserRole::Employee)->create());

        $this->assertSame(['Cerveja Antiga'], $this->names('/api/admin/products?search=antig&category=cervejas'));
    }
}
