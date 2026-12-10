
<?php

use App\Models\Alat;
use App\Models\KategoriAlat;
use App\Models\Peminjaman;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

test('alur peminjaman berhasil dari pengajuan sampai pengembalian', function () {
    // 1. Siapkan akun peminjam dan admin.
    $peminjam = User::factory()->peminjam()->create();
    $peminjam->assignRole('peminjam');

    $admin = User::factory()->admin()->create();
    $admin->assignRole('admin');

    // 2. Siapkan token.
    $tokenPeminjam = $peminjam->createToken(
        'flutter-peminjam',
        ['platform:flutter-peminjam']
    )->plainTextToken;

    $tokenAdmin = $admin->createToken(
        'flutter-admin',
        ['platform:flutter-admin']
    )->plainTextToken;

    // 3. Siapkan kategori alat.
    $kategori = KategoriAlat::create([
        'nama_kategori' => 'Elektronik',
    ]);

    // 4. Siapkan dua alat.
    $alat1 = Alat::create([
        'kode_alat' => 'ALT-TEST-001',
        'nama_alat' => 'Laptop Test',
        'kategori_id' => $kategori->id,
        'status' => 'tersedia',
        'kondisi' => 'baik',
    ]);

    $alat2 = Alat::create([
        'kode_alat' => 'ALT-TEST-002',
        'nama_alat' => 'Proyektor Test',
        'kategori_id' => $kategori->id,
        'status' => 'tersedia',
        'kondisi' => 'baik',
    ]);

    // 5. Peminjam mengajukan peminjaman.
    $pengajuan = $this->withToken($tokenPeminjam)
        ->postJson('/api/peminjaman', [
            'tanggal_pinjam' => '2026-12-08',
            'tanggal_rencana_kembali' => '2026-12-09',
            'catatan' => 'Pengujian workflow',
            'alat_id' => [$alat1->id, $alat2->id],
        ])
        ->assertCreated()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.status', 'menunggu');

    $peminjamanId = $pengajuan->json('data.id');

    expect($pengajuan->json('data.detail'))->toHaveCount(2);
    expect($pengajuan->json('data.riwayat'))->toHaveCount(1);

    // 6. Reset guard sebelum menggunakan token admin.
    $this->app['auth']->forgetGuards();

    // 7. Admin menyetujui pengajuan.
    $this->withToken($tokenAdmin)
        ->postJson("/api/peminjaman/{$peminjamanId}/setujui")
        ->assertOk()
        ->assertJsonPath('data.status', 'disetujui');

    // 8. Reset guard sebelum request admin berikutnya.
    $this->app['auth']->forgetGuards();

    // 9. Admin melakukan serah terima.
    $this->withToken($tokenAdmin)
        ->postJson("/api/peminjaman/{$peminjamanId}/serah-terima")
        ->assertOk()
        ->assertJsonPath('data.status', 'aktif');

    expect($alat1->fresh()->status)->toBe('dipinjam');
    expect($alat2->fresh()->status)->toBe('dipinjam');

    // 10. Ambil detail peminjaman.
    $detail = $pengajuan->json('data.detail');

    // 11. Reset guard sebelum pengembalian.
    $this->app['auth']->forgetGuards();

    // 12. Admin mengembalikan kedua alat.
    $this->withToken($tokenAdmin)
        ->postJson("/api/peminjaman/{$peminjamanId}/pengembalian", [
            'detail' => [
                [
                    'detail_id' => $detail[0]['id'],
                    'kondisi_saat_kembali' => 'baik',
                    'catatan' => 'Kondisi baik',
                ],
                [
                    'detail_id' => $detail[1]['id'],
                    'kondisi_saat_kembali' => 'rusak_ringan',
                    'catatan' => 'Ada kerusakan ringan',
                ],
            ],
        ])
        ->assertOk()
        ->assertJsonPath('data.status', 'dikembalikan');

    // 13. Pastikan status dan kondisi alat diperbarui.
    expect($alat1->fresh()->status)->toBe('tersedia');
    expect($alat1->fresh()->kondisi)->toBe('baik');

    expect($alat2->fresh()->status)->toBe('maintenance');
    expect($alat2->fresh()->kondisi)->toBe('rusak_ringan');
});

test('pengajuan peminjaman dapat ditolak oleh admin', function () {
    // 1. Siapkan akun.
    $peminjam = User::factory()->peminjam()->create();
    $peminjam->assignRole('peminjam');

    $admin = User::factory()->admin()->create();
    $admin->assignRole('admin');

    // 2. Siapkan token.
    $tokenPeminjam = $peminjam->createToken(
        'flutter-peminjam',
        ['platform:flutter-peminjam']
    )->plainTextToken;

    $tokenAdmin = $admin->createToken(
        'flutter-admin',
        ['platform:flutter-admin']
    )->plainTextToken;

    // 3. Siapkan kategori dan alat.
    $kategori = KategoriAlat::create([
        'nama_kategori' => 'Elektronik',
    ]);

    $alat = Alat::create([
        'kode_alat' => 'ALT-TEST-003',
        'nama_alat' => 'Monitor Test',
        'kategori_id' => $kategori->id,
        'status' => 'tersedia',
        'kondisi' => 'baik',
    ]);

    // 4. Peminjam mengajukan peminjaman.
    $pengajuan = $this->withToken($tokenPeminjam)
        ->postJson('/api/peminjaman', [
            'tanggal_pinjam' => '2026-12-08',
            'tanggal_rencana_kembali' => '2026-12-09',
            'alat_id' => [$alat->id],
        ])
        ->assertCreated();

    $peminjamanId = $pengajuan->json('data.id');

    // 5. Reset guard sebelum request admin.
    $this->app['auth']->forgetGuards();

    // 6. Admin menolak pengajuan.
    $this->withToken($tokenAdmin)
        ->postJson("/api/peminjaman/{$peminjamanId}/tolak", [
            'alasan_ditolak' => 'Alat sedang dibutuhkan.',
        ])
        ->assertOk()
        ->assertJsonPath('data.status', 'ditolak')
        ->assertJsonPath(
            'data.alasan_ditolak',
            'Alat sedang dibutuhkan.'
        );

    // 7. Pastikan alat tetap tersedia.
    expect($alat->fresh()->status)->toBe('tersedia');
});

