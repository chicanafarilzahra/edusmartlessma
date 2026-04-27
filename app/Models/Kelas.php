<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Pembayaran;

class Kelas extends Model
{
    use HasFactory;

    protected $table = 'kelas';

    protected $fillable = [
        'nama_kelas',
        'kuota',
        'pengajar_id',
        'mata_pelajaran_id',
    ];

    public function pengajar()
    {
        return $this->belongsTo(Pengajar::class, 'pengajar_id');
    }

    public function mataPelajaran()
    {
        return $this->belongsTo(MataPelajaran::class, 'mata_pelajaran_id');
    }

    public function jadwal()
    {
        return $this->hasOne(Jadwal::class, 'kelas_id');
    }

    public function pembayaran()
    {
        return $this->hasMany(Pembayaran::class, 'kelas_id');
    }
}
