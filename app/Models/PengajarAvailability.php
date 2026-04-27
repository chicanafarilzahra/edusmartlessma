<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PengajarAvailability extends Model
{
    use HasFactory;

    protected $table = 'pengajar_availabilities';

    protected $fillable = [
        'pengajar_id',
        'hari',
        'jam_mulai',
        'jam_selesai',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function pengajar()
    {
        return $this->belongsTo(Pengajar::class);
    }
}