test('pengajuan ditolak jika alat tidak tersedia', function () {
    // 1. Siapkan akun peminjam.
    $peminjam = User::factory()->peminjam()->create();
    $peminjam->assignRole('peminjam');

    $token = $peminjam->createToken(
        'flutter-peminjam',
        ['platform:flutter-peminjam']
    )->plainTextToken;

    // 2. Siapkan kategori dan alat yang sedang dipinjam.
    $kategori = KategoriAlat::create([
        'nama_kategori' => 'Elektronik',
    ]);

    $alat = Alat::create([
        'kode_alat' => 'ALT-TEST-004',
        'nama_alat' => 'Laptop Dipinjam',
        'kategori_id' => $kategori->id,
        'status' => 'dipinjam',
        'kondisi' => 'baik',
    ]);

    // 3. Peminjam mencoba mengajukan alat yang tidak tersedia.
    $this->withToken($token)
        ->postJson('/api/peminjaman', [
            'tanggal_pinjam' => '2026-12-08',
            'tanggal_rencana_kembali' => '2026-12-09',
            'alat_id' => [$alat->id],
        ])
        ->assertUnprocessable();

    // 4. Pastikan pengajuan tidak tersimpan.
    expect(Peminjaman::count())->toBe(0);
});

test('peminjaman yang sudah disetujui tidak dapat disetujui kembali', function () {
    $peminjam = User::factory()->peminjam()->create();
    $peminjam->assignRole('peminjam');

    $admin = User::factory()->admin()->create();
    $admin->assignRole('admin');

    $tokenPeminjam = $peminjam->createToken(
        'flutter-peminjam',
        ['platform:flutter-peminjam']
    )->plainTextToken;

    $tokenAdmin = $admin->createToken(
        'flutter-admin',
        ['platform:flutter-admin']
    )->plainTextToken;

    $kategori = KategoriAlat::create([
        'nama_kategori' => 'Elektronik',
    ]);

    $alat = Alat::create([
        'kode_alat' => 'ALT-TEST-005',
        'nama_alat' => 'Laptop Approval Test',
        'kategori_id' => $kategori->id,
        'status' => 'tersedia',
        'kondisi' => 'baik',
    ]);

    // Peminjam membuat pengajuan.
    $pengajuan = $this->withToken($tokenPeminjam)
        ->postJson('/api/peminjaman', [
            'tanggal_pinjam' => '2026-12-08',
            'tanggal_rencana_kembali' => '2026-12-09',
            'alat_id' => [$alat->id],
        ])
        ->assertCreated();

    $peminjamanId = $pengajuan->json('data.id');

    // Admin menyetujui pengajuan pertama kali.
    $this->app['auth']->forgetGuards();

    $this->withToken($tokenAdmin)
        ->postJson("/api/peminjaman/{$peminjamanId}/setujui")
        ->assertOk()
        ->assertJsonPath('data.status', 'disetujui');

    // Admin mencoba menyetujui pengajuan yang sama lagi.
    $this->app['auth']->forgetGuards();

    $this->withToken($tokenAdmin)
        ->postJson("/api/peminjaman/{$peminjamanId}/setujui")
        ->assertUnprocessable();

    // Pastikan status dan riwayat tidak berubah.
    $peminjaman = Peminjaman::findOrFail($peminjamanId);

    expect($peminjaman->status)->toBe('disetujui');
    expect($peminjaman->riwayat()->count())->toBe(2);
});

test('peminjaman yang sudah ditolak tidak dapat ditolak kembali', function () {
    $peminjam = User::factory()->peminjam()->create();
    $peminjam->assignRole('peminjam');

    $admin = User::factory()->admin()->create();
    $admin->assignRole('admin');

    $tokenPeminjam = $peminjam->createToken(
        'flutter-peminjam',
        ['platform:flutter-peminjam']
    )->plainTextToken;

    $tokenAdmin = $admin->createToken(
        'flutter-admin',
        ['platform:flutter-admin']
    )->plainTextToken;

    $kategori = KategoriAlat::create([
        'nama_kategori' => 'Elektronik',
    ]);

    $alat = Alat::create([
        'kode_alat' => 'ALT-TEST-006',
        'nama_alat' => 'Monitor Reject Test',
        'kategori_id' => $kategori->id,
        'status' => 'tersedia',
        'kondisi' => 'baik',
    ]);

    // Peminjam membuat pengajuan.
    $pengajuan = $this->withToken($tokenPeminjam)
        ->postJson('/api/peminjaman', [
            'tanggal_pinjam' => '2026-12-08',
            'tanggal_rencana_kembali' => '2026-12-09',
            'alat_id' => [$alat->id],
        ])
        ->assertCreated();

    $peminjamanId = $pengajuan->json('data.id');

    // Admin menolak pengajuan pertama kali.
    $this->app['auth']->forgetGuards();

    $this->withToken($tokenAdmin)
        ->postJson("/api/peminjaman/{$peminjamanId}/tolak", [
            'alasan_ditolak' => 'Alat sedang dibutuhkan.',
        ])
        ->assertOk()
        ->assertJsonPath('data.status', 'ditolak');

    // Admin mencoba menolak pengajuan yang sama lagi.
    $this->app['auth']->forgetGuards();

    $this->withToken($tokenAdmin)
        ->postJson("/api/peminjaman/{$peminjamanId}/tolak", [
            'alasan_ditolak' => 'Alasan penolakan kedua.',
        ])
        ->assertUnprocessable();

    // Pastikan status, alasan, dan riwayat tidak berubah.
    $peminjaman = Peminjaman::findOrFail($peminjamanId);

    expect($peminjaman->status)->toBe('ditolak');
    expect($peminjaman->alasan_ditolak)
        ->toBe('Alat sedang dibutuhkan.');
    expect($peminjaman->riwayat()->count())->toBe(2);
});

