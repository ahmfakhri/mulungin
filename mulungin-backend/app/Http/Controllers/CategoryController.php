<?php

namespace App\Http\Controllers;

use App\Models\WasteCategory;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    // Ambil daftar kategori aktif (Dipakai Flutter & Web)
    public function index()
    {
        $categories = WasteCategory::where('is_active', true)->get();

        return response()->json([
            'status' => 'success',
            'data' => $categories,
        ]);
    }

    // Tambah jenis sampah baru (Khusus Web Admin)
    public function store(Request $request)
    {
        abort_unless($request->user()->role === 'admin', 403, 'Akses khusus administrator.');

        $request->validate([
            'name' => 'required|string|max:100',
            'unit' => 'required|string|max:20',
            'price_per_unit' => 'required|numeric|min:0',
            'description' => 'nullable|string',
        ]);

        $category = WasteCategory::create([
            'name' => $request->name,
            'unit' => $request->unit ?? 'kg',
            'price_per_unit' => $request->price_per_unit,
            'description' => $request->description,
            'is_active' => true,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Kategori sampah berhasil ditambahkan',
            'data' => $category,
        ], 201);
    }

    public function update(Request $request, WasteCategory $category)
    {
        abort_unless($request->user()->role === 'admin', 403, 'Akses khusus administrator.');

        if (! $category->is_active) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kategori ini sudah tidak aktif.',
            ], 404);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'unit' => 'required|string|max:20',
            'price_per_unit' => 'required|numeric|min:0',
            'description' => 'nullable|string',
        ]);

        $category->update($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Kategori sampah berhasil diperbarui.',
            'data' => $category->fresh(),
        ]);
    }

    public function destroy(Request $request, WasteCategory $category)
    {
        abort_unless($request->user()->role === 'admin', 403, 'Akses khusus administrator.');

        if (! $category->is_active) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kategori ini sudah tidak aktif.',
            ], 404);
        }

        $category->update(['is_active' => false]);

        return response()->json([
            'status' => 'success',
            'message' => 'Kategori sampah berhasil dihapus dari katalog.',
            'data' => $category->fresh(),
        ]);
    }
}
