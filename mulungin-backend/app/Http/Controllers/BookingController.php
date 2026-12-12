<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class BookingController extends Controller
{
    // Ambil daftar booking
    public function index(Request $request)
    {
        $user = $request->user();

        // Customer hanya melihat booking miliknya sendiri
        if ($user->role === 'customer') {
            $bookings = Booking::with('category')
                ->where('customer_id', $user->id)
                ->latest()
                ->get();
        } else {
            // Admin & Collector bisa melihat semua booking
            $bookings = Booking::with(['customer', 'category'])
                ->latest()
                ->get();
        }

        return response()->json([
            'status' => 'success',
            'data' => $bookings
        ]);
    }

    // Customer membuat pesanan penjemputan
    public function store(Request $request)
    {
        $request->validate([
            'category_id' => 'required|exists:waste_categories,id',
            'address' => 'required|string',
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
            'estimated_weight' => 'required|numeric|min:0.5',
            'notes' => 'nullable|string',
            'photo' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        // Tangani upload foto jika ada
        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('bookings', 'public');
        }

        // Generate kode booking unik (Contoh: BK-20261006-A1B2)
        $bookingCode = 'BK-' . date('Ymd') . '-' . strtoupper(Str::random(4));

        $booking = Booking::create([
            'booking_code' => $bookingCode,
            'customer_id' => $request->user()->id,
            'category_id' => $request->category_id,
            'address' => $request->address,
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
            'estimated_weight' => $request->estimated_weight,
            'photo_path' => $photoPath,
            'notes' => $request->notes,
            'status' => 'pending',
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Pesanan penjemputan berhasil dibuat',
            'data' => $booking->load('category')
        ], 201);
    }

    // Detail satu booking
    public function show($id)
    {
        $booking = Booking::with(['customer', 'category'])->find($id);

        if (!$booking) {
            return response()->json([
                'status' => 'error',
                'message' => 'Booking tidak ditemukan'
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => $booking
        ]);
    }
}