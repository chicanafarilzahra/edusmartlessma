<?php

namespace App\Http\Controllers;

use App\Models\Pembayaran;
use App\Models\Siswa;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    public function updatePhoto(Request $request)
    {
        $request->validate([
            'profile_photo' => 'required|image|max:2048'
        ]);

        $path = $request->file('profile_photo')->store('profiles', 'public');

        auth()->user()->update([
            'profile_photo' => $path
        ]);

        return back()->with('success', 'Foto berhasil diupdate');
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();
        $wasIncomplete = ($user && ($user->role ?? null) === 'siswa')
            ? !$user->isSiswaBiodataComplete()
            : false;

        $rules = [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $user->id,
            'nis' => 'nullable|string|max:50',
            'school' => 'nullable|string|max:255',
        ];

        if (($user->role ?? null) === 'siswa') {
            $rules['nis'] = 'required|string|max:50';
            $rules['school'] = 'required|string|max:255';
            $rules['tingkat'] = 'required|in:10,11,12';
            $rules['no_hp'] = 'required|string|max:20';
        }

        $data = $request->validate($rules);

        $user->update([
            'name' => $data['name'],
            'email' => $data['email'],
            'nis' => $data['nis'] ?? null,
            'school' => $data['school'] ?? null,
            'tingkat' => $data['tingkat'] ?? $user->tingkat,
        ]);

        if (($user->role ?? null) === 'siswa' && isset($data['no_hp'])) {
            Siswa::updateOrCreate(
                ['user_id' => $user->id],
                ['no_hp' => $data['no_hp']]
            );

            // Saat biodata pertama kali lengkap (contoh: login Google), berikan masa aktif awal
            // dari tanggal isi biodata, lalu sinkronkan dengan masa aktif dari pembayaran jika ada.
            $user->refresh();
            if ($wasIncomplete && $user->isSiswaBiodataComplete()) {
                $today = Carbon::today();
                $biodataExpiredAt = $today->copy()->addMonthNoOverflow();

                $latestPaidExpiredAt = null;
                $siswaId = $user->siswa?->id;
                if ($siswaId) {
                    $latestPaidExpiredAt = Pembayaran::query()
                        ->where('siswa_id', $siswaId)
                        ->where('status', 'berhasil')
                        ->whereNotNull('expired_at')
                        ->max('expired_at');
                }

                $resolvedExpiredAt = $biodataExpiredAt->copy();
                if ($latestPaidExpiredAt) {
                    $paidExpiredAt = Carbon::parse($latestPaidExpiredAt)->startOfDay();
                    if ($paidExpiredAt->gt($resolvedExpiredAt)) {
                        $resolvedExpiredAt = $paidExpiredAt;
                    }
                }

                $currentExpiredAt = $user->expired_at ?: $user->subscription_expired_at;
                if ($currentExpiredAt) {
                    $currentExpiredAt = Carbon::parse($currentExpiredAt)->startOfDay();
                    if ($currentExpiredAt->gt($resolvedExpiredAt)) {
                        $resolvedExpiredAt = $currentExpiredAt;
                    }
                }

                $user->update([
                    'expired_at' => $resolvedExpiredAt->toDateString(),
                    'subscription_expired_at' => $resolvedExpiredAt->toDateString(),
                ]);
            }

            $user->refresh();
            $user->syncSiswaAccountStatus();
        }

        $user->refresh();
        if ($wasIncomplete && $user->isSiswaBiodataComplete() && !$user->hasActiveSubscription()) {
            return redirect()
                ->route('siswa.pembayaran')
                ->with('payment_prompt', 'Biodata tersimpan dan akun sudah aktif. Lanjutkan pembayaran agar akses fitur premium dibuka setelah verifikasi admin.');
        }

        return back()->with('success', 'Profil berhasil diperbarui');
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required',
            'password' => 'required|string|min:6|confirmed',
        ]);

        $user = $request->user();

        if (!Hash::check($request->input('current_password'), $user->password)) {
            return back()->withErrors(['current_password' => 'Password lama tidak sesuai.']);
        }

        $user->update([
            'password' => Hash::make($request->input('password')),
        ]);

        return back()->with('success', 'Password berhasil diperbarui');
    }

    public function updateTheme(Request $request)
    {
        $data = $request->validate([
            'theme' => 'required|in:light,dark',
        ]);

        $request->user()->update([
            'theme' => $data['theme'],
        ]);

        return response()->json(['status' => 'ok']);
    }
}
