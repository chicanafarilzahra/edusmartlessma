<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengajar', function (Blueprint $table) {
            if (!Schema::hasColumn('pengajar', 'pengalaman')) {
                $table->text('pengalaman')->nullable()->after('cv_path');
            }
        });
    }

    public function down(): void
    {
        Schema::table('pengajar', function (Blueprint $table) {
            if (Schema::hasColumn('pengajar', 'pengalaman')) {
                $table->dropColumn('pengalaman');
            }
        });
    }
};
