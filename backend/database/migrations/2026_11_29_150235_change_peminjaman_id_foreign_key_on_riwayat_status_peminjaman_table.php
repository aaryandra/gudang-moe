<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('riwayat_status_peminjaman', function (Blueprint $table) {
            $table->dropForeign(['peminjaman_id']);

            $table->foreign('peminjaman_id')
                ->references('id')
                ->on('peminjaman')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('riwayat_status_peminjaman', function (Blueprint $table) {
            $table->dropForeign(['peminjaman_id']);

            $table->foreign('peminjaman_id')
                ->references('id')
                ->on('peminjaman')
                ->cascadeOnDelete();
        });
    }
};