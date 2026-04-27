<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Pembayaran;
use App\Models\User;
use App\Models\Siswa;
use App\Models\Pengajar;
use App\Models\MataPelajaran;
use App\Notifications\SimpleDatabaseNotification;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\DB;
use App\Mail\PengajarSetPasswordMail;
use App\Services\MonthlyScheduleService;
use Barryvdh\DomPDF\Facade\Pdf;

        class AdminController extends Controller
        {
            private function allowedSubjects(): array
            {
                return ['Bahasa Indonesia', 'Bahasa Inggris', 'IPA', 'IPS', 'Matematika'];
            }

            private function getMapelList(): array
            {
                $list = [];
                foreach (['10', '11', '12'] as $tingkat) {
                    foreach ($this->allowedSubjects() as $mapel) {
                        $list[] = [
                            'mapel' => $mapel,
                            'tingkat' => $tingkat,
                            'pengajar' => '-',
                        ];
                    }
                }

                return $list;
            }

            private function parseTingkatFromNamaKelas(?string $namaKelas): ?string
            {
                if (!$namaKelas) {
                    return null;
                }
                if (preg_match('/(?:kelas\\s*)?(10|11|12)/i', $namaKelas, $matches)) {
                    return $matches[1];
                }
                return null;
            }

            private function nextDateForHari(string $hari): Carbon
            {
                $map = [
                    'Senin' => 'Monday',
                    'Selasa' => 'Tuesday',
                    'Rabu' => 'Wednesday',
                    'Kamis' => 'Thursday',
                    'Jumat' => 'Friday',
                    'Sabtu' => 'Saturday',
                    'Minggu' => 'Sunday',
                ];

                $english = $map[$hari] ?? 'Monday';
                return Carbon::now()->next($english);
            }

            private function fetchJadwalBulananRows(?Carbon $date = null)
            {
                $query = DB::table('jadwal_bulanan as jb')
                    ->join('kelas as k', 'jb.kelas_id', '=', 'k.id')
                    ->join('mata_pelajaran as m', 'k.mata_pelajaran_id', '=', 'm.id')
                    ->leftJoin('pengajar as p', 'k.pengajar_id', '=', 'p.id')
                    ->leftJoin('users as u', 'p.user_id', '=', 'u.id')
                    ->select(
                        'm.nama_mapel as mapel',
                        'k.nama_kelas as nama_kelas',
                        'jb.tanggal',
                        'jb.jam_mulai',
                        'jb.jam_selesai',
                        'u.name as pengajar'
                    )
                    ->orderBy('m.nama_mapel')
                    ->orderBy('jb.tanggal');

                if ($date) {
                    $query->whereDate('jb.tanggal', $date->toDateString());
                }

                return $query->get();
            }

            public function dashboard()
            {
                $now = Carbon::now();
                app(MonthlyScheduleService::class)->ensureMonthGenerated($now);
                $totalMateri = \App\Models\Material::query()
                    ->select('title')
                    ->distinct()
                    ->count('title');
                $totalSiswa = User::where('role', 'siswa')->count();
                $totalPengajar = Pengajar::count();
                $totalPembayaranBulanIni = Pembayaran::where('status', 'berhasil')
                    ->whereBetween('tanggal_bayar', [
                        $now->copy()->startOfMonth()->toDateString(),
                        $now->copy()->endOfMonth()->toDateString(),
                    ])
                    ->sum('nominal');

                $stats = [
                    [
                        'label' => 'Total Siswa',
                        'value' => number_format((int) $totalSiswa, 0, ',', '.'),
                        'note' => 'Akun siswa terdaftar',
                        'icon' => 'users',
                    ],
                    [
                        'label' => 'Total Pengajar',
                        'value' => number_format((int) $totalPengajar, 0, ',', '.'),
                        'note' => 'Pengajar terverifikasi',
                        'icon' => 'academic-cap',
                    ],
                    [
                        'label' => 'Total Materi',
                        'value' => number_format((int) $totalMateri, 0, ',', '.'),
                        'note' => 'Judul materi unik',
                        'icon' => 'book-open',
                    ],
                    [
                        'label' => 'Pembayaran Bulan Ini',
                        'value' => 'Rp ' . number_format((int) $totalPembayaranBulanIni, 0, ',', '.'),
                        'note' => $now->translatedFormat('F Y'),
                        'icon' => 'currency-dollar',
                    ],
                ];

                $pembayaranTerbaru = Pembayaran::with('siswa.user')
                    ->orderBy('tanggal_bayar', 'desc')
                    ->orderBy('created_at', 'desc')
                    ->limit(5)
                    ->get()
                    ->map(function (Pembayaran $item) use ($now) {
                        $user = $item->siswa?->user;
                        $tanggal = $item->tanggal_bayar ?: $item->created_at ?: $now;

                        return [
                            'siswa' => $user?->name ?? 'Siswa',
                            'tanggal' => $tanggal->isoFormat('D MMMM YYYY'),
                            'jam' => $tanggal->format('H:i'),
                            'nominal' => 'Rp ' . number_format((int) ($item->nominal ?? 0), 0, ',', '.'),
                            'status' => $item->status ?? 'pending',
                        ];
                    })
                    ->all();

                $jadwalRows = $this->fetchJadwalBulananRows($now);
                $jadwalHariIni = $jadwalRows->map(function ($row) use ($now) {
                    $jamMulai = $row->jam_mulai ? substr((string) $row->jam_mulai, 0, 5) : '';
                    $jamSelesai = $row->jam_selesai ? substr((string) $row->jam_selesai, 0, 5) : '';
                    $tingkat = $this->parseTingkatFromNamaKelas($row->nama_kelas);

                    return [
                        'mapel' => $row->mapel,
                        'pengajar' => $row->pengajar ?? 'Pengajar',
                        'tingkat' => $tingkat ?? '-',
                        'tanggal' => $now->isoFormat('D MMMM YYYY'),
                        'jam' => trim($jamMulai . ' - ' . $jamSelesai),
                        'rasio' => '0/0',
                    ];
                })->all();

                $siswaTerbaru = User::where('role', 'siswa')
                    ->orderByDesc('created_at')
                    ->limit(5)
                    ->get()
                    ->map(function (User $user) {
                        return [
                            'nama' => $user->name ?? 'Siswa',
                            'tanggal' => optional($user->created_at)->isoFormat('D MMM YYYY') ?? '-',
                            'status' => ($user->status ?? 'aktif') === 'aktif' ? 'Aktif' : 'Tidak Aktif',
                        ];
                    })
                    ->all();

                $pengajarTerbaru = Pengajar::with(['user', 'mataPelajaran'])
                    ->orderByDesc('created_at')
                    ->limit(5)
                    ->get()
                    ->map(function (Pengajar $pengajar) {
                        return [
                            'nama' => $pengajar->user?->name ?? 'Pengajar',
                            'mapel' => $pengajar->mataPelajaran?->nama_mapel ?? '-',
                        ];
                    })
                    ->all();

                $mapelPopuler = \App\Models\Material::query()
                    ->selectRaw('COALESCE(NULLIF(mapel, ""), "Umum") as nama_mapel, COUNT(*) as total')
                    ->groupBy('nama_mapel')
                    ->orderByDesc('total')
                    ->limit(5)
                    ->get()
                    ->map(function ($row) {
                        return [
                            'mapel' => $row->nama_mapel,
                            'total' => (int) $row->total,
                        ];
                    })
                    ->all();

                $rangeStart = $now->copy()->subMonths(5)->startOfMonth();
                $rangeEnd = $now->copy()->endOfMonth();
                $rawMonthly = DB::table('pembayaran')
                    ->selectRaw("DATE_FORMAT(COALESCE(tanggal_bayar, created_at), '%Y-%m') as ym")
                    ->selectRaw("SUM(COALESCE(nominal, 0)) as total")
                    ->whereBetween(DB::raw('COALESCE(tanggal_bayar, created_at)'), [$rangeStart, $rangeEnd])
                    ->groupBy('ym')
                    ->orderBy('ym')
                    ->get()
                    ->keyBy('ym');

                $paymentTrend = [];
                for ($i = 5; $i >= 0; $i--) {
                    $month = $now->copy()->subMonths($i)->startOfMonth();
                    $key = $month->format('Y-m');
                    $paymentTrend[] = [
                        'label' => $month->translatedFormat('M'),
                        'total' => (int) ($rawMonthly->get($key)->total ?? 0),
                    ];
                }

                return view('admin', compact(
                    'stats',
                    'pembayaranTerbaru',
                    'jadwalHariIni',
                    'siswaTerbaru',
                    'pengajarTerbaru',
                    'mapelPopuler',
                    'paymentTrend'
                ));
            }

            public function siswa(Request $request)
            {
                $keyword = trim((string) $request->query('q', ''));
                $tingkat = (string) $request->query('tingkat', '10');
                $tingkat = in_array($tingkat, ['10', '11', '12'], true) ? $tingkat : '10';

                $users = User::with('siswa')
                    ->where('role', 'siswa')
                    ->where('tingkat', $tingkat)
                    ->when($keyword !== '', function ($query) use ($keyword) {
                        $query->where(function ($sub) use ($keyword) {
                            $sub->where('name', 'like', '%' . $keyword . '%')
                                ->orWhere('email', 'like', '%' . $keyword . '%')
                                ->orWhere('nis', 'like', '%' . $keyword . '%')
                                ->orWhere('tingkat', 'like', '%' . $keyword . '%')
                                ->orWhereHas('siswa', function ($siswaQuery) use ($keyword) {
                                    $siswaQuery->where('no_hp', 'like', '%' . $keyword . '%');
                                });
                        });
                    })
                    ->orderBy('name')
                    ->get();

                $siswaIds = $users
                    ->pluck('siswa.id')
                    ->filter()
                    ->values();

                $kelasBySiswaId = $siswaIds->isEmpty()
                    ? collect()
                    : DB::table('kelas_siswa as ks')
                        ->join('kelas as k', 'ks.kelas_id', '=', 'k.id')
                        ->whereIn('ks.siswa_id', $siswaIds)
                        ->select('ks.siswa_id', 'k.nama_kelas')
                        ->orderBy('k.nama_kelas')
                        ->get()
                        ->groupBy('siswa_id')
                        ->map(fn ($rows) => $rows->pluck('nama_kelas')->implode(', '));

                $expiredBySiswaId = collect();
                if ($siswaIds->isNotEmpty()) {
                    $paidRows = Pembayaran::query()
                        ->whereIn('siswa_id', $siswaIds->all())
                        ->where('status', 'berhasil')
                        ->orderByDesc('tanggal_bayar')
                        ->orderByDesc('created_at')
                        ->get(['siswa_id', 'expired_at', 'start_date', 'tanggal_bayar']);

                    $expiredBySiswaId = $paidRows
                        ->groupBy('siswa_id')
                        ->map(function ($rows) {
                            $latest = $rows->first();
                            if (!$latest) {
                                return null;
                            }

                            if ($latest->expired_at) {
                                return Carbon::parse($latest->expired_at)->startOfDay();
                            }

                            $startDate = $latest->start_date
                                ? Carbon::parse($latest->start_date)->startOfDay()
                                : ($latest->tanggal_bayar
                                    ? Carbon::parse($latest->tanggal_bayar)->startOfDay()
                                    : null);

                            return $startDate ? $startDate->copy()->addMonthNoOverflow() : null;
                        });
                }

                $siswaList = $users
                    ->map(function (User $user) use ($kelasBySiswaId, $expiredBySiswaId) {
                        $paidExpiredAt = $user->siswa?->id ? $expiredBySiswaId->get($user->siswa->id) : null;
                        $userExpiredAt = $user->expired_at ?: $user->subscription_expired_at;

                        $effectiveExpiredAt = $paidExpiredAt ?: ($userExpiredAt ? Carbon::parse($userExpiredAt)->startOfDay() : null);
                        if ($paidExpiredAt && $userExpiredAt) {
                            $savedExpiredAt = Carbon::parse($userExpiredAt)->startOfDay();
                            if ($paidExpiredAt->gt($savedExpiredAt)) {
                                $effectiveExpiredAt = $paidExpiredAt;
                            }
                        }

                        if ($effectiveExpiredAt) {
                            $effectiveDate = $effectiveExpiredAt->toDateString();
                            if ((string) ($user->expired_at?->toDateString() ?? $user->expired_at) !== $effectiveDate
                                || (string) ($user->subscription_expired_at?->toDateString() ?? $user->subscription_expired_at) !== $effectiveDate) {
                                $user->update([
                                    'expired_at' => $effectiveDate,
                                    'subscription_expired_at' => $effectiveDate,
                                ]);
                            }
                        }

                        $isActive = $effectiveExpiredAt
                            ? Carbon::today()->lte($effectiveExpiredAt->copy()->startOfDay())
                            : false;
                        $kelasLabel = '-';

                        if ($user->siswa?->id) {
                            $kelasLabel = $kelasBySiswaId->get($user->siswa->id, '-') ?: '-';
                        }

                        // Fallback: jika belum terhubung ke tabel kelas_siswa,
                        // tampilkan kelas berdasarkan tingkat akun siswa.
                        if ($kelasLabel === '-' && !empty($user->tingkat)) {
                            $kelasLabel = 'Kelas ' . $user->tingkat;
                        }

                        return [
                            'id' => $user->id,
                            'nama' => $user->name ?? '-',
                            'email' => $user->email ?? '-',
                            'kelas' => $kelasLabel,
                            'status' => $isActive ? 'Aktif' : 'Tidak Aktif',
                            'status_class' => $isActive ? 'green' : 'red',
                            'expired_at' => $effectiveExpiredAt ? $effectiveExpiredAt->format('d M Y') : '-',
                        ];
                    })
                    ->when($keyword !== '', function ($rows) use ($keyword) {
                        $needle = strtolower($keyword);
                        return $rows->filter(function ($row) use ($needle) {
                            return str_contains(strtolower((string) ($row['kelas'] ?? '')), $needle)
                                || str_contains(strtolower((string) ($row['status'] ?? '')), $needle)
                                || str_contains(strtolower((string) ($row['expired_at'] ?? '')), $needle);
                        });
                    })
                    ->values()
                    ->all();

                return view('admin_siswa', [
                    'siswaList' => $siswaList,
                    'keyword' => $keyword,
                    'activeTingkat' => $tingkat,
                ]);
            }

            public function siswaShow(User $user)
            {
                if (($user->role ?? 'siswa') !== 'siswa') {
                    abort(404);
                }

                $user->load('siswa');

                return view('admin_siswa_show', compact('user'));
            }

            public function siswaEdit(User $user)
            {
                if (($user->role ?? 'siswa') !== 'siswa') {
                    abort(404);
                }

                $user->load('siswa');

                return view('admin_siswa_edit', compact('user'));
            }

            public function siswaUpdate(Request $request, User $user)
            {
                if (($user->role ?? 'siswa') !== 'siswa') {
                    abort(404);
                }

                $data = $request->validate([
                    'name' => 'required|string|max:255',
                    'email' => 'required|email|max:255|unique:users,email,' . $user->id,
                    'nis' => 'nullable|string|max:50',
                    'school' => 'nullable|string|max:255',
                    'tingkat' => 'required|in:10,11,12',
                    'no_hp' => 'nullable|string|max:20',
                ]);

                $user->update([
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'nis' => $data['nis'] ?? null,
                    'school' => $data['school'] ?? null,
                    'tingkat' => (string) $data['tingkat'],
                ]);

                if ($user->siswa) {
                    $user->siswa->update([
                        'no_hp' => $data['no_hp'] ?? $user->siswa->no_hp,
                    ]);
                } elseif (!empty($data['no_hp'])) {
                    Siswa::create([
                        'user_id' => $user->id,
                        'no_hp' => $data['no_hp'],
                    ]);
                }

                $user->refresh();
                $user->syncSiswaAccountStatus();

                return redirect()
                    ->route('admin.siswa.show', $user)
                    ->with('success', 'Data siswa berhasil diperbarui.');
            }

            public function siswaDestroy(User $user)
            {
                if (($user->role ?? 'siswa') !== 'siswa') {
                    abort(404);
                }

                $user->delete();

                return redirect()
                    ->route('admin.siswa')
                    ->with('success', 'Data siswa berhasil dihapus.');
            }

            public function siswaVerify(User $user)
            {
                if (($user->role ?? 'siswa') !== 'siswa') {
                    abort(404);
                }

                $user->refresh();
                $user->syncSiswaAccountStatus();

                return redirect()
                    ->route('admin.siswa.show', $user)
                    ->with('success', 'Status akun siswa berhasil disinkronkan dari biodata.');
            }

            public function pengajar()
            {
                $activeTingkat = request()->get('tingkat', 'all');
                $activeTingkat = in_array((string) $activeTingkat, ['all', '10', '11', '12'], true) ? (string) $activeTingkat : 'all';

                foreach ($this->allowedSubjects() as $subjectName) {
                    MataPelajaran::firstOrCreate(['nama_mapel' => $subjectName]);
                }

                $pengajarList = Pengajar::with(['user', 'mataPelajaran'])
                    ->when($activeTingkat !== 'all', function ($query) use ($activeTingkat) {
                        $query->where('tingkat', $activeTingkat);
                    })
                    ->orderByRaw("FIELD(status, 'pending', 'accepted', 'rejected')")
                    ->orderByDesc('created_at')
                    ->get();
                $mataPelajaranList = MataPelajaran::whereIn('nama_mapel', $this->allowedSubjects())
                    ->orderBy('nama_mapel')
                    ->get();

                $pengajarStats = [
                    'accepted' => Pengajar::where('status', 'accepted')->count(),
                    'pending' => Pengajar::where('status', 'pending')->count(),
                    'rejected' => Pengajar::where('status', 'rejected')->count(),
                ];

                return view('admin_pengajar', compact('pengajarList', 'pengajarStats', 'mataPelajaranList', 'activeTingkat'));
            }

            public function pengajarUpdateAssignment(Request $request, Pengajar $pengajar)
            {
                $data = $request->validate([
                    'mata_pelajaran_id' => 'required|exists:mata_pelajaran,id',
                    'tingkat' => 'required|in:10,11,12',
                ]);

                $exists = Pengajar::where('mata_pelajaran_id', $data['mata_pelajaran_id'])
                    ->where('tingkat', $data['tingkat'])
                    ->where('status', 'accepted')
                    ->where('id', '!=', $pengajar->id)
                    ->exists();

                if ($exists && $pengajar->status === 'accepted') {
                    return back()->with('error', 'Mapel dan kelas ini sudah memiliki pengajar aktif lain.');
                }

                $pengajar->update([
                    'mata_pelajaran_id' => $data['mata_pelajaran_id'],
                    'tingkat' => $data['tingkat'],
                ]);

                return back()->with('success', 'Mapel dan kelas pengajar berhasil diperbarui.');
            }

    public function pengajarVerify(Pengajar $pengajar)
    {
        if ($pengajar->status !== 'pending') {
            return back()->with('error', 'Pengajuan sudah diproses.');
        }

        if (!$pengajar->mata_pelajaran_id || !$pengajar->tingkat) {
            return back()->with('error', 'Pengajar belum memiliki mapel atau kelas. Lengkapi data pengajar terlebih dahulu.');
        }

        $user = $pengajar->user;
        if (!$user) {
            return back()->with('error', 'Akun pengajar tidak ditemukan.');
        }

        // cek mapel sudah ada pengajar atau belum
                if ($pengajar->mata_pelajaran_id) {
                    $exists = Pengajar::where('mata_pelajaran_id', $pengajar->mata_pelajaran_id)
                        ->where('tingkat', $pengajar->tingkat)
                        ->where('status', 'accepted')
                        ->where('id', '!=', $pengajar->id)
                        ->exists();

                    if ($exists) {
                        $pengajar->update(['status' => 'rejected']);

                        return back()->with('error', 'Mapel dan kelas ini sudah memiliki pengajar aktif.');
                    }
                }

        // ✅ set status
        $pengajar->update(['status' => 'accepted']);
        $user->update(['is_verified' => true]);

        // ✅ EMAIL SEDERHANA (yang kamu minta)
        Mail::raw(
            'Halo, pengajuan Anda sebagai pengajar telah disetujui. Silakan login dan lengkapi akun Anda.',
            function ($message) use ($user) {
                $message->to($user->email)
                        ->subject('Pengajuan Pengajar Disetujui')
                        ->from('jatimprivatestay@gmail.com', 'JatimPrivateStay');
            }
        );

        // ✅ tetap kirim email set password (yang sudah ada)
        $this->sendPengajarSetPasswordEmail($user);

        // ✅ notifikasi database
        $user->notify(new SimpleDatabaseNotification(
            'Pengajuan Disetujui',
            'Selamat! Pengajuan Anda disetujui. Silakan cek email untuk membuat password.'
        ));

        return back()->with('success', 'Pengajar disetujui dan email dikirim.');
    }

            public function pengajarReject(Pengajar $pengajar)
            {
                if ($pengajar->status !== 'pending') {
                    return back()->with('error', 'Pengajuan sudah diproses.');
                }
                $pengajar->update(['status' => 'rejected']);

                if ($pengajar->user_id) {
                    $pengajar->user?->notify(new SimpleDatabaseNotification(
                        'Pengajuan Ditolak',
                        'Pengajuan pengajar Anda ditolak. Silakan hubungi admin untuk informasi lebih lanjut.'
                    ));
                }

                return back()->with('success', 'Pengajuan pengajar ditolak.');
            }

            public function pengajarResendEmail(Pengajar $pengajar)
            {
                if ($pengajar->status !== 'accepted' || !$pengajar->user_id) {
                    return back()->with('error', 'Email hanya bisa dikirim ulang untuk pengajar yang sudah disetujui.');
                }

                $user = User::find($pengajar->user_id);
                if (!$user) {
                    return back()->with('error', 'Akun pengajar tidak ditemukan.');
                }

                $this->sendPengajarSetPasswordEmail($user);
                $user->notify(new SimpleDatabaseNotification(
                    'Email Dikirim Ulang',
                    'Email set password telah dikirim ulang oleh admin.'
                ));

                return back()->with('success', 'Email set password berhasil dikirim ulang.');
            }

            private function sendPengajarSetPasswordEmail(User $user): void
            {
                $token = Password::broker()->createToken($user);
                $signedUrl = URL::temporarySignedRoute(
                    'pengajar.password.set',
                    now()->addMinutes(60),
                    ['token' => $token, 'email' => $user->email]
                );

                Mail::to($user->email)->send(new PengajarSetPasswordMail(
                    name: $user->name,
                    email: $user->email,
                    url: $signedUrl
                ));
            }

            public function mapel()
            {
                $activeTingkat = request()->get('tingkat', '10');
                $activeTingkat = in_array((string) $activeTingkat, ['10', '11', '12'], true) ? (string) $activeTingkat : '10';

                $mapelRows = collect();

                foreach (['10', '11', '12'] as $tingkat) {
                    foreach ($this->allowedSubjects() as $mapel) {
                        $mapelRows->push([
                            'mapel' => $mapel,
                            'tingkat' => $tingkat,
                            'pengajar' => '-',
                            'status' => 'Tidak Aktif',
                            'status_class' => 'red',
                        ]);
                    }
                }

                $acceptedPengajar = Pengajar::with(['user', 'mataPelajaran'])
                    ->where('status', 'accepted')
                    ->whereIn('tingkat', ['10', '11', '12'])
                    ->get();

                foreach ($acceptedPengajar as $pengajar) {
                    $mapelName = $pengajar->mataPelajaran?->nama_mapel;
                    $tingkat = (string) ($pengajar->tingkat ?? '');

                    if (!$mapelName || !in_array($tingkat, ['10', '11', '12'], true)) {
                        continue;
                    }

                    $index = $mapelRows->search(function ($row) use ($mapelName, $tingkat) {
                        return ($row['mapel'] ?? null) === $mapelName
                            && (string) ($row['tingkat'] ?? '') === $tingkat;
                    });

                    $activeRow = [
                        'mapel' => $mapelName,
                        'tingkat' => $tingkat,
                        'pengajar' => $pengajar->user?->name ?? '-',
                        'status' => 'Aktif',
                        'status_class' => 'green',
                    ];

                    if ($index !== false) {
                        $mapelRows->put($index, $activeRow);
                    } else {
                        $mapelRows->push($activeRow);
                    }
                }

                $mapelList = $mapelRows
                    ->sortBy([
                        ['tingkat', 'asc'],
                        ['mapel', 'asc'],
                    ])
                    ->values()
                    ->all();

                return view('admin_mapel', compact('activeTingkat', 'mapelList'));
            }

            public function kelasJadwal()
            {
                $activeTingkat = request()->get('tingkat', 'all');
                $activeTingkat = in_array((string) $activeTingkat, ['all', '10', '11', '12'], true) ? (string) $activeTingkat : 'all';
                $viewMode = request()->get('view', 'near');
                $viewMode = in_array((string) $viewMode, ['near', 'all'], true) ? (string) $viewMode : 'near';
                $bulanParam = request()->get('bulan', Carbon::now()->format('Y-m'));
                try {
                    $month = Carbon::createFromFormat('Y-m', $bulanParam)->startOfMonth();
                } catch (\Exception $e) {
                    $bulanParam = Carbon::now()->format('Y-m');
                    $month = Carbon::now()->startOfMonth();
                }

                app(MonthlyScheduleService::class)->ensureMonthGenerated($month);

                $jadwalRows = $this->fetchJadwalBulananRows();
                $jadwalList = $jadwalRows->filter(function ($row) use ($month) {
                    $date = $row->tanggal ? Carbon::parse($row->tanggal) : null;
                    return $date && $date->isSameMonth($month);
                })->map(function ($row) {
                    $jamMulai = $row->jam_mulai ? substr((string) $row->jam_mulai, 0, 5) : '';
                    $jamSelesai = $row->jam_selesai ? substr((string) $row->jam_selesai, 0, 5) : '';
                    $tingkat = $this->parseTingkatFromNamaKelas($row->nama_kelas);
                    $date1 = $row->tanggal ? Carbon::parse($row->tanggal) : null;
                    $date2 = $date1 ? $date1->copy()->addDays(7) : null;

                    return [
                        'mapel' => $row->mapel,
                        'tingkat' => $tingkat ?? '-',
                        'pengajar' => $row->pengajar ?? 'Pengajar',
                        'pertemuan' => [
                            [
                                'hari' => $date1 ? $date1->translatedFormat('l') : '-',
                                'tanggal' => $date1 ? $date1->translatedFormat('d F Y') : '-',
                                'jam' => trim($jamMulai . ' - ' . $jamSelesai),
                            ],
                            [
                                'hari' => $date2 ? $date2->translatedFormat('l') : '-',
                                'tanggal' => $date2 ? $date2->translatedFormat('d F Y') : '-',
                                'jam' => trim($jamMulai . ' - ' . $jamSelesai),
                            ],
                        ],
                    ];
                })->all();

                if ($activeTingkat !== 'all') {
                    $jadwalList = array_values(array_filter($jadwalList, function ($row) use ($activeTingkat) {
                        return $row['tingkat'] === $activeTingkat;
                    }));
                }

                if ($viewMode === 'near') {
                    $jadwalList = array_slice($jadwalList, 0, 4);
                }

                return view('admin_kelas_jadwal', compact('activeTingkat', 'viewMode', 'jadwalList', 'bulanParam'));
            }

            public function generateMonthlySchedule(Request $request)
            {
                $bulanParam = $request->input('bulan', Carbon::now()->format('Y-m'));
                try {
                    $month = Carbon::createFromFormat('Y-m', $bulanParam)->startOfMonth();
                } catch (\Exception $e) {
                    $bulanParam = Carbon::now()->format('Y-m');
                    $month = Carbon::now()->startOfMonth();
                }

                app(MonthlyScheduleService::class)->ensureMonthGenerated($month);

                $pengajarUserIds = DB::table('kelas as k')
                    ->join('pengajar as p', 'k.pengajar_id', '=', 'p.id')
                    ->where('p.status', 'accepted')
                    ->pluck('p.user_id')
                    ->unique();

                foreach ($pengajarUserIds as $userId) {
                    User::find($userId)?->notify(new SimpleDatabaseNotification(
                        'Jadwal Baru',
                        'Jadwal bulan ' . $month->translatedFormat('F Y') . ' telah dibuat.',
                        route('pengajar.jadwal'),
                        'Lihat Jadwal'
                    ));
                }

                $siswaUserIds = DB::table('kelas_siswa as ks')
                    ->join('siswa as s', 'ks.siswa_id', '=', 's.id')
                    ->pluck('s.user_id')
                    ->unique();

                foreach ($siswaUserIds as $userId) {
                    User::find($userId)?->notify(new SimpleDatabaseNotification(
                        'Jadwal Baru',
                        'Jadwal belajar bulan ' . $month->translatedFormat('F Y') . ' telah tersedia.',
                        route('siswa.jadwal'),
                        'Lihat Jadwal'
                    ));
                }

                return back()->with('success', 'Jadwal bulan ' . $month->translatedFormat('F Y') . ' berhasil digenerate.');
            }

            public function pembayaran(Request $request)
            {
                $keyword = trim((string) $request->query('q', ''));
                $now = Carbon::now();
                $startOfMonth = $now->copy()->startOfMonth();
                $endOfMonth = $now->copy()->endOfMonth();

                $totalBulanIni = Pembayaran::whereBetween('tanggal_bayar', [$startOfMonth, $endOfMonth])
                    ->sum('nominal');
                $totalBulanIniLabel = 'Rp ' . number_format((int) $totalBulanIni, 0, ',', '.');

                $countBerhasil = Pembayaran::where('status', 'berhasil')->count();
                $countPending = Pembayaran::where('status', 'pending')->count();
                $countDitolak = Pembayaran::where('status', 'ditolak')->count();

                $ringkasan = [
                    ['label' => 'Total Bulan Ini', 'value' => $totalBulanIniLabel],
                    ['label' => 'Pembayaran Berhasil', 'value' => (string) $countBerhasil],
                    ['label' => 'Pembayaran Pending', 'value' => (string) $countPending],
                    ['label' => 'Pembayaran Ditolak', 'value' => (string) $countDitolak],
                ];

                $pembayaranList = Pembayaran::with(['siswa.user', 'kelas'])
                    ->when($keyword !== '', function ($query) use ($keyword) {
                        $query->where(function ($sub) use ($keyword) {
                            $sub->where('status', 'like', '%' . $keyword . '%')
                                ->orWhere('metode', 'like', '%' . $keyword . '%')
                                ->orWhereHas('siswa.user', function ($userQuery) use ($keyword) {
                                    $userQuery->where('name', 'like', '%' . $keyword . '%')
                                        ->orWhere('email', 'like', '%' . $keyword . '%')
                                        ->orWhere('nis', 'like', '%' . $keyword . '%')
                                        ->orWhere('tingkat', 'like', '%' . $keyword . '%');
                                });
                        });
                    })
                    ->orderBy('tanggal_bayar', 'desc')
                    ->orderBy('created_at', 'desc')
                    ->get()
                    ->map(function (Pembayaran $item) {
                        $user = $item->siswa?->user;
                        $tanggal = $item->tanggal_bayar ?: $item->created_at;
                        $tingkat = '-';

                        if (!empty($item->kelas?->nama_kelas) && preg_match('/(?:kelas\\s*)?(10|11|12)/i', (string) $item->kelas->nama_kelas, $matches)) {
                            $tingkat = $matches[1];
                        } elseif (!empty($user?->tingkat)) {
                            $tingkat = (string) $user->tingkat;
                        }

                        return [
                            'id' => $item->id,
                            'siswa' => $user?->name ?? 'Siswa',
                            'nis' => $user?->nis ?? '-',
                            'tingkat' => $tingkat,
                            'tanggal' => $tanggal ? $tanggal->isoFormat('D MMMM YYYY') : '-',
                            'nominal' => 'Rp ' . number_format((int) ($item->nominal ?? 0), 0, ',', '.'),
                            'metode' => $item->metode ?? '-',
                            'status' => $item->status ?? 'pending',
                            'bukti_transfer' => $item->bukti_transfer,
                        ];
                    })
                    ->all();

                $rangeStart = $now->copy()->subMonths(5)->startOfMonth();
                $rangeEnd = $now->copy()->endOfMonth();

                $rawMonthly = DB::table('pembayaran')
                    ->selectRaw("DATE_FORMAT(COALESCE(tanggal_bayar, created_at), '%Y-%m') as ym")
                    ->selectRaw("SUM(CASE WHEN status = 'berhasil' THEN 1 ELSE 0 END) as berhasil_count")
                    ->selectRaw("SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_count")
                    ->selectRaw("SUM(CASE WHEN status = 'ditolak' THEN 1 ELSE 0 END) as ditolak_count")
                    ->selectRaw("SUM(COALESCE(nominal, 0)) as total_nominal")
                    ->selectRaw("SUM(CASE WHEN status = 'berhasil' THEN COALESCE(nominal, 0) ELSE 0 END) as berhasil_nominal")
                    ->selectRaw("SUM(CASE WHEN status = 'pending' THEN COALESCE(nominal, 0) ELSE 0 END) as pending_nominal")
                    ->selectRaw("SUM(CASE WHEN status = 'ditolak' THEN COALESCE(nominal, 0) ELSE 0 END) as ditolak_nominal")
                    ->selectRaw("COUNT(*) as total_count")
                    ->whereBetween(DB::raw('COALESCE(tanggal_bayar, created_at)'), [$rangeStart, $rangeEnd])
                    ->groupBy('ym')
                    ->orderBy('ym')
                    ->get()
                    ->keyBy('ym');

                $monthlyRecap = [];
                $chartLabels = [];
                $chartTotals = [];
                $chartBerhasil = [];
                $chartPending = [];
                $chartDitolak = [];

                for ($i = 5; $i >= 0; $i--) {
                    $month = $now->copy()->subMonths($i)->startOfMonth();
                    $key = $month->format('Y-m');
                    $row = $rawMonthly->get($key);

                    $totalNominal = (int) ($row->total_nominal ?? 0);
                    $berhasilNominal = (int) ($row->berhasil_nominal ?? 0);
                    $pendingNominal = (int) ($row->pending_nominal ?? 0);
                    $ditolakNominal = (int) ($row->ditolak_nominal ?? 0);
                    $berhasilCount = (int) ($row->berhasil_count ?? 0);
                    $pendingCount = (int) ($row->pending_count ?? 0);
                    $ditolakCount = (int) ($row->ditolak_count ?? 0);
                    $totalCount = (int) ($row->total_count ?? 0);

                    $monthlyRecap[] = [
                        'bulan' => $month->translatedFormat('F Y'),
                        'total' => $totalNominal,
                        'total_label' => 'Rp ' . number_format($totalNominal, 0, ',', '.'),
                        'berhasil' => $berhasilCount,
                        'pending' => $pendingCount,
                        'ditolak' => $ditolakCount,
                        'jumlah' => $totalCount,
                    ];

                    $chartLabels[] = $month->translatedFormat('M Y');
                    $chartTotals[] = $totalNominal;
                    $chartBerhasil[] = $berhasilNominal;
                    $chartPending[] = $pendingNominal;
                    $chartDitolak[] = $ditolakNominal;
                }

                $chartData = [
                    'labels' => $chartLabels,
                    'totals' => $chartTotals,
                    'berhasil' => $chartBerhasil,
                    'pending' => $chartPending,
                    'ditolak' => $chartDitolak,
                ];

                $rekapBulan = request()->get('rekap_bulan', $now->format('Y-m'));
                $rekapRows = DB::table('pembayaran as p')
                    ->join('siswa as s', 'p.siswa_id', '=', 's.id')
                    ->join('users as u', 's.user_id', '=', 'u.id')
                    ->selectRaw("u.name as nama_siswa")
                    ->selectRaw("DATE_FORMAT(COALESCE(p.tanggal_bayar, p.created_at), '%Y-%m') as bulan")
                    ->selectRaw("SUM(COALESCE(p.nominal, 0)) as total")
                    ->selectRaw("SUM(CASE WHEN p.status = 'berhasil' THEN 1 ELSE 0 END) as berhasil_count")
                    ->selectRaw("SUM(CASE WHEN p.status = 'pending' THEN 1 ELSE 0 END) as pending_count")
                    ->selectRaw("SUM(CASE WHEN p.status = 'ditolak' THEN 1 ELSE 0 END) as ditolak_count")
                    ->when($rekapBulan, function ($query) use ($rekapBulan) {
                        return $query->whereRaw("DATE_FORMAT(COALESCE(p.tanggal_bayar, p.created_at), '%Y-%m') = ?", [$rekapBulan]);
                    })
                    ->groupBy('nama_siswa', 'bulan')
                    ->orderBy('nama_siswa')
                    ->get();

                $rekapList = $rekapRows->map(function ($row) {
                    $status = 'ditolak';
                    if ((int) $row->berhasil_count > 0) {
                        $status = 'berhasil';
                    } elseif ((int) $row->pending_count > 0) {
                        $status = 'pending';
                    } elseif ((int) $row->ditolak_count > 0) {
                        $status = 'ditolak';
                    }
                    try {
                        $bulanLabel = Carbon::createFromFormat('Y-m', $row->bulan)->translatedFormat('F Y');
                    } catch (\Exception $e) {
                        $bulanLabel = $row->bulan;
                    }
                    return [
                        'nama_siswa' => $row->nama_siswa,
                        'bulan' => $bulanLabel,
                        'status' => $status,
                        'total' => (int) $row->total,
                        'total_label' => 'Rp ' . number_format((int) $row->total, 0, ',', '.'),
                    ];
                })->all();

                return view('admin_pembayaran', compact('ringkasan', 'pembayaranList', 'monthlyRecap', 'chartData', 'rekapList', 'rekapBulan', 'keyword'));
            }

            public function approve(Pembayaran $pembayaran)
            {
                $startDate = $pembayaran->tanggal_bayar
                    ? Carbon::parse($pembayaran->tanggal_bayar)->startOfDay()
                    : Carbon::now()->startOfDay();
                $expiredAt = $startDate->copy()->addMonthNoOverflow();

                $pembayaran->update([
                    'status' => 'berhasil',
                    'start_date' => $startDate->toDateString(),
                    'expired_at' => $expiredAt->toDateString(),
                    'tanggal_bayar' => $startDate->toDateString(),
                ]);

                $user = $pembayaran->siswa?->user;
                if ($user) {
                    $user->update([
                        'status' => 'aktif',
                        'expired_at' => $expiredAt->toDateString(),
                        'subscription_status' => 'aktif',
                        'subscription_expired_at' => $expiredAt->toDateString(),
                    ]);

                    $user->notify(new SimpleDatabaseNotification(
                        'Pembayaran Diterima',
                        'Pembayaran Anda telah diverifikasi. Akses aktif sampai ' . $expiredAt->translatedFormat('d F Y') . '.',
                        route('siswa.pembayaran'),
                        'Lihat Pembayaran'
                    ));
                }
                return back();
            }

            public function reject(Pembayaran $pembayaran)
            {
                $pembayaran->update([
                    'status' => 'ditolak',
                ]);

                $user = $pembayaran->siswa?->user;
                if ($user) {
                    $user->notify(new SimpleDatabaseNotification(
                        'Pembayaran Ditolak',
                        'Bukti pembayaran Anda ditolak. Silakan upload ulang bukti pembayaran yang valid.',
                        route('siswa.pembayaran'),
                        'Upload Ulang'
                    ));
                }

                return back()->with('success', 'Pembayaran ditolak.');
            }

            public function show(Pembayaran $pembayaran)
            {
                return view('admin_pembayaran_show', compact('pembayaran'));
            }

            public function pembayaranRekapPdf()
            {
                $now = Carbon::now();
                $rekapBulan = request()->get('rekap_bulan', $now->format('Y-m'));

                $rekapRows = DB::table('pembayaran as p')
                    ->join('siswa as s', 'p.siswa_id', '=', 's.id')
                    ->join('users as u', 's.user_id', '=', 'u.id')
                    ->selectRaw("u.name as nama_siswa")
                    ->selectRaw("DATE_FORMAT(COALESCE(p.tanggal_bayar, p.created_at), '%Y-%m') as bulan")
                    ->selectRaw("SUM(COALESCE(p.nominal, 0)) as total")
                    ->selectRaw("SUM(CASE WHEN p.status = 'berhasil' THEN 1 ELSE 0 END) as berhasil_count")
                    ->selectRaw("SUM(CASE WHEN p.status = 'pending' THEN 1 ELSE 0 END) as pending_count")
                    ->selectRaw("SUM(CASE WHEN p.status = 'ditolak' THEN 1 ELSE 0 END) as ditolak_count")
                    ->when($rekapBulan, function ($query) use ($rekapBulan) {
                        return $query->whereRaw("DATE_FORMAT(COALESCE(p.tanggal_bayar, p.created_at), '%Y-%m') = ?", [$rekapBulan]);
                    })
                    ->groupBy('nama_siswa', 'bulan')
                    ->orderBy('nama_siswa')
                    ->get();

                $rekapList = $rekapRows->map(function ($row) {
                    $status = 'ditolak';
                    if ((int) $row->berhasil_count > 0) {
                        $status = 'berhasil';
                    } elseif ((int) $row->pending_count > 0) {
                        $status = 'pending';
                    } elseif ((int) $row->ditolak_count > 0) {
                        $status = 'ditolak';
                    }
                    try {
                        $bulanLabel = Carbon::createFromFormat('Y-m', $row->bulan)->translatedFormat('F Y');
                    } catch (\Exception $e) {
                        $bulanLabel = $row->bulan;
                    }

                    return [
                        'nama_siswa' => $row->nama_siswa,
                        'bulan' => $bulanLabel,
                        'status' => $status,
                        'total_label' => 'Rp ' . number_format((int) $row->total, 0, ',', '.'),
                    ];
                })->all();

                $title = 'Rekap Pembayaran ' . $rekapBulan;
                $pdf = Pdf::loadView('admin_pembayaran_rekap_pdf', compact('rekapList', 'title', 'rekapBulan'));

                return $pdf->download('rekap-pembayaran-' . $rekapBulan . '.pdf');
            }

            public function pengajarCv(Pengajar $pengajar)
            {
                $pengajar->load(['user', 'mataPelajaran']);

                $pdf = Pdf::loadView('admin_pengajar_cv', [
                    'pengajar' => $pengajar,
                ]);

                $name = $pengajar->user?->name ? str_replace(' ', '-', strtolower($pengajar->user->name)) : 'pengajar';
                return $pdf->download('cv-' . $name . '.pdf');
            }
        }