test('peminjaman yang sudah ditolak tidak dapat disetujui', function () {
    $peminjam = User::factory()->peminjam()->create();
    $peminjam->assignRole('peminjam');

    $admin = User::factory()->admin()->create();
    $admin->assignRole('admin');

    $tokenPeminjam = $peminjam->createToken(
        'flutter-peminjam',
        ['platform:flutter-peminjam']
    )->plainTextToken;

    $tokenAdmin = $admin->createToken(
        'flutter-admin',
        ['platform:flutter-admin']
    )->plainTextToken;

    $kategori = KategoriAlat::create([
        'nama_kategori' => 'Elektronik',
    ]);

    $alat = Alat::create([
        'kode_alat' => 'ALT-TEST-007',
        'nama_alat' => 'Laptop Reject Approval Test',
        'kategori_id' => $kategori->id,
        'status' => 'tersedia',
        'kondisi' => 'baik',
    ]);

    // Peminjam membuat pengajuan.
    $pengajuan = $this->withToken($tokenPeminjam)
        ->postJson('/api/peminjaman', [
            'tanggal_pinjam' => '2026-12-08',
            'tanggal_rencana_kembali' => '2026-12-09',
            'alat_id' => [$alat->id],
        ])
        ->assertCreated();

    $peminjamanId = $pengajuan->json('data.id');

    // Admin menolak pengajuan.
    $this->app['auth']->forgetGuards();

    $this->withToken($tokenAdmin)
        ->postJson("/api/peminjaman/{$peminjamanId}/tolak", [
            'alasan_ditolak' => 'Alat sedang dibutuhkan.',
        ])
        ->assertOk()
        ->assertJsonPath('data.status', 'ditolak');

    // Admin mencoba menyetujui pengajuan yang sudah ditolak.
    $this->app['auth']->forgetGuards();

    $this->withToken($tokenAdmin)
        ->postJson("/api/peminjaman/{$peminjamanId}/setujui")
        ->assertUnprocessable();

    // Pastikan status dan riwayat tetap.
    $peminjaman = Peminjaman::findOrFail($peminjamanId);

    expect($peminjaman->status)->toBe('ditolak');
    expect($peminjaman->riwayat()->count())->toBe(2);
});

test('peminjaman yang belum disetujui tidak dapat diserahterimakan', function () {
    $peminjam = User::factory()->peminjam()->create();
    $peminjam->assignRole('peminjam');

    $admin = User::factory()->admin()->create();
    $admin->assignRole('admin');

    $tokenPeminjam = $peminjam->createToken(
        'flutter-peminjam',
        ['platform:flutter-peminjam']
    )->plainTextToken;

    $tokenAdmin = $admin->createToken(
        'flutter-admin',
        ['platform:flutter-admin']
    )->plainTextToken;

    $kategori = KategoriAlat::create([
        'nama_kategori' => 'Elektronik',
    ]);

    $alat = Alat::create([
        'kode_alat' => 'ALT-TEST-008',
        'nama_alat' => 'Proyektor Handover Test',
        'kategori_id' => $kategori->id,
        'status' => 'tersedia',
        'kondisi' => 'baik',
    ]);

    // Peminjam membuat pengajuan.
    $pengajuan = $this->withToken($tokenPeminjam)
        ->postJson('/api/peminjaman', [
            'tanggal_pinjam' => '2026-12-08',
            'tanggal_rencana_kembali' => '2026-12-09',
            'alat_id' => [$alat->id],
        ])
        ->assertCreated()
        ->assertJsonPath('data.status', 'menunggu');

    $peminjamanId = $pengajuan->json('data.id');

    // Admin mencoba serah terima sebelum menyetujui.
    $this->app['auth']->forgetGuards();

    $this->withToken($tokenAdmin)
        ->postJson("/api/peminjaman/{$peminjamanId}/serah-terima")
        ->assertUnprocessable();

    // Pastikan status peminjaman dan alat tidak berubah.
    $peminjaman = Peminjaman::findOrFail($peminjamanId);

    expect($peminjaman->status)->toBe('menunggu');
    expect($peminjaman->riwayat()->count())->toBe(1);
    expect($alat->fresh()->status)->toBe('tersedia');
});


