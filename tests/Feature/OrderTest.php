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

class OrderTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customer = User::factory()->withDeliveryInfo()->create(['name' => 'Maria <b>Silva</b>']);
        $this->product = Product::factory()->create(['name' => 'Cerveja', 'price' => 19.99, 'stock' => 10]);
        Sanctum::actingAs($this->customer);
    }

    private function item(int $quantity, ?Product $product = null): array
    {
        return ['product_id' => ($product ?? $this->product)->id, 'quantity' => $quantity];
    }

    private function placeOrder(int $quantity = 3): Order
    {
        return Order::place($this->customer, [$this->item($quantity)], PaymentMethod::CreditCard);
    }

    public function test_order_uses_database_prices_and_reduces_stock(): void
    {
        $other = Product::factory()->create(['price' => 0.10, 'stock' => 5]);

        $this->postJson('/api/orders', ['payment_method' => 'pix', 'items' => [[...$this->item(3), 'price' => 0.01], $this->item(3, $other)]])
            ->assertCreated()
            ->assertJsonPath('data.total', '60.27')
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.payment_method', 'pix')
            ->assertJsonPath('data.payment_method_label', 'Pix')
            ->assertJsonPath('data.items.0.subtotal', '59.97')
            ->assertJsonPath('data.address.city', 'São Paulo');

        $this->assertSame(7, $this->product->fresh()->stock);
        $this->assertSame(2, $other->fresh()->stock);
    }

    public function test_order_requires_phone_and_address(): void
    {
        $this->customer->update(['phone' => null, 'street' => null]);

        $this->postJson('/api/orders', ['payment_method' => 'pix', 'items' => [$this->item(1)]])
            ->assertJsonValidationErrors(['phone', 'street'])
            ->assertJsonMissingValidationErrors('city');
        $this->assertSame(10, $this->product->fresh()->stock);
    }

    public function test_failed_item_cancels_the_whole_order(): void
    {
        $scarce = Product::factory()->create(['stock' => 1]);
        $inactive = Product::factory()->create(['is_active' => false]);

        $this->postJson('/api/orders', ['payment_method' => 'pix', 'items' => [$this->item(2), $this->item(2, $scarce), $this->item(1, $inactive)]])
            ->assertJsonValidationErrors(['items.1.quantity', 'items.2.product_id']);

        $this->assertDatabaseEmpty('orders');
        $this->assertSame(10, $this->product->fresh()->stock);
    }

    public function test_invalid_items_are_rejected(): void
    {
        $this->postJson('/api/orders', ['payment_method' => 'pix', 'items' => []])->assertJsonValidationErrors('items');
        $this->postJson('/api/orders', ['payment_method' => 'pix', 'items' => [$this->item(0)]])->assertJsonValidationErrors('items.0.quantity');
        $this->postJson('/api/orders', ['payment_method' => 'pix', 'items' => [$this->item(-5)]])->assertJsonValidationErrors('items.0.quantity');
        $this->postJson('/api/orders', ['payment_method' => 'pix', 'items' => [$this->item(1), $this->item(1)]])->assertJsonValidationErrors('items.0.product_id');
    }

    public function test_payment_method_is_required_and_must_be_valid(): void
    {
        $this->postJson('/api/orders', ['items' => [$this->item(1)]])->assertJsonValidationErrors('payment_method');
        $this->postJson('/api/orders', ['items' => [$this->item(1)], 'payment_method' => 'fiado'])
            ->assertJsonValidationErrors('payment_method');
        $this->assertSame(10, $this->product->fresh()->stock);
    }

    public function test_order_without_payment_method_from_before_the_field_still_opens(): void
    {
        $order = $this->placeOrder();
        $order->forceFill(['payment_method' => null])->save();

        $this->getJson("/api/orders/{$order->id}")->assertOk()->assertJsonPath('data.payment_method_label', null);
        $this->get($this->getJson("/api/orders/{$order->id}/receipt")->json('print_url'))
            ->assertOk()->assertDontSee('Forma de pagamento');
    }

    public function test_order_history_does_not_change_with_product_or_address(): void
    {
        $order = $this->placeOrder();
        $this->customer->update(['city' => 'Santos']);
        $this->product->delete();

        $this->getJson("/api/orders/{$order->id}")->assertOk()
            ->assertJsonPath('data.address.city', 'São Paulo')
            ->assertJsonPath('data.items.0.product_name', 'Cerveja')
            ->assertJsonPath('data.items.0.product_id', null);
        $this->postJson("/api/orders/{$order->id}/cancel")->assertOk();
    }

    public function test_customer_can_cancel_only_pending_orders_and_stock_returns_once(): void
    {
        $order = $this->placeOrder();
        $this->postJson("/api/orders/{$order->id}/cancel")->assertOk()->assertJsonPath('data.status', 'cancelled');
        $this->postJson("/api/orders/{$order->id}/cancel")->assertConflict();
        $this->assertSame(10, $this->product->fresh()->stock);

        $order = $this->placeOrder();
        $order->changeStatus(OrderStatus::Delivering);
        $this->postJson("/api/orders/{$order->id}/cancel")->assertConflict();
        $this->assertSame(7, $this->product->fresh()->stock);
    }

    public function test_customers_cannot_see_or_change_orders_of_others(): void
    {
        $order = $this->placeOrder();
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/orders')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("/api/orders/{$order->id}")->assertNotFound();
        $this->getJson("/api/orders/{$order->id}/receipt")->assertNotFound();
        $this->postJson("/api/orders/{$order->id}/cancel")->assertNotFound();
        $this->getJson('/api/admin/orders')->assertForbidden();
        $this->patchJson("/api/admin/orders/{$order->id}/status", ['status' => 'delivered'])->assertForbidden();
    }

    public function test_employee_follows_the_order_status(): void
    {
        $order = $this->placeOrder();
        Sanctum::actingAs(User::factory()->role(UserRole::Employee)->create());
        $url = "/api/admin/orders/{$order->id}/status";

        $this->getJson('/api/admin/orders?status=pending')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/admin/orders?status=delivered')->assertOk()->assertJsonCount(0, 'data');
        $this->patchJson($url, ['status' => 'delivered'])->assertConflict();
        $this->patchJson($url, ['status' => 'delivering'])->assertOk()->assertJsonPath('data.status_label', 'Em entrega');
        $this->patchJson($url, ['status' => 'delivered'])->assertOk();
        $this->patchJson($url, ['status' => 'cancelled'])->assertConflict();
        $this->assertSame(7, $this->product->fresh()->stock);
    }

    public function test_receipt_link_opens_without_token_and_expires(): void
    {
        $order = $this->placeOrder();
        $url = $this->getJson("/api/orders/{$order->id}/receipt")->assertOk()->json('print_url');
        $this->app['auth']->forgetGuards();

        $this->get($url)->assertOk()
            ->assertSee('Pedido nº 000001')
            ->assertSee('R$ 59,97')
            ->assertSee('Cartão de crédito')
            ->assertSee('(11) 98765-4321')
            ->assertSee('Maria <b>Silva</b>'); // aparece como texto, não vira HTML

        $this->get("/comprovantes/{$order->id}")->assertForbidden();
        $this->placeOrder(1); // pedido 2: a assinatura do pedido 1 não serve para ele
        $this->get(str_replace('/comprovantes/1', '/comprovantes/2', $url))->assertForbidden();
        $this->travel(31)->minutes();
        $this->get($url)->assertForbidden();
    }
}
