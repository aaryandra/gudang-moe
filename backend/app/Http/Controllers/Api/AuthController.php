<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'platform' => ['sometimes', 'required', 'in:web-admin,flutter-app'],
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Email atau password salah.',
            ], 401);
        }

        $platform = $validated['platform'] ?? 'flutter-app';

        // Tentukan abilities berdasarkan platform dan role.
        if ($platform === 'web-admin') {
            if (!$user->hasRole('admin')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akses Web Admin hanya tersedia untuk admin.',
                ], 403);
            }

            $role = 'admin';
            $abilities = ['*'];
        } else {
            if ($user->hasRole('admin')) {
                $role = 'admin';
                $abilities = ['platform:flutter-admin'];
            } elseif ($user->hasRole('peminjam')) {
                $role = 'peminjam';
                $abilities = ['platform:flutter-peminjam'];
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Role pengguna tidak memiliki akses ke aplikasi.',
                ], 403);
            }
        }

        $token = $user->createToken($platform, $abilities)->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil.',
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'no_induk' => $user->no_induk,
                    'telepon' => $user->telepon,
                    'role' => $role,
                ],
                'token' => $token,
            ],
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logout berhasil.',
        ]);
    }
}
