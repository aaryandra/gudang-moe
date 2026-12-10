<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Alat;
use App\Models\Peminjaman;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PeminjamanController extends Controller
{
    public function index(Request $request)
    {
        $query = Peminjaman::with([
            'peminjam',
            'penyetuju',
            'detail.alat',
            'riwayat.pengguna',
        ]);

        if (!$request->user()->hasRole('admin')) {
            $query->where('user_id', $request->user()->id);
        }

        $peminjaman = $query
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'data' => $peminjaman,
        ]);
    }

    public function show(Request $request, Peminjaman $peminjaman)
    {
        if (
            !$request->user()->hasRole('admin')
            && $peminjaman->user_id !== $request->user()->id
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki akses ke peminjaman ini.',
            ], 403);
        }

        $peminjaman->load([
            'peminjam',
            'penyetuju',
            'detail.alat',
            'riwayat.pengguna',
        ]);

        return response()->json([
            'success' => true,
            'data' => $peminjaman,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'tanggal_pinjam' => ['required', 'date'],
            'tanggal_rencana_kembali' => [
                'required',
                'date',
                'after_or_equal:tanggal_pinjam',
            ],
            'catatan' => ['nullable', 'string'],

            'alat_id' => ['required', 'array', 'min:1'],
            'alat_id.*' => [
                'required',
                'integer',
                'distinct',
                'exists:alat,id',
            ],
        ]);

        $userId = $request->user()->id;

        $peminjaman = DB::transaction(function () use (
            $validated,
            $userId
        ) {

            /*
             * Lock alat yang akan dipinjam.
             *
             * Ini penting supaya dua user tidak bisa
             * meminjam alat yang sama secara bersamaan.
             */
            $alat = Alat::whereIn('id', $validated['alat_id'])
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($alat->count() !== count($validated['alat_id'])) {
                abort(422, 'Ada alat yang tidak ditemukan.');
            }

            /*
            * Pastikan alat belum memiliki pengajuan
            * berstatus menunggu atau disetujui.
            */
            $adaPengajuanAktif = DB::table('detail_peminjaman')
                ->join(
                    'peminjaman',
                    'detail_peminjaman.peminjaman_id',
                    '=',
                    'peminjaman.id'
                )
                ->whereIn('detail_peminjaman.alat_id', $validated['alat_id'])
                ->whereIn('peminjaman.status', ['menunggu', 'disetujui'])
                ->exists();

            if ($adaPengajuanAktif) {
                abort(
                    422,
                    'Salah satu alat sudah memiliki pengajuan peminjaman yang menunggu atau disetujui.'
                );
            }

            foreach ($alat as $item) {
                if ($item->status !== 'tersedia') {
                    abort(
                        422,
                        "Alat {$item->kode_alat} tidak tersedia."
                    );
                }

                if ($item->kondisi !== 'baik') {
                    abort(
                        422,
                        "Alat {$item->kode_alat} tidak dalam kondisi baik."
                    );
                }
            }

            /*
             * Generate kode peminjaman.
             */
            $kodePeminjaman = Peminjaman::generateKodePeminjaman();

            $peminjaman = Peminjaman::create([
                'kode_peminjaman' => $kodePeminjaman,
                'user_id' => $userId,
                'status' => 'menunggu',
                'tanggal_pinjam' => $validated['tanggal_pinjam'],
                'tanggal_rencana_kembali' =>
                    $validated['tanggal_rencana_kembali'],
                'catatan' => $validated['catatan'] ?? null,
            ]);

            /*
             * Simpan detail alat.
             */
            foreach ($alat as $item) {
                $peminjaman->detail()->create([
                    'alat_id' => $item->id,
                    'kondisi_saat_pinjam' => $item->kondisi,
                ]);
            }

            /*
             * Simpan riwayat status.
             */
            $peminjaman->riwayat()->create([
                'status_dari' => null,
                'status_ke' => 'menunggu',
                'oleh' => $userId,
                'keterangan' => 'Pengajuan peminjaman dibuat.',
            ]);

            return $peminjaman;
        });

        $peminjaman->load([
            'peminjam',
            'penyetuju',
            'detail.alat',
            'riwayat.pengguna',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Pengajuan peminjaman berhasil dibuat.',
            'data' => $peminjaman,
        ], 201);
    }

    public function update(
        Request $request,
        Peminjaman $peminjaman
    ) {
        //
    }

    public function destroy(Peminjaman $peminjaman)
    {
        return DB::transaction(function () use ($peminjaman) {

            $peminjaman = Peminjaman::whereKey($peminjaman->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($peminjaman->riwayat()->exists()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Peminjaman tidak dapat dihapus karena sudah memiliki riwayat status.',
                ], 422);
            }

            $peminjaman->delete();

            return response()->json([
                'success' => true,
                'message' => 'Data peminjaman berhasil dihapus.',
            ]);
        });
    }

    public function setujui(Request $request, Peminjaman $peminjaman)
    {
        $userId = $request->user()->id;

        $peminjaman = DB::transaction(function () use ($peminjaman, $userId) {
            // 1. Lock data peminjaman.
            $peminjaman = Peminjaman::query()
                ->whereKey($peminjaman->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($peminjaman->status !== 'menunggu') {
                abort(
                    422,
                    'Peminjaman tidak dapat disetujui karena status saat ini adalah ' . $peminjaman->status
                );
            }

            // 2. Ambil dan lock detail peminjaman.
            $detail = $peminjaman->detail()
                ->orderBy('alat_id')
                ->lockForUpdate()
                ->get(['id', 'alat_id']);

            if ($detail->isEmpty()) {
                abort(422, 'Peminjaman tidak memiliki detail alat.');
            }

            $alatIds = $detail->pluck('alat_id')
                ->unique()
                ->values();

            // 3. Lock semua alat berdasarkan urutan ID.
            $alat = Alat::whereIn('id', $alatIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($alat->count() !== $alatIds->count()) {
                abort(422, 'Ada alat yang tidak ditemukan.');
            }

            // 4. Periksa pengajuan aktif lain untuk alat yang sama.
            $adaPengajuanAktif = DB::table('detail_peminjaman')
                ->join(
                    'peminjaman',
                    'detail_peminjaman.peminjaman_id',
                    '=',
                    'peminjaman.id'
                )
                ->whereIn('detail_peminjaman.alat_id', $alatIds)
                ->where('peminjaman.id', '!=', $peminjaman->id)
                ->whereIn('peminjaman.status', ['menunggu', 'disetujui'])
                ->exists();

            if ($adaPengajuanAktif) {
                abort(
                    422,
                    'Persetujuan ditolak karena salah satu alat sudah memiliki pengajuan lain yang menunggu atau disetujui.'
                );
            }

            // 5. Ubah status peminjaman menjadi disetujui.
            $statusLama = $peminjaman->status;

            $peminjaman->update([
                'status' => 'disetujui',
                'disetujui_oleh' => $userId,
                'tanggal_persetujuan' => now(),
            ]);

            // 6. Simpan riwayat status.
            $peminjaman->riwayat()->create([
                'status_dari' => $statusLama,
                'status_ke' => 'disetujui',
                'oleh' => $userId,
                'keterangan' => 'Pengajuan peminjaman disetujui.',
            ]);

            return $peminjaman;
        });

        $peminjaman->load([
            'peminjam',
            'penyetuju',
            'detail.alat',
            'riwayat.pengguna',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Peminjaman berhasil disetujui.',
            'data' => $peminjaman,
        ]);
    }

    public function tolak(Request $request, Peminjaman $peminjaman)
    {
        $validated = $request->validate([
            'alasan_ditolak' => ['required', 'string'],
        ]);

        $userId = $request->user()->id;

        $peminjaman = DB::transaction(function () use (
            $peminjaman,
            $validated,
            $userId
        ) {
            $peminjaman = Peminjaman::query()
                ->whereKey($peminjaman->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($peminjaman->status !== 'menunggu') {
                abort(
                    422,
                    'Peminjaman tidak dapat ditolak karena status saat ini adalah ' . $peminjaman->status
                );
            }

            $statusLama = $peminjaman->status;

            $peminjaman->update([
                'status' => 'ditolak',
                'disetujui_oleh' => $userId,
                'tanggal_persetujuan' => now(),
                'alasan_ditolak' => $validated['alasan_ditolak'],
            ]);

            $peminjaman->riwayat()->create([
                'status_dari' => $statusLama,
                'status_ke' => 'ditolak',
                'oleh' => $userId,
                'keterangan' => $validated['alasan_ditolak'],
            ]);

            return $peminjaman;
        });

        $peminjaman->load([
            'peminjam',
            'penyetuju',
            'detail.alat',
            'riwayat.pengguna',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Peminjaman ditolak.',
            'data' => $peminjaman,
        ]);
    }


    public function serahTerima(
        Request $request,
        Peminjaman $peminjaman
    ) {
        $peminjaman = DB::transaction(function () use (
            $request,
            $peminjaman
        ) {
            // 1. Lock peminjaman.
            $peminjaman = Peminjaman::whereKey($peminjaman->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($peminjaman->status !== 'disetujui') {
                abort(
                    422,
                    'Peminjaman hanya dapat diserahterimakan jika sudah disetujui.'
                );
            }

            // 2. Lock detail berdasarkan urutan ID alat.
            $detail = $peminjaman->detail()
                ->orderBy('alat_id')
                ->lockForUpdate()
                ->get();

            if ($detail->isEmpty()) {
                abort(422, 'Peminjaman tidak memiliki alat.');
            }

            // 3. Ambil dan lock seluruh alat berdasarkan urutan ID.
            $alatIds = $detail->pluck('alat_id')->unique()->values();

            $alat = Alat::whereIn('id', $alatIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($alat->count() !== $alatIds->count()) {
                abort(422, 'Ada alat yang tidak ditemukan.');
            }

            // 4. Periksa kondisi dan ubah status alat.
            foreach ($detail as $item) {
                $itemAlat = $alat->get($item->alat_id);

                if ($itemAlat->status !== 'tersedia') {
                    abort(
                        422,
                        "Alat {$itemAlat->kode_alat} tidak tersedia."
                    );
                }

                if ($itemAlat->kondisi !== 'baik') {
                    abort(
                        422,
                        "Alat {$itemAlat->kode_alat} tidak dalam kondisi baik."
                    );
                }

                $itemAlat->update([
                    'status' => 'dipinjam',
                ]);
            }

            // 5. Ubah status peminjaman.
            $statusDari = $peminjaman->status;

            $peminjaman->update([
                'status' => 'aktif',
            ]);

            // 6. Catat riwayat.
            $peminjaman->riwayat()->create([
                'status_dari' => $statusDari,
                'status_ke' => 'aktif',
                'oleh' => $request->user()->id,
                'keterangan' => 'Alat telah diserahterimakan kepada peminjam.',
            ]);

            return $peminjaman;
        });

        $peminjaman->load([
            'peminjam',
            'penyetuju',
            'detail.alat',
            'riwayat.pengguna',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Serah terima alat berhasil.',
            'data' => $peminjaman,
        ]);
    }

    public function pengembalian(
        Request $request,
        Peminjaman $peminjaman
    ) {
        $validated = $request->validate([
            'detail' => ['required', 'array', 'min:1'],
            'detail.*.detail_id' => [
                'required',
                'integer',
                'distinct',
                'exists:detail_peminjaman,id',
            ],
            'detail.*.kondisi_saat_kembali' => [
                'required',
                'in:baik,rusak_ringan,rusak_berat',
            ],
            'detail.*.catatan' => [
                'nullable',
                'string',
            ],
        ]);

        $peminjaman = DB::transaction(function () use (
            $request,
            $peminjaman,
            $validated
        ) {
            // 1. Lock peminjaman.
            $peminjaman = Peminjaman::whereKey($peminjaman->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($peminjaman->status !== 'aktif') {
                abort(
                    422,
                    'Peminjaman hanya dapat dikembalikan jika statusnya aktif.'
                );
            }

            // 2. Lock seluruh detail berdasarkan urutan alat.
            $detailPeminjaman = $peminjaman->detail()
                ->orderBy('alat_id')
                ->lockForUpdate()
                ->get();

            if ($detailPeminjaman->isEmpty()) {
                abort(422, 'Peminjaman tidak memiliki detail alat.');
            }

            // 3. Validasi seluruh detail yang dikirim.
            $detailRequest = collect($validated['detail'])
                ->keyBy('detail_id');

            foreach ($detailRequest as $detailId => $data) {
                if (!$detailPeminjaman->contains('id', $detailId)) {
                    abort(
                        422,
                        "Detail alat ID {$detailId} bukan bagian dari peminjaman ini."
                    );
                }
            }

            foreach ($detailPeminjaman as $detail) {
                if (!$detailRequest->has($detail->id)) {
                    abort(
                        422,
                        "Detail alat ID {$detail->id} belum dikirim."
                    );
                }
            }

            // 4. Lock seluruh alat berdasarkan urutan ID.
            $alatIds = $detailPeminjaman
                ->pluck('alat_id')
                ->unique()
                ->values();

            $alat = Alat::whereIn('id', $alatIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($alat->count() !== $alatIds->count()) {
                abort(422, 'Ada alat yang tidak ditemukan.');
            }

            // 5. Proses pengembalian setiap alat.
            foreach ($detailPeminjaman as $detail) {
                $data = $detailRequest->get($detail->id);
                $itemAlat = $alat->get($detail->alat_id);

                $detail->update([
                    'kondisi_saat_kembali' => $data['kondisi_saat_kembali'],
                    'catatan' => $data['catatan'] ?? null,
                ]);

                $itemAlat->update([
                    'status' => $data['kondisi_saat_kembali'] === 'baik'
                        ? 'tersedia'
                        : 'maintenance',
                    'kondisi' => $data['kondisi_saat_kembali'],
                ]);
            }

            // 6. Ubah status peminjaman.
            $statusDari = $peminjaman->status;

            $peminjaman->update([
                'status' => 'dikembalikan',
                'tanggal_kembali_aktual' => now(),
            ]);

            // 7. Simpan riwayat.
            $peminjaman->riwayat()->create([
                'status_dari' => $statusDari,
                'status_ke' => 'dikembalikan',
                'oleh' => $request->user()->id,
                'keterangan' => 'Alat telah dikembalikan.',
            ]);

            return $peminjaman;
        });

        $peminjaman->load([
            'peminjam',
            'penyetuju',
            'detail.alat',
            'riwayat.pengguna',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Pengembalian alat berhasil.',
            'data' => $peminjaman,
        ]);
    }
}