test('peminjaman yang belum aktif tidak dapat dikembalikan', function () {
    $peminjam = User::factory()->peminjam()->create();
    $peminjam->assignRole('peminjam');

    $admin = User::factory()->admin()->create();
    $admin->assignRole('admin');

    $tokenPeminjam = $peminjam->createToken(
        'flutter-peminjam',
        ['platform:flutter-peminjam']
    )->plainTextToken;

    $tokenAdmin = $admin->createToken(
        'flutter-admin',
        ['platform:flutter-admin']
    )->plainTextToken;

    $kategori = KategoriAlat::create([
        'nama_kategori' => 'Elektronik',
    ]);

    $alat = Alat::create([
        'kode_alat' => 'ALT-TEST-009',
        'nama_alat' => 'Laptop Return Test',
        'kategori_id' => $kategori->id,
        'status' => 'tersedia',
        'kondisi' => 'baik',
    ]);

    // Buat pengajuan.
    $pengajuan = $this->withToken($tokenPeminjam)
        ->postJson('/api/peminjaman', [
            'tanggal_pinjam' => '2026-12-08',
            'tanggal_rencana_kembali' => '2026-12-09',
            'alat_id' => [$alat->id],
        ])
        ->assertCreated();

    $peminjamanId = $pengajuan->json('data.id');
    $detailId = $pengajuan->json('data.detail.0.id');

    // Admin mencoba mengembalikan sebelum serah terima.
    $this->app['auth']->forgetGuards();

    $this->withToken($tokenAdmin)
        ->postJson("/api/peminjaman/{$peminjamanId}/pengembalian", [
            'detail' => [
                [
                    'detail_id' => $detailId,
                    'kondisi_saat_kembali' => 'baik',
                    'catatan' => 'Pengujian pengembalian.',
                ],
            ],
        ])
        ->assertUnprocessable();

    // Pastikan data tetap seperti semula.
    $peminjaman = Peminjaman::findOrFail($peminjamanId);

    expect($peminjaman->status)->toBe('menunggu');
    expect($peminjaman->riwayat()->count())->toBe(1);
    expect($alat->fresh()->status)->toBe('tersedia');
});


test('peminjaman yang sudah dikembalikan tidak dapat dikembalikan kembali', function () {
    $peminjam = User::factory()->peminjam()->create();
    $peminjam->assignRole('peminjam');

    $admin = User::factory()->admin()->create();
    $admin->assignRole('admin');

    $tokenPeminjam = $peminjam->createToken(
        'flutter-peminjam',
        ['platform:flutter-peminjam']
    )->plainTextToken;

    $tokenAdmin = $admin->createToken(
        'flutter-admin',
        ['platform:flutter-admin']
    )->plainTextToken;

    $kategori = KategoriAlat::create([
        'nama_kategori' => 'Elektronik',
    ]);

    $alat = Alat::create([
        'kode_alat' => 'ALT-TEST-010',
        'nama_alat' => 'Laptop Double Return Test',
        'kategori_id' => $kategori->id,
        'status' => 'tersedia',
        'kondisi' => 'baik',
    ]);

    // Peminjam membuat pengajuan.
    $pengajuan = $this->withToken($tokenPeminjam)
        ->postJson('/api/peminjaman', [
            'tanggal_pinjam' => '2026-12-08',
            'tanggal_rencana_kembali' => '2026-12-09',
            'alat_id' => [$alat->id],
        ])
        ->assertCreated();

    $peminjamanId = $pengajuan->json('data.id');
    $detailId = $pengajuan->json('data.detail.0.id');

    // Admin menyetujui.
    $this->app['auth']->forgetGuards();

    $this->withToken($tokenAdmin)
        ->postJson("/api/peminjaman/{$peminjamanId}/setujui")
        ->assertOk();

    // Admin melakukan serah terima.
    $this->app['auth']->forgetGuards();

    $this->withToken($tokenAdmin)
        ->postJson("/api/peminjaman/{$peminjamanId}/serah-terima")
        ->assertOk()
        ->assertJsonPath('data.status', 'aktif');

    // Admin mengembalikan alat pertama kali.
    $this->app['auth']->forgetGuards();

    $this->withToken($tokenAdmin)
        ->postJson("/api/peminjaman/{$peminjamanId}/pengembalian", [
            'detail' => [
                [
                    'detail_id' => $detailId,
                    'kondisi_saat_kembali' => 'baik',
                    'catatan' => 'Pengembalian pertama.',
                ],
            ],
        ])
        ->assertOk()
        ->assertJsonPath('data.status', 'dikembalikan');

    // Admin mencoba mengembalikan untuk kedua kali.
    $this->app['auth']->forgetGuards();

    $this->withToken($tokenAdmin)
        ->postJson("/api/peminjaman/{$peminjamanId}/pengembalian", [
            'detail' => [
                [
                    'detail_id' => $detailId,
                    'kondisi_saat_kembali' => 'rusak_ringan',
                    'catatan' => 'Pengembalian kedua.',
                ],
            ],
        ])
        ->assertUnprocessable();

    // Pastikan data pengembalian pertama tidak berubah.
    $peminjaman = Peminjaman::findOrFail($peminjamanId);
    $detail = $peminjaman->detail()->first();

    expect($peminjaman->status)->toBe('dikembalikan');
    expect($peminjaman->riwayat()->count())->toBe(4);
    expect($detail->kondisi_saat_kembali)->toBe('baik');
    expect($detail->catatan)->toBe('Pengembalian pertama.');
    expect($alat->fresh()->status)->toBe('tersedia');
});


