<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('materials', function (Blueprint $table) {
            if (!Schema::hasColumn('materials', 'video_url')) {
                $table->string('video_url')->nullable()->after('title');
            }

            if (!Schema::hasColumn('materials', 'ppt_file')) {
                $table->string('ppt_file')->nullable()->after('video_url');
            }

            if (!Schema::hasColumn('materials', 'mapel')) {
                $table->string('mapel')->nullable()->after('semester');
            }

            if (!Schema::hasColumn('materials', 'kelas')) {
                $table->string('kelas')->nullable()->after('mapel');
            }
        });
    }

    public function down(): void
    {
        Schema::table('materials', function (Blueprint $table) {
            if (Schema::hasColumn('materials', 'kelas')) {
                $table->dropColumn('kelas');
            }
            if (Schema::hasColumn('materials', 'mapel')) {
                $table->dropColumn('mapel');
            }
            if (Schema::hasColumn('materials', 'ppt_file')) {
                $table->dropColumn('ppt_file');
            }
            if (Schema::hasColumn('materials', 'video_url')) {
                $table->dropColumn('video_url');
            }
        });
    }
};

