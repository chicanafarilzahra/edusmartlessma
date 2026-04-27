<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use App\Models\User;

class PengajarPasswordController extends Controller
{
    public function showSetForm(Request $request, string $token)
    {
        if (!$request->hasValidSignature()) {
            return redirect()
                ->route('login')
                ->with('error', 'Link set password tidak valid atau sudah expired.');
        }

        $email = $request->query('email');
        $user = $email ? User::where('email', $email)->where('role', 'pengajar')->first() : null;
        $name = $user?->name;

        if (!$user || !Password::broker()->tokenExists($user, $token)) {
            return redirect()
                ->route('login')
                ->with('error', 'Token set password tidak valid atau sudah expired.');
        }

        return response()
            ->view('pengajar_set_password', [
            'token' => $token,
            'email' => $email,
            'name' => $name,
        ])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache');
    }

    public function setPassword(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|min:8|confirmed',
        ]);

        $user = User::where('email', $request->email)->where('role', 'pengajar')->first();
        if (!$user) {
            return back()->withErrors(['email' => 'Akun pengajar tidak ditemukan.']);
        }

        $status = Password::broker()->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user) use ($request) {
                $user->forceFill([
                    'password' => $request->password,
                    'remember_token' => Str::random(60),
                ])->save();
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return redirect()
                ->route('login')
                ->with('error', 'Token set password tidak valid atau sudah expired.');
        }

        return redirect()
            ->route('login')
            ->with('success', 'Password berhasil dibuat. Silakan login.');
    }
}
