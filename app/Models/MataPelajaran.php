<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MataPelajaran extends Model
{
    use HasFactory;

    protected $table = 'mata_pelajaran';

    protected $fillable = [
        'nama_mapel',
    ];

    public function pengajar()
    {
        return $this->hasMany(Pengajar::class, 'mata_pelajaran_id');
    }

    public function kelas()
    {
        return $this->hasMany(Kelas::class, 'mata_pelajaran_id');
    }
}
