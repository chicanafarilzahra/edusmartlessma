<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Siswa;
use App\Models\Kelas;

class Pembayaran extends Model
{
    use HasFactory;

    protected $table = 'pembayaran';

    protected $fillable = [
        'siswa_id',
        'kelas_id',
        'nominal',
        'bank_name',
        'bank_no',
        'ewallet_name',
        'ewallet_no',
        'tanggal_bayar',
        'start_date',
        'expired_at',
        'bukti_transfer',
        'status',
        'metode',
    ];

    protected $casts = [
        'tanggal_bayar' => 'date',
        'start_date' => 'date',
        'expired_at' => 'date',
    ];

    public function siswa()
    {
        return $this->belongsTo(Siswa::class, 'siswa_id');
    }

    public function kelas()
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }
}
