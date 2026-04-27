<?php

namespace App\Http\Middleware;

use App\Models\Pembayaran;
use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveSubscription
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!auth()->check()) {
            return redirect('/login');
        }

        $user = auth()->user();
        if (($user->role ?? null) !== 'siswa') {
            return $next($request);
        }

        $latestPaidExpiredAt = null;
        $siswaId = $user->siswa?->id;
        if ($siswaId) {
            $latestPaidExpiredAt = Pembayaran::query()
                ->where('siswa_id', $siswaId)
                ->where('status', 'berhasil')
                ->whereNotNull('expired_at')
                ->max('expired_at');
        }

        if (!$latestPaidExpiredAt) {
            $user->update([
                'subscription_status' => 'nonaktif',
            ]);
            return $this->denyAccess($request, 'Subscription belum aktif. Silakan lakukan pembayaran bulanan terlebih dahulu.');
        }

        $today = Carbon::today();
        $expiredAt = Carbon::parse($latestPaidExpiredAt)->startOfDay();
        $isExpired = $today->gt($expiredAt);

        if ($isExpired) {
            $user->update([
                'subscription_status' => 'nonaktif',
                'expired_at' => $expiredAt->toDateString(),
                'subscription_expired_at' => $expiredAt->toDateString(),
            ]);
            return $this->denyAccess($request, 'Akses telah berakhir. Silakan lakukan pembayaran ulang untuk mengaktifkan kembali fitur.');
        }

        $user->update([
            'subscription_status' => 'aktif',
            'expired_at' => $expiredAt->toDateString(),
            'subscription_expired_at' => $expiredAt->toDateString(),
        ]);

        $daysLeft = $today->diffInDays($expiredAt, false);
        if ($daysLeft >= 0 && $daysLeft <= 3) {
            session()->flash('subscription_warning', "Akses akan berakhir dalam {$daysLeft} hari (berakhir {$expiredAt->format('d M Y')}).");
        }

        return $next($request);
    }

    private function denyAccess(Request $request, string $message): Response
    {
        if ($request->expectsJson()) {
            return response()->json([
                'ok' => false,
                'message' => $message,
            ], 403);
        }

        return redirect()->route('siswa.pembayaran')->with('error', $message);
    }
}
