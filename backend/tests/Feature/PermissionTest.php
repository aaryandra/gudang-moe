
<?php

use App\Models\User;
use App\Models\Alat;
use App\Models\KategoriAlat;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

test('pengguna tanpa token ditolak mengakses data alat', function () {
    $this->getJson('/api/alat')
        ->assertUnauthorized();
});

test('peminjam dapat melihat data alat', function () {
    $peminjam = User::factory()->peminjam()->create();
    $peminjam->assignRole('peminjam');

    $token = $peminjam->createToken(
        'flutter-peminjam',
        ['platform:flutter-peminjam']
    )->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/alat')
        ->assertOk();
});

test('peminjam tidak dapat menambahkan alat', function () {
    $peminjam = User::factory()->peminjam()->create();
    $peminjam->assignRole('peminjam');

    $token = $peminjam->createToken(
        'flutter-peminjam',
        ['platform:flutter-peminjam']
    )->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/alat', [])
        ->assertForbidden();
});

test('admin flutter tidak dapat menambahkan alat', function () {
    $admin = User::factory()->admin()->create();
    $admin->assignRole('admin');

    $token = $admin->createToken(
        'flutter-admin',
        ['platform:flutter-admin']
    )->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/alat', [])
        ->assertForbidden();
});

test('admin web dapat melewati middleware penambahan alat', function () {
    $admin = User::factory()->admin()->create();
    $admin->assignRole('admin');

    $token = $admin->createToken(
        'web-admin',
        ['*']
    )->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/alat', [])
        ->assertUnprocessable();
});

test('admin flutter dapat melihat daftar user peminjam', function () {
    $admin = User::factory()->admin()->create();
    $admin->assignRole('admin');

    $token = $admin->createToken(
        'flutter-admin',
        ['platform:flutter-admin']
    )->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/users')
        ->assertOk();
});

test('peminjam tidak dapat melihat daftar user', function () {
    $peminjam = User::factory()->peminjam()->create();
    $peminjam->assignRole('peminjam');

    $token = $peminjam->createToken(
        'flutter-peminjam',
        ['platform:flutter-peminjam']
    )->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/users')
        ->assertForbidden();
});

test('peminjam tidak dapat menambahkan kategori alat', function () {
    $peminjam = User::factory()->peminjam()->create();
    $peminjam->assignRole('peminjam');

    $token = $peminjam->createToken(
        'flutter-peminjam',
        ['platform:flutter-peminjam']
    )->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/kategori-alat', [])
        ->assertForbidden();
});

test('admin flutter tidak dapat menambahkan kategori alat', function () {
    $admin = User::factory()->admin()->create();
    $admin->assignRole('admin');

    $token = $admin->createToken(
        'flutter-admin',
        ['platform:flutter-admin']
    )->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/kategori-alat', [])
        ->assertForbidden();
});

test('admin web dapat melewati middleware penambahan kategori alat', function () {
    $admin = User::factory()->admin()->create();
    $admin->assignRole('admin');

    $token = $admin->createToken(
        'web-admin',
        ['*']
    )->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/kategori-alat', [])
        ->assertUnprocessable();
});

test('peminjam dapat melihat daftar kategori alat', function () {
    $peminjam = User::factory()->peminjam()->create();
    $peminjam->assignRole('peminjam');

    $token = $peminjam->createToken(
        'flutter-peminjam',
        ['platform:flutter-peminjam']
    )->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/kategori-alat')
        ->assertOk();
});

test('admin flutter dapat melihat daftar kategori alat', function () {
    $admin = User::factory()->admin()->create();
    $admin->assignRole('admin');

    $token = $admin->createToken(
        'flutter-admin',
        ['platform:flutter-admin']
    )->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/kategori-alat')
        ->assertOk();
});


test('admin flutter tidak dapat mengubah alat', function () {
    $admin = User::factory()->admin()->create();
    $admin->assignRole('admin');

    $kategori = KategoriAlat::create([
        'nama_kategori' => 'Elektronik',
    ]);

    $alat = Alat::create([
        'kode_alat' => 'ALT-TEST-EDIT',
        'nama_alat' => 'Laptop Test Edit',
        'kategori_id' => $kategori->id,
        'status' => 'tersedia',
        'kondisi' => 'baik',
    ]);

    $token = $admin->createToken(
        'flutter-admin',
        ['platform:flutter-admin']
    )->plainTextToken;

    $this->withToken($token)
        ->putJson("/api/alat/{$alat->id}", [])
        ->assertForbidden();
});

test('admin flutter tidak dapat menghapus alat', function () {
    $admin = User::factory()->admin()->create();
    $admin->assignRole('admin');

    $kategori = KategoriAlat::create([
        'nama_kategori' => 'Elektronik',
    ]);

    $alat = Alat::create([
        'kode_alat' => 'ALT-TEST-DELETE',
        'nama_alat' => 'Laptop Test Delete',
        'kategori_id' => $kategori->id,
        'status' => 'tersedia',
        'kondisi' => 'baik',
    ]);

    $token = $admin->createToken(
        'flutter-admin',
        ['platform:flutter-admin']
    )->plainTextToken;

    $this->withToken($token)
        ->deleteJson("/api/alat/{$alat->id}")
        ->assertForbidden();
});

