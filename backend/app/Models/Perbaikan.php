<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Perbaikan extends Model
{
    use HasFactory;

    protected $table = 'perbaikan';

    protected $fillable = [
        'alat_id',
        'dilaporkan_oleh',
        'deskripsi_kerusakan',
        'status',
        'tanggal_selesai',
        'biaya',
        'catatan',
    ];

    protected $casts = [
        'tanggal_selesai' => 'date',
        'biaya' => 'decimal:2',
    ];

    public function alat()
    {
        return $this->belongsTo(Alat::class, 'alat_id');
    }

    public function pelapor()
    {
        return $this->belongsTo(User::class, 'dilaporkan_oleh');
    }
}