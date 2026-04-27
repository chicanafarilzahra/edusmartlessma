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
        Schema::table('pembayaran', function (Blueprint $table) {
            if (!Schema::hasColumn('pembayaran', 'ewallet_name')) {
                $table->string('ewallet_name')->nullable()->after('bank_no');
            }
            if (!Schema::hasColumn('pembayaran', 'ewallet_no')) {
                $table->string('ewallet_no')->nullable()->after('ewallet_name');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pembayaran', function (Blueprint $table) {
            if (Schema::hasColumn('pembayaran', 'ewallet_no')) {
                $table->dropColumn('ewallet_no');
            }
            if (Schema::hasColumn('pembayaran', 'ewallet_name')) {
                $table->dropColumn('ewallet_name');
            }
        });
    }
};
