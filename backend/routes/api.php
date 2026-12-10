<?php

use App\Http\Controllers\Api\AlatController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\KategoriAlatController;
use App\Http\Controllers\Api\PeminjamanController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// =====================================================
// AUTHENTICATION
// =====================================================

Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:5,1');

Route::middleware('auth:sanctum')->group(function () {

    // =================================================
    // ME & LOGOUT
    // =================================================

    Route::get('/me', function (Request $request) {
        $user = $request->user();

        return response()->json([
            'success' => true,
            'data' => [
                'user' => $user,
                'roles' => $user->getRoleNames(),
                'permissions' => $user->getAllPermissions()
                    ->pluck('name')
                    ->values(),
            ],
        ]);
    });

    Route::post('/logout', [AuthController::class, 'logout']);

    // =================================================
    // USER MANAGEMENT
    // Admin Web: CRUD peminjam
    // Admin Flutter: Read Only peminjam
    // =================================================

    Route::middleware('permission:user.view')->group(function () {
        Route::get('/users', [UserController::class, 'index']);
    });

    Route::post('/users', [UserController::class, 'store'])
        ->middleware([
            'permission:user.create',
            'ability:platform:web-admin',
        ]);

    Route::put('/users/{user}', [UserController::class, 'update'])
        ->middleware([
            'permission:user.edit',
            'ability:platform:web-admin',
        ]);

    Route::patch('/users/{user}', [UserController::class, 'update'])
        ->middleware([
            'permission:user.edit',
            'ability:platform:web-admin',
        ]);

    Route::delete('/users/{user}', [UserController::class, 'destroy'])
        ->middleware([
            'permission:user.delete',
            'ability:platform:web-admin',
        ]);

    // =================================================
    // ALAT
    // Admin Web: CRUD
    // Admin Flutter & Peminjam: Read Only
    // =================================================

    Route::middleware('permission:alat.view')->group(function () {
        Route::get('/alat', [AlatController::class, 'index']);
        Route::get('/alat/{alat}', [AlatController::class, 'show']);
    });

    Route::middleware([
        'permission:alat.create',
        'ability:platform:web-admin',
    ])->group(function () {
        Route::post('/alat', [AlatController::class, 'store']);
    });

    Route::middleware([
        'permission:alat.edit',
        'ability:platform:web-admin',
    ])->group(function () {
        Route::put('/alat/{alat}', [AlatController::class, 'update']);
        Route::patch('/alat/{alat}', [AlatController::class, 'update']);
    });

    Route::middleware([
        'permission:alat.delete',
        'ability:platform:web-admin',
    ])->group(function () {
        Route::delete('/alat/{alat}', [AlatController::class, 'destroy']);
    });

    // =================================================
    // KATEGORI ALAT
    // Admin Web: CRUD
    // Admin Flutter & Peminjam: Read Only
    // =================================================

    Route::middleware('permission:kategori_alat.view')->group(function () {
        Route::get('/kategori-alat', [KategoriAlatController::class, 'index']);
        Route::get('/kategori-alat/{kategori_alat}', [KategoriAlatController::class, 'show']);
    });

    Route::middleware([
        'permission:kategori_alat.create',
        'ability:platform:web-admin',
    ])->group(function () {
        Route::post('/kategori-alat', [KategoriAlatController::class, 'store']);
    });

    Route::middleware([
        'permission:kategori_alat.edit',
        'ability:platform:web-admin',
    ])->group(function () {
        Route::put('/kategori-alat/{kategori_alat}', [KategoriAlatController::class, 'update']);
        Route::patch('/kategori-alat/{kategori_alat}', [KategoriAlatController::class, 'update']);
    });

    Route::middleware([
        'permission:kategori_alat.delete',
        'ability:platform:web-admin',
    ])->group(function () {
        Route::delete('/kategori-alat/{kategori_alat}', [KategoriAlatController::class, 'destroy']);
    });

    // =================================================
    // PEMINJAMAN
    // Admin Web & Admin Flutter: View
    // Peminjam Flutter: Create & View
    // =================================================

    Route::middleware('permission:peminjaman.view')->group(function () {
        Route::get('/peminjaman', [PeminjamanController::class, 'index']);
        Route::get('/peminjaman/{peminjaman}', [PeminjamanController::class, 'show']);
    });

    Route::middleware([
        'permission:peminjaman.create',
        'abilities:platform:web-admin,platform:flutter-peminjam',
    ])->group(function () {
        Route::post('/peminjaman', [PeminjamanController::class, 'store']);
    });
});

// =====================================================
// PEMINJAMAN WORKFLOW
// Admin Web & Admin Flutter
// =====================================================

Route::middleware([
    'auth:sanctum',
    'permission:peminjaman.approve',
    'abilities:platform:web-admin,platform:flutter-admin',
])->group(function () {
    Route::post(
        '/peminjaman/{peminjaman}/setujui',
        [PeminjamanController::class, 'setujui']
    );
});

Route::middleware([
    'auth:sanctum',
    'permission:peminjaman.reject',
    'abilities:platform:web-admin,platform:flutter-admin',
])->group(function () {
    Route::post(
        '/peminjaman/{peminjaman}/tolak',
        [PeminjamanController::class, 'tolak']
    );
});

Route::middleware([
    'auth:sanctum',
    'permission:peminjaman.serah_terima',
    'abilities:platform:web-admin,platform:flutter-admin',
])->group(function () {
    Route::post(
        '/peminjaman/{peminjaman}/serah-terima',
        [PeminjamanController::class, 'serahTerima']
    );
});

Route::middleware([
    'auth:sanctum',
    'permission:peminjaman.pengembalian',
    'abilities:platform:web-admin,platform:flutter-admin',
])->group(function () {
    Route::post(
        '/peminjaman/{peminjaman}/pengembalian',
        [PeminjamanController::class, 'pengembalian']
    );
});
