<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'alat.view',
            'alat.create',
            'alat.edit',
            'alat.delete',

            'kategori_alat.view',
            'kategori_alat.create',
            'kategori_alat.edit',
            'kategori_alat.delete',

            'peminjaman.view',
            'peminjaman.create',
            'peminjaman.approve',
            'peminjaman.reject',
            'peminjaman.serah_terima',
            'peminjaman.pengembalian',

            'user.view',
            'user.create',
            'user.edit',
            'user.delete',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        $admin = Role::firstOrCreate([
            'name' => 'admin',
            'guard_name' => 'web',
        ]);

        $peminjam = Role::firstOrCreate([
            'name' => 'peminjam',
            'guard_name' => 'web',
        ]);

        // Admin memperoleh seluruh permission.
        $admin->syncPermissions($permissions);

        // Peminjam hanya dapat melihat inventaris dan mengelola peminjaman sendiri.
        $peminjam->syncPermissions([
            'alat.view',
            'kategori_alat.view',
            'peminjaman.view',
            'peminjaman.create',
        ]);

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}
