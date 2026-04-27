<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
{
    Schema::create('jadwal', function (Blueprint $table) {
        $table->id();
        $table->enum('hari',['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu']);
        $table->time('jam_mulai');
        $table->time('jam_selesai');
        $table->foreignId('kelas_id')->unique()->constrained('kelas')->onDelete('cascade');
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('jadwal');
    }
};
