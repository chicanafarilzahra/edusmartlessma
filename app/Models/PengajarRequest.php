<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PengajarRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'email',
        'no_hp',
        'mapel',
        'tingkat',
        'cv_path',
        'status',
        'verified_at',
        'verified_by',
        'pengajar_user_id',
    ];
}
