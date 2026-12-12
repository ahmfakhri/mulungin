<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class BatchController extends Controller
{
    // 1. Admin membuat Batch baru & menetapkan Pengepul
    public function store(Request $request)
    {
        $request->validate([
            'collector_id' => 'required|exists:users,id',
            'scheduled_date' => 'required|date',
            'booking_ids' => 'required|array|min:1',
            'booking_ids.*' => 'exists:bookings,id',
        ]);

        $batchCode = 'BATCH-' . date('Ymd') . '-' . strtoupper(Str::random(4));

        $batch = Batch::create([
            'batch_code' => $batchCode,
            'collector_id' => $request->collector_id,
            'scheduled_date' => $request->scheduled_date,
            'status' => 'scheduled',
        ]);

        // Hubungkan booking ke batch ini & ubah statusnya jadi 'assigned'
        Booking::whereIn('id', $request->booking_ids)->update([
            'batch_id' => $batch->id,
            'status' => 'assigned',
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Batch penjemputan berhasil dibuat',
            'data' => $batch->load(['collector', 'bookings.customer', 'bookings.category'])
        ], 201);
    }

    // 2. Daftar Batch (Admin lihat semua, Collector lihat tugasnya)
    public function index(Request $request)
    {
        $user = $request->user();

        if ($user->role === 'collector') {
            $batches = Batch::with(['bookings.customer', 'bookings.category'])
                ->where('collector_id', $user->id)
                ->latest()
                ->get();
        } else {
            $batches = Batch::with(['collector', 'bookings.customer', 'bookings.category'])
                ->latest()
                ->get();
        }

        return response()->json([
            'status' => 'success',
            'data' => $batches
        ]);
    }

    // 3. Collector menyelesaikan penjemputan & menginput timbangan riil
    public function completeBooking(Request $request, $bookingId)
    {
        $request->validate([
            'final_weight' => 'required|numeric|min:0.1',
        ]);

        $booking = Booking::with('category')->find($bookingId);

        if (!$booking) {
            return response()->json([
                'status' => 'error',
                'message' => 'Booking tidak ditemukan'
            ], 404);
        }

        // Kalkulasi Total Harga = Berat Riil * Harga Satuan Kategori
        $totalPrice = $request->final_weight * $booking->category->price_per_unit;

        $booking->update([
            'final_weight' => $request->final_weight,
            'total_price' => $totalPrice,
            'status' => 'completed',
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Penjemputan berhasil diselesaikan & ditimbang',
            'data' => $booking
        ]);
    }
}