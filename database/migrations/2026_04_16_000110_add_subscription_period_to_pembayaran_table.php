<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pembayaran', function (Blueprint $table) {
            if (!Schema::hasColumn('pembayaran', 'start_date')) {
                $table->date('start_date')->nullable()->after('tanggal_bayar');
            }
            if (!Schema::hasColumn('pembayaran', 'expired_at')) {
                $table->date('expired_at')->nullable()->after('start_date');
            }
        });

        $paidRows = DB::table('pembayaran')
            ->where('status', 'lunas')
            ->where(function ($query) {
                $query->whereNull('start_date')->orWhereNull('expired_at');
            })
            ->get(['id', 'tanggal_bayar', 'created_at']);

        foreach ($paidRows as $row) {
            $startDate = $row->tanggal_bayar
                ? Carbon::parse($row->tanggal_bayar)->startOfDay()
                : Carbon::parse($row->created_at)->startOfDay();
            $expiredAt = $startDate->copy()->addMonthNoOverflow();

            DB::table('pembayaran')
                ->where('id', $row->id)
                ->update([
                    'start_date' => $startDate->toDateString(),
                    'expired_at' => $expiredAt->toDateString(),
                    'updated_at' => now(),
                ]);
        }

        if (Schema::hasColumn('users', 'subscription_status') && Schema::hasColumn('users', 'subscription_expired_at')) {
            $today = Carbon::today();
            $latestPaid = DB::table('pembayaran')
                ->select('siswa_id', DB::raw('MAX(expired_at) as max_expired_at'))
                ->where('status', 'lunas')
                ->whereNotNull('expired_at')
                ->groupBy('siswa_id')
                ->get();

            foreach ($latestPaid as $item) {
                $userId = DB::table('siswa')->where('id', $item->siswa_id)->value('user_id');
                if (!$userId) {
                    continue;
                }

                $expiredAt = Carbon::parse($item->max_expired_at)->startOfDay();
                DB::table('users')
                    ->where('id', $userId)
                    ->update([
                        'subscription_status' => $today->gt($expiredAt) ? 'nonaktif' : 'aktif',
                        'subscription_expired_at' => $expiredAt->toDateString(),
                        'updated_at' => now(),
                    ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('pembayaran', function (Blueprint $table) {
            if (Schema::hasColumn('pembayaran', 'expired_at')) {
                $table->dropColumn('expired_at');
            }
            if (Schema::hasColumn('pembayaran', 'start_date')) {
                $table->dropColumn('start_date');
            }
        });
    }
};

