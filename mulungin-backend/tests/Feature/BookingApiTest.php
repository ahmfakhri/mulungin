<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\User;
use App\Models\WasteCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BookingApiTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;
    private User $admin;
    private User $collector;
    private WasteCategory $category;
    private string $customerToken;
    private string $adminToken;
    private string $collectorToken;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@mulungin.com',
            'phone' => '081234567890',
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);

        $this->collector = User::create([
            'name' => 'Pak Budi',
            'email' => 'budi@gmail.com',
            'phone' => '085712345678',
            'password' => Hash::make('password123'),
            'role' => 'collector',
        ]);

        $this->customer = User::create([
            'name' => 'Ahmad',
            'email' => 'ahmad@gmail.com',
            'phone' => '089612345678',
            'password' => Hash::make('password123'),
            'role' => 'customer',
        ]);

        $this->category = WasteCategory::create([
            'name' => 'Plastik PET',
            'unit' => 'kg',
            'price_per_unit' => 3000,
            'description' => 'Botol air mineral bersih',
            'is_active' => true,
        ]);

        $this->customerToken = $this->customer->createToken('auth_token')->plainTextToken;
        $this->adminToken = $this->admin->createToken('auth_token')->plainTextToken;
        $this->collectorToken = $this->collector->createToken('auth_token')->plainTextToken;
    }

    // ========================================
    // POST /api/bookings (Protected - Customer)
    // ========================================

    public function test_create_booking_success(): void
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->customerToken,
        ])->postJson('/api/bookings', [
            'category_id' => $this->category->id,
            'address' => 'Jl. Merdeka No. 10, Cilacap',
            'latitude' => -7.7270,
            'longitude' => 109.0128,
            'estimated_weight' => 5.5,
            'notes' => 'Tolong jemput sore hari',
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'status' => 'success',
                'message' => 'Pesanan penjemputan berhasil dibuat',
            ])
            ->assertJsonStructure([
                'data' => [
                    'id', 'booking_code', 'customer_id', 'category_id',
                    'address', 'latitude', 'longitude', 'estimated_weight',
                    'status', 'category',
                ],
            ]);

        // Pastikan status awal 'pending'
        $this->assertEquals('pending', $response->json('data.status'));

        // Pastikan booking code memiliki format yang benar
        $this->assertStringStartsWith('BK-', $response->json('data.booking_code'));

        // Pastikan data tersimpan di database
        $this->assertDatabaseHas('bookings', [
            'customer_id' => $this->customer->id,
            'category_id' => $this->category->id,
            'status' => 'pending',
        ]);
    }

    public function test_create_booking_without_notes(): void
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->customerToken,
        ])->postJson('/api/bookings', [
            'category_id' => $this->category->id,
            'address' => 'Jl. Test No. 1',
            'latitude' => -7.7270,
            'longitude' => 109.0128,
            'estimated_weight' => 2.0,
        ]);

        $response->assertStatus(201);
    }

    public function test_create_booking_validation_required(): void
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->customerToken,
        ])->postJson('/api/bookings', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors([
                'category_id', 'address', 'latitude', 'longitude', 'estimated_weight',
            ]);
    }

    public function test_create_booking_invalid_category(): void
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->customerToken,
        ])->postJson('/api/bookings', [
            'category_id' => 9999,
            'address' => 'Jl. Test',
            'latitude' => -7.7270,
            'longitude' => 109.0128,
            'estimated_weight' => 2.0,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['category_id']);
    }

    public function test_create_booking_weight_too_low(): void
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->customerToken,
        ])->postJson('/api/bookings', [
            'category_id' => $this->category->id,
            'address' => 'Jl. Test',
            'latitude' => -7.7270,
            'longitude' => 109.0128,
            'estimated_weight' => 0.1, // Min 0.5
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['estimated_weight']);
    }

    public function test_create_booking_unauthenticated(): void
    {
        $response = $this->postJson('/api/bookings', [
            'category_id' => $this->category->id,
            'address' => 'Jl. Test',
            'latitude' => -7.7270,
            'longitude' => 109.0128,
            'estimated_weight' => 2.0,
        ]);

        $response->assertStatus(401);
    }

    // ========================================
    // GET /api/bookings (Protected - Role-based)
    // ========================================

    public function test_customer_sees_only_own_bookings(): void
    {
        // Booking milik customer ini
        Booking::create([
            'booking_code' => 'BK-20261013-AAAA',
            'customer_id' => $this->customer->id,
            'category_id' => $this->category->id,
            'address' => 'Jl. Ahmad No. 1',
            'latitude' => -7.7270,
            'longitude' => 109.0128,
            'estimated_weight' => 3.0,
            'status' => 'pending',
        ]);

        // Booking milik customer lain
        $otherCustomer = User::create([
            'name' => 'Siti',
            'email' => 'siti@gmail.com',
            'phone' => '082345678901',
            'password' => Hash::make('password123'),
            'role' => 'customer',
        ]);

        Booking::create([
            'booking_code' => 'BK-20261013-BBBB',
            'customer_id' => $otherCustomer->id,
            'category_id' => $this->category->id,
            'address' => 'Jl. Siti No. 2',
            'latitude' => -7.7300,
            'longitude' => 109.0200,
            'estimated_weight' => 1.0,
            'status' => 'pending',
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->customerToken,
        ])->getJson('/api/bookings');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data');
    }

    public function test_admin_sees_all_bookings(): void
    {
        Booking::create([
            'booking_code' => 'BK-20261013-AAAA',
            'customer_id' => $this->customer->id,
            'category_id' => $this->category->id,
            'address' => 'Jl. 1',
            'latitude' => -7.7270,
            'longitude' => 109.0128,
            'estimated_weight' => 3.0,
            'status' => 'pending',
        ]);

        $otherCustomer = User::create([
            'name' => 'Siti',
            'email' => 'siti@gmail.com',
            'phone' => '082345678901',
            'password' => Hash::make('password123'),
            'role' => 'customer',
        ]);

        Booking::create([
            'booking_code' => 'BK-20261013-BBBB',
            'customer_id' => $otherCustomer->id,
            'category_id' => $this->category->id,
            'address' => 'Jl. 2',
            'latitude' => -7.7300,
            'longitude' => 109.0200,
            'estimated_weight' => 1.0,
            'status' => 'pending',
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->adminToken,
        ])->getJson('/api/bookings');

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data');
    }

    public function test_get_bookings_unauthenticated(): void
    {
        $response = $this->getJson('/api/bookings');

        $response->assertStatus(401);
    }

    // ========================================
    // GET /api/bookings/{id} (Protected)
    // ========================================

    public function test_show_booking_success(): void
    {
        $booking = Booking::create([
            'booking_code' => 'BK-20261013-CCCC',
            'customer_id' => $this->customer->id,
            'category_id' => $this->category->id,
            'address' => 'Jl. Detail No. 1',
            'latitude' => -7.7270,
            'longitude' => 109.0128,
            'estimated_weight' => 4.0,
            'status' => 'pending',
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->customerToken,
        ])->getJson('/api/bookings/' . $booking->id);

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'data' => [
                    'id' => $booking->id,
                    'booking_code' => 'BK-20261013-CCCC',
                    'address' => 'Jl. Detail No. 1',
                ],
            ])
            ->assertJsonStructure([
                'data' => ['customer', 'category'],
            ]);
    }

    public function test_show_booking_not_found(): void
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->customerToken,
        ])->getJson('/api/bookings/9999');

        $response->assertStatus(404)
            ->assertJson([
                'status' => 'error',
                'message' => 'Booking tidak ditemukan',
            ]);
    }

    public function test_show_booking_unauthenticated(): void
    {
        $response = $this->getJson('/api/bookings/1');

        $response->assertStatus(401);
    }
}
