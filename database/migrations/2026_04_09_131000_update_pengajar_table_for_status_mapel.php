<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengajar', function (Blueprint $table) {
            if (!Schema::hasColumn('pengajar', 'status')) {
                $table->enum('status', ['pending', 'accepted', 'rejected'])->default('accepted')->after('no_hp');
            }
            if (!Schema::hasColumn('pengajar', 'mata_pelajaran_id')) {
                $table->foreignId('mata_pelajaran_id')->nullable()->constrained('mata_pelajaran')->nullOnDelete()->after('status');
            }
            if (!Schema::hasColumn('pengajar', 'tingkat')) {
                $table->string('tingkat')->nullable()->after('mata_pelajaran_id');
            }
            if (!Schema::hasColumn('pengajar', 'cv_path')) {
                $table->string('cv_path')->nullable()->after('tingkat');
            }
        });

        DB::table('pengajar')->whereNull('status')->update(['status' => 'accepted']);
    }

    public function down(): void
    {
        Schema::table('pengajar', function (Blueprint $table) {
            if (Schema::hasColumn('pengajar', 'cv_path')) {
                $table->dropColumn('cv_path');
            }
            if (Schema::hasColumn('pengajar', 'tingkat')) {
                $table->dropColumn('tingkat');
            }
            if (Schema::hasColumn('pengajar', 'mata_pelajaran_id')) {
                $table->dropConstrainedForeignId('mata_pelajaran_id');
            }
            if (Schema::hasColumn('pengajar', 'status')) {
                $table->dropColumn('status');
            }
        });
    }
};
