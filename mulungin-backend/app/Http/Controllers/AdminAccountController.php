<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminAccountController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->role === 'admin', 403, 'Akses khusus administrator.');

        $accounts = User::query()
            ->whereIn('role', ['customer', 'collector'])
            ->withCount(['bookings', 'collectedBatches'])
            ->orderBy('name')
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => $accounts,
        ]);
    }

    public function updateStatus(Request $request, User $user)
    {
        abort_unless($request->user()->role === 'admin', 403, 'Akses khusus administrator.');

        if ($user->role === 'admin') {
            return response()->json([
                'status' => 'error',
                'message' => 'Status akun administrator tidak dapat diubah dari panel ini.',
            ], 422);
        }

        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        DB::transaction(function () use ($user, $validated) {
            $user->is_active = $validated['is_active'];
            $user->save();

            if (! $user->is_active) {
                $user->tokens()->delete();
            }
        });

        return response()->json([
            'status' => 'success',
            'message' => $user->is_active ? 'Akun berhasil diaktifkan.' : 'Akun berhasil ditangguhkan.',
            'data' => $user->fresh(),
        ]);
    }
}
