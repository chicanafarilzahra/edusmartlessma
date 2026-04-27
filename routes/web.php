<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\SiswaController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PengajarPasswordController;
use App\Http\Controllers\MateriController;
use App\Http\Controllers\MaterialController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\LatihanSoalController;
use Laravel\Socialite\Facades\Socialite;

/*
|--------------------------------------------------------------------------
| WEB ROUTES
|--------------------------------------------------------------------------
*/

// =====================
// PUBLIC
// =====================
Route::controller(HomeController::class)->group(function () {
    Route::get('/', 'index')->name('home');

    Route::get('/ruang-kelas', 'ruangKelas')->name('public.ruang_kelas');
    Route::get('/jadwal-pelajaran', 'jadwal')->name('public.jadwal');
    Route::get('/materi-pelajaran', 'materi')->name('public.materi');
    Route::get('/lowongan-pengajar', 'lowonganPengajar')->name('public.lowongan_pengajar');
    Route::middleware(['auth', 'siswa', 'subscription.active'])->group(function () {
        Route::get('/latihan-soal', [LatihanSoalController::class, 'show'])->name('public.latihan_soal');
        Route::post('/latihan-soal/submit', [LatihanSoalController::class, 'submit'])->name('public.latihan_soal.submit');
        Route::get('/latihan-soal/{attempt}/pdf', [LatihanSoalController::class, 'pdf'])->name('public.latihan_soal.pdf');
    });
    Route::get('/tentang', 'tentang')->name('public.tentang');
    Route::get('/bantuan', 'bantuan')->name('public.bantuan');

    Route::post('/pengajar/daftar', 'pengajarRegisterPost')->name('public.pengajar.register');
});

// =====================
// MATERI SISWA
// =====================
Route::get('/materi/{id}', [MaterialController::class, 'show'])
    ->middleware(['auth', 'siswa', 'subscription.active'])
    ->whereNumber('id')
    ->name('material.show');

Route::get('/jadwal', function () {
    return redirect()
        ->route('siswa.dashboard')
        ->with('warning', 'Fitur jadwal kelas sementara dinonaktifkan sampai data pengajar dan materi lengkap.');
})
    ->middleware(['auth', 'siswa', 'subscription.active'])
    ->name('schedule.index');

Route::prefix('materi')->middleware(['siswa', 'subscription.active'])->controller(MateriController::class)->group(function () {
    Route::get('/', 'index')->name('materi.index');
    Route::get('/{mapel}', 'showType')->name('materi.type');
    Route::get('/{mapel}/{type}', 'showSemester')->name('materi.semester');
    Route::get('/{mapel}/{type}/{semester}', 'showMaterials')->name('materi.list');
});


// =====================
// AUTH
// =====================
Route::controller(AuthController::class)->group(function () {
    Route::get('/login', 'login')->name('login');
    Route::post('/login', 'loginPost')->name('login.post');

    Route::get('/register', 'register')->name('register');
    Route::post('/register', 'registerPost')->name('register.post');
});


// =====================
// SISWA (LOGIN REQUIRED)
// =====================
Route::prefix('siswa')->middleware('auth')->controller(SiswaController::class)->group(function () {

    Route::get('/', 'dashboard')->middleware('subscription.active')->name('siswa.dashboard');
    Route::get('/jadwal', function () {
        return redirect()
            ->route('siswa.dashboard')
            ->with('warning', 'Fitur jadwal kelas sementara dinonaktifkan sampai data pengajar dan materi lengkap.');
    })->middleware('subscription.active')->name('siswa.jadwal');
    Route::post('/jadwal/{date}/complete', function () {
        return redirect()
            ->route('siswa.dashboard')
            ->with('warning', 'Penandaan jadwal dinonaktifkan sementara karena fitur jadwal kelas belum diaktifkan.');
    })->middleware('subscription.active')->name('siswa.jadwal.complete');
    Route::get('/pembayaran', 'pembayaran')->name('siswa.pembayaran');

    Route::post('/pembayaran/konfirmasi', 'submitPembayaran')
        ->name('siswa.pembayaran.konfirmasi');

    Route::get('/pengaturan', 'pengaturan')->name('siswa.pengaturan');

    Route::post('/pengaturan/foto', [ProfileController::class,'updatePhoto'])
        ->name('siswa.pengaturan.foto');

    Route::post('/pengaturan/profil', [ProfileController::class,'updateProfile'])
        ->name('siswa.pengaturan.profil');

    Route::post('/pengaturan/password', [ProfileController::class,'updatePassword'])
        ->name('siswa.pengaturan.password');

    Route::get('/ruang-kelas', 'ruangKelas')->middleware('subscription.active')->name('siswa.ruang_kelas');
});

