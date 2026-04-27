<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Models\Siswa;
use App\Models\Pembayaran;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Services\MonthlyScheduleService;
use App\Notifications\SimpleDatabaseNotification;
use App\Models\User;
use Illuminate\Http\RedirectResponse;

class SiswaController extends Controller
{
    private function allowedStudentMapel(): array
    {
        return [
            'Bahasa Indonesia',
            'Bahasa Inggris',
            'IPA',
            'IPS',
            'Matematika',
        ];
    }

    private function canonicalStudentMapel(?string $mapel): ?string
    {
        $mapel = trim((string) $mapel);
        if ($mapel === '') {
            return null;
        }

        if (in_array($mapel, ['Matematika Dasar', 'Matematika Tingkat Lanjut'], true)) {
            return 'Matematika';
        }

        return $mapel;
    }

    private function getRegularMapelList(): array
    {
        return $this->allowedStudentMapel();
    }

    private function getRegularMapelFromDb(): array
    {
        $allowed = $this->allowedStudentMapel();

        $mapel = DB::table('mata_pelajaran')
            ->orderBy('nama_mapel')
            ->pluck('nama_mapel')
            ->map(fn ($name) => $this->canonicalStudentMapel($name))
            ->filter(fn ($name) => $name && in_array($name, $allowed, true))
            ->unique()
            ->values()
            ->all();

        return count($mapel) > 0 ? $mapel : $this->getRegularMapelList();
    }

    private function getNextDateForDay(string $hari): Carbon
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

    private function extractTingkatFromNamaKelas(?string $namaKelas): ?string
    {
        if (!$namaKelas) {
            return null;
        }

        if (preg_match('/(?:kelas\\s*)?(10|11|12)/i', $namaKelas, $matches)) {
            return $matches[1];
        }

        return null;
    }

