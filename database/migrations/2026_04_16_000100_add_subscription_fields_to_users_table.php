<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'subscription_status')) {
                $table->enum('subscription_status', ['aktif', 'nonaktif'])
                    ->default('nonaktif')
                    ->after('is_verified');
            }

            if (!Schema::hasColumn('users', 'subscription_expired_at')) {
                $table->date('subscription_expired_at')
                    ->nullable()
                    ->after('subscription_status');
            }
        });

    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'subscription_expired_at')) {
                $table->dropColumn('subscription_expired_at');
            }
            if (Schema::hasColumn('users', 'subscription_status')) {
                $table->dropColumn('subscription_status');
            }
        });
    }
};