test('admin flutter tidak dapat mengubah kategori alat', function () {
    $admin = User::factory()->admin()->create();
    $admin->assignRole('admin');

    $kategori = KategoriAlat::create([
        'nama_kategori' => 'Elektronik',
    ]);

    $token = $admin->createToken(
        'flutter-admin',
        ['platform:flutter-admin']
    )->plainTextToken;

    $this->withToken($token)
        ->putJson("/api/kategori-alat/{$kategori->id}", [])
        ->assertForbidden();
});

test('admin flutter tidak dapat menghapus kategori alat', function () {
    $admin = User::factory()->admin()->create();
    $admin->assignRole('admin');

    $kategori = KategoriAlat::create([
        'nama_kategori' => 'Elektronik',
    ]);

    $token = $admin->createToken(
        'flutter-admin',
        ['platform:flutter-admin']
    )->plainTextToken;

    $this->withToken($token)
        ->deleteJson("/api/kategori-alat/{$kategori->id}")
        ->assertForbidden();
});

test('admin flutter tidak dapat menambahkan user', function () {
    $admin = User::factory()->admin()->create();
    $admin->assignRole('admin');

    $token = $admin->createToken(
        'flutter-admin',
        ['platform:flutter-admin']
    )->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/users', [])
        ->assertForbidden();
});

test('admin flutter tidak dapat mengubah user', function () {
    $admin = User::factory()->admin()->create();
    $admin->assignRole('admin');

    $peminjam = User::factory()->peminjam()->create();
    $peminjam->assignRole('peminjam');

    $token = $admin->createToken(
        'flutter-admin',
        ['platform:flutter-admin']
    )->plainTextToken;

    $this->withToken($token)
        ->putJson("/api/users/{$peminjam->id}", [])
        ->assertForbidden();
});

test('admin flutter tidak dapat menghapus user', function () {
    $admin = User::factory()->admin()->create();
    $admin->assignRole('admin');

    $peminjam = User::factory()->peminjam()->create();
    $peminjam->assignRole('peminjam');

    $token = $admin->createToken(
        'flutter-admin',
        ['platform:flutter-admin']
    )->plainTextToken;

    $this->withToken($token)
        ->deleteJson("/api/users/{$peminjam->id}")
        ->assertForbidden();
});

test('admin web dapat melewati middleware penambahan user', function () {
    $admin = User::factory()->admin()->create();
    $admin->assignRole('admin');

    $token = $admin->createToken(
        'web-admin',
        ['*']
    )->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/users', [])
        ->assertUnprocessable();
});

test('admin web dapat melewati middleware pengubahan user', function () {
    $admin = User::factory()->admin()->create();
    $admin->assignRole('admin');

    $peminjam = User::factory()->peminjam()->create();
    $peminjam->assignRole('peminjam');

    $token = $admin->createToken(
        'web-admin',
        ['*']
    )->plainTextToken;

    $this->withToken($token)
        ->putJson("/api/users/{$peminjam->id}", [])
        ->assertUnprocessable();
});

test('admin web dapat melewati middleware penghapusan user', function () {
    $admin = User::factory()->admin()->create();
    $admin->assignRole('admin');

    $peminjam = User::factory()->peminjam()->create();
    $peminjam->assignRole('peminjam');

    $token = $admin->createToken(
        'web-admin',
        ['*']
    )->plainTextToken;

    $this->withToken($token)
        ->deleteJson("/api/users/{$peminjam->id}")
        ->assertOk();
});

test('admin web dapat melewati middleware pengubahan alat', function () {
    $admin = User::factory()->admin()->create();
    $admin->assignRole('admin');

    $kategori = KategoriAlat::create([
        'nama_kategori' => 'Elektronik',
    ]);

    $alat = Alat::create([
        'kode_alat' => 'ALT-TEST-WEB-EDIT',
        'nama_alat' => 'Laptop Test',
        'kategori_id' => $kategori->id,
        'status' => 'tersedia',
        'kondisi' => 'baik',
    ]);

    $token = $admin->createToken('web-admin', ['*'])->plainTextToken;

    $this->withToken($token)
        ->putJson("/api/alat/{$alat->id}", [])
        ->assertUnprocessable();
});