test('pengembalian harus menyertakan seluruh detail alat', function () {
    $peminjam = User::factory()->peminjam()->create();
    $peminjam->assignRole('peminjam');

    $admin = User::factory()->admin()->create();
    $admin->assignRole('admin');

    $tokenPeminjam = $peminjam->createToken(
        'flutter-peminjam',
        ['platform:flutter-peminjam']
    )->plainTextToken;

    $tokenAdmin = $admin->createToken(
        'flutter-admin',
        ['platform:flutter-admin']
    )->plainTextToken;

    $kategori = KategoriAlat::create([
        'nama_kategori' => 'Elektronik',
    ]);

    $alat1 = Alat::create([
        'kode_alat' => 'ALT-TEST-011',
        'nama_alat' => 'Laptop Multi Return Test',
        'kategori_id' => $kategori->id,
        'status' => 'tersedia',
        'kondisi' => 'baik',
    ]);

    $alat2 = Alat::create([
        'kode_alat' => 'ALT-TEST-012',
        'nama_alat' => 'Proyektor Multi Return Test',
        'kategori_id' => $kategori->id,
        'status' => 'tersedia',
        'kondisi' => 'baik',
    ]);

    // Peminjam mengajukan dua alat.
    $pengajuan = $this->withToken($tokenPeminjam)
        ->postJson('/api/peminjaman', [
            'tanggal_pinjam' => '2026-12-08',
            'tanggal_rencana_kembali' => '2026-12-09',
            'alat_id' => [$alat1->id, $alat2->id],
        ])
        ->assertCreated();

    $peminjamanId = $pengajuan->json('data.id');
    $detail = $pengajuan->json('data.detail');

    // Admin menyetujui.
    $this->app['auth']->forgetGuards();

    $this->withToken($tokenAdmin)
        ->postJson("/api/peminjaman/{$peminjamanId}/setujui")
        ->assertOk();

    // Admin melakukan serah terima.
    $this->app['auth']->forgetGuards();

    $this->withToken($tokenAdmin)
        ->postJson("/api/peminjaman/{$peminjamanId}/serah-terima")
        ->assertOk();

    // Admin hanya mengirim satu dari dua detail alat.
    $this->app['auth']->forgetGuards();

    $this->withToken($tokenAdmin)
        ->postJson("/api/peminjaman/{$peminjamanId}/pengembalian", [
            'detail' => [
                [
                    'detail_id' => $detail[0]['id'],
                    'kondisi_saat_kembali' => 'baik',
                    'catatan' => 'Pengujian detail tidak lengkap.',
                ],
            ],
        ])
        ->assertUnprocessable();

    // Pastikan transaksi dibatalkan sepenuhnya.
    $peminjaman = Peminjaman::findOrFail($peminjamanId);

    expect($peminjaman->status)->toBe('aktif');
    expect($peminjaman->riwayat()->count())->toBe(3);

    expect($peminjaman->detail()->whereNull('kondisi_saat_kembali')->count())
        ->toBe(2);

    expect($alat1->fresh()->status)->toBe('dipinjam');
    expect($alat2->fresh()->status)->toBe('dipinjam');
});

test('peminjam hanya dapat melihat peminjaman miliknya sendiri', function () {
    $peminjamA = User::factory()->peminjam()->create();
    $peminjamA->assignRole('peminjam');

    $peminjamB = User::factory()->peminjam()->create();
    $peminjamB->assignRole('peminjam');

    $tokenA = $peminjamA->createToken(
        'flutter-peminjam-a',
        ['platform:flutter-peminjam']
    )->plainTextToken;

    $tokenB = $peminjamB->createToken(
        'flutter-peminjam-b',
        ['platform:flutter-peminjam']
    )->plainTextToken;

    $kategori = KategoriAlat::create([
        'nama_kategori' => 'Elektronik',
    ]);

    $alatA = Alat::create([
        'kode_alat' => 'ALT-TEST-013',
        'nama_alat' => 'Laptop Peminjam A',
        'kategori_id' => $kategori->id,
        'status' => 'tersedia',
        'kondisi' => 'baik',
    ]);

    $alatB = Alat::create([
        'kode_alat' => 'ALT-TEST-014',
        'nama_alat' => 'Laptop Peminjam B',
        'kategori_id' => $kategori->id,
        'status' => 'tersedia',
        'kondisi' => 'baik',
    ]);

    // Peminjam A membuat pengajuan.
    $pengajuanA = $this->withToken($tokenA)
        ->postJson('/api/peminjaman', [
            'tanggal_pinjam' => '2026-12-08',
            'tanggal_rencana_kembali' => '2026-12-09',
            'alat_id' => [$alatA->id],
        ])
        ->assertCreated();

    $idA = $pengajuanA->json('data.id');

    // Peminjam B membuat pengajuan.
    $this->app['auth']->forgetGuards();

    $pengajuanB = $this->withToken($tokenB)
        ->postJson('/api/peminjaman', [
            'tanggal_pinjam' => '2026-12-08',
            'tanggal_rencana_kembali' => '2026-12-09',
            'alat_id' => [$alatB->id],
        ])
        ->assertCreated();

    $idB = $pengajuanB->json('data.id');

    // Peminjam A hanya boleh melihat pengajuannya sendiri.
    $this->app['auth']->forgetGuards();

    $this->withToken($tokenA)
        ->getJson('/api/peminjaman')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $idA);

    // Peminjam A tidak boleh melihat detail peminjaman B.
    $this->app['auth']->forgetGuards();

    $this->withToken($tokenA)
        ->getJson("/api/peminjaman/{$idB}")
        ->assertForbidden();
});

