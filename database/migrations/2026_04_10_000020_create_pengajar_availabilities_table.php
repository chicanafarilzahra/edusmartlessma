<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengajar_availabilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengajar_id')->constrained('pengajar')->cascadeOnDelete();
            $table->enum('hari', ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu']);
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['pengajar_id', 'hari', 'jam_mulai', 'jam_selesai'], 'pengajar_availability_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengajar_availabilities');
    }
};
