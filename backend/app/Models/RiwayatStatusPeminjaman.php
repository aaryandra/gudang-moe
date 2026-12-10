<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RiwayatStatusPeminjaman extends Model
{
    use HasFactory;

    protected $table = 'riwayat_status_peminjaman';

    protected $fillable = [
        'peminjaman_id',
        'status_dari',
        'status_ke',
        'oleh',
        'keterangan',
    ];

    public function peminjaman()
    {
        return $this->belongsTo(Peminjaman::class, 'peminjaman_id');
    }

    public function pengguna()
    {
        return $this->belongsTo(User::class, 'oleh');
    }
}