<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Siswa;
use Illuminate\Support\Facades\Schema;
use Hash;
use Auth;

class AuthController extends Controller
{
    public function login(){
        return view('auth.login');
    }

    public function register(){
        return view('auth.register');
    }

    public function registerPost(Request $request){
        $rules = [
            'name'=>'required',
            'email'=>'required|email|unique:users',
            'password'=>'required|min:6|confirmed'
        ];

        if (Schema::hasColumn('users', 'nis')) {
            $rules['nis'] = 'required|max:30';
        }

        if (Schema::hasColumn('users', 'school')) {
            $rules['school'] = 'required|max:255';
        }

        if (Schema::hasColumn('users', 'tingkat')) {
            $rules['tingkat'] = 'required|in:10,11,12';
        }
        $rules['no_hp'] = 'required|max:20';

        $request->validate($rules, [
            'email.unique' => 'Email ini sudah dipakai.',
        ]);

        $userData = [
            'name'=>$request->name,
            'email'=>$request->email,
            'password'=>Hash::make($request->password),
        ];

        if (Schema::hasColumn('users', 'nis')) {
            $userData['nis'] = $request->nis;
        }

        if (Schema::hasColumn('users', 'school')) {
            $userData['school'] = $request->school;
        }

        if (Schema::hasColumn('users', 'tingkat')) {
            $userData['tingkat'] = $request->tingkat;
        }

        if (Schema::hasColumn('users', 'role')) {
            $userData['role'] = 'siswa';
        }
        if (Schema::hasColumn('users', 'status')) {
            $userData['status'] = 'aktif';
        }
        if (Schema::hasColumn('users', 'subscription_status')) {
            $userData['subscription_status'] = 'nonaktif';
        }
        if (Schema::hasColumn('users', 'is_verified')) {
            $userData['is_verified'] = false;
        }

        $user = User::create($userData);
        Siswa::firstOrCreate(
            ['user_id' => $user->id],
            ['no_hp' => $request->no_hp]
        );
        $user->refresh();
        $user->syncSiswaAccountStatus();

        return redirect()
            ->route('login')
            ->with('success', 'Akun berhasil dibuat. Silakan login terlebih dahulu.');
    }

    public function loginPost(Request $request){
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if(Auth::attempt($request->only('email','password'))){
            $user = Auth::user();
            if ($user && $user->role === 'siswa') {
                $user->syncSiswaAccountStatus();
                $user->refresh();

                if (!$user->isSiswaBiodataComplete()) {
                    return redirect()
                        ->route('siswa.pengaturan')
                        ->with('warning', 'Lengkapi biodata dulu (NIS, no HP, sekolah, tingkat) supaya akun siap dipakai penuh.');
                }

                if (!$user->hasActiveSubscription()) {
                    return redirect()
                        ->route('siswa.pembayaran')
                        ->with('payment_prompt', 'Akses fitur dikunci sampai pembayaran bulanan aktif.');
                }
                return redirect()->route('siswa.dashboard');
            }

            if ($user && $user->role === 'admin') {
                return redirect()->route('admin.dashboard');
            }

            if ($user && $user->role === 'pengajar') {
                return redirect()->route('pengajar.dashboard');
            }

            return redirect('/');
        }

        return back()
            ->withErrors(['email' => 'Email atau password salah'])
            ->onlyInput('email');
    }
}
