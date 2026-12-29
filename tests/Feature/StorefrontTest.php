<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\UserRole;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StorefrontTest extends TestCase
{
    use RefreshDatabase;

    public function test_best_sellers_ignore_cancelled_orders_and_inactive_products(): void
    {
        $customer = User::factory()->withDeliveryInfo()->create();
        [$a, $b, $c] = Product::factory(3)->sequence(['name' => 'A'], ['name' => 'B'], ['name' => 'C'])->create();
        Product::factory()->create(['name' => 'Inativo', 'is_active' => false]);
        $order = fn (Product $product, int $quantity) => Order::place(
            $customer, [['product_id' => $product->id, 'quantity' => $quantity]], PaymentMethod::Pix
        );

        $order($b, 2);
        $order($c, 1);
        $order($c, 4);
        $order($a, 9)->changeStatus(OrderStatus::Cancelled);

        $this->assertSame(['C', 'B', 'A'], $this->getJson('/api/products/best-sellers')->assertOk()->json('data.*.name'));
    }

    public function test_on_sale_filter_and_order_charges_promotional_price(): void
    {
        Product::factory()->create();
        $sale = Product::factory()->create(['price' => 20, 'promotional_price' => 14.99]);

        $this->getJson('/api/products?on_sale=1')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.price', '20.00')
            ->assertJsonPath('data.0.promotional_price', '14.99');
        $this->getJson('/api/products')->assertJsonCount(2, 'data');

        $order = Order::place(
            User::factory()->withDeliveryInfo()->create(), [['product_id' => $sale->id, 'quantity' => 2]], PaymentMethod::Pix
        );
        $this->assertSame('29.98', $order->total);
    }

    public function test_products_can_be_fetched_by_ids_for_the_cart(): void
    {
        [$a, , $c] = Product::factory(3)->create();
        $inactive = Product::factory()->create(['is_active' => false]);

        $ids = $this->getJson("/api/products?ids[]={$a->id}&ids[]={$c->id}&ids[]={$inactive->id}")->assertOk()->json('data.*.id');

        $this->assertEqualsCanonicalizing([$a->id, $c->id], $ids);
        $this->getJson('/api/products?ids[]=x')->assertJsonValidationErrors('ids.0');
    }

    public function test_promotional_price_must_be_lower_than_price(): void
    {
        Sanctum::actingAs(User::factory()->role(UserRole::Admin)->create());
        $product = Product::factory()->create(['price' => 20]);
        $url = "/api/admin/products/{$product->id}";

        $this->postJson('/api/admin/products', [
            'category_id' => $product->category_id, 'name' => 'X', 'volume_ml' => 1, 'price' => 5, 'promotional_price' => 5,
        ])->assertJsonValidationErrors('promotional_price');
        $this->patchJson($url, ['promotional_price' => 20])->assertJsonValidationErrors('promotional_price');
        $this->patchJson($url, ['promotional_price' => 15])->assertOk()->assertJsonPath('data.promotional_price', '15.00');
        $this->patchJson($url, ['price' => 10])->assertJsonValidationErrors('promotional_price');
        $this->patchJson($url, ['price' => 10, 'promotional_price' => null])->assertOk()->assertJsonPath('data.promotional_price', null);
    }

    public function test_site_pages_load_the_vue_app_and_backend_paths_do_not(): void
    {
        $this->withoutVite();

        foreach (['/', '/catalogo', '/produtos/cerveja-pilsen', '/apicultura'] as $path) {
            $this->get($path)->assertOk()->assertSee('id="app"', false);
        }
        foreach (['/api/nada', '/storage/nada.png', '/images/nada.png'] as $path) {
            $this->assertNotSame(200, $this->get($path)->status(), $path);
        }
    }
}
