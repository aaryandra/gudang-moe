
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared("
            CREATE SEQUENCE peminjaman_kode_seq
            START WITH 1
            INCREMENT BY 1
        ");

        DB::unprepared("
            SELECT setval(
                'peminjaman_kode_seq',
                COALESCE((SELECT MAX(id) FROM peminjaman), 0) + 1,
                false
            )
        ");
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared(
            'DROP SEQUENCE IF EXISTS peminjaman_kode_seq'
        );
    }
};
