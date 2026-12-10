<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Peminjaman;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;

class UserController extends Controller
{
    /**
     * GET /api/users
     * Hanya menampilkan user dengan role peminjam.
     */
    public function index()
    {
        $users = User::whereHas('roles', function ($query) {
                $query->where('name', 'peminjam');
            })
            ->whereDoesntHave('roles', function ($query) {
                $query->where('name', 'admin');
            })
            ->with('roles')
            ->latest()
            ->get()
            ->map(function ($user) {
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'no_induk' => $user->no_induk,
                    'telepon' => $user->telepon,
                    'role' => 'peminjam',
                ];
            });

        return response()->json([
            'success' => true,
            'message' => 'Data user berhasil diambil.',
            'data' => $users,
        ]);
    }


    /**
     * POST /api/users
     * Hanya boleh membuat akun peminjam.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:8',
            'no_induk' => 'required|string|max:255',
            'telepon' => 'nullable|string|max:255',
            'role' => [
                'sometimes',
                Rule::in(['peminjam']),
            ],
        ]);

        $user = DB::transaction(function () use ($validated) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'no_induk' => $validated['no_induk'],
                'telepon' => $validated['telepon'] ?? null,
                'role' => 'peminjam',
            ]);

            $user->assignRole('peminjam');

            return $user;
        });

        return response()->json([
            'success' => true,
            'message' => 'User berhasil ditambahkan.',
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'no_induk' => $user->no_induk,
                'telepon' => $user->telepon,
                'role' => 'peminjam',
            ],
        ], 201);
    }

    /**
     * PUT/PATCH /api/users/{user}
     * Hanya boleh memperbarui akun peminjam.
     */
    public function update(Request $request, User $user)
    {
        // Akun selain peminjam tidak boleh dikelola melalui fitur ini.
        if (!$user->hasRole('peminjam') || $user->hasRole('admin')) {
            return response()->json([
                'success' => false,
                'message' => 'Data yang dapat dikelola hanya akun peminjam.',
            ], 404);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'password' => 'nullable|string|min:8',
            'no_induk' => 'required|string|max:255',
            'telepon' => 'nullable|string|max:255',
            'role' => [
                'sometimes',
                Rule::in(['peminjam']),
            ],
        ]);

        DB::transaction(function () use ($validated, $user) {
            $data = [
                'name' => $validated['name'],
                'email' => $validated['email'],
                'no_induk' => $validated['no_induk'],
                'telepon' => $validated['telepon'] ?? null,
                'role' => 'peminjam',
            ];

            if (!empty($validated['password'])) {
                $data['password'] = $validated['password'];
            }

            $user->update($data);

            $user->syncRoles(['peminjam']);
        });

        $user->refresh();

        return response()->json([
            'success' => true,
            'message' => 'User berhasil diperbarui.',
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'no_induk' => $user->no_induk,
                'telepon' => $user->telepon,
                'role' => 'peminjam',
            ],
        ]);
    }

    /**
     * DELETE /api/users/{user}
     * Hanya boleh menghapus akun peminjam.
     */
    public function destroy(User $user)
    {
        return DB::transaction(function () use ($user) {
            // Kunci baris user selama proses penghapusan.
            $user = User::whereKey($user->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Hanya akun peminjam yang boleh dihapus.
            if (!$user->hasRole('peminjam') || $user->hasRole('admin')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data yang dapat dikelola hanya akun peminjam.',
                ], 404);
            }

            // Pertahankan user jika masih memiliki riwayat peminjaman.
            if (Peminjaman::where('user_id', $user->id)->exists()) {
                return response()->json([
                    'success' => false,
                    'message' => 'User tidak dapat dihapus karena memiliki riwayat peminjaman.',
                ], 422);
            }

            $user->delete();

            return response()->json([
                'success' => true,
                'message' => 'User berhasil dihapus.',
            ]);
        });
    }

}
