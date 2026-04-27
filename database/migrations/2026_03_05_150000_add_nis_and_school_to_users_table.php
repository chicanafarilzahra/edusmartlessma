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
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'nis')) {
                $table->string('nis', 30)->nullable()->after('email');
            }

            if (!Schema::hasColumn('users', 'school')) {
                $table->string('school')->nullable()->after('nis');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'school')) {
                $table->dropColumn('school');
            }

            if (Schema::hasColumn('users', 'nis')) {
                $table->dropColumn('nis');
            }
        });
    }
};
