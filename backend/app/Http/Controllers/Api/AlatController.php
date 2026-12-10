<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Alat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AlatController extends Controller
{
    /**
     * GET /api/alat
     */
    public function index()
    {
        $alat = Alat::with('kategori')->latest()->get();

        return response()->json([
            'success' => true,
            'message' => 'Data alat berhasil diambil.',
            'data' => $alat,
        ]);
    }

    /**
     * POST /api/alat
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'kode_alat' => 'required|string|max:255|unique:alat,kode_alat',
            'nama_alat' => 'required|string|max:255',
            'kategori_id' => 'nullable|exists:kategori_alat,id',
            'status' => [
                'sometimes',
                'required',
                Rule::in([
                    'tersedia',
                    'hilang',
                    'tidak_aktif',
                ]),
            ],
            'kondisi' => [
                'sometimes',
                'required',
                Rule::in([
                    'baik',
                    'rusak_ringan',
                    'rusak_berat',
                ]),
            ],
            'lokasi' => 'nullable|string|max:255',
            'foto' => 'nullable|string|max:255',
            'deskripsi' => 'nullable|string',
        ]);

        $alat = Alat::create($validated);

        $alat->load('kategori');

        return response()->json([
            'success' => true,
            'message' => 'Alat berhasil ditambahkan.',
            'data' => $alat,
        ], 201);
    }

    /**
     * GET /api/alat/{alat}
     */
    public function show(Alat $alat)
    {
        $alat->load('kategori');

        return response()->json([
            'success' => true,
            'message' => 'Detail alat berhasil diambil.',
            'data' => $alat,
        ]);
    }

    /**
     * PUT/PATCH /api/alat/{alat}
     */
    public function update(Request $request, Alat $alat)
    {
        return DB::transaction(function () use ($request, $alat) {

            // Kunci dan ambil data alat terbaru
            $alat = Alat::whereKey($alat->id)
                ->lockForUpdate()
                ->firstOrFail();

            $validated = $request->validate([
                'kode_alat' => [
                    'required',
                    'string',
                    'max:255',
                    Rule::unique('alat', 'kode_alat')->ignore($alat->id),
                ],
                'nama_alat' => 'required|string|max:255',
                'kategori_id' => 'nullable|exists:kategori_alat,id',
                'status' => [
                    'sometimes',
                    'required',
                    Rule::in([
                        'tersedia',
                        'dipinjam',
                        'maintenance',
                        'hilang',
                        'tidak_aktif',
                    ]),
                ],
                'kondisi' => [
                    'sometimes',
                    'required',
                    Rule::in([
                        'baik',
                        'rusak_ringan',
                        'rusak_berat',
                    ]),
                ],
                'lokasi' => 'nullable|string|max:255',
                'foto' => 'nullable|string|max:255',
                'deskripsi' => 'nullable|string',
            ]);

            // Status dipinjam dan maintenance tidak boleh diubah manual
            if (
                array_key_exists('status', $validated) &&
                $validated['status'] !== $alat->status &&
                (
                    in_array($alat->status, ['dipinjam', 'maintenance']) ||
                    in_array($validated['status'], ['dipinjam', 'maintenance'])
                )
            ) {
                return response()->json([
                    'success' => false,
                    'message' => 'Status dipinjam dan maintenance hanya dapat diubah melalui proses operasional.',
                ], 422);
            }

            // Kondisi alat yang sedang dipinjam tidak boleh diubah manual
            if (
                $alat->status === 'dipinjam' &&
                array_key_exists('kondisi', $validated) &&
                $validated['kondisi'] !== $alat->kondisi
            ) {
                return response()->json([
                    'success' => false,
                    'message' => 'Kondisi alat yang sedang dipinjam hanya dapat diperbarui melalui proses pengembalian.',
                ], 422);
            }

            $alat->update($validated);

            $alat->load('kategori');

            return response()->json([
                'success' => true,
                'message' => 'Alat berhasil diperbarui.',
                'data' => $alat,
            ]);
        });
    }

    /**
     * DELETE /api/alat/{alat}
     */
    public function destroy(Alat $alat)
    {
        return DB::transaction(function () use ($alat) {

            $alat = Alat::whereKey($alat->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($alat->detailPeminjaman()->exists()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Alat tidak dapat dihapus karena sudah tercatat dalam riwayat peminjaman.',
                ], 422);
            }

            if ($alat->perbaikan()->exists()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Alat tidak dapat dihapus karena masih memiliki riwayat perbaikan.',
                ], 422);
            }

            if ($alat->riwayatLokasi()->exists()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Alat tidak dapat dihapus karena masih memiliki riwayat lokasi.',
                ], 422);
            }

            $alat->delete();

            return response()->json([
                'success' => true,
                'message' => 'Alat berhasil dihapus.',
            ]);
        });
    }

}