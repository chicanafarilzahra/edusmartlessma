<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('pengajar_requests', function (Blueprint $table) {
            if (!Schema::hasColumn('pengajar_requests', 'tingkat')) {
                $table->string('tingkat')->nullable()->after('mapel');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pengajar_requests', function (Blueprint $table) {
            if (Schema::hasColumn('pengajar_requests', 'tingkat')) {
                $table->dropColumn('tingkat');
            }
        });
    }
};
