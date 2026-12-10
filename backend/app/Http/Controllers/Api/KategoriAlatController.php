<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\KategoriAlat;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class KategoriAlatController extends Controller
{
    public function index()
    {
        $kategori = KategoriAlat::orderBy('nama_kategori')->get();

        return response()->json([
            'success' => true,
            'message' => 'Data kategori alat berhasil diambil.',
            'data' => $kategori,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_kategori' => [
                'required',
                'string',
                'max:255',
                'unique:kategori_alat,nama_kategori',
            ],
        ]);

        $kategori = KategoriAlat::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Kategori alat berhasil ditambahkan.',
            'data' => $kategori,
        ], 201);
    }

    public function show(KategoriAlat $kategoriAlat)
    {
        return response()->json([
            'success' => true,
            'message' => 'Data kategori alat berhasil diambil.',
            'data' => $kategoriAlat,
        ]);
    }

    public function update(Request $request, KategoriAlat $kategoriAlat)
    {
        $validated = $request->validate([
            'nama_kategori' => [
                'required',
                'string',
                'max:255',
                Rule::unique('kategori_alat', 'nama_kategori')
                    ->ignore($kategoriAlat->id),
            ],
        ]);

        $kategoriAlat->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Kategori alat berhasil diperbarui.',
            'data' => $kategoriAlat->fresh(),
        ]);
    }

    public function destroy(KategoriAlat $kategoriAlat)
    {
        if ($kategoriAlat->alat()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Kategori tidak dapat dihapus karena masih digunakan oleh alat.',
            ], 422);
        }

        $kategoriAlat->delete();

        return response()->json([
            'success' => true,
            'message' => 'Kategori alat berhasil dihapus.',
        ]);
    }
}