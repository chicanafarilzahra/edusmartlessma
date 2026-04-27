<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('pembayaran') && Schema::hasColumn('pembayaran', 'kelas_id')) {
            $driver = Schema::getConnection()->getDriverName();
            if ($driver !== 'sqlite') {
                DB::statement('ALTER TABLE pembayaran MODIFY kelas_id BIGINT UNSIGNED NULL');
            }
        }

        Schema::table('pembayaran', function (Blueprint $table) {
            if (!Schema::hasColumn('pembayaran', 'nominal')) {
                $table->integer('nominal')->nullable()->after('kelas_id');
            }
            if (!Schema::hasColumn('pembayaran', 'bank_name')) {
                $table->string('bank_name')->nullable()->after('nominal');
            }
            if (!Schema::hasColumn('pembayaran', 'bank_no')) {
                $table->string('bank_no')->nullable()->after('bank_name');
            }
            if (!Schema::hasColumn('pembayaran', 'ewallet_name')) {
                $table->string('ewallet_name')->nullable()->after('bank_no');
            }
            if (!Schema::hasColumn('pembayaran', 'ewallet_no')) {
                $table->string('ewallet_no')->nullable()->after('ewallet_name');
            }
            if (!Schema::hasColumn('pembayaran', 'metode')) {
                $table->string('metode')->nullable()->after('bukti_transfer');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pembayaran', function (Blueprint $table) {
            if (Schema::hasColumn('pembayaran', 'nominal')) {
                $table->dropColumn('nominal');
            }
            if (Schema::hasColumn('pembayaran', 'bank_name')) {
                $table->dropColumn('bank_name');
            }
            if (Schema::hasColumn('pembayaran', 'bank_no')) {
                $table->dropColumn('bank_no');
            }
            if (Schema::hasColumn('pembayaran', 'ewallet_name')) {
                $table->dropColumn('ewallet_name');
            }
            if (Schema::hasColumn('pembayaran', 'ewallet_no')) {
                $table->dropColumn('ewallet_no');
            }
            if (Schema::hasColumn('pembayaran', 'metode')) {
                $table->dropColumn('metode');
            }
        });

        if (Schema::hasTable('pembayaran') && Schema::hasColumn('pembayaran', 'kelas_id')) {
            $driver = Schema::getConnection()->getDriverName();
            if ($driver !== 'sqlite') {
                DB::statement('ALTER TABLE pembayaran MODIFY kelas_id BIGINT UNSIGNED NOT NULL');
            }
        }
    }
};
