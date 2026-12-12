<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\WasteCategory;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Seed Users (Admin, Collector, Customer)
        User::create([
            'name' => 'Admin Mulungin',
            'email' => 'admin@mulungin.com',
            'phone' => '081234567890',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'address' => 'Kantor Pusat Mulungin, Cilacap',
        ]);

        User::create([
            'name' => 'Pak Budi (Collector)',
            'email' => 'budi.collector@gmail.com',
            'phone' => '085712345678',
            'password' => Hash::make('password123'),
            'role' => 'collector',
            'address' => 'Jl. Jend. Sudirman No. 12, Cilacap',
        ]);

        User::create([
            'name' => 'Ahmad (Customer)',
            'email' => 'ahmad.user@gmail.com',
            'phone' => '089612345678',
            'password' => Hash::make('password123'),
            'role' => 'customer',
            'address' => 'Jl. Gatot Subroto No. 45, Cilacap',
        ]);

        // 2. Seed Katalog Sampah
        WasteCategory::create([
            'name' => 'Plastik PET (Botol Bening)',
            'unit' => 'kg',
            'price_per_unit' => 3000.00,
            'description' => 'Botol air mineral, botol minuman bersih tanpa tutup',
            'is_active' => true,
        ]);

        WasteCategory::create([
            'name' => 'Kardus / Kertas Bekas',
            'unit' => 'kg',
            'price_per_unit' => 2000.00,
            'description' => 'Kardus cokelat, kertas HVS bekas, koran',
            'is_active' => true,
        ]);

        WasteCategory::create([
            'name' => 'Besi & Logam',
            'unit' => 'kg',
            'price_per_unit' => 5000.00,
            'description' => 'Pipa besi, kaleng bekas, seng',
            'is_active' => true,
        ]);

        
    }
}