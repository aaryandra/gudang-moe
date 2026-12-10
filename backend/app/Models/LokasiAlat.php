<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LokasiAlat extends Model
{
    use HasFactory;

    protected $table = 'lokasi_alat';

    protected $fillable = [
        'alat_id',
        'latitude',
        'longitude',
        'akurasi',
        'waktu_record',
    ];

    protected $casts = [
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
        'akurasi' => 'decimal:2',
        'waktu_record' => 'datetime',
    ];

    public function alat()
    {
        return $this->belongsTo(Alat::class, 'alat_id');
    }
}