test('peminjam tidak dapat menjalankan tindakan workflow admin', function () {
    $peminjam = User::factory()->peminjam()->create();
    $peminjam->assignRole('peminjam');

    $token = $peminjam->createToken(
        'flutter-peminjam',
        ['platform:flutter-peminjam']
    )->plainTextToken;

    $kategori = KategoriAlat::create([
        'nama_kategori' => 'Elektronik',
    ]);

    $alat = Alat::create([
        'kode_alat' => 'ALT-TEST-015',
        'nama_alat' => 'Laptop Workflow Permission Test',
        'kategori_id' => $kategori->id,
        'status' => 'tersedia',
        'kondisi' => 'baik',
    ]);

    // Peminjam membuat pengajuan.
    $pengajuan = $this->withToken($token)
        ->postJson('/api/peminjaman', [
            'tanggal_pinjam' => '2026-12-08',
            'tanggal_rencana_kembali' => '2026-12-09',
            'alat_id' => [$alat->id],
        ])
        ->assertCreated();

    $peminjamanId = $pengajuan->json('data.id');

    // Peminjam mencoba menyetujui pengajuan.
    $this->app['auth']->forgetGuards();

    $this->withToken($token)
        ->postJson("/api/peminjaman/{$peminjamanId}/setujui")
        ->assertForbidden();

    // Peminjam mencoba menolak pengajuan.
    $this->app['auth']->forgetGuards();

    $this->withToken($token)
        ->postJson("/api/peminjaman/{$peminjamanId}/tolak", [
            'alasan_ditolak' => 'Percobaan akses.',
        ])
        ->assertForbidden();

    // Peminjam mencoba serah terima.
    $this->app['auth']->forgetGuards();

    $this->withToken($token)
        ->postJson("/api/peminjaman/{$peminjamanId}/serah-terima")
        ->assertForbidden();

    // Peminjam mencoba melakukan pengembalian.
    $this->app['auth']->forgetGuards();

    $this->withToken($token)
        ->postJson("/api/peminjaman/{$peminjamanId}/pengembalian", [
            'detail' => [
                [
                    'detail_id' => $pengajuan->json('data.detail.0.id'),
                    'kondisi_saat_kembali' => 'baik',
                    'catatan' => 'Percobaan akses.',
                ],
            ],
        ])
        ->assertForbidden();

    // Pastikan tidak ada perubahan pada peminjaman maupun alat.
    $peminjaman = Peminjaman::findOrFail($peminjamanId);

    expect($peminjaman->status)->toBe('menunggu');
    expect($peminjaman->riwayat()->count())->toBe(1);
    expect($alat->fresh()->status)->toBe('tersedia');
});

test('pengembalian menolak detail alat dari peminjaman lain', function () {
    $peminjamA = User::factory()->peminjam()->create();
    $peminjamA->assignRole('peminjam');

    $peminjamB = User::factory()->peminjam()->create();
    $peminjamB->assignRole('peminjam');

    $admin = User::factory()->admin()->create();
    $admin->assignRole('admin');

    $tokenA = $peminjamA->createToken(
        'flutter-peminjam-a',
        ['platform:flutter-peminjam']
    )->plainTextToken;

    $tokenB = $peminjamB->createToken(
        'flutter-peminjam-b',
        ['platform:flutter-peminjam']
    )->plainTextToken;

    $tokenAdmin = $admin->createToken(
        'flutter-admin',
        ['platform:flutter-admin']
    )->plainTextToken;

    $kategori = KategoriAlat::create([
        'nama_kategori' => 'Elektronik',
    ]);

    $alatA = Alat::create([
        'kode_alat' => 'ALT-TEST-016',
        'nama_alat' => 'Laptop Peminjam A',
        'kategori_id' => $kategori->id,
        'status' => 'tersedia',
        'kondisi' => 'baik',
    ]);

    $alatB = Alat::create([
        'kode_alat' => 'ALT-TEST-017',
        'nama_alat' => 'Laptop Peminjam B',
        'kategori_id' => $kategori->id,
        'status' => 'tersedia',
        'kondisi' => 'baik',
    ]);

    // Peminjam A membuat pengajuan.
    $pengajuanA = $this->withToken($tokenA)
        ->postJson('/api/peminjaman', [
            'tanggal_pinjam' => '2026-12-08',
            'tanggal_rencana_kembali' => '2026-12-09',
            'alat_id' => [$alatA->id],
        ])
        ->assertCreated();

    $peminjamanA = $pengajuanA->json('data.id');

    // Peminjam B membuat pengajuan.
    $this->app['auth']->forgetGuards();

    $pengajuanB = $this->withToken($tokenB)
        ->postJson('/api/peminjaman', [
            'tanggal_pinjam' => '2026-12-08',
            'tanggal_rencana_kembali' => '2026-12-09',
            'alat_id' => [$alatB->id],
        ])
        ->assertCreated();

    $peminjamanB = $pengajuanB->json('data.id');
    $detailB = $pengajuanB->json('data.detail.0.id');

    // Admin menyetujui peminjaman A.
    $this->app['auth']->forgetGuards();

    $this->withToken($tokenAdmin)
        ->postJson("/api/peminjaman/{$peminjamanA}/setujui")
        ->assertOk();

    // Admin melakukan serah terima peminjaman A.
    $this->app['auth']->forgetGuards();

    $this->withToken($tokenAdmin)
        ->postJson("/api/peminjaman/{$peminjamanA}/serah-terima")
        ->assertOk();

    // Admin mencoba mengembalikan peminjaman A
    // menggunakan detail milik peminjaman B.
    $this->app['auth']->forgetGuards();

    $this->withToken($tokenAdmin)
        ->postJson("/api/peminjaman/{$peminjamanA}/pengembalian", [
            'detail' => [
                [
                    'detail_id' => $detailB,
                    'kondisi_saat_kembali' => 'baik',
                    'catatan' => 'Pengujian detail lintas peminjaman.',
                ],
            ],
        ])
        ->assertUnprocessable();

    // Pastikan transaksi dibatalkan.
    $peminjamanAData = Peminjaman::findOrFail($peminjamanA);
    $peminjamanBData = Peminjaman::findOrFail($peminjamanB);

    expect($peminjamanAData->status)->toBe('aktif');
    expect($peminjamanAData->riwayat()->count())->toBe(3);

    expect($peminjamanBData->status)->toBe('menunggu');

    expect($peminjamanAData->detail()->first()->kondisi_saat_kembali)
        ->toBeNull();

    expect($alatA->fresh()->status)->toBe('dipinjam');
    expect($alatB->fresh()->status)->toBe('tersedia');
});


