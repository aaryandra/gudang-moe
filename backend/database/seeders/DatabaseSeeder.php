<?php

namespace Database\Seeders;

use App\Models\Alat;
use App\Models\KategoriAlat;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        /*
        |--------------------------------------------------------------------------
        | ROLES & PERMISSIONS
        |--------------------------------------------------------------------------
        */

        $this->call(RolePermissionSeeder::class);

        /*
        |--------------------------------------------------------------------------
        | USERS
        |--------------------------------------------------------------------------
        */

        $admin = User::updateOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Admin',
                'password' => Hash::make('password'),
                'no_induk' => 'ADM001',
                'telepon' => '081234567890',
                'role' => 'admin',
            ]
        );

        $admin->syncRoles(['admin']);

        $peminjam = User::updateOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test User',
                'password' => Hash::make('password'),
                'no_induk' => 'USR001',
                'telepon' => '081234567891',
                'role' => 'peminjam',
            ]
        );

        $peminjam->syncRoles(['peminjam']);

        /*
        |--------------------------------------------------------------------------
        | KATEGORI ALAT
        |--------------------------------------------------------------------------
        */

        $kategoriLaptop = KategoriAlat::updateOrCreate(
            ['nama_kategori' => 'Laptop']
        );

        $kategoriKomputer = KategoriAlat::updateOrCreate(
            ['nama_kategori' => 'Komputer']
        );

        $kategoriMonitor = KategoriAlat::updateOrCreate(
            ['nama_kategori' => 'Monitor']
        );

        $kategoriPrinter = KategoriAlat::updateOrCreate(
            ['nama_kategori' => 'Printer']
        );

        $kategoriJaringan = KategoriAlat::updateOrCreate(
            ['nama_kategori' => 'Peralatan Jaringan']
        );

        $kategoriKantor = KategoriAlat::updateOrCreate(
            ['nama_kategori' => 'Peralatan Kantor']
        );

        /*
        |--------------------------------------------------------------------------
        | ALAT
        |--------------------------------------------------------------------------
        */

        $alat = [
            [
                'kode_alat' => 'ALT-LPT-001',
                'nama_alat' => 'Laptop Lenovo ThinkPad',
                'kategori_id' => $kategoriLaptop->id,
                'status' => 'tersedia',
                'kondisi' => 'baik',
                'lokasi' => 'Ruang IT',
                'deskripsi' => 'Laptop untuk kebutuhan operasional.',
            ],
            [
                'kode_alat' => 'ALT-LPT-002',
                'nama_alat' => 'Laptop HP ProBook',
                'kategori_id' => $kategoriLaptop->id,
                'status' => 'tersedia',
                'kondisi' => 'baik',
                'lokasi' => 'Ruang IT',
                'deskripsi' => 'Laptop operasional.',
            ],
            [
                'kode_alat' => 'ALT-PC-001',
                'nama_alat' => 'PC Desktop',
                'kategori_id' => $kategoriKomputer->id,
                'status' => 'tersedia',
                'kondisi' => 'baik',
                'lokasi' => 'Ruang IT',
                'deskripsi' => 'Komputer desktop.',
            ],
            [
                'kode_alat' => 'ALT-MON-001',
                'nama_alat' => 'Monitor Dell 24 Inch',
                'kategori_id' => $kategoriMonitor->id,
                'status' => 'tersedia',
                'kondisi' => 'baik',
                'lokasi' => 'Gudang IT',
                'deskripsi' => 'Monitor 24 inch.',
            ],
            [
                'kode_alat' => 'ALT-KBD-001',
                'nama_alat' => 'Keyboard Logitech',
                'kategori_id' => $kategoriKomputer->id,
                'status' => 'tersedia',
                'kondisi' => 'baik',
                'lokasi' => 'Gudang IT',
                'deskripsi' => 'Keyboard USB.',
            ],
            [
                'kode_alat' => 'ALT-MSE-001',
                'nama_alat' => 'Mouse Logitech',
                'kategori_id' => $kategoriKomputer->id,
                'status' => 'tersedia',
                'kondisi' => 'baik',
                'lokasi' => 'Gudang IT',
                'deskripsi' => 'Mouse USB.',
            ],
            [
                'kode_alat' => 'ALT-PRN-001',
                'nama_alat' => 'Printer Epson',
                'kategori_id' => $kategoriPrinter->id,
                'status' => 'tersedia',
                'kondisi' => 'baik',
                'lokasi' => 'Ruang Administrasi',
                'deskripsi' => 'Printer dokumen.',
            ],
            [
                'kode_alat' => 'ALT-RTR-001',
                'nama_alat' => 'Router TP-Link',
                'kategori_id' => $kategoriJaringan->id,
                'status' => 'tersedia',
                'kondisi' => 'baik',
                'lokasi' => 'Ruang IT',
                'deskripsi' => 'Router jaringan.',
            ],
            [
                'kode_alat' => 'ALT-LPT-003',
                'nama_alat' => 'Laptop Asus VivoBook',
                'kategori_id' => $kategoriLaptop->id,
                'status' => 'maintenance',
                'kondisi' => 'rusak_ringan',
                'lokasi' => 'Ruang IT',
                'deskripsi' => 'Laptop sedang dalam perbaikan.',
            ],
            [
                'kode_alat' => 'ALT-MON-002',
                'nama_alat' => 'Monitor Samsung 22 Inch',
                'kategori_id' => $kategoriMonitor->id,
                'status' => 'tersedia',
                'kondisi' => 'baik',
                'lokasi' => 'Gudang IT',
                'deskripsi' => 'Monitor cadangan.',
            ],
        ];

        foreach ($alat as $data) {
            Alat::updateOrCreate(
                ['kode_alat' => $data['kode_alat']],
                $data
            );
        }
    }
}
