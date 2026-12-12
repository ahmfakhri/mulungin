<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAccountApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_list_existing_customer_and_collector_accounts(): void
    {
        $admin = $this->createAccount('admin', 'admin@example.test');
        $customer = $this->createAccount('customer', 'customer@example.test');
        $collector = $this->createAccount('collector', 'collector@example.test');

        $response = $this->withToken($admin->createToken('test')->plainTextToken)
            ->getJson('/api/admin/accounts');

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonFragment([
                'id' => $customer->id,
                'role' => 'customer',
                'is_active' => true,
                'bookings_count' => 0,
                'collected_batches_count' => 0,
            ])
            ->assertJsonFragment([
                'id' => $collector->id,
                'role' => 'collector',
                'is_active' => true,
            ])
            ->assertJsonMissing(['email' => $admin->email])
            ->assertJsonMissingPath('data.0.password');
    }

    public function test_non_admin_cannot_list_or_suspend_accounts(): void
    {
        $customer = $this->createAccount('customer', 'customer@example.test');
        $otherCustomer = $this->createAccount('customer', 'other@example.test');
        $token = $customer->createToken('test')->plainTextToken;

        $this->withToken($token)->getJson('/api/admin/accounts')->assertForbidden();
        $this->withToken($token)
            ->patchJson("/api/admin/accounts/{$otherCustomer->id}/status", ['is_active' => false])
            ->assertForbidden();
    }

    public function test_admin_can_suspend_an_account_and_revoke_its_existing_tokens(): void
    {
        $admin = $this->createAccount('admin', 'admin@example.test');
        $customer = $this->createAccount('customer', 'customer@example.test');
        $customerToken = $customer->createToken('customer-session')->plainTextToken;

        $response = $this->withToken($admin->createToken('admin-session')->plainTextToken)
            ->patchJson("/api/admin/accounts/{$customer->id}/status", ['is_active' => false]);

        $response->assertOk()
            ->assertJson([
                'status' => 'success',
                'data' => ['id' => $customer->id, 'is_active' => false],
            ]);
        $this->assertDatabaseHas('users', ['id' => $customer->id, 'is_active' => false]);
        $this->assertDatabaseMissing('personal_access_tokens', ['tokenable_id' => $customer->id]);
        $this->app['auth']->forgetGuards();
        $this->withToken($customerToken)->getJson('/api/auth/me')->assertUnauthorized();
        $this->postJson('/api/auth/login', [
            'email' => $customer->email,
            'password' => 'password123',
        ])->assertForbidden()->assertJson(['message' => 'Akun ini sedang ditangguhkan']);
    }

    public function test_admin_can_reactivate_a_suspended_account(): void
    {
        $admin = $this->createAccount('admin', 'admin@example.test');
        $customer = $this->createAccount('customer', 'customer@example.test', false);

        $this->withToken($admin->createToken('admin-session')->plainTextToken)
            ->patchJson("/api/admin/accounts/{$customer->id}/status", ['is_active' => true])
            ->assertOk()
            ->assertJsonPath('data.is_active', true);

        $this->postJson('/api/auth/login', [
            'email' => $customer->email,
            'password' => 'password123',
        ])->assertOk();
    }

    public function test_admin_cannot_change_another_admin_account_status(): void
    {
        $admin = $this->createAccount('admin', 'admin@example.test');
        $otherAdmin = $this->createAccount('admin', 'other-admin@example.test');

        $this->withToken($admin->createToken('admin-session')->plainTextToken)
            ->patchJson("/api/admin/accounts/{$otherAdmin->id}/status", ['is_active' => false])
            ->assertUnprocessable();

        $this->assertDatabaseHas('users', ['id' => $otherAdmin->id, 'is_active' => true]);
    }

    private function createAccount(string $role, string $email, bool $isActive = true): User
    {
        static $phone = 81000000000;

        return User::create([
            'name' => ucfirst($role).' Test',
            'email' => $email,
            'phone' => (string) ++$phone,
            'password' => Hash::make('password123'),
            'role' => $role,
            'is_active' => $isActive,
        ]);
    }
}
