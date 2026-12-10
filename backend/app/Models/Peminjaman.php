<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Peminjaman extends Model
{
    use HasFactory;

    protected $table = 'peminjaman';

    protected $fillable = [
        'kode_peminjaman',
        'user_id',
        'status',
        'tanggal_pinjam',
        'tanggal_rencana_kembali',
        'tanggal_kembali_aktual',
        'disetujui_oleh',
        'tanggal_persetujuan',
        'catatan',
        'alasan_ditolak',
    ];

    protected $casts = [
        'tanggal_pinjam' => 'date',
        'tanggal_rencana_kembali' => 'date',
        'tanggal_kembali_aktual' => 'date',
        'tanggal_persetujuan' => 'datetime',
    ];

    public static function generateKodePeminjaman(): string
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            $nomor = DB::selectOne(
                "SELECT nextval('peminjaman_kode_seq') AS nomor"
            )->nomor;
        } else {
            // Fallback untuk SQLite pada pengujian.
            $nomor = (static::max('id') ?? 0) + 1;
        }

        return 'PJM-' . str_pad(
            (string) $nomor,
            5,
            '0',
            STR_PAD_LEFT
        );
    }


    public function peminjam()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function penyetuju()
    {
        return $this->belongsTo(User::class, 'disetujui_oleh');
    }

    public function detail()
    {
        return $this->hasMany(DetailPeminjaman::class, 'peminjaman_id');
    }

    public function riwayat()
    {
        return $this->hasMany(RiwayatStatusPeminjaman::class, 'peminjaman_id');
    }
}