test('pengajuan menolak input tanggal dan daftar alat yang tidak valid', function () {
    $peminjam = User::factory()->peminjam()->create();
    $peminjam->assignRole('peminjam');

    $token = $peminjam->createToken(
        'flutter-peminjam',
        ['platform:flutter-peminjam']
    )->plainTextToken;

    $kategori = KategoriAlat::create([
        'nama_kategori' => 'Elektronik',
    ]);

    $alat = Alat::create([
        'kode_alat' => 'ALT-TEST-018',
        'nama_alat' => 'Laptop Validation Test',
        'kategori_id' => $kategori->id,
        'status' => 'tersedia',
        'kondisi' => 'baik',
    ]);

    $tanggalValid = [
        'tanggal_pinjam' => '2026-12-08',
        'tanggal_rencana_kembali' => '2026-12-09',
    ];

    // Tanggal kembali tidak boleh sebelum tanggal pinjam.
    $this->withToken($token)
        ->postJson('/api/peminjaman', [
            'tanggal_pinjam' => '2026-12-09',
            'tanggal_rencana_kembali' => '2026-12-08',
            'alat_id' => [$alat->id],
        ])
        ->assertUnprocessable();

    $this->app['auth']->forgetGuards();

    // Daftar alat tidak boleh kosong.
    $this->withToken($token)
        ->postJson('/api/peminjaman', [
            ...$tanggalValid,
            'alat_id' => [],
        ])
        ->assertUnprocessable();

    $this->app['auth']->forgetGuards();

    // ID alat tidak boleh duplikat.
    $this->withToken($token)
        ->postJson('/api/peminjaman', [
            ...$tanggalValid,
            'alat_id' => [$alat->id, $alat->id],
        ])
        ->assertUnprocessable();

    $this->app['auth']->forgetGuards();

    // ID alat harus terdaftar.
    $this->withToken($token)
        ->postJson('/api/peminjaman', [
            ...$tanggalValid,
            'alat_id' => [999999],
        ])
        ->assertUnprocessable();

    // Tidak boleh ada pengajuan yang tersimpan.
    expect(Peminjaman::count())->toBe(0);
});


test('admin dapat melihat seluruh data peminjaman', function () {
    $peminjamA = User::factory()->peminjam()->create();
    $peminjamA->assignRole('peminjam');

    $peminjamB = User::factory()->peminjam()->create();
    $peminjamB->assignRole('peminjam');

    $admin = User::factory()->admin()->create();
    $admin->assignRole('admin');

    $tokenA = $peminjamA->createToken(
        'flutter-peminjam-a',
        ['platform:flutter-peminjam']
    )->plainTextToken;

    $tokenB = $peminjamB->createToken(
        'flutter-peminjam-b',
        ['platform:flutter-peminjam']
    )->plainTextToken;

    $tokenAdmin = $admin->createToken(
        'flutter-admin',
        ['platform:flutter-admin']
    )->plainTextToken;

    $kategori = KategoriAlat::create([
        'nama_kategori' => 'Elektronik',
    ]);

    $alatA = Alat::create([
        'kode_alat' => 'ALT-TEST-019',
        'nama_alat' => 'Laptop Admin Test A',
        'kategori_id' => $kategori->id,
        'status' => 'tersedia',
        'kondisi' => 'baik',
    ]);

    $alatB = Alat::create([
        'kode_alat' => 'ALT-TEST-020',
        'nama_alat' => 'Laptop Admin Test B',
        'kategori_id' => $kategori->id,
        'status' => 'tersedia',
        'kondisi' => 'baik',
    ]);

    // Peminjam A membuat pengajuan.
    $pengajuanA = $this->withToken($tokenA)
        ->postJson('/api/peminjaman', [
            'tanggal_pinjam' => '2026-12-08',
            'tanggal_rencana_kembali' => '2026-12-09',
            'alat_id' => [$alatA->id],
        ])
        ->assertCreated();

    $idA = $pengajuanA->json('data.id');

    // Peminjam B membuat pengajuan.
    $this->app['auth']->forgetGuards();

    $pengajuanB = $this->withToken($tokenB)
        ->postJson('/api/peminjaman', [
            'tanggal_pinjam' => '2026-12-08',
            'tanggal_rencana_kembali' => '2026-12-09',
            'alat_id' => [$alatB->id],
        ])
        ->assertCreated();

    $idB = $pengajuanB->json('data.id');

    // Admin harus dapat melihat kedua pengajuan.
    $this->app['auth']->forgetGuards();

    $this->withToken($tokenAdmin)
        ->getJson('/api/peminjaman')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonFragment(['id' => $idA])
        ->assertJsonFragment(['id' => $idB]);

    // Admin juga dapat melihat detail keduanya.
    $this->app['auth']->forgetGuards();

    $this->withToken($tokenAdmin)
        ->getJson("/api/peminjaman/{$idA}")
        ->assertOk()
        ->assertJsonPath('data.id', $idA);

    $this->app['auth']->forgetGuards();

    $this->withToken($tokenAdmin)
        ->getJson("/api/peminjaman/{$idB}")
        ->assertOk()
        ->assertJsonPath('data.id', $idB);
});