// =====================
// SISWA MATERI REDIRECT
// =====================
Route::get('/siswa/materi', function () {
    return redirect('/materi');
})->middleware('siswa')->name('siswa.materi.redirect');



// =====================
// ADMIN (LOGIN REQUIRED)
// =====================
Route::prefix('admin')->middleware('auth')->controller(AdminController::class)->group(function () {

    Route::get('/', 'dashboard')->name('admin.dashboard');
    Route::get('/siswa', 'siswa')->name('admin.siswa');
    Route::get('/siswa/{user}', 'siswaShow')->name('admin.siswa.show');
    Route::get('/siswa/{user}/edit', 'siswaEdit')->name('admin.siswa.edit');
    Route::post('/siswa/{user}', 'siswaUpdate')->name('admin.siswa.update');
    Route::post('/siswa/{user}/hapus', 'siswaDestroy')->name('admin.siswa.destroy');
    Route::post('/siswa/{user}/verifikasi', 'siswaVerify')->name('admin.siswa.verify');
    Route::get('/pengajar', 'pengajar')->name('admin.pengajar');
    Route::post('/pengajar/{pengajar}/assignment', 'pengajarUpdateAssignment')->name('admin.pengajar.assignment');
    Route::post('/pengajar/{pengajar}/verifikasi', 'pengajarVerify')->name('admin.pengajar.verify');
    Route::post('/pengajar/{pengajar}/tolak', 'pengajarReject')->name('admin.pengajar.reject');
    Route::post('/pengajar/{pengajar}/kirim-ulang', 'pengajarResendEmail')->name('admin.pengajar.resend');
    Route::get('/mapel', 'mapel')->name('admin.mapel');
    Route::get('/kelas-jadwal', function () {
        return redirect()
            ->route('admin.dashboard')
            ->with('warning', 'Fitur jadwal admin dinonaktifkan. Gunakan halaman jadwal siswa.');
    })->name('admin.kelas');
    Route::post('/kelas-jadwal/generate', function () {
        return redirect()
            ->route('admin.dashboard')
            ->with('warning', 'Fitur jadwal admin dinonaktifkan. Gunakan halaman jadwal siswa.');
    })->name('admin.kelas.generate');
    Route::get('/pembayaran', 'pembayaran')->name('admin.pembayaran');
    Route::get('/pembayaran/rekap/pdf', 'pembayaranRekapPdf')->name('admin.pembayaran.rekap.pdf');

    Route::get('/pembayaran/{pembayaran}', 'show')
        ->name('admin.pembayaran.show');

    Route::post('/pembayaran/{pembayaran}/approve', 'approve')
        ->name('admin.pembayaran.approve');
    Route::post('/pembayaran/{pembayaran}/tolak', 'reject')
        ->name('admin.pembayaran.reject');

    Route::get('/pengajar/{pengajar}/cv', 'pengajarCv')->name('admin.pengajar.cv');
});

