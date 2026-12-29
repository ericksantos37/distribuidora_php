<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private const ACCOUNT = [
        'name' => 'Maria', 'email' => 'Maria@Example.com',
        'password' => 'segredo-123', 'password_confirmation' => 'segredo-123',
    ];

    public function test_registration_always_creates_a_regular_user(): void
    {
        $response = $this->postJson('/api/register', [...self::ACCOUNT, 'role' => 'admin'])
            ->assertCreated()
            ->assertJsonPath('user.role', 'user')
            ->assertJsonPath('user.email', 'maria@example.com')
            ->assertJsonMissingPath('user.password');

        $this->assertSame(UserRole::User, User::sole()->role);
        $this->assertNotSame('segredo-123', User::sole()->password);
        $this->withToken($response->json('token'))->getJson('/api/me')->assertOk()->assertJsonPath('data.name', 'Maria');
    }

    public function test_registration_rejects_duplicate_email_and_weak_password(): void
    {
        User::factory()->create(['email' => 'maria@example.com']);

        $this->postJson('/api/register', [...self::ACCOUNT, 'password' => '123', 'password_confirmation' => '123'])
            ->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_validation_messages_are_in_portuguese(): void
    {
        $this->app->setLocale('pt_BR');

        $errors = $this->postJson('/api/register', ['email' => 'x', 'password' => '123', 'phone' => '1'])->json('errors');

        $this->assertSame('Preencha o campo nome.', $errors['name'][0]);
        $this->assertSame('Informe um e-mail válido.', $errors['email'][0]);
        $this->assertContains('O campo senha deve ter pelo menos 8 caracteres.', $errors['password']);
        $this->assertStringContainsString('telefone com DDD', $errors['phone'][0]);
    }

    public function test_login_and_logout(): void
    {
        User::factory()->create(['email' => 'maria@example.com', 'password' => 'segredo-123']);

        $token = $this->postJson('/api/login', ['email' => 'MARIA@example.com', 'password' => 'segredo-123'])
            ->assertOk()->json('token');

        $this->withToken($token)->postJson('/api/logout')->assertNoContent();
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/me')->assertUnauthorized();
    }

    public function test_wrong_password_and_unknown_email_get_the_same_answer_and_are_throttled(): void
    {
        User::factory()->create(['email' => 'maria@example.com']);

        $wrong = $this->postJson('/api/login', ['email' => 'maria@example.com', 'password' => 'errada'])->assertUnprocessable();
        $unknown = $this->postJson('/api/login', ['email' => 'ninguem@example.com', 'password' => 'errada'])->assertUnprocessable();
        $this->assertSame($wrong->json(), $unknown->json());

        for ($i = 0; $i < 4; $i++) {
            $this->postJson('/api/login', ['email' => 'maria@example.com', 'password' => 'errada'])->assertUnprocessable();
        }
        $this->postJson('/api/login', ['email' => 'maria@example.com', 'password' => 'password'])->assertTooManyRequests();
    }

    public function test_expired_token_is_rejected(): void
    {
        $token = User::factory()->create()->createToken('api')->plainTextToken;

        $this->travel(8)->days();
        $this->withToken($token)->getJson('/api/me')->assertUnauthorized();
    }

    public function test_admin_routes_require_login_even_without_json_header(): void
    {
        $this->get('/api/admin/products')->assertUnauthorized();
        $this->deleteJson('/api/admin/products/1')->assertUnauthorized();
        $this->getJson('/api/admin/users')->assertUnauthorized();
    }

    public function test_regular_user_cannot_access_admin_routes(): void
    {
        $product = Product::factory()->create();
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/admin/products')->assertForbidden();
        $this->postJson('/api/admin/categories', ['name' => 'X'])->assertForbidden();
        $this->patchJson("/api/admin/products/{$product->id}", ['price' => 1])->assertForbidden();
        $this->deleteJson("/api/admin/products/{$product->id}")->assertForbidden();
        $this->getJson('/api/admin/users')->assertForbidden();
    }

    public function test_employee_can_edit_but_not_delete_or_manage_users(): void
    {
        $product = Product::factory()->create();
        $employee = User::factory()->role(UserRole::Employee)->create();
        Sanctum::actingAs($employee);

        $this->postJson('/api/admin/categories', ['name' => 'Sucos'])->assertCreated();
        $this->patchJson("/api/admin/products/{$product->id}", ['stock' => 5])->assertOk();
        $this->deleteJson("/api/admin/products/{$product->id}")->assertForbidden();
        $this->deleteJson("/api/admin/categories/{$product->category_id}")->assertForbidden();
        $this->patchJson("/api/admin/users/{$employee->id}/role", ['role' => 'admin'])->assertForbidden();
    }

    public function test_admin_can_change_roles_except_their_own(): void
    {
        $admin = User::factory()->role(UserRole::Admin)->create();
        $user = User::factory()->create();
        Sanctum::actingAs($admin);

        $this->getJson('/api/admin/users')->assertOk()->assertJsonPath('meta.total', 2);
        $this->patchJson("/api/admin/users/{$user->id}/role", ['role' => 'employee'])->assertOk()->assertJsonPath('data.role', 'employee');
        $this->patchJson("/api/admin/users/{$user->id}/role", ['role' => 'chefe'])->assertJsonValidationErrors('role');
        $this->patchJson("/api/admin/users/{$admin->id}/role", ['role' => 'user'])->assertConflict();
    }

    public function test_command_sets_role(): void
    {
        $user = User::factory()->create();

        $this->artisan('user:role', ['email' => $user->email, 'role' => 'admin'])->assertSuccessful();
        $this->assertSame(UserRole::Admin, $user->fresh()->role);
        $this->artisan('user:role', ['email' => $user->email, 'role' => 'x'])->assertFailed();
        $this->artisan('user:role', ['email' => 'nao@existe.com', 'role' => 'admin'])->assertFailed();
    }
}
