<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    private const ACCOUNT = [
        'name' => 'Maria', 'email' => 'maria@example.com',
        'password' => 'segredo-123', 'password_confirmation' => 'segredo-123',
    ];

    private const DELIVERY = [
        'phone' => '+55 (11) 98765-4321', 'zip_code' => '01310-100', 'street' => 'Avenida Paulista',
        'number' => 'S/N', 'neighborhood' => 'Bela Vista', 'city' => 'São Paulo', 'state' => 'sp',
    ];

    public function test_delivery_info_is_optional_on_registration(): void
    {
        $this->postJson('/api/register', self::ACCOUNT)->assertCreated()
            ->assertJsonPath('user.phone', null)
            ->assertJsonCount(7, 'user.missing_delivery_fields');
    }

    public function test_delivery_info_can_be_sent_on_registration(): void
    {
        $this->postJson('/api/register', [...self::ACCOUNT, ...self::DELIVERY])->assertCreated()
            ->assertJsonPath('user.phone', '11987654321')
            ->assertJsonPath('user.address.zip_code', '01310100')
            ->assertJsonPath('user.address.state', 'SP')
            ->assertJsonPath('user.missing_delivery_fields', []);
    }

    public function test_user_can_complete_profile_in_steps(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->patchJson('/api/me', ['phone' => '1133334444'])->assertOk()
            ->assertJsonPath('data.phone', '1133334444')
            ->assertJsonCount(6, 'data.missing_delivery_fields');
        $this->patchJson('/api/me', array_diff_key(self::DELIVERY, ['phone' => 1]))->assertOk()
            ->assertJsonPath('data.phone', '1133334444')
            ->assertJsonPath('data.missing_delivery_fields', []);
    }

    public function test_invalid_delivery_info_is_rejected(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->patchJson('/api/me', ['phone' => '123', 'zip_code' => '999', 'state' => 'XX', 'name' => ''])
            ->assertJsonValidationErrors(['phone', 'zip_code', 'state', 'name']);
        $this->patchJson('/api/me', ['phone' => 'abc', 'zip_code' => 'abc'])
            ->assertJsonValidationErrors(['phone', 'zip_code']);
    }

    public function test_profile_update_cannot_change_role_email_or_password(): void
    {
        $user = User::factory()->create(['email' => 'maria@example.com']);
        $password = $user->password;
        Sanctum::actingAs($user);

        $this->patchJson('/api/me', ['role' => 'admin', 'email' => 'x@example.com', 'password' => 'outra-senha'])->assertOk();

        $user = $user->fresh();
        $this->assertSame(UserRole::User, $user->role);
        $this->assertSame('maria@example.com', $user->email);
        $this->assertSame($password, $user->password);
    }

    public function test_profile_update_requires_login(): void
    {
        $this->patchJson('/api/me', ['phone' => '1133334444'])->assertUnauthorized();
    }
}
