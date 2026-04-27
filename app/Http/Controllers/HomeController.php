<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Pengajar;
use App\Models\User;
use App\Models\MataPelajaran;
use App\Notifications\SimpleDatabaseNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class HomeController extends Controller
{
    private function allowedSubjects(): array
    {
        return ['Bahasa Indonesia', 'Bahasa Inggris', 'IPA', 'IPS', 'Matematika'];
    }

    private function normalizeSubjectName(string $value): ?string
    {
        $needle = strtolower(trim($value));
        foreach ($this->allowedSubjects() as $subject) {
            if (strtolower($subject) === $needle) {
                return $subject;
            }
        }

        return null;
    }

    public function index()
    {
        return view('home');
    }

    public function ruangKelas()
    {
        return view('public_ruang_kelas');
    }

    public function jadwal()
    {
        return view('public_jadwal');
    }

    public function materi()
    {
        return view('public_materi');
    }

    public function lowonganPengajar()
    {
        $tingkatList = ['10', '11', '12'];
        $slots = collect();

        foreach ($tingkatList as $tingkat) {
            foreach ($this->allowedSubjects() as $mapel) {
                $slots->push([
                    'mapel' => $mapel,
                    'tingkat' => $tingkat,
                    'filled' => false,
                    'pengajar' => null,
                ]);
            }
        }

        $acceptedPengajar = Pengajar::with(['user', 'mataPelajaran'])
            ->where('status', 'accepted')
            ->whereIn('tingkat', $tingkatList)
            ->get();

        foreach ($acceptedPengajar as $pengajar) {
            $mapelName = $pengajar->mataPelajaran?->nama_mapel;
            $tingkat = (string) ($pengajar->tingkat ?? '');

            if (!$mapelName || !in_array($tingkat, $tingkatList, true)) {
                continue;
            }

            $index = $slots->search(function ($row) use ($mapelName, $tingkat) {
                return ($row['mapel'] ?? '') === $mapelName
                    && (string) ($row['tingkat'] ?? '') === $tingkat;
            });

            if ($index === false) {
                continue;
            }

            $slots->put($index, [
                'mapel' => $mapelName,
                'tingkat' => $tingkat,
                'filled' => true,
                'pengajar' => $pengajar->user?->name,
            ]);
        }

        $lowonganList = $slots
            ->filter(fn ($row) => !($row['filled'] ?? false))
            ->sortBy([
                ['tingkat', 'asc'],
                ['mapel', 'asc'],
            ])
            ->values();

        $filledCount = $slots->filter(fn ($row) => $row['filled'] ?? false)->count();
        $totalSlots = $slots->count();

        return view('public_lowongan_pengajar', compact('lowonganList', 'filledCount', 'totalSlots'));
    }

    public function tentang()
    {
        return view('public_tentang');
    }

    public function bantuan()
    {
        return view('public_bantuan');
    }

    public function pengajarRegisterPost(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email:rfc,dns|max:255|unique:users,email',
            'no_hp' => 'required|string|max:30',
            'mapel' => 'required|string|max:255',
            'tingkat' => 'required|in:10,11,12',
            'pengalaman' => 'nullable|string|max:2000',
            'cv' => 'nullable|file|mimes:pdf,doc,docx|max:4096',
        ], [
            'email.unique' => 'Email ini sudah dipakai.',
        ]);

        $cvPath = null;
        if ($request->hasFile('cv')) {
            $cvPath = $request->file('cv')->store('pengajar-cv', 'public');
        }

        $normalizedMapel = $this->normalizeSubjectName($data['mapel']);
        if (!$normalizedMapel) {
            return back()
                ->withErrors(['mapel' => 'Mapel harus salah satu dari: Bahasa Indonesia, Bahasa Inggris, IPA, IPS, Matematika.'])
                ->withInput();
        }
        $mapelId = MataPelajaran::firstOrCreate(['nama_mapel' => $normalizedMapel])->id;

        $hasActive = $mapelId
            ? Pengajar::where('mata_pelajaran_id', $mapelId)
                ->where('tingkat', $data['tingkat'])
                ->where('status', 'accepted')
                ->exists()
            : false;

        DB::transaction(function () use ($data, $cvPath, $mapelId, $hasActive) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make(Str::random(32)),
                'role' => 'pengajar',
                'is_verified' => false,
            ]);

            Pengajar::create([
                'user_id' => $user->id,
                'no_hp' => $data['no_hp'],
                'status' => $hasActive ? 'rejected' : 'pending',
                'mata_pelajaran_id' => $mapelId,
                'tingkat' => $data['tingkat'],
                'cv_path' => $cvPath,
                'pengalaman' => $data['pengalaman'] ?? null,
            ]);

            if ($hasActive) {
                $user->notify(new SimpleDatabaseNotification(
                    'Pengajuan Ditolak',
                    'Mapel sudah memiliki pengajar aktif'
                ));
            } else {
                $adminIds = User::where('role', 'admin')->pluck('id');
                foreach ($adminIds as $adminId) {
                    User::find($adminId)?->notify(new SimpleDatabaseNotification(
                        'Pengajuan Pengajar Baru',
                        'Ada pengajuan pengajar baru yang menunggu verifikasi.',
                        route('admin.pengajar'),
                        'Lihat Detail'
                    ));
                }
            }
        });

        return back()->with('success_pengajar', $hasActive
            ? 'Maaf, mapel dan kelas ini sudah memiliki pengajar aktif.'
            : 'Pengajuan berhasil dikirim. Admin akan memverifikasi data Anda.'
        );
    }
}
