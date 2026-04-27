<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $columns = [];
        foreach (['program', 'target_score', 'utbk_package', 'utbk_track', 'utbk_target_school'] as $column) {
            if (Schema::hasColumn('users', $column)) {
                $columns[] = $column;
            }
        }

        if (count($columns) > 0) {
            Schema::table('users', function (Blueprint $table) use ($columns) {
                $table->dropColumn($columns);
            });
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'program')) {
                $table->string('program', 20)->default('regular')->after('role');
            }
            if (!Schema::hasColumn('users', 'target_score')) {
                $table->integer('target_score')->nullable()->after('program');
            }
            if (!Schema::hasColumn('users', 'utbk_package')) {
                $table->string('utbk_package', 20)->nullable()->after('target_score');
            }
            if (!Schema::hasColumn('users', 'utbk_track')) {
                $table->string('utbk_track', 20)->nullable()->after('utbk_package');
            }
            if (!Schema::hasColumn('users', 'utbk_target_school')) {
                $table->string('utbk_target_school', 255)->nullable()->after('utbk_track');
            }
        });
    }
};