    private function resolveKelasIdForSiswa(Siswa $siswa, ?User $user): ?int
    {
        $kelasId = DB::table('kelas_siswa')
            ->where('siswa_id', $siswa->id)
            ->orderByDesc('id')
            ->value('kelas_id');

        if ($kelasId) {
            return (int) $kelasId;
        }

        $tingkat = $user?->tingkat ? trim((string) $user->tingkat) : null;
        if (!$tingkat || !in_array($tingkat, ['10', '11', '12'], true)) {
            return null;
        }

        $kelasId = DB::table('kelas')
            ->where(function ($query) use ($tingkat) {
                $query->where('nama_kelas', 'like', 'Kelas ' . $tingkat . '%')
                    ->orWhere('nama_kelas', 'like', '% ' . $tingkat . '%')
                    ->orWhere('nama_kelas', 'like', '%' . $tingkat . '%');
            })
            ->orderBy('id')
            ->value('id');

        if (!$kelasId) {
            return null;
        }

        DB::table('kelas_siswa')->insert([
            'kelas_id' => $kelasId,
            'siswa_id' => $siswa->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return (int) $kelasId;
    }

    private function ensureMonthlySchedule(Carbon $month): void
    {
        app(MonthlyScheduleService::class)->ensureMonthGenerated($month);
    }

    private function fetchMonthlyJadwalFromDb(?Siswa $siswa, array $mapelList, Carbon $month): array
    {
        $this->ensureMonthlySchedule($month);

        $start = $month->copy()->startOfMonth();
        $end = $month->copy()->endOfMonth();

        $kelasIds = collect();
        if ($siswa) {
            $kelasIds = DB::table('kelas_siswa')
                ->where('siswa_id', $siswa->id)
                ->pluck('kelas_id');
        }

        $query = DB::table('jadwal_bulanan as jb')
            ->join('kelas as k', 'jb.kelas_id', '=', 'k.id')
            ->join('mata_pelajaran as m', 'k.mata_pelajaran_id', '=', 'm.id')
            ->leftJoin('pengajar as p', 'k.pengajar_id', '=', 'p.id')
            ->leftJoin('users as u', 'p.user_id', '=', 'u.id')
            ->select(
                'm.nama_mapel as mapel',
                'jb.tanggal',
                'jb.jam_mulai',
                'jb.jam_selesai',
                'u.name as pengajar'
            )
            ->whereBetween('jb.tanggal', [$start->toDateString(), $end->toDateString()]);

        if ($kelasIds->count() > 0) {
            $query->whereIn('k.id', $kelasIds->all());
        } elseif (count($mapelList) > 0) {
            $query->whereIn('m.nama_mapel', $mapelList);
        }

        $jadwalRows = $query
            ->orderBy('m.nama_mapel')
            ->orderBy('jb.tanggal')
            ->orderBy('jb.jam_mulai')
            ->get();

        if ($jadwalRows->isEmpty()) {
            return [];
        }

        return $jadwalRows
            ->groupBy('mapel')
            ->map(function ($items) {
                $items = $items->values();
                $pengajar = $items->first()?->pengajar ?: 'Pengajar';

                $meetings = [];
                foreach ($items->take(2) as $row) {
                    $tanggal = $row->tanggal ? Carbon::parse($row->tanggal) : null;
                    $jamMulai = $row->jam_mulai ? substr((string) $row->jam_mulai, 0, 5) : '';
                    $jamSelesai = $row->jam_selesai ? substr((string) $row->jam_selesai, 0, 5) : '';
                    $jamLabel = trim($jamMulai . ' - ' . $jamSelesai);
                    $label = $tanggal
                        ? $tanggal->isoFormat('dddd') . ', ' . $tanggal->isoFormat('D MMMM YYYY') . ', ' . $jamLabel
                        : '-';

                    $meetings[] = [
                        'date' => $tanggal,
                        'label' => $label,
                        'jam_mulai' => $jamMulai,
                        'jam_selesai' => $jamSelesai,
                        'jam_range' => $jamLabel,
                    ];
                }

                while (count($meetings) < 2) {
                    $meetings[] = [
                        'date' => null,
                        'label' => '-',
                        'jam_mulai' => '',
                        'jam_selesai' => '',
                        'jam_range' => '',
                    ];
                }

                return [
                    'mapel' => $items->first()?->mapel ?? 'Mapel',
                    'status' => 'Akan Datang',
                    'status_class' => 'yellow',
                    'pertemuan' => [
                        $meetings[0]['label'],
                        $meetings[1]['label'],
                    ],
                    'jam' => $meetings[0]['jam_range'] ?: $meetings[1]['jam_range'],
                    'pengajar' => $pengajar,
                    'date_obj_1' => $meetings[0]['date'],
                    'date_obj_2' => $meetings[1]['date'],
                    'tanggal_label_1' => $meetings[0]['date'] ? $meetings[0]['date']->isoFormat('D MMMM YYYY') : '-',
                    'tanggal_label_2' => $meetings[1]['date'] ? $meetings[1]['date']->isoFormat('D MMMM YYYY') : '-',
                    'tanggal_angka_1' => $meetings[0]['date'] ? $meetings[0]['date']->format('d') : '-',
                    'tanggal_angka_2' => $meetings[1]['date'] ? $meetings[1]['date']->format('d') : '-',
                    'hari_label_1' => $meetings[0]['date'] ? $meetings[0]['date']->isoFormat('dddd') : '-',
                    'hari_label_2' => $meetings[1]['date'] ? $meetings[1]['date']->isoFormat('dddd') : '-',
                    'jam_mulai_1' => $meetings[0]['jam_mulai'],
                    'jam_mulai_2' => $meetings[1]['jam_mulai'],
                    'jam_selesai_1' => $meetings[0]['jam_selesai'],
                    'jam_selesai_2' => $meetings[1]['jam_selesai'],
                    'jam_range_1' => $meetings[0]['jam_range'],
                    'jam_range_2' => $meetings[1]['jam_range'],
                    'zoom_link_1' => 'https://zoom.us/j/12345678901?pwd=ABCDE1',
                    'zoom_link_2' => 'https://zoom.us/j/10987654321?pwd=ABCDE2',
                    'pertemuan_status_1' => 'Akan Datang',
                    'pertemuan_status_2' => 'Akan Datang',
                    'pertemuan_status_class_1' => 'yellow',
                    'pertemuan_status_class_2' => 'yellow',
                ];
            })
            ->values()
            ->all();
    }

    private function applyStatusByDate(array $jadwalKelas, Carbon $today): array
    {
        return array_map(function (array $item) use ($today) {
            $date1 = $item['date_obj_1'] ?? null;
            $date2 = $item['date_obj_2'] ?? null;

            $meetingStatus = function (?Carbon $date) use ($today) {
                if (!$date) {
                    return ['Akan Datang', 'yellow'];
                }

                if ($date->isSameDay($today)) {
                    return ['Aktif', 'green'];
                }

                if ($date->isBefore($today)) {
                    return ['Selesai', 'gray'];
                }

                return ['Akan Datang', 'yellow'];
            };

            [$status1, $class1] = $meetingStatus($date1);
            [$status2, $class2] = $meetingStatus($date2);

            $item['pertemuan_status_1'] = $status1;
            $item['pertemuan_status_2'] = $status2;
            $item['pertemuan_status_class_1'] = $class1;
            $item['pertemuan_status_class_2'] = $class2;

            $isToday = ($date1 instanceof Carbon && $date1->isSameDay($today))
                || ($date2 instanceof Carbon && $date2->isSameDay($today));

            $isFinished = false;
            if ($date1 instanceof Carbon && $date2 instanceof Carbon) {
                $latest = $date1->greaterThan($date2) ? $date1 : $date2;
                $isFinished = $latest->isBefore($today);
            }

            if ($isToday) {
                $item['status'] = 'Aktif';
                $item['status_class'] = 'green';
            } elseif ($isFinished) {
                $item['status'] = 'Selesai';
                $item['status_class'] = 'gray';
            } else {
                $item['status'] = 'Akan Datang';
                $item['status_class'] = 'yellow';
            }

            return $item;
        }, $jadwalKelas);
    }

    private function buildUpcomingItems(array $jadwalKelas, Carbon $today, int $limit = 4): array
    {
        $items = [];
        foreach ($jadwalKelas as $item) {
            $date1 = $item['date_obj_1'] ?? null;
            $date2 = $item['date_obj_2'] ?? null;
            $jam1 = $item['jam_range_1'] ?? $item['jam'];
            $jam2 = $item['jam_range_2'] ?? $item['jam'];

            if ($date1 instanceof Carbon) {
                $items[] = [
                    'mapel' => $item['mapel'],
                    'tanggal' => $date1->isoFormat('D MMMM YYYY'),
                    'jam' => trim(explode(' - ', $jam1)[0]),
                    'tanggal_angka' => $date1->format('d'),
                    'date_obj' => $date1,
                ];
            }
            if ($date2 instanceof Carbon) {
                $items[] = [
                    'mapel' => $item['mapel'],
                    'tanggal' => $date2->isoFormat('D MMMM YYYY'),
                    'jam' => trim(explode(' - ', $jam2)[0]),
                    'tanggal_angka' => $date2->format('d'),
                    'date_obj' => $date2,
                ];
            }
        }

        usort($items, function ($a, $b) {
            return ($a['date_obj']?->timestamp ?? 0) <=> ($b['date_obj']?->timestamp ?? 0);
        });

        $filtered = array_values(array_filter($items, function ($item) use ($today) {
            return ($item['date_obj'] ?? $today)->isSameDay($today) || ($item['date_obj'] ?? $today)->isAfter($today);
        }));

        $filtered = array_slice($filtered, 0, $limit);
        $dotColors = ['blue', 'orange', 'green', 'purple'];

        foreach ($filtered as $index => $item) {
            $filtered[$index]['dot_class'] = $dotColors[$index % count($dotColors)];
            unset($filtered[$index]['date_obj']);
        }

        return $filtered;
    }

    private function buildJadwalPreview(array $jadwalKelas, Carbon $today): array
    {
        $previewItems = array_slice($jadwalKelas, 0, 4);
        $jadwalPreview = [];

        foreach ($previewItems as $index => $item) {
            $dayLabel = $item['hari_label_1'] ?? '';
            $dateLabel = $item['tanggal_label_1'] ?? '';
            $timeLabel = $item['jam_mulai_1'] ?? '';

            if (!$dayLabel || !$dateLabel || !$timeLabel) {
                $parts = array_map('trim', explode(',', $item['pertemuan'][0] ?? ''));
                $dayLabel = $dayLabel ?: ($parts[0] ?? '');
                $dateLabel = $dateLabel ?: ($parts[1] ?? '');
                $timeLabel = $timeLabel ?: ($parts[2] ?? ($parts[1] ?? ''));
            }

            $jadwalTampil = trim($dayLabel . ($dateLabel ? ', ' . $dateLabel : ''));

            $jadwalPreview[] = [
                'mapel' => $item['mapel'],
                'pengajar' => $item['pengajar'],
                'jadwal_tampil' => $jadwalTampil ?: ($item['pertemuan'][0] ?? ''),
                'jam' => $timeLabel ?: $item['jam'],
                'status' => $item['status'],
                'status_class' => $item['status_class'],
            ];
        }

        return [
            'preview' => $jadwalPreview,
            'today_count' => count($jadwalPreview),
        ];
    }

    private function buildWeeklyStudyPlan(?Carbon $today = null): array
    {
        $today = $today ?: Carbon::now();
        $todayIsoDay = (int) $today->isoWeekday();
        $completedDates = collect(session('study_schedule_completed', []))
            ->filter(fn ($value) => is_string($value) && $value !== '')
            ->unique()
            ->values();

        $subjectPool = collect([
            ['subject' => 'Matematika', 'slug' => 'matematika', 'material' => 'Latihan konsep inti dan soal bertingkat.'],
            ['subject' => 'Bahasa Indonesia', 'slug' => 'bahasa-indonesia', 'material' => 'Pemahaman teks, struktur, dan latihan menulis.'],
            ['subject' => 'Bahasa Inggris', 'slug' => 'bahasa-inggris', 'material' => 'Vocabulary, reading, dan latihan grammar.'],
            ['subject' => 'IPA', 'slug' => 'ipa', 'material' => 'Review materi sains terpadu dan latihan soal.'],
            ['subject' => 'IPS', 'slug' => 'ips', 'material' => 'Konsep dasar sosial dan studi kasus sederhana.'],
        ])->values();

        $weekSeed = max(((int) $today->copy()->startOfWeek(Carbon::MONDAY)->format('W')) - 1, 0);
        $poolCount = $subjectPool->count();
        $weekdayNames = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'];

        $weeklyBase = collect(range(1, 5))->map(function (int $isoDay) use ($subjectPool, $weekSeed, $poolCount, $weekdayNames) {
            $subject = $subjectPool[($weekSeed + ($isoDay - 1)) % $poolCount];

            return [
                'day' => $weekdayNames[$isoDay - 1],
                'iso_day' => $isoDay,
                'subject' => $subject['subject'],
                'slug' => $subject['slug'],
                'material' => $subject['material'],
                'is_holiday' => false,
            ];
        })->values();

        $weeklyPlan = $weeklyBase
            ->concat([
                [
                    'day' => 'Sabtu',
                    'iso_day' => 6,
                    'subject' => 'Libur',
                    'slug' => null,
                    'material' => 'Libur. Gunakan waktu untuk istirahat atau review ringan.',
                    'is_holiday' => true,
                ],
                [
                    'day' => 'Minggu',
                    'iso_day' => 7,
                    'subject' => 'Libur',
                    'slug' => null,
                    'material' => 'Libur. Siapkan rencana belajar untuk minggu berikutnya.',
                    'is_holiday' => true,
                ],
            ])
            ->map(function (array $item) use ($today, $todayIsoDay, $completedDates) {
            $studyDate = $today->copy()->startOfWeek(Carbon::MONDAY)->addDays($item['iso_day'] - 1);
            $dateKey = $studyDate->toDateString();
            $isCompleted = $completedDates->contains($dateKey);
            $isToday = $item['iso_day'] === $todayIsoDay;
            $isHoliday = (bool) ($item['is_holiday'] ?? false);

            $statusKey = 'locked';
            $statusLabel = 'Belum tersedia';
            $statusIcon = 'bi-lock-fill';

            if ($isHoliday) {
                $statusKey = 'locked';
                $statusLabel = 'Libur';
                $statusIcon = 'bi-calendar-x-fill';
            } elseif ($isCompleted) {
                $statusKey = 'done';
                $statusLabel = 'Selesai';
                $statusIcon = 'bi-check-circle-fill';
            } elseif ($isToday && $item['subject'] !== null) {
                $statusKey = 'today';
                $statusLabel = 'Hari ini';
                $statusIcon = 'bi-hourglass-split';
            }

            return [
                'day' => $item['day'],
                'iso_day' => $item['iso_day'],
                'date_label' => $studyDate->isoFormat('D MMM'),
                'date_key' => $dateKey,
                'subject' => $item['subject'],
                'slug' => $item['slug'],
                'material' => $item['material'],
                'status_key' => $statusKey,
                'status_label' => $statusLabel,
                'status_icon' => $statusIcon,
                'is_today' => $isToday,
                'can_open_material' => !$isHoliday && $item['slug'] !== null && ($isCompleted || $isToday),
                'material_url' => $item['slug'] ? route('materi.type', $item['slug']) : null,
                'can_mark_done' => !$isHoliday && $item['subject'] !== null && $isToday && !$isCompleted,
            ];
        })->values();

        $plannedDays = 1;
        $completedDaysRaw = $weeklyPlan->where('status_key', 'done')->whereNotNull('subject')->count();
        $completedDays = $completedDaysRaw > 0 ? 1 : 0;
        $progressPercent = $completedDays > 0 ? 100 : 0;

        return [
            'weeklyPlan' => $weeklyPlan,
            'plannedDays' => $plannedDays,
            'completedDays' => $completedDays,
            'progressPercent' => $progressPercent,
            'todayLabel' => $today->isoFormat('dddd, D MMMM YYYY'),
        ];
    }

    public function dashboard()
    {
        $user = auth()->user();
        $siswa = $user ? Siswa::where('user_id', $user->id)->first() : null;
        $today = Carbon::now();
        $month = $today->copy();
        $todayLabel = $today->isoFormat('dddd, D MMMM YYYY');

        $mapelList = $this->getRegularMapelFromDb();

        $hasPayment = $user ? $user->hasActiveSubscription() : false;
        $totalMapel = 0;

        $jadwalPreview = [];
        $upcomingItems = [];
        $todayClassCount = 0;
        if ($hasPayment) {
            $jadwalKelas = $this->fetchMonthlyJadwalFromDb($siswa, $mapelList, $month);
            $jadwalKelas = $this->applyStatusByDate($jadwalKelas, $today);
            $totalMapel = count($jadwalKelas);
            $previewData = $this->buildJadwalPreview($jadwalKelas, $today);
            $jadwalPreview = $previewData['preview'];
            $upcomingItems = $this->buildUpcomingItems($jadwalKelas, $today);
            $todayClassCount = count(array_filter($upcomingItems, function ($item) use ($today) {
                return ($item['tanggal'] ?? '') === $today->isoFormat('D MMMM YYYY');
            }));
        }

        $paymentStatusLabel = $hasPayment ? 'Aktif' : 'Nonaktif';
        $paymentStatusClass = $hasPayment ? 'green' : 'yellow';

        $studyData = $this->buildWeeklyStudyPlan($today);
        $weeklyPlanPreview = collect($studyData['weeklyPlan'])
            ->where('is_today', true)
            ->take(1)
            ->values()
            ->all();
        $plannedDays = (int) $studyData['plannedDays'];
        $completedDays = (int) $studyData['completedDays'];
        $progressPercent = (int) $studyData['progressPercent'];

        $kelasLabel = '-';
        if ($user?->tingkat && in_array((string) $user->tingkat, ['10', '11', '12'], true)) {
            $kelasLabel = 'Kelas ' . $user->tingkat;
        } elseif ($siswa) {
            $namaKelas = DB::table('kelas_siswa')
                ->join('kelas', 'kelas_siswa.kelas_id', '=', 'kelas.id')
                ->where('kelas_siswa.siswa_id', $siswa->id)
                ->orderByDesc('kelas_siswa.id')
                ->value('kelas.nama_kelas');

            $tingkatFromKelas = $this->extractTingkatFromNamaKelas($namaKelas);
            $kelasLabel = $tingkatFromKelas ? ('Kelas ' . $tingkatFromKelas) : ($namaKelas ?: '-');
        }

        $pembayaranTerakhir = null;
        if ($siswa) {
            $lastPayment = Pembayaran::where('siswa_id', $siswa->id)
                ->orderBy('tanggal_bayar', 'desc')
                ->orderBy('created_at', 'desc')
                ->first();

            if ($lastPayment) {
                $tanggal = $lastPayment->tanggal_bayar;
                $pembayaranTerakhir = [
                    'tanggal_bayar' => $tanggal ? $tanggal->format('d/m/Y') : '-',
                    'jam_bayar' => $lastPayment->created_at ? $lastPayment->created_at->format('H:i') : '-',
                    'periode' => $tanggal ? $tanggal->format('F Y') : '-',
                    'nominal' => 'Rp ' . number_format((int) $lastPayment->nominal, 0, ',', '.'),
                    'metode' => $lastPayment->metode ?? '-',
                    'status' => $lastPayment->status ?? 'Menunggu',
                ];
            }
        }

        return view('siswa', compact(
            'totalMapel',
            'todayLabel',
            'jadwalPreview',
            'upcomingItems',
            'todayClassCount',
            'pembayaranTerakhir',
            'hasPayment',
            'paymentStatusLabel',
            'paymentStatusClass',
            'kelasLabel',
            'weeklyPlanPreview',
            'plannedDays',
            'completedDays',
            'progressPercent'
        ));
    }

    public function jadwal()
    {
        $today = Carbon::now();
        $user = auth()->user();
        $studyData = $this->buildWeeklyStudyPlan($today);
        $weeklyPlan = $studyData['weeklyPlan'];
        $plannedDays = $studyData['plannedDays'];
        $completedDays = $studyData['completedDays'];
        $progressPercent = $studyData['progressPercent'];

        return view('siswa_jadwal', [
            'user' => $user,
            'weeklyPlan' => $weeklyPlan,
            'plannedDays' => $plannedDays,
            'completedDays' => $completedDays,
            'progressPercent' => $progressPercent,
            'todayLabel' => $studyData['todayLabel'],
        ]);
    }

    public function completeJadwalBelajar(Request $request, string $date): RedirectResponse
    {
        try {
            $parsedDate = Carbon::createFromFormat('Y-m-d', $date);
        } catch (\Throwable $th) {
            return back()->with('error', 'Tanggal jadwal tidak valid.');
        }
        if (!$parsedDate instanceof Carbon) {
            return back()->with('error', 'Tanggal jadwal tidak valid.');
        }

        $today = Carbon::now();
        $weekStart = $today->copy()->startOfWeek(Carbon::MONDAY);
        $weekEnd = $today->copy()->endOfWeek(Carbon::SUNDAY);

        if ($parsedDate->lt($weekStart) || $parsedDate->gt($weekEnd)) {
            return back()->with('error', 'Jadwal yang bisa ditandai hanya minggu berjalan.');
        }

        $completed = collect(session('study_schedule_completed', []))
            ->push($parsedDate->toDateString())
            ->unique()
            ->values()
            ->all();

        session(['study_schedule_completed' => $completed]);

        return back()->with('success', 'Jadwal belajar berhasil ditandai selesai.');
    }

    public function pembayaran()
    {
        $user = auth()->user();
        $siswa = $user ? Siswa::where('user_id', $user->id)->first() : null;

        $paymentPlan = [
            'nominal' => 30000,
            'nominal_label' => 'Rp 30.000',
            'note' => 'Biaya langganan tetap Rp 30.000 per bulan.',
        ];

        $riwayatPembayaran = collect();
        if ($siswa) {
            $riwayatPembayaran = Pembayaran::with('kelas')
                ->where('siswa_id', $siswa->id)
                ->orderBy('tanggal_bayar', 'desc')
                ->orderBy('created_at', 'desc')
                ->get()
                ->map(function (Pembayaran $item) use ($user) {
                    $tanggal = $item->tanggal_bayar;
                    $tingkat = $this->extractTingkatFromNamaKelas($item->kelas?->nama_kelas)
                        ?? ($user?->tingkat ?: null)
                        ?? '-';

                    return [
                        'nama_siswa' => $user?->name ?? 'Siswa',
                        'tingkat' => $tingkat,
                        'periode' => $tanggal ? $tanggal->format('F Y') : '-',
                        'nominal' => 'Rp ' . number_format((int) $item->nominal, 0, ',', '.'),
                        'metode' => $item->metode ?? '-',
                        'tanggal_bayar' => $tanggal ? $tanggal->format('d/m/Y') : '-',
                        'jam_bayar' => $item->created_at ? $item->created_at->format('H:i') : '-',
                        'status' => $item->status ?? 'Menunggu',
                    ];
                });
        }

        return view('siswa_pembayaran', compact('paymentPlan', 'riwayatPembayaran'));
    }

    public function materi()
    {
        return view('siswa_materi');
    }

    public function materiMtkSem1()
    {
        return view('siswa_materi_detail', [
            'pageTitle' => 'Matematika Kelas 10 Semester 1',
            'heroTitle' => 'Matematika Kelas 10',
            'heroSubtitle' => 'Semester 1 — Eksponen, barisan, vektor, trigonometri.',
            'heroBabCount' => '4 Bab',
            'heroBadges' => [
                ['icon' => 'bi bi-book', 'label' => 'Matematika'],
                ['icon' => 'bi bi-mortarboard', 'label' => 'Kelas 10'],
                ['icon' => 'bi bi-calendar2-week', 'label' => 'Semester 1'],
            ],
            'materiPartial' => 'partials.materi_mtk_k10_sem1',
        ]);
    }

    public function materiMtkSem2()
    {
        return view('siswa_materi_detail', [
            'pageTitle' => 'Matematika Kelas 10 Semester 2',
            'heroTitle' => 'Matematika Kelas 10',
            'heroSubtitle' => 'Semester 2 — SPLDV, fungsi, pertidaksamaan, statistika.',
            'heroBabCount' => '4 Bab',
            'heroBadges' => [
                ['icon' => 'bi bi-book', 'label' => 'Matematika'],
                ['icon' => 'bi bi-mortarboard', 'label' => 'Kelas 10'],
                ['icon' => 'bi bi-calendar2-week', 'label' => 'Semester 2'],
            ],
            'materiPartial' => 'partials.materi_mtk_k10_sem2',
        ]);
    }

    public function materiFisSem1()
    {
        return view('siswa_materi_detail', [
            'pageTitle' => 'Fisika Kelas 10 Semester 1',
            'heroTitle' => 'Fisika Kelas 10',
            'heroSubtitle' => 'Semester 1 — Besaran, gerak, melingkar, dinamika.',
            'heroBabCount' => '4 Bab',
            'heroBadges' => [
                ['icon' => 'bi bi-lightning-charge', 'label' => 'Fisika'],
                ['icon' => 'bi bi-mortarboard', 'label' => 'Kelas 10'],
                ['icon' => 'bi bi-calendar2-week', 'label' => 'Semester 1'],
            ],
            'materiPartial' => 'partials.materi_fisika_k10_sem1',
        ]);
    }

    public function materiFisSem2()
    {
        return view('siswa_materi_detail', [
            'pageTitle' => 'Fisika Kelas 10 Semester 2',
            'heroTitle' => 'Fisika Kelas 10',
            'heroSubtitle' => 'Semester 2 — Newton, energi, momentum, gelombang, optik.',
            'heroBabCount' => '6 Bab',
            'heroBadges' => [
                ['icon' => 'bi bi-lightning-charge', 'label' => 'Fisika'],
                ['icon' => 'bi bi-mortarboard', 'label' => 'Kelas 10'],
                ['icon' => 'bi bi-calendar2-week', 'label' => 'Semester 2'],
            ],
            'materiPartial' => 'partials.materi_fisika_k10_sem2',
        ]);
    }

    public function materiKimSem1()
    {
        return view('siswa_materi_detail', [
            'pageTitle' => 'Kimia Kelas 10 Semester 1',
            'heroTitle' => 'Kimia Kelas 10',
            'heroSubtitle' => 'Semester 1 — Kimia dasar, atom, SPU, ikatan, reaksi.',
            'heroBabCount' => '5 Bab',
            'heroBadges' => [
                ['icon' => 'bi bi-droplet-half', 'label' => 'Kimia'],
                ['icon' => 'bi bi-mortarboard', 'label' => 'Kelas 10'],
                ['icon' => 'bi bi-calendar2-week', 'label' => 'Semester 1'],
            ],
            'materiPartial' => 'partials.materi_kimia_k10_sem1',
        ]);
    }

    public function materiKimSem2()
    {
        return view('siswa_materi_detail', [
            'pageTitle' => 'Kimia Kelas 10 Semester 2',
            'heroTitle' => 'Kimia Kelas 10',
            'heroSubtitle' => 'Semester 2 — Elektrolit, redoks, stoikiometri, hidrokarbon.',
            'heroBabCount' => '4 Bab',
            'heroBadges' => [
                ['icon' => 'bi bi-droplet-half', 'label' => 'Kimia'],
                ['icon' => 'bi bi-mortarboard', 'label' => 'Kelas 10'],
                ['icon' => 'bi bi-calendar2-week', 'label' => 'Semester 2'],
            ],
            'materiPartial' => 'partials.materi_kimia_k10_sem2',
        ]);
    }

    public function materiBioSem1()
    {
        return view('siswa_materi_detail', [
            'pageTitle' => 'Biologi Kelas 10 Semester 1',
            'heroTitle' => 'Biologi Kelas 10',
            'heroSubtitle' => 'Semester 1 — Ruang lingkup, biodiversitas, virus, klasifikasi, ekologi.',
            'heroBabCount' => '5 Bab',
            'heroBadges' => [
                ['icon' => 'bi bi-flower2', 'label' => 'Biologi'],
                ['icon' => 'bi bi-mortarboard', 'label' => 'Kelas 10'],
                ['icon' => 'bi bi-calendar2-week', 'label' => 'Semester 1'],
            ],
            'materiPartial' => 'partials.materi_biologi_k10_sem1',
        ]);
    }

    public function materiBioSem2()
    {
        return view('siswa_materi_detail', [
            'pageTitle' => 'Biologi Kelas 10 Semester 2',
            'heroTitle' => 'Biologi Kelas 10',
            'heroSubtitle' => 'Semester 2 — Biodiversitas, mikroorganisme, ekosistem, lingkungan.',
            'heroBabCount' => '5 Bab',
            'heroBadges' => [
                ['icon' => 'bi bi-flower2', 'label' => 'Biologi'],
                ['icon' => 'bi bi-mortarboard', 'label' => 'Kelas 10'],
                ['icon' => 'bi bi-calendar2-week', 'label' => 'Semester 2'],
            ],
            'materiPartial' => 'partials.materi_biologi_k10_sem2',
        ]);
    }

    public function materiBindoSem1()
    {
        return view('siswa_materi_detail', [
            'pageTitle' => 'Bahasa Indonesia Kelas 10 Semester 1',
            'heroTitle' => 'Bahasa Indonesia Kelas 10',
            'heroSubtitle' => 'Semester 1 — LHO, anekdot, hikayat, negosiasi, puisi.',
            'heroBabCount' => '5 Bab',
            'heroBadges' => [
                ['icon' => 'bi bi-chat-square-text', 'label' => 'Bahasa Indonesia'],
                ['icon' => 'bi bi-mortarboard', 'label' => 'Kelas 10'],
                ['icon' => 'bi bi-calendar2-week', 'label' => 'Semester 1'],
            ],
            'materiPartial' => 'partials.materi_bindo_k10_sem1',
        ]);
    }

    public function materiBindoSem2()
    {
        return view('siswa_materi_detail', [
            'pageTitle' => 'Bahasa Indonesia Kelas 10 Semester 2',
            'heroTitle' => 'Bahasa Indonesia Kelas 10',
            'heroSubtitle' => 'Semester 2 — Negosiasi, debat, biografi, puisi.',
            'heroBabCount' => '4 Bab',
            'heroBadges' => [
                ['icon' => 'bi bi-chat-square-text', 'label' => 'Bahasa Indonesia'],
                ['icon' => 'bi bi-mortarboard', 'label' => 'Kelas 10'],
                ['icon' => 'bi bi-calendar2-week', 'label' => 'Semester 2'],
            ],
            'materiPartial' => 'partials.materi_bindo_k10_sem2',
        ]);
    }

    public function materiBingSem1()
    {
        return view('siswa_materi_detail', [
            'pageTitle' => 'Bahasa Inggris Kelas 10 Semester 1',
            'heroTitle' => 'Bahasa Inggris Kelas 10',
            'heroSubtitle' => 'Semester 1 — Perkenalan, pujian, intention, teks, grammar focus.',
            'heroBabCount' => '7 Bab',
            'heroBadges' => [
                ['icon' => 'bi bi-globe2', 'label' => 'Bahasa Inggris'],
                ['icon' => 'bi bi-mortarboard', 'label' => 'Kelas 10'],
                ['icon' => 'bi bi-calendar2-week', 'label' => 'Semester 1'],
            ],
            'materiPartial' => 'partials.materi_bing_k10_sem1',
        ]);
    }

    public function materiBingSem2()
    {
        return view('siswa_materi_detail', [
            'pageTitle' => 'Bahasa Inggris Kelas 10 Semester 2',
            'heroTitle' => 'Bahasa Inggris Kelas 10',
            'heroSubtitle' => 'Semester 2 — Narrative, exposition, procedure, grammar, expressions.',
            'heroBabCount' => '5 Bab',
            'heroBadges' => [
                ['icon' => 'bi bi-globe2', 'label' => 'Bahasa Inggris'],
                ['icon' => 'bi bi-mortarboard', 'label' => 'Kelas 10'],
                ['icon' => 'bi bi-calendar2-week', 'label' => 'Semester 2'],
            ],
            'materiPartial' => 'partials.materi_bing_k10_sem2',
        ]);
    }

    public function materiIpaSem1()
    {
        return view('siswa_materi_detail', [
            'pageTitle' => 'IPA Kelas 10 Semester 1',
            'heroTitle' => 'IPA Kelas 10',
            'heroSubtitle' => 'Semester 1 — Metode ilmiah, pengukuran, virus, kimia hijau, energi, ekosistem.',
            'heroBabCount' => '6 Bab',
            'heroBadges' => [
                ['icon' => 'bi bi-beaker', 'label' => 'IPA Terpadu'],
                ['icon' => 'bi bi-mortarboard', 'label' => 'Kelas 10'],
                ['icon' => 'bi bi-calendar2-week', 'label' => 'Semester 1'],
            ],
            'materiPartial' => 'partials.materi_ipa_k10_sem1',
        ]);
    }

    public function materiIpasSem2()
    {
        return view('siswa_materi_detail', [
            'pageTitle' => 'IPAS Kelas 10 Semester 2',
            'heroTitle' => 'IPAS Kelas 10',
            'heroSubtitle' => 'Semester 2 — IPA + IPS terpadu: lingkungan, energi, bumi, sosial, ekonomi.',
            'heroBabCount' => '6 Bab',
            'heroBadges' => [
                ['icon' => 'bi bi-diagram-3', 'label' => 'IPAS Terpadu'],
                ['icon' => 'bi bi-mortarboard', 'label' => 'Kelas 10'],
                ['icon' => 'bi bi-calendar2-week', 'label' => 'Semester 2'],
            ],
            'materiPartial' => 'partials.materi_ipas_k10_sem2',
        ]);
    }

    public function materiIpsSem1()
    {
        return view('siswa_materi_detail', [
            'pageTitle' => 'IPS Kelas 10 Semester 1',
            'heroTitle' => 'IPS Kelas 10',
            'heroSubtitle' => 'Semester 1 — IPS terpadu: sosiologi, ekonomi, sejarah, geografi.',
            'heroBabCount' => '4 Bab',
            'heroBadges' => [
                ['icon' => 'bi bi-people', 'label' => 'IPS Terpadu'],
                ['icon' => 'bi bi-mortarboard', 'label' => 'Kelas 10'],
                ['icon' => 'bi bi-calendar2-week', 'label' => 'Semester 1'],
            ],
            'materiPartial' => 'partials.materi_ips_k10_sem1',
        ]);
    }

    public function materiIpsSem2()
    {
        return view('siswa_materi_detail', [
            'pageTitle' => 'IPS Kelas 10 Semester 2',
            'heroTitle' => 'IPS Kelas 10',
            'heroSubtitle' => 'Semester 2 — penelitian sosial, geosfer, pasar, kerajaan, keragaman budaya.',
            'heroBabCount' => '5 Bab',
            'heroBadges' => [
                ['icon' => 'bi bi-people', 'label' => 'IPS Terpadu'],
                ['icon' => 'bi bi-mortarboard', 'label' => 'Kelas 10'],
                ['icon' => 'bi bi-calendar2-week', 'label' => 'Semester 2'],
            ],
            'materiPartial' => 'partials.materi_ips_k10_sem2',
        ]);
    }

    public function materiEkonomiSem1()
    {
        return view('siswa_materi_detail', [
            'pageTitle' => 'Ekonomi Kelas 10 Semester 1',
            'heroTitle' => 'Ekonomi Kelas 10',
            'heroSubtitle' => 'Semester 1 — konsep dasar, sistem, kegiatan, dan pelaku ekonomi.',
            'heroBabCount' => '4 Bab',
            'heroBadges' => [
                ['icon' => 'bi bi-cash-coin', 'label' => 'Ekonomi'],
                ['icon' => 'bi bi-mortarboard', 'label' => 'Kelas 10'],
                ['icon' => 'bi bi-calendar2-week', 'label' => 'Semester 1'],
            ],
            'materiPartial' => 'partials.materi_ekonomi_k10_sem1',
        ]);
    }

    public function materiEkonomiSem2()
    {
        return view('siswa_materi_detail', [
            'pageTitle' => 'Ekonomi Kelas 10 Semester 2',
            'heroTitle' => 'Ekonomi Kelas 10',
            'heroSubtitle' => 'Semester 2 — lembaga keuangan, bank sentral, badan usaha, manajemen, pasar.',
            'heroBabCount' => '5 Bab',
            'heroBadges' => [
                ['icon' => 'bi bi-cash-coin', 'label' => 'Ekonomi'],
                ['icon' => 'bi bi-mortarboard', 'label' => 'Kelas 10'],
                ['icon' => 'bi bi-calendar2-week', 'label' => 'Semester 2'],
            ],
            'materiPartial' => 'partials.materi_ekonomi_k10_sem2',
        ]);
    }

    public function materiMtk11Sem1()
    {
        return view('siswa_materi_detail', [
            'pageTitle' => 'Matematika Kelas 11 Semester 1',
            'heroTitle' => 'Matematika Kelas 11',
            'heroSubtitle' => 'Semester 1 — fungsi, lingkaran, statistika, matriks & transformasi.',
            'heroBabCount' => '4 Bab',
            'heroBadges' => [
                ['icon' => 'bi bi-calculator', 'label' => 'Matematika'],
                ['icon' => 'bi bi-mortarboard', 'label' => 'Kelas 11'],
                ['icon' => 'bi bi-calendar2-week', 'label' => 'Semester 1'],
            ],
            'materiPartial' => 'partials.materi_mtk_k11_sem1',
        ]);
    }

    public function materiMtk11Sem2()
    {
        return view('siswa_materi_detail', [
            'pageTitle' => 'Matematika Kelas 11 Semester 2',
            'heroTitle' => 'Matematika Kelas 11',
            'heroSubtitle' => 'Semester 2 — statistika bivariat, fungsi, lingkaran, pengayaan.',
            'heroBabCount' => '4 Bab',
            'heroBadges' => [
                ['icon' => 'bi bi-calculator', 'label' => 'Matematika'],
                ['icon' => 'bi bi-mortarboard', 'label' => 'Kelas 11'],
                ['icon' => 'bi bi-calendar2-week', 'label' => 'Semester 2'],
            ],
            'materiPartial' => 'partials.materi_mtk_k11_sem2',
        ]);
    }

    public function submitPembayaran(Request $request)
    {
        $user = auth()->user();
        $siswa = $user ? Siswa::where('user_id', $user->id)->first() : null;

        if (!$siswa) {
            return back()->withErrors(['bukti_transfer' => 'Data siswa belum lengkap. Silakan hubungi admin.']);
        }

        $data = $request->validate([
            'metode' => 'required|in:Transfer Bank,E-Wallet',
            'nominal' => 'required|integer|in:30000',
            'bank_name' => 'nullable|string|max:100',
            'bank_no' => 'nullable|string|max:50',
            'ewallet_name' => 'nullable|string|max:100',
            'ewallet_no' => 'nullable|string|max:50',
            'bukti_transfer' => 'required|file|mimes:jpg,jpeg,png,webp,pdf|max:4096',
        ]);

        if ($data['metode'] === 'Transfer Bank' && empty($data['bank_name'])) {
            return back()->withErrors(['bank_name' => 'Silakan pilih bank tujuan.']);
        }
        if ($data['metode'] === 'E-Wallet' && empty($data['ewallet_name'])) {
            return back()->withErrors(['ewallet_name' => 'Silakan pilih e-wallet tujuan.']);
        }

        $kelasId = $this->resolveKelasIdForSiswa($siswa, $user);

        $today = Carbon::now()->startOfDay();
        $currentExpiredAt = $user?->expired_at ?: $user?->subscription_expired_at;
        $startDate = $today->copy();
        if ($currentExpiredAt) {
            $activeUntil = Carbon::parse($currentExpiredAt)->startOfDay();
            if ($activeUntil->gte($today)) {
                $startDate = $activeUntil->copy();
            }
        }
        $expiredAt = $startDate->copy()->addMonthNoOverflow();

        $periodLabel = ucfirst($startDate->translatedFormat('F Y'));
        $existingPayment = Pembayaran::query()
            ->where('siswa_id', $siswa->id)
            ->whereDate('start_date', $startDate->toDateString())
            ->whereIn('status', ['pending', 'berhasil', 'lunas'])
            ->latest('id')
            ->first();

        if ($existingPayment) {
            if ($existingPayment->status === 'pending') {
                return back()->with('error', 'Pembayaran periode ' . $periodLabel . ' sudah Anda kirim dan sedang menunggu verifikasi admin.');
            }

            return back()->with('error', 'Anda sudah bayar untuk periode ' . $periodLabel . '.');
        }

        $path = $request->file('bukti_transfer')->store('pembayaran', 'public');

        Pembayaran::create([
            'siswa_id' => $siswa->id,
            'kelas_id' => $kelasId ?: null,
            'nominal' => (int) $data['nominal'],
            'bank_name' => $data['bank_name'] ?? null,
            'bank_no' => $data['bank_no'] ?? null,
            'ewallet_name' => $data['ewallet_name'] ?? null,
            'ewallet_no' => $data['ewallet_no'] ?? null,
            'tanggal_bayar' => $today->toDateString(),
            'start_date' => $startDate->toDateString(),
            'expired_at' => $expiredAt->toDateString(),
            'bukti_transfer' => $path,
            'status' => 'pending',
            'metode' => $data['metode'],
        ]);

        if ($user) {
            $user->refresh();
            $user->syncSiswaAccountStatus();
        }

        $adminIds = User::where('role', 'admin')->pluck('id');
        foreach ($adminIds as $adminId) {
            User::find($adminId)?->notify(new SimpleDatabaseNotification(
                'Pembayaran Baru',
                'Pembayaran siswa sudah dikirim dan menunggu verifikasi admin.',
                route('admin.pembayaran'),
                'Cek Pembayaran'
            ));
        }

        return back()->with('success', 'Bukti pembayaran berhasil dikirim. Status saat ini menunggu verifikasi admin.');
    }

    public function pengaturan()
    {
        return view('siswa_pengaturan');
    }

    public function ruangKelas(Request $request)
    {
        $zoomLink = (string) $request->query('zoom', '');
        $mapel = (string) $request->query('mapel', 'Kelas');
        $pertemuan = (string) $request->query('pertemuan', '1');
        $jadwal = (string) $request->query('jadwal', '');

        $isZoomValid = false;
        if ($zoomLink !== '') {
            $host = parse_url($zoomLink, PHP_URL_HOST);
            if ($host) {
                $host = Str::lower($host);
                $isZoomValid = Str::endsWith($host, 'zoom.us');
            }
        }

        return view('siswa_ruang_kelas', [
            'zoomLink' => $zoomLink,
            'isZoomValid' => $isZoomValid,
            'mapel' => $mapel,
            'pertemuan' => $pertemuan,
            'jadwal' => $jadwal,
        ]);
    }

    public function kelas($tingkat)
    {
        $sourceMapel = collect($this->getRegularMapelFromDb());
        $preferredMapel = [
            'IPA',
            'IPS',
            'Bahasa Inggris',
            'Bahasa Indonesia',
            'Matematika',
        ];

        $mapel = collect($preferredMapel)->filter(function (string $name) use ($sourceMapel) {
            if ($name === 'Matematika') {
                return $sourceMapel->contains('Matematika')
                    || $sourceMapel->contains('Matematika Dasar')
                    || $sourceMapel->contains('Matematika Tingkat Lanjut');
            }

            return $sourceMapel->contains($name);
        })->values()->all();

        if (count($mapel) === 0) {
            $mapel = $preferredMapel;
        }

        return view('kelas', compact('tingkat', 'mapel'));
    }

    public function detail($tingkat, $mapel)
    {
        $babMap = [
            // Format: [tingkat][mapel] => daftar bab
            '10' => [
                'Fisika' => [
                    'Bab 1: Besaran dan Satuan (pengertian besaran, besaran pokok SI, besaran turunan, satuan SI, alat ukur: penggaris/jangka sorong/mikrometer sekrup, ketelitian & kesalahan, angka penting)',
                    'Bab 2: Vektor (vektor & skalar, notasi, penjumlahan: segitiga/jajargenjang, penguraian sumbu x-y, resultan)',
                    'Bab 3: Gerak Lurus (jarak & perpindahan, kecepatan & kelajuan, GLB, GLBB, grafik s-t & v-t)',
                    'Bab 4: Gerak Parabola (gerak 2D, komponen kecepatan, waktu/jarak/tinggi maksimum)',
                    'Bab 5: Hukum Newton (Newton 1-3, gaya gesek, normal, berat)',
                    'Bab 6: Usaha dan Energi (usaha, energi kinetik, energi potensial, energi mekanik, kekekalan energi)',
                    'Bab 7: Momentum dan Impuls (momentum, impuls, hubungan impuls-momentum, kekekalan momentum, tumbukan: lenting sempurna/sebagian/tidak lenting)',
                    'Bab 8: Getaran, Gelombang, dan Bunyi (getaran, periode & frekuensi, gelombang mekanik/elektromagnetik, cepat rambat, bunyi: frekuensi & resonansi)',
                    'Bab 9: Fluida (statis: tekanan, Pascal, Archimedes; dinamis: debit, kontinuitas)',
                    'Bab 10: Suhu dan Kalor (suhu & skala, kalor, perubahan wujud, asas Black, perpindahan: konduksi/konveksi/radiasi)',
                ],
                'Kimia' => [
                    'Bab 1: Hakikat Ilmu Kimia (pengertian kimia, peran kimia, metode ilmiah, keselamatan kerja lab, contoh: makanan/obat/lingkungan)',
                    'Bab 2: Struktur Atom (partikel: proton/neutron/elektron, nomor atom & massa, model atom: Dalton/Thomson/Rutherford/Bohr, konfigurasi: Aufbau/Pauli/Hund)',
                    'Bab 3: Sistem Periodik Unsur (tabel periodik, golongan & periode, sifat periodik: jari-jari atom/energi ionisasi/keelektronegatifan)',
                    'Bab 4: Ikatan Kimia (ion, kovalen, logam, struktur Lewis, kepolaran molekul, contoh: NaCl/H2O)',
                    'Bab 5: Stoikiometri (konsep mol, massa molar, persamaan reaksi, hukum dasar kimia, rumus mol = massa / Mr)',
                    'Bab 6: Larutan Elektrolit & Non Elektrolit (elektrolit kuat/lemah, non elektrolit, contoh: garam/gula)',
                    'Bab 7: Reaksi Redoks (oksidasi, reduksi, bilangan oksidasi, contoh: besi berkarat/pembakaran)',
                    'Bab 8: Hidrokarbon (alkana, alkena, alkuna, contoh: CH4/C2H4)',
                    'Bab 9: Minyak Bumi (proses pembentukan, fraksi, dampak lingkungan)',
                ],
                'Biologi' => [
                    'Bab 1: Ruang Lingkup Biologi (pengertian biologi, cabang: zoologi/botani/mikrobiologi, tingkat organisasi: molekul–sel–jaringan–organ–sistem–organisme, metode ilmiah)',
                    'Bab 2: Keanekaragaman Hayati (tingkatan gen/spesies/ekosistem, contoh variasi bunga & jenis hewan, pelestarian lingkungan)',
                    'Bab 3: Virus (pengertian, struktur, siklus litik & lisogenik, contoh: COVID-19/influenza)',
                    'Bab 4: Bakteri/Monera (struktur, bentuk: kokus/basil/spiral, peran: menguntungkan/merugikan)',
                    'Bab 5: Protista (protozoa, alga, protista mirip jamur)',
                    'Bab 6: Fungi/Jamur (ciri-ciri, reproduksi, zygomycota/ascomycota/basidiomycota, contoh: jamur roti/tiram)',
                    'Bab 7: Plantae/Tumbuhan (lumut, paku, tumbuhan berbiji, perbedaan pembuluh & cara berkembang biak)',
                    'Bab 8: Animalia/Hewan (invertebrata: porifera/cacing/serangga; vertebrata: ikan/amfibi/reptil/burung/mamalia)',
                    'Bab 9: Ekosistem (komponen biotik/abiotik, interaksi: rantai & jaring makanan, contoh: hutan/laut)',
                    'Bab 10: Lingkungan & Perubahan (pencemaran, dampak aktivitas manusia, pelestarian)',
                ],
                'Bahasa Indonesia' => [
                    'Bab 1: Teks Laporan Hasil Observasi (LHO) (Informasi Faktual, Struktur Teks LHO, Kaidah Kebahasaan LHO, Menyusun Teks LHO)',
                    'Bab 2: Teks Anekdot (Makna dan Kritik Sosial, Struktur Teks Anekdot, Kaidah Kebahasaan Anekdot, Penyajian Anekdot)',
                    'Bab 3: Hikayat dan Cerpen (Nilai-Nilai dalam Hikayat, Struktur Hikayat, Perbandingan Hikayat dan Cerpen, Transformasi Hikayat ke Cerpen)',
                    'Bab 4: Teks Negosiasi (Struktur Teks Negosiasi, Kaidah Kebahasaan Negosiasi, Kalimat Persuasif, Praktik Negosiasi)',
                    'Bab 5: Teks Biografi (Struktur Teks Biografi, Keteladanan Tokoh, Pola Penyajian Biografi, Jenis Teks Rekon)',
                    'Bab 6: Puisi (Unsur Fisik Puisi, Unsur Batin Puisi, Diksi/Rima/Tipografi, Menulis Puisi, Membacakan Puisi)',
                    'Bab 7: Debat (Tata Cara Debat, Mosi Debat, Argumen dan Sanggahan, Simpulan Debat)',
                    'Bab 8: Kaidah Kebahasaan (Kalimat Simpleks, Kalimat Kompleks, Pronomina, Kalimat Langsung, Kalimat Tidak Langsung, Kata Kerja Material, Kata Kerja Relasional)',
                ],
                'Bahasa Inggris' => [
                    'Bab 1: Introduction (greeting, introducing self/others, contoh: Hello my name is…, I am from…, ekspresi: Nice to meet you, How are you?)',
                    'Bab 2: Descriptive Text (pengertian, struktur: identification/description, contoh: people/places/animals)',
                    'Bab 3: Recount Text (pengertian, struktur: orientation/events/re-orientation, ciri: past tense)',
                    'Bab 4: Narrative Text (pengertian, struktur: orientation/complication/resolution, contoh: fairy tales/legends)',
                    'Bab 5: Announcement (pengertian, contoh: school announcement/event info)',
                    'Bab 6: Grammar – Tenses (simple present: S + V1(s/es), simple past: S + V2, present continuous: S + am/is/are + V-ing, contoh: She studies…, I went…, She is studying…)',
                    'Bab 7: Expression (giving opinion: I think…, agree/disagree: I agree/I disagree)',
                    'Bab 8: Procedure Text (pengertian, struktur: goal/materials/steps)',
                    'Bab 9: Adjective & Adverb (adjective: beautiful/tall, adverb: quickly/slowly)',
                    'Bab 10: Vocabulary Building (daily activities, school, environment)',
                ],
                'IPA' => [
                    'Bab 1: Pengukuran dalam Kerja Ilmiah (Hakikat Fisika, Metode Ilmiah, Keselamatan Kerja Laboratorium, Besaran dan Satuan, Alat Ukur, Angka Penting, Notasi Ilmiah)',
                    'Bab 2: Virus dan Peranannya (Ciri-Ciri Virus, Struktur Virus, Reproduksi Virus: Litik dan Lisogenik, Peranan Virus)',
                    'Bab 3: Kimia Hijau (Green Chemistry) (Pengertian Kimia Hijau, Prinsip Kimia Hijau)',
                    'Bab 4: Struktur Atom dan Dasar Kimia (Perkembangan Model Atom, Konfigurasi Elektron, Struktur Atom, Unsur Logam Tanah Jarang)',
                    'Bab 5: Energi Terbarukan (Bentuk Energi, Sumber Energi, Konversi Energi, Energi Terbarukan)',
                    'Bab 6: Keanekaragaman Hayati dan Interaksi (Komponen Biotik, Komponen Abiotik, Interaksi Makhluk Hidup)',
                    'Bab 7: Perubahan Iklim (Pengertian Perubahan Iklim, Penyebab Perubahan Iklim, Dampak Perubahan Iklim, Mitigasi dan Adaptasi)',
                    'Bab 8: Keanekaragaman Makhluk Hidup dan Klasifikasi (Keanekaragaman Gen, Keanekaragaman Jenis, Keanekaragaman Ekosistem, Klasifikasi Makhluk Hidup, Sistem Kingdom, Manfaat Keanekaragaman)',
                    'Bab 9: Struktur dan Fungsi Sel (Pengertian Sel, Struktur Sel, Organel Sel, Perbedaan Sel Hewan dan Tumbuhan)',
                    'Bab 10: Jaringan Makhluk Hidup (Jaringan Tumbuhan, Jaringan Hewan/Manusia, Fungsi Jaringan)',
                    'Bab 11: Sistem Organ dan Organisme (Sistem Organ Manusia, Hubungan Struktur dan Fungsi, Tingkatan Organisasi Kehidupan)',
                    'Bab 12: Reproduksi Sel (Mitosis, Meiosis, Tahapan Pembelahan Sel, Perbedaan Mitosis dan Meiosis)',
                    'Bab 13: Genetika Dasar (Gen, DNA, Kromosom, Pewarisan Sifat, Hukum Mendel, Persilangan)',
                    'Bab 14: Ekosistem Lanjutan (Rantai Makanan, Jaring-Jaring Makanan, Piramida Ekologi, Aliran Energi)',
                    'Bab 15: Bioteknologi (Pengertian Bioteknologi, Bioteknologi Konvensional, Bioteknologi Modern, Dampak Bioteknologi)',
                ],
                'IPS' => [
                    'Bab 1: Sejarah (Pengertian Sejarah, Konsep Manusia/Ruang/Waktu, Penelitian Sejarah, Sumber Sejarah, Manusia Praaksara)',
                    'Bab 2: Sosiologi (Pengertian Sosiologi, Fungsi Sosiologi, Sejarah Perkembangan Sosiologi, Individu dan Kelompok Sosial, Interaksi Sosial, Tindakan Sosial)',
                    'Bab 3: Ekonomi (Kelangkaan, Kebutuhan Manusia, Biaya Peluang, Produksi, Distribusi, Konsumsi)',
                    'Bab 4: Geografi (Konsep Dasar Geografi, Prinsip Geografi, Pendekatan Geografi, Peta, Penginderaan Jauh, Sistem Informasi Geografis/SIG, Litosfer, Atmosfer, Hidrosfer)',
                    'Bab 5: Penelitian Sosial (Metode Penelitian Sosial, Penelitian Kuantitatif, Penelitian Kualitatif, Mixed Methods, Metode Sejarah, Pendekatan Geografi)',
                    'Bab 6: Dinamika Masyarakat dan Sejarah Indonesia (Kerajaan Hindu-Buddha, Kerajaan Islam, Kehidupan Masyarakat Indonesia)',
                    'Bab 7: Geosfer Lanjutan (Struktur Bumi, Batuan, Tenaga Endogen, Tenaga Eksogen, Cuaca, Iklim, Siklus Air, Perairan Darat dan Laut, Biosfer, Antroposfer)',
                    'Bab 8: Struktur dan Dinamika Sosial (Lembaga Sosial, Tertib Sosial, Penyimpangan Sosial)',
                    'Bab 9: Diferensiasi dan Stratifikasi Sosial (Diferensiasi Sosial, Stratifikasi Sosial, Heterogenitas Sosial, Kebudayaan Indonesia)',
                    'Bab 10: Ekonomi dan Pasar (Permintaan, Penawaran, Harga Pasar, Lembaga Keuangan, Bank dan Non-Bank, Perilaku Konsumen, Perilaku Produsen)',
                ],
                'Ekonomi' => [
                    'Bab 1: Konsep Dasar Ilmu Ekonomi (pengertian ekonomi, masalah: kebutuhan tak terbatas & sumber daya terbatas, tujuan: mengelola sumber daya & kesejahteraan)',
                    'Bab 2: Kelangkaan dan Kebutuhan (kelangkaan, jenis kebutuhan: primer/sekunder/tersier, jasmani/rohani)',
                    'Bab 3: Pilihan dan Skala Prioritas (pengertian, tujuan: hindari pemborosan & efisiensi)',
                    'Bab 4: Sistem Ekonomi (tradisional/komando/pasar/campuran, contoh: Indonesia = campuran)',
                    'Bab 5: Pelaku Ekonomi (rumah tangga konsumen, produsen, pemerintah, masyarakat luar negeri)',
                    'Bab 6: Kegiatan Ekonomi (produksi, distribusi, konsumsi)',
                    'Bab 7: Permintaan dan Penawaran (permintaan, penawaran, faktor: harga/pendapatan/selera)',
                    'Bab 8: Harga dan Pasar (harga, jenis pasar: tradisional/modern)',
                    'Bab 9: Elastisitas (pengertian, jenis: elastis/inelastis)',
                    'Bab 10: Peran Pemerintah (fungsi: mengatur ekonomi, menjaga stabilitas, layanan publik)',
                ],
                'Matematika Dasar' => [
                    'Bab 1: Eksponen dan Logaritma (Sifat-Sifat Eksponen, Bentuk Akar, Konsep Logaritma, Sifat Logaritma)',
                    'Bab 2: Barisan dan Deret (Barisan Aritmatika, Deret Aritmatika, Barisan Geometri, Deret Geometri, Suku ke-n, Jumlah n Suku, Aplikasi Barisan dan Deret)',
                    'Bab 3: Sistem Persamaan dan Pertidaksamaan (SPLTV, Sistem Pertidaksamaan Linear, Pertidaksamaan Kuadrat)',
                    'Bab 4: Persamaan dan Fungsi Kuadrat (Bentuk Persamaan Kuadrat, Akar-Akar Persamaan Kuadrat, Grafik Fungsi Kuadrat)',
                    'Bab 5: Vektor (Pengertian Vektor, Operasi Vektor, Perkalian Skalar)',
                    'Bab 6: Trigonometri (Perbandingan Trigonometri, Sinus/Cosinus/Tangen, Sudut Istimewa, Aplikasi Trigonometri)',
                    'Bab 7: Statistika dan Peluang Dasar (Penyajian Data, Histogram, Poligon Frekuensi, Ogive, Mean/Median/Modus, Kuartil dan Persentil, Penyebaran Data)',
                ],
                'Matematika Tingkat Lanjut' => [
                    'Bab 1: Fungsi dan Grafik Lanjut (fungsi linear & kuadrat, grafik fungsi, transformasi: geser/refleksi, konsep: titik puncak, sumbu simetri, arah buka parabola)',
                    'Bab 2: Persamaan Kuadrat Lanjut (akar-akar persamaan, diskriminan, rumus kuadrat, kondisi D > 0/D = 0/D < 0)',
                    'Bab 3: Eksponen dan Logaritma (aturan eksponen, definisi logaritma)',
                    'Bab 4: Trigonometri Lanjut (identitas sin^2x + cos^2x = 1, rumus jumlah sudut)',
                    'Bab 5: Limit (Pengantar) (konsep limit: nilai fungsi saat mendekati titik tertentu)',
                    'Bab 6: Vektor (vektor posisi, penjumlahan vektor, perkalian skalar)',
                    'Bab 7: Matriks (Pengantar) (ordo, operasi matriks, determinan sederhana)',
                    'Bab 8: Peluang Lanjut (peluang kejadian, kombinasi & permutasi)',
                    'Bab 9: Statistika Lanjut (varians, simpangan baku)',
                ],
            ],
            '11' => [
                'Fisika' => [
                    'Bab 1: Fluida Statis (massa jenis, tekanan, hukum Pascal, hukum Archimedes, rumus P=F/A, ρ=m/V)',
                    'Bab 2: Fluida Dinamis (debit aliran, persamaan kontinuitas, asas Bernoulli, rumus Q=Av)',
                    'Bab 3: Suhu dan Kalor (suhu, kalor, perubahan wujud, rumus Q=mcΔT)',
                    'Bab 4: Teori Kinetik Gas (gas ideal, energi kinetik rata-rata, rumus PV=nRT)',
                    'Bab 5: Gelombang (transversal, longitudinal, panjang gelombang, rumus v=λf)',
                    'Bab 6: Bunyi (cepat rambat bunyi, frekuensi, resonansi)',
                    'Bab 7: Optik (cermin, lensa, pembiasan)',
                    'Bab 8: Listrik Statis (muatan listrik, hukum Coulomb, rumus F = k q1 q2 / r^2)',
                    'Bab 9: Listrik Dinamis (arus, tegangan, hambatan, rumus V=IR)',
                    'Bab 10: Energi Listrik (daya listrik, energi listrik, rumus P=VI)',
                ],
                'Kimia' => [
                    'Bab 1: Struktur Atom Lanjutan (konfigurasi elektron detail, bilangan kuantum n/l/m/s, orbital s/p/d/f dan bentuknya)',
                    'Bab 2: Sistem Periodik Unsur Lanjutan (sifat periodik: jari-jari atom, energi ionisasi, afinitas elektron, keelektronegatifan, tren kanan/kiri & atas/bawah)',
                    'Bab 3: Ikatan Kimia Lanjutan (kovalen polar/nonpolar, koordinasi, logam, kepolaran molekul, gaya antarmolekul)',
                    'Bab 4: Bentuk Molekul (VSEPR) (linear, trigonal planar, tetrahedral, tolakan pasangan elektron)',
                    'Bab 5: Termokimia (sistem & lingkungan, reaksi eksoterm/endoterm, rumus ΔH = Hproduk − Hreaktan)',
                    'Bab 6: Laju Reaksi (faktor: konsentrasi, suhu, katalis)',
                    'Bab 7: Kesetimbangan Kimia (reaksi reversible, tetapan K, asas Le Chatelier)',
                    'Bab 8: Asam dan Basa (Arrhenius, Bronsted-Lowry, pH & pOH, rumus pH = −log[H+])',
                    'Bab 9: Larutan Penyangga/Buffer (fungsi & cara kerja)',
                    'Bab 10: Hidrolisis Garam (reaksi garam dengan air, sifat larutan)',
                    'Bab 11: Kelarutan dan Ksp (kelarutan, hasil kali kelarutan)',
                    'Bab 12: Koloid (jenis koloid, sifat: efek Tyndall, gerak Brown)',
                ],
                'Biologi' => [
                    'Bab 1: Sel (pengertian sel, struktur: membran/inti/sitoplasma, organel: mitokondria/ribosom/RE/Badan Golgi, fungsi: unit terkecil kehidupan)',
                    'Bab 2: Jaringan Tumbuhan & Hewan (tumbuhan: meristem/jaringan dewasa, hewan: epitel/otot/saraf)',
                    'Bab 3: Sistem Gerak (tulang, sendi, otot, fungsi: membantu tubuh bergerak)',
                    'Bab 4: Sistem Peredaran Darah (jantung, pembuluh darah, darah, fungsi: mengangkut oksigen & nutrisi)',
                    'Bab 5: Sistem Pencernaan (mulut → kerongkongan → lambung → usus, fungsi: mencerna makanan)',
                    'Bab 6: Sistem Pernapasan (hidung, trakea, paru-paru, fungsi: mengambil oksigen)',
                    'Bab 7: Sistem Ekskresi (ginjal, kulit, paru-paru, fungsi: mengeluarkan zat sisa)',
                    'Bab 8: Sistem Koordinasi (sistem saraf, sistem hormon, fungsi: mengatur aktivitas tubuh)',
                    'Bab 9: Sistem Reproduksi (organ pria & wanita, proses reproduksi)',
                    'Bab 10: Sistem Imun (pertahanan tubuh, antibodi)',
                ],
                'Bahasa Indonesia' => [
                    'Bab 1: Teks Prosedur Kompleks (pengertian, struktur: tujuan/material/langkah, ciri: imperatif & urutan jelas)',
                    'Bab 2: Teks Eksplanasi (pengertian, struktur: pernyataan umum/deretan penjelas/interpretasi, contoh: hujan/gunung meletus)',
                    'Bab 3: Teks Ceramah (pengertian, struktur: pembukaan/isi/penutup)',
                    'Bab 4: Teks Cerita Pendek/Cerpen (unsur intrinsik: tema/tokoh/alur/latar/amanat, tujuan: menghibur & memberi pesan)',
                    'Bab 5: Proposal (pengertian, struktur: latar belakang/tujuan/anggaran)',
                    'Bab 6: Karya Ilmiah (makalah, laporan penelitian, struktur: pendahuluan/pembahasan/penutup)',
                    'Bab 7: Resensi Buku (pengertian, isi: identitas buku/kelebihan & kekurangan)',
                    'Bab 8: Drama (naskah drama, dialog, tokoh, unsur: alur/konflik)',
                    'Bab 9: Puisi (unsur: diksi/imaji/majas)',
                    'Bab 10: Kaidah Kebahasaan Lanjutan (kalimat efektif, paragraf, ejaan)',
                ],
                'Bahasa Inggris' => [
                    'Bab 1: Expressions and Functions (Offers, Suggestions, Asking Opinion, Giving Opinion, Agreement, Disagreement, Satisfaction, Dissatisfaction)',
                    'Bab 2: Genre and Text Types (Analytical Exposition Text, Narrative Text, Report Text, Explanation Text, Personal Letter, Announcement)',
                    'Bab 3: Grammar and Language Features (Passive Voice, Conditional Sentences Type 1/2/3, Relative Clauses, Relative Pronouns, Cause and Effect, Simple Present Tense, Conjunctions)',
                    'Bab 4: Writing and Communication Skills (Writing Analytical Exposition, Writing Personal Letter, Writing Explanation Text)',
                    'Bab 5: Reading and Analysis (Text Analysis: Analytical Exposition, Narrative, Report, Song Lyrics Analysis)',
                ],
                'IPA' => [
                    'Bab 1: Biologi - Sel dan Jaringan (Struktur Sel, Fungsi Sel, Komponen Kimiawi Sel, Transpor Membran, Jaringan Tumbuhan, Jaringan Hewan)',
                    'Bab 2: Biologi - Sistem Organ (Sistem Gerak, Sistem Sirkulasi, Sistem Pernapasan, Sistem Ekskresi, Sistem Koordinasi, Sistem Reproduksi, Sistem Pertahanan Tubuh)',
                    'Bab 3: Fisika - Mekanika dan Fluida (Momen Gaya, Momen Inersia, Keseimbangan Benda Tegar, Fluida Statis, Hukum Pascal, Hukum Archimedes, Fluida Dinamis, Hukum Bernoulli)',
                    'Bab 4: Fisika - Energi dan Gelombang (Teori Kinetik Gas, Termodinamika, Gelombang Mekanik, Bunyi, Elastisitas, Hukum Hooke, Suhu, Kalor)',
                    'Bab 5: Kimia - Hidrokarbon dan Energi (Senyawa Hidrokarbon, Alkana, Alkena, Alkuna, Termokimia, Reaksi Eksoterm, Reaksi Endoterm, Perubahan Entalpi)',
                    'Bab 6: Kimia - Larutan dan Kesetimbangan (Larutan Asam Basa, pH, Indikator Asam Basa, Titrasi, Hidrolisis Garam, Larutan Penyangga, Kelarutan, Hasil Kali Kelarutan/Ksp, Koloid)',
                ],
                'IPS' => [
                    'Bab 1: Sosiologi (Kelompok Sosial, Pembentukan Kelompok Sosial, Jenis-Jenis Kelompok Sosial, Dinamika Kelompok Sosial, Permasalahan Sosial, Dampak Permasalahan Sosial, Stratifikasi Sosial, Diferensiasi Sosial, Kesetaraan Sosial, Harmoni Sosial, Konflik Sosial, Resolusi Konflik, Integrasi Sosial, Reintegrasi Sosial)',
                    'Bab 2: Geografi (Posisi Strategis Indonesia, Poros Maritim Dunia, Sebaran Flora dan Fauna, Sumber Daya Alam, Pengelolaan Sumber Daya Alam)',
                    'Bab 3: Ekonomi (Pendapatan Nasional, Pertumbuhan Ekonomi, Pembangunan Ekonomi, Ketenagakerjaan, Kebijakan Moneter, Kebijakan Fiskal, Kesenjangan Ekonomi, Teori Uang, Indeks Harga, Inflasi)',
                    'Bab 4: Sejarah (Kolonialisme, Imperialisme, Pergerakan Nasional Indonesia, Dampak Penjajahan Eropa, Pendudukan Jepang di Indonesia, Organisasi Masa Pendudukan Jepang, Perlawanan terhadap Jepang, Proklamasi Kemerdekaan)',
                    'Bab 5: Bahasa Indonesia/Pendukung (Teks Prosedur, Teks Eksplanasi, Ceramah, Cerita Pendek)',
                ],
                'Ekonomi' => [
                    'Bab 1: Pendapatan Nasional (pengertian, metode: produksi/pendapatan/pengeluaran)',
                    'Bab 2: Pertumbuhan & Pembangunan Ekonomi (pertumbuhan: kenaikan output, pembangunan: perubahan menuju kesejahteraan, indikator: PDB/pendapatan per kapita)',
                    'Bab 3: Ketenagakerjaan (angkatan kerja, pengangguran, jenis: terbuka/terselubung)',
                    'Bab 4: Inflasi (pengertian, penyebab: permintaan meningkat/biaya produksi naik)',
                    'Bab 5: Kebijakan Moneter (pengertian, tujuan: kendali inflasi & stabilitas)',
                    'Bab 6: Kebijakan Fiskal (pengertian: pajak & pengeluaran)',
                    'Bab 7: Perbankan (bank, fungsi bank)',
                    'Bab 8: Lembaga Keuangan (asuransi, koperasi)',
                    'Bab 9: Pasar Modal (saham, obligasi)',
                    'Bab 10: Perdagangan Internasional (ekspor, impor)',
                ],
                'Matematika Dasar' => [
                    'Bab 1: Fungsi (Operasi Fungsi, Komposisi Fungsi, Fungsi Invers, Fungsi Rasional, Fungsi Akar, Fungsi Eksponensial, Fungsi Logaritma, Fungsi Nilai Mutlak, Fungsi Piecewise)',
                    'Bab 2: Lingkaran (Persamaan Lingkaran, Kedudukan Titik terhadap Lingkaran, Kedudukan Garis terhadap Lingkaran, Garis Singgung Lingkaran)',
                    'Bab 3: Statistika (Penyajian Data, Histogram, Poligon Frekuensi, Ogive, Mean/Median/Modus, Kuartil/Desil/Persentil, Varians dan Simpangan Baku, Diagram Pencar, Korelasi, Regresi Linear)',
                    'Bab 4: Polinomial/Suku Banyak (Bentuk Umum, Operasi, Pembagian, Metode Horner, Teorema Sisa, Teorema Faktor)',
                    'Bab 5: Matriks (Pengertian Matriks, Ordo dan Jenis Matriks, Operasi Matriks, Determinan, Invers)',
                    'Bab 6: Transformasi Geometri (Translasi, Refleksi, Rotasi, Dilatasi, Matriks Transformasi)',
                    'Bab 7: Barisan dan Deret (Barisan Aritmatika, Deret Aritmatika, Barisan Geometri, Deret Geometri, Aplikasi Barisan dan Deret)',
                    'Bab 8: Limit Fungsi (Limit Fungsi Aljabar, Sifat-Sifat Limit, Limit di Tak Hingga)',
                    'Bab 9: Turunan Fungsi (Konsep Turunan, Aturan Turunan, Aplikasi Turunan)',
                ],
                'Matematika Tingkat Lanjut' => [
                    'Bab 1: Limit Lanjutan (limit aljabar & trigonometri, bentuk penting lim x→0 sin x / x = 1, teknik: substitusi/faktorisasi/rasionalisasi)',
                    'Bab 2: Turunan Fungsi Aljabar (rumus d/dx(x^n) = n x^(n-1), turunan polinom & fungsi gabungan)',
                    'Bab 3: Aplikasi Turunan (nilai maksimum & minimum, kecepatan & percepatan, optimasi)',
                    'Bab 4: Turunan Trigonometri (d/dx sin x = cos x, d/dx cos x = -sin x)',
                    'Bab 5: Integral Dasar (∫ x^n dx = x^(n+1)/(n+1) + C, integral tak tentu & tentu)',
                    'Bab 6: Aplikasi Integral (luas daerah, volume benda putar)',
                    'Bab 7: Persamaan Diferensial (Pengantar) (konsep dasar, penyelesaian sederhana)',
                    'Bab 8: Matriks Lanjutan (determinan, invers, SPL dengan matriks)',
                    'Bab 9: Peluang Lanjutan (distribusi peluang, peluang bersyarat)',
                    'Bab 10: Statistika Lanjutan (varians, simpangan baku, distribusi data)',
                ],
            ],
            '12' => [
                'Bahasa Indonesia' => [
                    'Bab 1: Surat Lamaran Pekerjaan (Isi Surat Lamaran, Sistematika Surat Lamaran, Kaidah Kebahasaan Surat Lamaran, Menyusun Surat Lamaran)',
                    'Bab 2: Teks Cerita Sejarah/Novel Sejarah (Informasi Teks Sejarah, Struktur Teks Cerita Sejarah, Nilai-Nilai dalam Teks Sejarah, Struktur Novel)',
                    'Bab 3: Teks Editorial/Artikel Opini (Pendapat dan Argumen, Fakta dan Opini, Struktur Teks Editorial, Menyusun Opini)',
                    'Bab 4: Kritik dan Esai Sastra (Pengertian Kritik Sastra, Pengertian Esai, Struktur Kritik, Struktur Esai, Menyusun Kritik, Menyusun Esai, Perbandingan Kritik dan Esai)',
                    'Bab 5: Analisis Karya Sastra (Nilai-Nilai dalam Novel, Unsur Kebahasaan Novel)',
                    'Bab 6: Perbandingan Buku (Buku Fiksi, Buku Nonfiksi, Perbandingan Isi Buku, Perbandingan Struktur Buku)',
                ],
            ],
        ];

        $resolvedMapel = $mapel;
        if ($mapel === 'Matematika') {
            if (isset($babMap[$tingkat]['Matematika Dasar'])) {
                $resolvedMapel = 'Matematika Dasar';
            } elseif (isset($babMap[$tingkat]['Matematika Tingkat Lanjut'])) {
                $resolvedMapel = 'Matematika Tingkat Lanjut';
            }
        }

        $babList = $babMap[$tingkat][$resolvedMapel] ?? [];

        return view('detail_mapel', compact('tingkat', 'mapel', 'babList'));
    }
}
