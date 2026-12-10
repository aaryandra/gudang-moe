<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Alat extends Model
{
    use HasFactory;

    protected $table = 'alat';

    protected $fillable = [
        'kode_alat',
        'nama_alat',
        'kategori_id',
        'status',
        'kondisi',
        'lokasi',
        'foto',
        'deskripsi',
    ];

    public function kategori()
    {
        return $this->belongsTo(KategoriAlat::class, 'kategori_id');
    }

    public function detailPeminjaman()
    {
        return $this->hasMany(DetailPeminjaman::class, 'alat_id');
    }

    public function perbaikan()
    {
        return $this->hasMany(Perbaikan::class, 'alat_id');
    }

    public function riwayatLokasi()
    {
        return $this->hasMany(LokasiAlat::class, 'alat_id');
    }
}