test('alat yang sudah memiliki pengajuan menunggu tidak dapat diajukan kembali', function () {
    $peminjamA = User::factory()->peminjam()->create();
    $peminjamA->assignRole('peminjam');

    $peminjamB = User::factory()->peminjam()->create();
    $peminjamB->assignRole('peminjam');

    $tokenA = $peminjamA->createToken(
        'flutter-peminjam-a',
        ['platform:flutter-peminjam']
    )->plainTextToken;

    $tokenB = $peminjamB->createToken(
        'flutter-peminjam-b',
        ['platform:flutter-peminjam']
    )->plainTextToken;

    $kategori = KategoriAlat::create([
        'nama_kategori' => 'Elektronik',
    ]);

    $alat = Alat::create([
        'kode_alat' => 'ALT-TEST-021',
        'nama_alat' => 'Laptop Double Booking Test',
        'kategori_id' => $kategori->id,
        'status' => 'tersedia',
        'kondisi' => 'baik',
    ]);

    // Peminjam A membuat pengajuan pertama.
    $this->withToken($tokenA)
        ->postJson('/api/peminjaman', [
            'tanggal_pinjam' => '2026-12-08',
            'tanggal_rencana_kembali' => '2026-12-09',
            'alat_id' => [$alat->id],
        ])
        ->assertCreated()
        ->assertJsonPath('data.status', 'menunggu');

    // Peminjam B mencoba mengajukan alat yang sama.
    $this->app['auth']->forgetGuards();

    $this->withToken($tokenB)
        ->postJson('/api/peminjaman', [
            'tanggal_pinjam' => '2026-12-08',
            'tanggal_rencana_kembali' => '2026-12-09',
            'alat_id' => [$alat->id],
        ])
        ->assertUnprocessable();

    // Pastikan hanya satu pengajuan yang tersimpan.
    expect(Peminjaman::count())->toBe(1);
    expect($alat->fresh()->status)->toBe('tersedia');
});

test('persetujuan ditolak jika alat memiliki pengajuan lain yang masih menunggu', function () {
    $peminjamA = User::factory()->peminjam()->create();
    $peminjamA->assignRole('peminjam');

    $peminjamB = User::factory()->peminjam()->create();
    $peminjamB->assignRole('peminjam');

    $admin = User::factory()->admin()->create();
    $admin->assignRole('admin');

    $tokenAdmin = $admin->createToken(
        'flutter-admin',
        ['platform:flutter-admin']
    )->plainTextToken;

    $kategori = KategoriAlat::create([
        'nama_kategori' => 'Elektronik',
    ]);

    $alat = Alat::create([
        'kode_alat' => 'ALT-TEST-022',
        'nama_alat' => 'Laptop Approval Conflict Test',
        'kategori_id' => $kategori->id,
        'status' => 'tersedia',
        'kondisi' => 'baik',
    ]);

    // Buat dua pengajuan langsung untuk mensimulasikan data lama yang ganda.
    $pengajuanA = Peminjaman::create([
        'kode_peminjaman' => 'PJM-TEST-001',
        'user_id' => $peminjamA->id,
        'tanggal_pinjam' => '2026-12-08',
        'tanggal_rencana_kembali' => '2026-12-09',
        'status' => 'menunggu',
    ]);

    $pengajuanB = Peminjaman::create([
        'kode_peminjaman' => 'PJM-TEST-002',
        'user_id' => $peminjamB->id,
        'tanggal_pinjam' => '2026-12-08',
        'tanggal_rencana_kembali' => '2026-12-09',
        'status' => 'menunggu',
    ]);

    $pengajuanA->detail()->create([
        'alat_id' => $alat->id,
        'kondisi_saat_pinjam' => 'baik',
    ]);

    $pengajuanB->detail()->create([
        'alat_id' => $alat->id,
        'kondisi_saat_pinjam' => 'baik',
    ]);

    // Admin mencoba menyetujui pengajuan pertama.
    $this->withToken($tokenAdmin)
        ->postJson("/api/peminjaman/{$pengajuanA->id}/setujui")
        ->assertUnprocessable();

    // Pastikan kedua pengajuan tetap menunggu.
    expect($pengajuanA->fresh()->status)->toBe('menunggu');
    expect($pengajuanB->fresh()->status)->toBe('menunggu');

    // Alat tidak berubah status.
    expect($alat->fresh()->status)->toBe('tersedia');

    // Tidak ada riwayat persetujuan baru.
    expect($pengajuanA->riwayat()->count())->toBe(0);
});