// =====================
// PENGAJAR (LOGIN REQUIRED)
// =====================
Route::prefix('pengajar')->middleware('auth')->controller(\App\Http\Controllers\PengajarController::class)->group(function () {
    Route::get('/', 'dashboard')->name('pengajar.dashboard');
    Route::get('/jadwal', function () {
        return redirect()
            ->route('pengajar.dashboard')
            ->with('warning', 'Fitur jadwal pengajar dinonaktifkan. Gunakan halaman jadwal siswa.');
    })->name('pengajar.jadwal');
    Route::get('/materi', 'materi')->name('pengajar.materi');
    Route::get('/soal', 'soal')->name('pengajar.soal');
    Route::get('/soal/create', 'createSoal')->name('pengajar.soal.create');
    Route::post('/soal', 'storeSoal')->name('pengajar.soal.store');
    Route::post('/soal/bulk', 'storeSoalBulk')->name('pengajar.soal.bulk');
    Route::get('/soal/{id}/edit', 'editSoal')->name('pengajar.soal.edit');
    Route::put('/soal/{id}', 'updateSoal')->name('pengajar.soal.update');
    Route::delete('/soal/{id}', 'destroySoal')->name('pengajar.soal.destroy');
    Route::get('/materi/create', 'createMateri')->name('pengajar.materi.create');
    Route::post('/materi', 'storeMateri')->name('pengajar.materi.store');
    Route::post('/materi/video-semester', 'updateSemesterVideos')->name('pengajar.materi.video_semester.update');
    Route::get('/materi/{id}/edit', 'editMateri')->name('pengajar.materi.edit');
    Route::put('/materi/{id}', 'updateMateri')->name('pengajar.materi.update');
    Route::delete('/materi/{id}', 'destroyMateri')->name('pengajar.materi.destroy');
    Route::get('/pengaturan', 'pengaturan')->name('pengajar.pengaturan');
    Route::post('/pengaturan/foto', 'updatePhoto')->name('pengajar.pengaturan.foto');
    Route::post('/pengaturan/profil', 'updateProfile')->name('pengajar.pengaturan.profil');
    Route::post('/pengaturan/password', 'updatePassword')->name('pengajar.pengaturan.password');
});

Route::controller(PengajarPasswordController::class)->group(function () {
    Route::get('/pengajar/set-password/{token}', 'showSetForm')
        ->name('pengajar.password.set');
    Route::post('/pengajar/set-password', 'setPassword')
        ->name('pengajar.password.set.post');
});

// =====================
// NOTIFICATIONS
// =====================
Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])
    ->middleware('auth')
    ->name('notifications.read');

Route::post('/theme', [ProfileController::class,'updateTheme'])
    ->middleware('auth')
    ->name('theme.update');


// =====================
// KELAS & MAPEL
// =====================
Route::controller(SiswaController::class)->group(function () {

    Route::get('/kelas/{tingkat}', 'kelas')
        ->where('tingkat', '10|11|12')
        ->name('kelas.show');

    Route::get('/kelas/{tingkat}/{mapel}', 'detail')
        ->where('tingkat', '10|11|12')
        ->name('kelas.detail');
});

Route::get('/auth/google', function () {
    return Socialite::driver('google')->redirect();
});

Route::get('/auth/google/callback', function () {
    $googleUser = Socialite::driver('google')->stateless()->user();

    $user = \App\Models\User::where('email', $googleUser->getEmail())->first();

    if (!$user) {
        $user = \App\Models\User::create([
            'name' => $googleUser->getName(),
            'email' => $googleUser->getEmail(),
            'password' => bcrypt('google-login'),
            'role' => 'siswa',
            'status' => 'tidak_aktif',
            'is_verified' => false,
            'subscription_status' => 'nonaktif',
        ]);
    }

    \App\Models\Siswa::firstOrCreate(
        ['user_id' => $user->id],
        ['no_hp' => '-']
    );

    // 🔒 hanya siswa boleh login
    if ($user->role !== 'siswa') {
        return redirect('/login')->with('error', 'Login Google hanya untuk siswa!');
    }

    $user->refresh();
    $user->syncSiswaAccountStatus();
    $user->refresh();

    Auth::login($user, true);
    request()->session()->regenerate();

    if (!$user->isSiswaBiodataComplete()) {
        return redirect()
            ->route('siswa.pengaturan')
            ->with('warning', 'Akun Google berhasil masuk. Yuk lengkapi biodata dulu (NIS, no HP, sekolah, tingkat).');
    }

    return redirect()->route('siswa.dashboard');
});
