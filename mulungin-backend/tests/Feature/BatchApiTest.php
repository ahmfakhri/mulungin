<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Booking;
use App\Models\User;
use App\Models\WasteCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BatchApiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $collector;
    private User $customer;
    private WasteCategory $category;
    private string $adminToken;
    private string $collectorToken;
    private string $customerToken;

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
            'description' => 'Botol air mineral',
            'is_active' => true,
        ]);

        $this->adminToken = $this->admin->createToken('auth_token')->plainTextToken;
        $this->collectorToken = $this->collector->createToken('auth_token')->plainTextToken;
        $this->customerToken = $this->customer->createToken('auth_token')->plainTextToken;
    }

    // ========================================
    // POST /api/batches (Protected - Admin)
    // ========================================

    public function test_create_batch_success(): void
    {
        $booking1 = Booking::create([
            'booking_code' => 'BK-20261013-AAAA',
            'customer_id' => $this->customer->id,
            'category_id' => $this->category->id,
            'address' => 'Jl. 1',
            'latitude' => -7.7270,
            'longitude' => 109.0128,
            'estimated_weight' => 3.0,
            'status' => 'pending',
        ]);

        $booking2 = Booking::create([
            'booking_code' => 'BK-20261013-BBBB',
            'customer_id' => $this->customer->id,
            'category_id' => $this->category->id,
            'address' => 'Jl. 2',
            'latitude' => -7.7300,
            'longitude' => 109.0200,
            'estimated_weight' => 2.0,
            'status' => 'pending',
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->adminToken,
        ])->postJson('/api/batches', [
            'collector_id' => $this->collector->id,
            'scheduled_date' => '2026-10-15',
            'booking_ids' => [$booking1->id, $booking2->id],
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'status' => 'success',
                'message' => 'Batch penjemputan berhasil dibuat',
            ])
            ->assertJsonStructure([
                'data' => [
                    'id', 'batch_code', 'collector_id', 'status', 'scheduled_date',
                    'collector', 'bookings',
                ],
            ]);

        // Pastikan batch code memiliki format yang benar
        $this->assertStringStartsWith('BATCH-', $response->json('data.batch_code'));

        // Pastikan status batch = 'scheduled'
        $this->assertEquals('scheduled', $response->json('data.status'));

        // Pastikan booking status diupdate ke 'assigned'
        $this->assertDatabaseHas('bookings', [
            'id' => $booking1->id,
            'status' => 'assigned',
            'batch_id' => $response->json('data.id'),
        ]);

        $this->assertDatabaseHas('bookings', [
            'id' => $booking2->id,
            'status' => 'assigned',
            'batch_id' => $response->json('data.id'),
        ]);
    }

    public function test_create_batch_validation_required(): void
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->adminToken,
        ])->postJson('/api/batches', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['collector_id', 'scheduled_date', 'booking_ids']);
    }

    public function test_create_batch_invalid_collector(): void
    {
        $booking = Booking::create([
            'booking_code' => 'BK-20261013-AAAA',
            'customer_id' => $this->customer->id,
            'category_id' => $this->category->id,
            'address' => 'Jl. 1',
            'latitude' => -7.7270,
            'longitude' => 109.0128,
            'estimated_weight' => 3.0,
            'status' => 'pending',
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->adminToken,
        ])->postJson('/api/batches', [
            'collector_id' => 9999,
            'scheduled_date' => '2026-10-15',
            'booking_ids' => [$booking->id],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['collector_id']);
    }

    public function test_create_batch_invalid_booking_ids(): void
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->adminToken,
        ])->postJson('/api/batches', [
            'collector_id' => $this->collector->id,
            'scheduled_date' => '2026-10-15',
            'booking_ids' => [9998, 9999],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['booking_ids.0', 'booking_ids.1']);
    }

    public function test_create_batch_empty_booking_ids(): void
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->adminToken,
        ])->postJson('/api/batches', [
            'collector_id' => $this->collector->id,
            'scheduled_date' => '2026-10-15',
            'booking_ids' => [],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['booking_ids']);
    }

    public function test_create_batch_unauthenticated(): void
    {
        $response = $this->postJson('/api/batches', [
            'collector_id' => $this->collector->id,
            'scheduled_date' => '2026-10-15',
            'booking_ids' => [1],
        ]);

        $response->assertStatus(401);
    }

    // ========================================
    // GET /api/batches (Protected - Role-based)
    // ========================================

    public function test_admin_sees_all_batches(): void
    {
        Batch::create([
            'batch_code' => 'BATCH-20261013-AAAA',
            'collector_id' => $this->collector->id,
            'scheduled_date' => '2026-10-15',
            'status' => 'scheduled',
        ]);

        $collector2 = User::create([
            'name' => 'Collector 2',
            'email' => 'col2@gmail.com',
            'phone' => '082345678901',
            'password' => Hash::make('password123'),
            'role' => 'collector',
        ]);

        Batch::create([
            'batch_code' => 'BATCH-20261013-BBBB',
            'collector_id' => $collector2->id,
            'scheduled_date' => '2026-10-16',
            'status' => 'scheduled',
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->adminToken,
        ])->getJson('/api/batches');

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data');
    }

    public function test_collector_sees_only_own_batches(): void
    {
        Batch::create([
            'batch_code' => 'BATCH-20261013-AAAA',
            'collector_id' => $this->collector->id,
            'scheduled_date' => '2026-10-15',
            'status' => 'scheduled',
        ]);

        $collector2 = User::create([
            'name' => 'Collector 2',
            'email' => 'col2@gmail.com',
            'phone' => '082345678901',
            'password' => Hash::make('password123'),
            'role' => 'collector',
        ]);

        Batch::create([
            'batch_code' => 'BATCH-20261013-BBBB',
            'collector_id' => $collector2->id,
            'scheduled_date' => '2026-10-16',
            'status' => 'scheduled',
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->collectorToken,
        ])->getJson('/api/batches');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data');
    }

    public function test_get_batches_unauthenticated(): void
    {
        $response = $this->getJson('/api/batches');

        $response->assertStatus(401);
    }

    // ========================================
    // PUT /api/bookings/{id}/complete (Protected)
    // ========================================

    public function test_complete_booking_success(): void
    {
        $booking = Booking::create([
            'booking_code' => 'BK-20261013-CCCC',
            'customer_id' => $this->customer->id,
            'category_id' => $this->category->id,
            'address' => 'Jl. Complete No. 1',
            'latitude' => -7.7270,
            'longitude' => 109.0128,
            'estimated_weight' => 5.0,
            'status' => 'assigned',
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->collectorToken,
        ])->putJson('/api/bookings/' . $booking->id . '/complete', [
            'final_weight' => 4.5,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'message' => 'Penjemputan berhasil diselesaikan & ditimbang',
            ]);

        // Pastikan kalkulasi harga benar: 4.5 * 3000 = 13500
        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'final_weight' => 4.5,
            'total_price' => 13500.00,
            'status' => 'completed',
        ]);
    }

    public function test_complete_booking_not_found(): void
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->collectorToken,
        ])->putJson('/api/bookings/9999/complete', [
            'final_weight' => 4.5,
        ]);

        $response->assertStatus(404)
            ->assertJson([
                'status' => 'error',
                'message' => 'Booking tidak ditemukan',
            ]);
    }

    public function test_complete_booking_validation_required(): void
    {
        $booking = Booking::create([
            'booking_code' => 'BK-20261013-DDDD',
            'customer_id' => $this->customer->id,
            'category_id' => $this->category->id,
            'address' => 'Jl. 1',
            'latitude' => -7.7270,
            'longitude' => 109.0128,
            'estimated_weight' => 5.0,
            'status' => 'assigned',
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->collectorToken,
        ])->putJson('/api/bookings/' . $booking->id . '/complete', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['final_weight']);
    }

    public function test_complete_booking_weight_too_low(): void
    {
        $booking = Booking::create([
            'booking_code' => 'BK-20261013-EEEE',
            'customer_id' => $this->customer->id,
            'category_id' => $this->category->id,
            'address' => 'Jl. 1',
            'latitude' => -7.7270,
            'longitude' => 109.0128,
            'estimated_weight' => 5.0,
            'status' => 'assigned',
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->collectorToken,
        ])->putJson('/api/bookings/' . $booking->id . '/complete', [
            'final_weight' => 0.05, // Min 0.1
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['final_weight']);
    }

    public function test_complete_booking_unauthenticated(): void
    {
        $response = $this->putJson('/api/bookings/1/complete', [
            'final_weight' => 4.5,
        ]);

        $response->assertStatus(401);
    }

    public function test_complete_booking_price_calculation(): void
    {
        // Buat kategori dengan harga berbeda
        $expensiveCategory = WasteCategory::create([
            'name' => 'Besi & Logam',
            'unit' => 'kg',
            'price_per_unit' => 5000,
            'description' => 'Besi bekas',
            'is_active' => true,
        ]);

        $booking = Booking::create([
            'booking_code' => 'BK-20261013-FFFF',
            'customer_id' => $this->customer->id,
            'category_id' => $expensiveCategory->id,
            'address' => 'Jl. Besi No. 1',
            'latitude' => -7.7270,
            'longitude' => 109.0128,
            'estimated_weight' => 10.0,
            'status' => 'assigned',
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->collectorToken,
        ])->putJson('/api/bookings/' . $booking->id . '/complete', [
            'final_weight' => 8.5,
        ]);

        $response->assertStatus(200);

        // 8.5 * 5000 = 42500
        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'total_price' => 42500.00,
        ]);
    }
}