test('admin web dapat melewati middleware penghapusan alat', function () {
    $admin = User::factory()->admin()->create();
    $admin->assignRole('admin');

    $kategori = KategoriAlat::create([
        'nama_kategori' => 'Elektronik',
    ]);

    $alat = Alat::create([
        'kode_alat' => 'ALT-TEST-WEB-DELETE',
        'nama_alat' => 'Laptop Test',
        'kategori_id' => $kategori->id,
        'status' => 'tersedia',
        'kondisi' => 'baik',
    ]);

    $token = $admin->createToken('web-admin', ['*'])->plainTextToken;

    $this->withToken($token)
        ->deleteJson("/api/alat/{$alat->id}")
        ->assertOk();
});

test('admin web dapat melewati middleware pengubahan kategori alat', function () {
    $admin = User::factory()->admin()->create();
    $admin->assignRole('admin');

    $kategori = KategoriAlat::create([
        'nama_kategori' => 'Elektronik',
    ]);

    $token = $admin->createToken('web-admin', ['*'])->plainTextToken;

    $this->withToken($token)
        ->putJson("/api/kategori-alat/{$kategori->id}", [])
        ->assertUnprocessable();
});

test('admin web dapat melewati middleware penghapusan kategori alat', function () {
    $admin = User::factory()->admin()->create();
    $admin->assignRole('admin');

    $kategori = KategoriAlat::create([
        'nama_kategori' => 'Elektronik',
    ]);

    $token = $admin->createToken('web-admin', ['*'])->plainTextToken;

    $this->withToken($token)
        ->deleteJson("/api/kategori-alat/{$kategori->id}")
        ->assertOk();
});

test('alat tidak dapat dihapus jika memiliki riwayat peminjaman', function () {
    $admin = User::factory()->admin()->create();
    $admin->assignRole('admin');

    $kategori = KategoriAlat::create([
        'nama_kategori' => 'Elektronik',
    ]);

    $alat = Alat::create([
        'kode_alat' => 'ALT-TEST-LOAN',
        'nama_alat' => 'Laptop Test',
        'kategori_id' => $kategori->id,
        'status' => 'tersedia',
        'kondisi' => 'baik',
    ]);

    // Buat detail peminjaman yang terkait dengan alat.
    $peminjam = User::factory()->peminjam()->create();
    $peminjam->assignRole('peminjam');

    $peminjaman = \App\Models\Peminjaman::create([
        'kode_peminjaman' => 'PJM-TEST-LOAN',
        'user_id' => $peminjam->id,
        'tanggal_pinjam' => now()->toDateString(),
        'tanggal_rencana_kembali' => now()->addDay()->toDateString(),
        'status' => 'menunggu',
    ]);

    \App\Models\DetailPeminjaman::create([
        'peminjaman_id' => $peminjaman->id,
        'alat_id' => $alat->id,
    ]);

    $token = $admin->createToken('web-admin', ['*'])->plainTextToken;

    $this->withToken($token)
        ->deleteJson("/api/alat/{$alat->id}")
        ->assertUnprocessable();

    $this->assertDatabaseHas('alat', [
        'id' => $alat->id,
    ]);
});

test('alat tidak dapat dihapus jika memiliki riwayat perbaikan', function () {
    $admin = User::factory()->admin()->create();
    $admin->assignRole('admin');

    $kategori = KategoriAlat::create([
        'nama_kategori' => 'Elektronik',
    ]);

    $alat = Alat::create([
        'kode_alat' => 'ALT-TEST-REPAIR',
        'nama_alat' => 'Laptop Test',
        'kategori_id' => $kategori->id,
        'status' => 'tersedia',
        'kondisi' => 'baik',
    ]);

    \App\Models\Perbaikan::create([
        'alat_id' => $alat->id,
        'deskripsi_kerusakan' => 'Pengujian riwayat perbaikan',
        'status' => 'dalam_perbaikan',
    ]);

    $token = $admin->createToken('web-admin', ['*'])->plainTextToken;

    $this->withToken($token)
        ->deleteJson("/api/alat/{$alat->id}")
        ->assertUnprocessable();

    $this->assertDatabaseHas('alat', [
        'id' => $alat->id,
    ]);
});

test('alat tidak dapat dihapus jika memiliki riwayat lokasi', function () {
    $admin = User::factory()->admin()->create();
    $admin->assignRole('admin');

    $kategori = KategoriAlat::create([
        'nama_kategori' => 'Elektronik',
    ]);

    $alat = Alat::create([
        'kode_alat' => 'ALT-TEST-LOCATION',
        'nama_alat' => 'Laptop Test',
        'kategori_id' => $kategori->id,
        'status' => 'tersedia',
        'kondisi' => 'baik',
    ]);

    \App\Models\LokasiAlat::create([
        'alat_id' => $alat->id,
        'latitude' => -7.0000000,
        'longitude' => 113.0000000,
        'waktu_record' => now(),
    ]);

    $token = $admin->createToken('web-admin', ['*'])->plainTextToken;

    $this->withToken($token)
        ->deleteJson("/api/alat/{$alat->id}")
        ->assertUnprocessable();

    $this->assertDatabaseHas('alat', [
        'id' => $alat->id,
    ]);
});
