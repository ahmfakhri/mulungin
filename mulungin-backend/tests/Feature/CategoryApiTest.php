<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WasteCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CategoryApiTest extends TestCase
{
    use RefreshDatabase;

    // ========================================
    // GET /api/categories (Public)
    // ========================================

    public function test_get_categories_returns_only_active(): void
    {
        WasteCategory::create([
            'name' => 'Plastik',
            'unit' => 'kg',
            'price_per_unit' => 3000,
            'description' => 'Plastik bersih',
            'is_active' => true,
        ]);

        WasteCategory::create([
            'name' => 'Kaca (Nonaktif)',
            'unit' => 'kg',
            'price_per_unit' => 1500,
            'description' => 'Kaca bekas',
            'is_active' => false,
        ]);

        WasteCategory::create([
            'name' => 'Kardus',
            'unit' => 'kg',
            'price_per_unit' => 2000,
            'description' => 'Kardus cokelat',
            'is_active' => true,
        ]);

        $response = $this->getJson('/api/categories');

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
            ])
            ->assertJsonCount(2, 'data'); // Hanya 2 yang aktif
    }

    public function test_get_categories_empty_returns_empty_array(): void
    {
        $response = $this->getJson('/api/categories');

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'data' => [],
            ]);
    }

    public function test_get_categories_no_auth_required(): void
    {
        // Endpoint ini bersifat public, tidak perlu token
        $response = $this->getJson('/api/categories');

        $response->assertStatus(200);
    }

    public function test_get_categories_structure(): void
    {
        WasteCategory::create([
            'name' => 'Plastik',
            'unit' => 'kg',
            'price_per_unit' => 3000,
            'description' => 'Plastik bersih',
            'is_active' => true,
        ]);

        $response = $this->getJson('/api/categories');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'data' => [
                    '*' => ['id', 'name', 'unit', 'price_per_unit', 'description', 'is_active'],
                ],
            ]);
    }

    // ========================================
    // POST /api/categories (Protected)
    // ========================================

    public function test_store_category_success(): void
    {
        $user = User::create([
            'name' => 'Admin',
            'email' => 'admin@mulungin.com',
            'phone' => '081234567890',
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);

        $token = $user->createToken('auth_token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer '.$token,
        ])->postJson('/api/categories', [
            'name' => 'Aluminium',
            'unit' => 'kg',
            'price_per_unit' => 8000,
            'description' => 'Kaleng aluminium bekas',
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'status' => 'success',
                'message' => 'Kategori sampah berhasil ditambahkan',
            ])
            ->assertJsonPath('data.name', 'Aluminium')
            ->assertJsonPath('data.is_active', true);

        $this->assertDatabaseHas('waste_categories', [
            'name' => 'Aluminium',
            'unit' => 'kg',
            'price_per_unit' => 8000,
        ]);
    }

    public function test_store_category_validation_required(): void
    {
        $user = User::create([
            'name' => 'Admin',
            'email' => 'admin@mulungin.com',
            'phone' => '081234567890',
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);

        $token = $user->createToken('auth_token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer '.$token,
        ])->postJson('/api/categories', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'unit', 'price_per_unit']);
    }

    public function test_store_category_unauthenticated(): void
    {
        $response = $this->postJson('/api/categories', [
            'name' => 'Aluminium',
            'unit' => 'kg',
            'price_per_unit' => 8000,
        ]);

        $response->assertStatus(401);
    }

    public function test_admin_can_update_category_price_and_details(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'phone' => '081234567890',
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);
        $category = WasteCategory::create([
            'name' => 'Plastik PET',
            'unit' => 'kg',
            'price_per_unit' => 3000,
            'description' => 'Harga lama',
            'is_active' => true,
        ]);

        $this->withToken($admin->createToken('auth_token')->plainTextToken)
            ->putJson("/api/categories/{$category->id}", [
                'name' => 'Plastik PET bening',
                'unit' => 'kg',
                'price_per_unit' => 3500,
                'description' => 'Harga terbaru',
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Plastik PET bening')
            ->assertJsonPath('data.price_per_unit', 3500);

        $this->assertDatabaseHas('waste_categories', [
            'id' => $category->id,
            'name' => 'Plastik PET bening',
            'price_per_unit' => 3500,
        ]);
    }

    public function test_admin_can_remove_category_from_catalog_without_deleting_it(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'phone' => '081234567890',
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);
        $category = WasteCategory::create([
            'name' => 'Kardus',
            'unit' => 'kg',
            'price_per_unit' => 2000,
            'is_active' => true,
        ]);

        $this->withToken($admin->createToken('auth_token')->plainTextToken)
            ->deleteJson("/api/categories/{$category->id}")
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        $this->assertDatabaseHas('waste_categories', ['id' => $category->id, 'is_active' => false]);
        $this->getJson('/api/categories')->assertJsonMissing(['id' => $category->id]);
    }

    public function test_non_admin_cannot_create_update_or_delete_categories(): void
    {
        $customer = User::create([
            'name' => 'Customer',
            'email' => 'customer@example.com',
            'phone' => '081234567890',
            'password' => Hash::make('password123'),
            'role' => 'customer',
        ]);
        $category = WasteCategory::create([
            'name' => 'Plastik',
            'unit' => 'kg',
            'price_per_unit' => 3000,
            'is_active' => true,
        ]);
        $token = $customer->createToken('auth_token')->plainTextToken;

        $this->withToken($token)->postJson('/api/categories', [
            'name' => 'Kardus',
            'unit' => 'kg',
            'price_per_unit' => 2000,
        ])->assertForbidden();

        $this->withToken($token)->putJson("/api/categories/{$category->id}", [
            'name' => 'Plastik baru',
            'unit' => 'kg',
            'price_per_unit' => 3500,
        ])->assertForbidden();

        $this->withToken($token)->deleteJson("/api/categories/{$category->id}")->assertForbidden();
    }
}
