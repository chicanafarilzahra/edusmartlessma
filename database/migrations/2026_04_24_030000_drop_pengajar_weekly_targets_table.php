<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('pengajar_weekly_targets');
    }

    public function down(): void
    {
        // Tidak dibuat ulang karena fitur sudah dihapus dari sistem.
    }
};
