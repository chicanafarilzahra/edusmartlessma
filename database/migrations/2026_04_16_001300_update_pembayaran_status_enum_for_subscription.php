<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('pembayaran') || !Schema::hasColumn('pembayaran', 'status')) {
            return;
        }

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE pembayaran MODIFY status ENUM('pending','lunas','berhasil','ditolak') NOT NULL DEFAULT 'pending'");
        }

        DB::table('pembayaran')
            ->where('status', 'lunas')
            ->update(['status' => 'berhasil']);

        DB::table('pembayaran')
            ->whereNotIn('status', ['pending', 'berhasil', 'ditolak'])
            ->update(['status' => 'pending']);

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE pembayaran MODIFY status ENUM('pending','berhasil','ditolak') NOT NULL DEFAULT 'pending'");
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('pembayaran') || !Schema::hasColumn('pembayaran', 'status')) {
            return;
        }

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE pembayaran MODIFY status ENUM('pending','lunas','berhasil','ditolak') NOT NULL DEFAULT 'pending'");
        }

        DB::table('pembayaran')
            ->where('status', 'berhasil')
            ->update(['status' => 'lunas']);

        DB::table('pembayaran')
            ->where('status', 'ditolak')
            ->update(['status' => 'pending']);

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE pembayaran MODIFY status ENUM('pending','lunas') NOT NULL DEFAULT 'pending'");
        }
    }
};
