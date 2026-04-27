<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Models\Pengajar;
use App\Services\MonthlyScheduleService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Hash;
use App\Models\Material;
use App\Models\Subject;
use App\Models\QuizQuestion;
use Illuminate\Support\Str;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;
use App\Models\User;
use Illuminate\Validation\Rule;

class PengajarController extends Controller
{
    private const ALLOWED_MAPEL_CANONICAL = [
        'bahasa indonesia' => 'Bahasa Indonesia',
        'bahasa inggris' => 'Bahasa Inggris',
        'ipa' => 'IPA',
        'ips' => 'IPS',
        'matematika' => 'Matematika',
    ];

    private function ensureMonthlySchedule(Carbon $month): void
    {
        app(MonthlyScheduleService::class)->ensureMonthGenerated($month);
    }

    private function extractTingkat(?string $namaKelas): ?string
    {
        if (!$namaKelas) {
            return null;
        }
        if (preg_match('/(?:kelas\\s*)?(10|11|12)/i', $namaKelas, $matches)) {
            return $matches[1];
        }
        return null;
    }

    private function fetchPengajarJadwalRows(int $userId, ?Carbon $date = null, ?Carbon $month = null)
    {
        $pengajarId = DB::table('pengajar')
            ->where('user_id', $userId)
            ->value('id');

        if (!$pengajarId) {
            return collect();
        }

        $query = DB::table('jadwal_bulanan as jb')
            ->join('kelas as k', 'jb.kelas_id', '=', 'k.id')
            ->join('mata_pelajaran as m', 'k.mata_pelajaran_id', '=', 'm.id')
            ->where('k.pengajar_id', $pengajarId)
            ->select(
                'm.nama_mapel as mapel',
                'k.nama_kelas as nama_kelas',
                'jb.tanggal',
                'jb.jam_mulai',
                'jb.jam_selesai'
            )
            ->orderBy('jb.tanggal')
            ->orderBy('jb.jam_mulai');

        if ($date) {
            $query->whereDate('jb.tanggal', $date->toDateString());
        } elseif ($month) {
            $start = $month->copy()->startOfMonth();
            $end = $month->copy()->endOfMonth();
            $query->whereBetween('jb.tanggal', [$start->toDateString(), $end->toDateString()]);
        }

        return $query->get();
    }

    private function resolveTeacherMeta(int $userId, $jadwalRows): array
    {
        $pengajar = Pengajar::with('mataPelajaran')->where('user_id', $userId)->first();
        $firstSchedule = $jadwalRows->first();
        $mapelNames = $this->resolveTeacherMapelNames($userId);

        // Prioritaskan data mapel/kelas dari profil pengajar (hasil pendaftaran + approval admin),
        // lalu jadwal hanya sebagai fallback ketika data profil belum lengkap.
        $primaryMapel = $mapelNames->first()
            ?? $this->canonicalAllowedMapelName($pengajar?->mataPelajaran?->nama_mapel)
            ?? $this->canonicalAllowedMapelName($firstSchedule?->mapel);
        $primaryTingkat = $pengajar?->tingkat ?? $this->extractTingkat($firstSchedule?->nama_kelas);

        return [
            'mapel' => $primaryMapel ?? 'Belum ditetapkan',
            'tingkat' => $primaryTingkat ? 'Kelas ' . $primaryTingkat : 'Menunggu penugasan',
        ];
    }

    private function normalizeMapelName(?string $name): ?string
    {
        $name = trim((string) $name);
        if ($name === '') {
            return null;
        }

        return preg_replace('/\s+/', ' ', $name);
    }

    private function canonicalAllowedMapelName(?string $name): ?string
    {
        $normalized = $this->normalizeMapelName($name);
        if (!$normalized) {
            return null;
        }

        $key = strtolower($normalized);
        return self::ALLOWED_MAPEL_CANONICAL[$key] ?? null;
    }

    private function resolveTeacherMapelNames(int $userId): Collection
    {
        $pengajar = Pengajar::with('mataPelajaran')->where('user_id', $userId)->first();
        if (!$pengajar) {
            return collect();
        }

        $names = collect([
            $this->canonicalAllowedMapelName($pengajar->mataPelajaran?->nama_mapel),
        ]);

        $classNames = \DB::table('kelas as k')
            ->join('mata_pelajaran as mp', 'k.mata_pelajaran_id', '=', 'mp.id')
            ->where('k.pengajar_id', $pengajar->id)
            ->pluck('mp.nama_mapel');

        $names = $names->merge(
            collect($classNames)->map(fn ($name) => $this->canonicalAllowedMapelName($name))
        );

        return $names
            ->filter()
            ->unique(fn ($name) => strtolower((string) $name))
            ->values();
    }

    private function resolveTeacherSubjects(int $userId): Collection
    {
        $mapelNames = $this->resolveTeacherMapelNames($userId);
        if ($mapelNames->isEmpty()) {
            return collect();
        }

        return $mapelNames->map(function (string $mapelName) {
            $subject = Subject::query()
                ->whereRaw('LOWER(name) = ?', [strtolower($mapelName)])
                ->orWhere('slug', Str::slug($mapelName))
                ->first();

            if (!$subject) {
                $subject = Subject::create([
                    'name' => $mapelName,
                    'slug' => Str::slug($mapelName),
                    'icon' => 'book',
                ]);
            }

            return $subject;
        })->filter()->unique('id')->values();
    }

    private function resolveTeacherSubject()
    {
        $user = Auth::user();
        return $this->resolveTeacherSubjects($user?->id ?? 0)->first();
    }

    private function resolveTeacherTingkat(?User $user): ?string
    {
        $tingkat = $user?->pengajar?->tingkat;
        if (!$tingkat) {
            $jadwalRows = $this->fetchPengajarJadwalRows($user?->id ?? 0);
            $teacherMeta = $this->resolveTeacherMeta($user?->id ?? 0, $jadwalRows);
            $tingkat = str_replace('Kelas ', '', (string) ($teacherMeta['tingkat'] ?? ''));
        }

        $tingkat = trim((string) $tingkat);
        return in_array($tingkat, ['10', '11', '12'], true) ? $tingkat : null;
    }

    private function extractYoutubeVideoId(?string $url): ?string
    {
        $url = trim((string) $url);
        if ($url === '' || !filter_var($url, FILTER_VALIDATE_URL)) {
            return null;
        }

        $parts = parse_url($url);
        $host = strtolower((string) ($parts['host'] ?? ''));
        $host = preg_replace('/^www\./', '', $host);
        $path = trim((string) ($parts['path'] ?? ''), '/');
        $segments = $path === '' ? [] : explode('/', $path);

        $videoId = '';
        if ($host === 'youtu.be') {
            $videoId = $segments[0] ?? '';
        } elseif (in_array($host, ['youtube.com', 'm.youtube.com', 'music.youtube.com', 'youtube-nocookie.com'], true)) {
            parse_str((string) ($parts['query'] ?? ''), $query);
            $videoId = (string) ($query['v'] ?? '');

            if ($videoId === '' && count($segments) >= 2 && in_array($segments[0], ['embed', 'shorts', 'live'], true)) {
                $videoId = (string) $segments[1];
            }
        }

        return preg_match('/^[A-Za-z0-9_-]{11}$/', $videoId) ? $videoId : null;
    }

    private function normalizeYoutubeUrl(?string $url): ?string
    {
        $videoId = $this->extractYoutubeVideoId($url);
        return $videoId ? 'https://www.youtube.com/watch?v=' . $videoId : null;
    }

    private function resolvePublicFileUrl(?string $filePath): ?string
    {
        $filePath = trim((string) $filePath);
        if ($filePath === '') {
            return null;
        }

        if (Str::startsWith($filePath, ['http://', 'https://'])) {
            return $filePath;
        }

        return asset('storage/' . ltrim($filePath, '/'));
    }

    public function dashboard()
    {
        $user = Auth::user();
        if (!$user || ($user->role ?? '') !== 'pengajar') {
            abort(403);
        }

        $today = Carbon::now();
        $this->ensureMonthlySchedule($today);
        $todayLabel = $today->translatedFormat('d F Y');
        $jadwalRows = $this->fetchPengajarJadwalRows($user->id, $today);
        $teacherMeta = $this->resolveTeacherMeta($user->id, $jadwalRows);
        $primaryMapel = $teacherMeta['mapel'] !== 'Belum ditetapkan' ? $teacherMeta['mapel'] : null;
        $primaryTingkat = $teacherMeta['tingkat'] !== 'Menunggu penugasan' ? str_replace('Kelas ', '', $teacherMeta['tingkat']) : null;

        $summary = [
            ['label' => 'Mapel Utama', 'value' => $primaryMapel ?? '-', 'theme' => 'teal', 'icon' => 'bi-lightning-charge-fill'],
            ['label' => 'Fokus Kelas', 'value' => $primaryTingkat ? 'Kelas ' . $primaryTingkat : '-', 'theme' => 'amber', 'icon' => 'bi-mortarboard-fill'],
            ['label' => 'Status Pengajar', 'value' => 'Aktif', 'theme' => 'purple', 'icon' => 'bi-person-check-fill'],
        ];

        return view('pengajar', compact('user', 'todayLabel', 'summary', 'teacherMeta'));
    }

    public function jadwal()
    {
        $user = Auth::user();
        if (!$user || ($user->role ?? '') !== 'pengajar') {
            abort(403);
        }

        $month = Carbon::now();
        $this->ensureMonthlySchedule($month);
        $jadwalRows = $this->fetchPengajarJadwalRows($user->id, null, $month);
        $teacherMeta = $this->resolveTeacherMeta($user->id, $jadwalRows);

        $jadwalList = $jadwalRows->map(function ($row) {
            $jamMulai = $row->jam_mulai ? substr((string) $row->jam_mulai, 0, 5) : '';
            $jamSelesai = $row->jam_selesai ? substr((string) $row->jam_selesai, 0, 5) : '';
            $tanggal = $row->tanggal ? Carbon::parse($row->tanggal) : null;
            $tingkat = $this->extractTingkat($row->nama_kelas);
            return [
                'mapel' => $row->mapel,
                'hari' => $tanggal ? $tanggal->isoFormat('dddd, D MMMM YYYY') : '-',
                'tingkat' => $tingkat ?? '-',
                'jam' => trim($jamMulai . ' - ' . $jamSelesai),
                'kelas' => $row->nama_kelas ?? ($tingkat ? 'Kelas ' . $tingkat : 'Kelas'),
            ];
        })->all();

        return view('pengajar_jadwal', compact('user', 'teacherMeta', 'jadwalList'));
    }

    public function materi()
    {
        $user = Auth::user();
        if (!$user || ($user->role ?? '') !== 'pengajar') {
            abort(403);
        }

        $jadwalRows = $this->fetchPengajarJadwalRows($user->id);
        $teacherMeta = $this->resolveTeacherMeta($user->id, $jadwalRows);
        $subjects = $this->resolveTeacherSubjects($user->id)->sortBy('name')->values();
        $defaultSubject = $subjects->first();
        $materialsQuery = Material::with('subject')->latest();
        if ($subjects->isNotEmpty()) {
            $materialsQuery->whereIn('subject_id', $subjects->pluck('id')->all());
        } else {
            $materialsQuery->whereRaw('1 = 0');
        }
        $materials = $materialsQuery->paginate(10);
        $semesterPptLinks = [1 => null, 2 => null];
        $semesterVideoLinks = [1 => [], 2 => []];
        if ($subjects->isNotEmpty()) {
            $subjectIds = $subjects->pluck('id')->all();
            $pptBySemester = Material::query()
                ->whereIn('subject_id', $subjectIds)
                ->where('type', 'ppt')
                ->whereIn('semester', [1, 2])
                ->orderByDesc('updated_at')
                ->orderByDesc('id')
                ->get()
                ->groupBy('semester')
                ->map(fn ($rows) => $rows->first());

            foreach ([1, 2] as $semesterNo) {
                $pptMaterial = $pptBySemester->get($semesterNo);
                $semesterPptLinks[$semesterNo] = $this->resolvePublicFileUrl($pptMaterial->file_path ?? null);
            }

            $videoBySemester = Material::query()
                ->whereIn('subject_id', $subjectIds)
                ->where('type', 'video')
                ->whereIn('semester', [1, 2])
                ->orderByDesc('updated_at')
                ->orderByDesc('id')
                ->get()
                ->groupBy('semester');

            foreach ([1, 2] as $semesterNo) {
                $semesterVideoLinks[$semesterNo] = collect($videoBySemester->get($semesterNo, collect()))
                    ->pluck('youtube_link')
                    ->map(fn ($link) => trim((string) $link))
                    ->filter()
                    ->unique()
                    ->values()
                    ->all();
            }
        }

        $materiList = [
            [
                'title' => 'Materi Utama',
                'desc' => 'Unggah materi untuk siswa kelas sesuai jadwal yang aktif.',
                'status' => 'Siap',
            ],
            [
                'title' => 'Slide Presentasi',
                'desc' => 'Kumpulkan file PPT untuk setiap pertemuan.',
                'status' => 'Draft',
            ],
            [
                'title' => 'Tugas Harian',
                'desc' => 'Buat tugas mingguan untuk kelas fokus.',
                'status' => 'Kosong',
            ],
        ];

        return view('pengajar_materi', compact('user', 'teacherMeta', 'materiList', 'subjects', 'defaultSubject', 'materials', 'semesterPptLinks', 'semesterVideoLinks'));
    }

    public function updateSemesterVideos(Request $request)
    {
        $user = Auth::user();
        if (!$user || ($user->role ?? '') !== 'pengajar') {
            abort(403);
        }

        $teacherSubjects = $this->resolveTeacherSubjects($user->id);
        if ($teacherSubjects->isEmpty()) {
            return back()->with('error', 'Mapel pengajar belum ditetapkan. Hubungi admin.');
        }

        $tingkat = $this->resolveTeacherTingkat($user);
        if (!$tingkat) {
            return back()->with('error', 'Kelas pengajar belum ditetapkan. Hubungi admin.');
        }

        $data = $request->validate([
            'youtube_links_sem1' => 'nullable|string',
            'youtube_links_sem2' => 'nullable|string',
        ]);

        $subject = $teacherSubjects->first();
        if (!$subject) {
            return back()->with('error', 'Mapel pengajar tidak valid.');
        }

        $parseLinks = function (?string $raw): array {
            $raw = (string) $raw;
            if (trim($raw) === '') {
                return [];
            }

            preg_match_all('/https?:\/\/[^\s,;]+/i', $raw, $matches);
            $urls = collect($matches[0] ?? [])
                ->map(fn ($url) => trim((string) $url))
                ->filter()
                ->values();

            if ($urls->isEmpty()) {
                $urls = collect(preg_split('/\r\n|\r|\n|,|;/', $raw))
                    ->map(fn ($line) => trim((string) $line))
                    ->filter()
                    ->values();
            }

            return $urls
                ->unique()
                ->values()
                ->all();
        };

        $linksBySemester = [
            1 => $parseLinks($data['youtube_links_sem1'] ?? null),
            2 => $parseLinks($data['youtube_links_sem2'] ?? null),
        ];

        if (count($linksBySemester[1]) === 0 && count($linksBySemester[2]) === 0) {
            return back()->with('error', 'Isi minimal satu link YouTube (pisah per baris) pada salah satu semester.');
        }

        $savedCount = 0;
        foreach ($linksBySemester as $semester => $links) {
            if (empty($links)) {
                continue;
            }

            $normalizedLinks = [];
            foreach ($links as $link) {
                $normalized = $this->normalizeYoutubeUrl($link);
                if (!$normalized) {
                    return back()->with('error', "Link Semester {$semester} harus berupa URL YouTube yang valid: {$link}");
                }
                $normalizedLinks[] = $normalized;
            }

            Material::query()
                ->where('subject_id', $subject->id)
                ->where('type', 'video')
                ->where('semester', $semester)
                ->where(function ($query) use ($tingkat) {
                    $query->where('kelas', $tingkat)
                        ->orWhere('kelas', 'Kelas ' . $tingkat);
                })
                ->delete();

            foreach (array_values(array_unique($normalizedLinks)) as $index => $normalizedLink) {
                Material::create([
                    'subject_id' => $subject->id,
                    'title' => 'Video Pembelajaran ' . $subject->name . ' Semester ' . $semester . ' #' . ($index + 1),
                    'description' => 'Video pembelajaran semester ' . $semester . ' untuk ' . $subject->name . '.',
                    'type' => 'video',
                    'semester' => $semester,
                    'mapel' => $subject->name,
                    'kelas' => $tingkat,
                    'file_path' => null,
                    'youtube_link' => $normalizedLink,
                ]);
                $savedCount++;
            }
        }

        return back()->with('success', "Link video semester berhasil diperbarui ({$savedCount} link tersimpan).");
    }

    public function soal(Request $request)
    {
        $user = Auth::user();
        if (!$user || ($user->role ?? '') !== 'pengajar') {
            abort(403);
        }

        $pengajarId = $user->pengajar?->id;
        if (!$pengajarId) {
            return back()->with('error', 'Profil pengajar belum lengkap. Hubungi admin.');
        }

        $jadwalRows = $this->fetchPengajarJadwalRows($user->id);
        $teacherMeta = $this->resolveTeacherMeta($user->id, $jadwalRows);
        $subject = $this->resolveTeacherSubject();
        $perPage = 10;
        $selectedSemester = (int) $request->query('semester', 1);
        if (!in_array($selectedSemester, [1, 2], true)) {
            $selectedSemester = 1;
        }

        $baseQuery = QuizQuestion::with('subject')
            ->where('pengajar_id', $pengajarId);

        $semester1Questions = (clone $baseQuery)
            ->where(function ($query) {
                $query->where('semester', 1)->orWhereNull('semester');
            })
            ->latest()
            ->paginate($perPage, ['*'], 'semester1_page')
            ->withQueryString();

        $semester2Questions = (clone $baseQuery)
            ->where('semester', 2)
            ->latest()
            ->paginate($perPage, ['*'], 'semester2_page')
            ->withQueryString();

        return view('pengajar_soal_index', compact(
            'user',
            'teacherMeta',
            'subject',
            'semester1Questions',
            'semester2Questions',
            'selectedSemester'
        ));
    }

    public function createSoal()
    {
        $user = Auth::user();
        if (!$user || ($user->role ?? '') !== 'pengajar') {
            abort(403);
        }

        $pengajarId = $user->pengajar?->id;
        if (!$pengajarId) {
            return back()->with('error', 'Profil pengajar belum lengkap. Hubungi admin.');
        }

        $jadwalRows = $this->fetchPengajarJadwalRows($user->id);
        $teacherMeta = $this->resolveTeacherMeta($user->id, $jadwalRows);
        $subject = $this->resolveTeacherSubject();

        return view('pengajar_soal_create', compact('user', 'teacherMeta', 'subject'));
    }

    public function storeSoal(Request $request)
    {
        $user = Auth::user();
        if (!$user || ($user->role ?? '') !== 'pengajar') {
            abort(403);
        }

        $pengajarId = $user->pengajar?->id;
        if (!$pengajarId) {
            return back()->with('error', 'Profil pengajar belum lengkap. Hubungi admin.');
        }

        $subject = $this->resolveTeacherSubject();
        if (!$subject) {
            return back()->with('error', 'Mapel pengajar belum ditetapkan. Hubungi admin.');
        }

        $autoTingkat = $user->pengajar?->tingkat;
        if (!$autoTingkat && !empty(($this->resolveTeacherMeta($user->id, $this->fetchPengajarJadwalRows($user->id))['tingkat'] ?? null))) {
            $autoTingkat = str_replace('Kelas ', '', (string) ($this->resolveTeacherMeta($user->id, $this->fetchPengajarJadwalRows($user->id))['tingkat'] ?? ''));
        }
        if (!$autoTingkat || !in_array($autoTingkat, ['10', '11', '12'], true)) {
            return back()->with('error', 'Kelas pengajar belum ditetapkan. Hubungi admin.');
        }

        $data = $request->validate([
            'semester' => 'required|in:1,2',
            'question' => 'required|string|max:2000',
            'options' => 'required|array|size:4',
            'options.*' => 'required|string|max:255',
            'answer_index' => 'required|integer|min:0|max:3',
            'explanation' => 'required|string|max:2000',
            'is_active' => 'nullable|boolean',
        ]);

        QuizQuestion::create([
            'pengajar_id' => $pengajarId,
            'subject_id' => $subject->id,
            'tingkat' => $autoTingkat,
            'semester' => (int) $data['semester'],
            'question' => $data['question'],
            'options' => array_values($data['options']),
            'answer_index' => $data['answer_index'],
            'explanation' => $data['explanation'],
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);

        return redirect()
            ->route('pengajar.soal', ['semester' => (int) $data['semester']])
            ->with('success', 'Soal berhasil ditambahkan.');
    }

    public function storeSoalBulk(Request $request)
    {
        $user = Auth::user();
        if (!$user || ($user->role ?? '') !== 'pengajar') {
            abort(403);
        }

        $pengajarId = $user->pengajar?->id;
        if (!$pengajarId) {
            return back()->with('error', 'Profil pengajar belum lengkap. Hubungi admin.');
        }

        $subject = $this->resolveTeacherSubject();
        if (!$subject) {
            return back()->with('error', 'Mapel pengajar belum ditetapkan. Hubungi admin.');
        }

        $data = $request->validate([
            'bulk_text' => 'required|string|min:10',
            'semester' => 'required|in:1,2',
        ]);

        $autoTingkat = $user->pengajar?->tingkat;
        if (!$autoTingkat && !empty(($this->resolveTeacherMeta($user->id, $this->fetchPengajarJadwalRows($user->id))['tingkat'] ?? null))) {
            $autoTingkat = str_replace('Kelas ', '', (string) ($this->resolveTeacherMeta($user->id, $this->fetchPengajarJadwalRows($user->id))['tingkat'] ?? ''));
        }
        if (!$autoTingkat || !in_array($autoTingkat, ['10', '11', '12'], true)) {
            return back()->with('error', 'Kelas pengajar belum ditetapkan. Hubungi admin.');
        }

        $text = str_replace("\r\n", "\n", trim($data['bulk_text']));
        $rawBlocks = preg_split('/(?:^|\n)\s*#?\s*SOAL\b/i', $text);
        $errors = [];
        $rows = [];

        foreach ($rawBlocks as $blockIndex => $rawBlock) {
            $block = trim($rawBlock);
            if ($block === '') {
                continue;
            }

            $block = preg_replace('/#END.*/is', '', $block);
            $lines = array_values(array_filter(array_map('trim', explode("\n", $block)), fn($line) => $line !== ''));

            $question = null;
            $explanation = null;
            $tingkat = null;
            $options = ['A' => null, 'B' => null, 'C' => null, 'D' => null];
            $answerIndex = null;
            $currentField = null;

            foreach ($lines as $line) {
                if (preg_match('/^Kelas\s*:\s*(10|11|12)\s*$/i', $line, $m)) {
                    $tingkat = $m[1];
                    $currentField = null;
                    continue;
                }
                if (preg_match('/^(?:Pertanyaan|Soal)\s*[:\-]\s*(.+)$/i', $line, $m)) {
                    $question = trim($m[1]);
                    $currentField = 'question';
                    continue;
                }
                if (preg_match('/^(?:Penjelasan|Pembahasan)\s*[:\-]\s*(.+)$/i', $line, $m)) {
                    $explanation = trim($m[1]);
                    $currentField = 'explanation';
                    continue;
                }
                if (preg_match('/^[\-\*\•\s]*([A-D])\s*[:\.\)\-]\s*(.+)$/i', $line, $m)) {
                    $letter = strtoupper($m[1]);
                    $options[$letter] = trim($m[2]);
                    $currentField = null;
                    continue;
                }
                if (preg_match('/^(?:Jawaban(?:\s*Benar)?|Kunci(?:\s*Jawaban)?)\s*[:\-]\s*([A-D])\s*$/i', $line, $m)) {
                    $answerIndex = ord(strtoupper($m[1])) - 65;
                    $currentField = null;
                    continue;
                }
                if ($currentField === 'question') {
                    $question = trim($question . ' ' . $line);
                } elseif ($currentField === 'explanation') {
                    $explanation = trim($explanation . ' ' . $line);
                }
            }

            if (!$tingkat || $tingkat !== $autoTingkat) {
                $tingkat = $autoTingkat;
            }

            $missing = [];
            if (!$question) $missing[] = 'Pertanyaan';
            if (in_array(null, $options, true)) $missing[] = 'Opsi A-D';
            if ($answerIndex === null) $missing[] = 'Jawaban';
            if (!$explanation) $missing[] = 'Penjelasan';

            if (!empty($missing)) {
                $errors[] = 'Blok #' . (count($rows) + count($errors) + 1) . ': ' . implode(', ', $missing) . ' belum diisi.';
                continue;
            }

            $rows[] = [
                'pengajar_id' => $pengajarId,
                'subject_id' => $subject->id,
                'tingkat' => $tingkat,
                'semester' => (int) $data['semester'],
                'question' => $question,
                'options' => array_values($options),
                'answer_index' => $answerIndex,
                'explanation' => $explanation,
                'is_active' => true,
            ];
        }

        if (count($rows) === 0) {
            return back()->with('error', 'Tidak ada soal valid yang bisa disimpan.')->with('bulk_errors', $errors);
        }

        if (!empty($errors)) {
            return back()->with('error', 'Ada soal yang tidak lengkap. Periksa kembali formatnya.')->with('bulk_errors', $errors);
        }

        DB::transaction(function () use ($rows) {
            foreach ($rows as $row) {
                QuizQuestion::create($row);
            }
        });

        return redirect()
            ->route('pengajar.soal', ['semester' => (int) $data['semester']])
            ->with('success', 'Berhasil menambahkan ' . count($rows) . ' soal sekaligus.');
    }

    public function editSoal(int $id)
    {
        $user = Auth::user();
        if (!$user || ($user->role ?? '') !== 'pengajar') {
            abort(403);
        }

        $pengajarId = $user->pengajar?->id;
        if (!$pengajarId) {
            return back()->with('error', 'Profil pengajar belum lengkap. Hubungi admin.');
        }

        $question = QuizQuestion::where('pengajar_id', $pengajarId)->findOrFail($id);
        $jadwalRows = $this->fetchPengajarJadwalRows($user->id);
        $teacherMeta = $this->resolveTeacherMeta($user->id, $jadwalRows);
        $subject = $this->resolveTeacherSubject();

        return view('pengajar_soal_edit', compact('user', 'teacherMeta', 'subject', 'question'));
    }

    public function updateSoal(Request $request, int $id)
    {
        $user = Auth::user();
        if (!$user || ($user->role ?? '') !== 'pengajar') {
            abort(403);
        }

        $pengajarId = $user->pengajar?->id;
        if (!$pengajarId) {
            return back()->with('error', 'Profil pengajar belum lengkap. Hubungi admin.');
        }

        $question = QuizQuestion::where('pengajar_id', $pengajarId)->findOrFail($id);

        $autoTingkat = $user->pengajar?->tingkat;
        if (!$autoTingkat && !empty(($this->resolveTeacherMeta($user->id, $this->fetchPengajarJadwalRows($user->id))['tingkat'] ?? null))) {
            $autoTingkat = str_replace('Kelas ', '', (string) ($this->resolveTeacherMeta($user->id, $this->fetchPengajarJadwalRows($user->id))['tingkat'] ?? ''));
        }
        if (!$autoTingkat || !in_array($autoTingkat, ['10', '11', '12'], true)) {
            return back()->with('error', 'Kelas pengajar belum ditetapkan. Hubungi admin.');
        }

        $data = $request->validate([
            'semester' => 'required|in:1,2',
            'question' => 'required|string|max:2000',
            'options' => 'required|array|size:4',
            'options.*' => 'required|string|max:255',
            'answer_index' => 'required|integer|min:0|max:3',
            'explanation' => 'required|string|max:2000',
            'is_active' => 'nullable|boolean',
        ]);

        $question->update([
            'tingkat' => $autoTingkat,
            'semester' => (int) $data['semester'],
            'question' => $data['question'],
            'options' => array_values($data['options']),
            'answer_index' => $data['answer_index'],
            'explanation' => $data['explanation'],
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);

        return redirect()
            ->route('pengajar.soal', ['semester' => (int) $data['semester']])
            ->with('success', 'Soal berhasil diperbarui.');
    }

    public function destroySoal(int $id)
    {
        $user = Auth::user();
        if (!$user || ($user->role ?? '') !== 'pengajar') {
            abort(403);
        }

        $pengajarId = $user->pengajar?->id;
        if (!$pengajarId) {
            return back()->with('error', 'Profil pengajar belum lengkap. Hubungi admin.');
        }

        $question = QuizQuestion::where('pengajar_id', $pengajarId)->findOrFail($id);
        $question->delete();

        return back()->with('success', 'Soal berhasil dihapus.');
    }

    public function createMateri()
    {
        $user = Auth::user();
        if (!$user || ($user->role ?? '') !== 'pengajar') {
            abort(403);
        }

        $jadwalRows = $this->fetchPengajarJadwalRows($user->id);
        $teacherMeta = $this->resolveTeacherMeta($user->id, $jadwalRows);
        $subjects = $this->resolveTeacherSubjects($user->id)->sortBy('name')->values();
        $defaultSubject = $subjects->first();

        return view('pengajar_materi_create', compact('user', 'teacherMeta', 'subjects', 'defaultSubject'));
    }

    public function storeMateri(Request $request)
    {
        $user = Auth::user();
        if (!$user || ($user->role ?? '') !== 'pengajar') {
            abort(403);
        }

        $teacherSubjects = $this->resolveTeacherSubjects($user->id);
        if ($teacherSubjects->isEmpty()) {
            return back()->with('error', 'Mapel pengajar belum ditetapkan. Hubungi admin.');
        }
        $tingkat = $this->resolveTeacherTingkat($user);
        if (!$tingkat) {
            return back()->with('error', 'Kelas pengajar belum ditetapkan. Hubungi admin.');
        }

        $data = $request->validate([
            'subject_id' => ['required', 'integer', Rule::in($teacherSubjects->pluck('id')->all())],
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'type' => 'required|in:ppt,video',
            'semester' => 'required|in:1,2',
            'file' => 'nullable|required_if:type,ppt|file|mimes:pdf,ppt,pptx|max:512000',
            'youtube_link' => [
                'nullable',
                'required_if:type,video',
                'url',
                'max:255',
                function ($attribute, $value, $fail) {
                    if ($value && !$this->normalizeYoutubeUrl((string) $value)) {
                        $fail('Link YouTube harus berupa URL video YouTube yang valid.');
                    }
                },
            ],
        ], [
            'file.max' => 'Ukuran file maksimal 500MB.',
        ]);

        $subject = $teacherSubjects->firstWhere('id', (int) $data['subject_id']);
        if (!$subject) {
            return back()->with('error', 'Mapel tidak valid untuk akun pengajar ini.');
        }

        $data['kelas'] = $tingkat;
        $data['mapel'] = $subject->name;

        $filePath = null;
        $youtubeLink = null;

        $existing = Material::where('subject_id', $data['subject_id'])
            ->where('type', $data['type'])
            ->where('semester', (int) $data['semester'])
            ->where(function ($query) use ($data) {
                $query->where('kelas', $data['kelas'])
                    ->orWhere('kelas', 'Kelas ' . $data['kelas']);
            })
            ->first();

        if ($data['type'] === 'ppt' && $request->hasFile('file')) {
            $extension = $request->file('file')->getClientOriginalExtension();
            $safeName = Str::slug(($subject?->slug ?? 'materi') . '-' . $data['type'] . '-sem' . $data['semester'] . '-' . Str::limit($data['title'], 30, ''));
            $filename = $safeName . '-' . time() . '.' . $extension;
            $filePath = $request->file('file')->storeAs('materi/' . $data['type'], $filename, 'public');
        }

        if ($data['type'] === 'video') {
            $youtubeLink = $this->normalizeYoutubeUrl($data['youtube_link'] ?? null);
        }

        if ($existing) {
            if ($filePath && $existing->file_path) {
                Storage::disk('public')->delete($existing->file_path);
            }

            $existing->update([
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'mapel' => $data['mapel'],
                'kelas' => $data['kelas'],
                'file_path' => $filePath ?: $existing->file_path,
                'youtube_link' => $youtubeLink,
            ]);

            return redirect()->route('pengajar.materi')->with('success', 'Materi yang ada diperbarui.');
        }

        Material::create([
            'subject_id' => $data['subject_id'],
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'type' => $data['type'],
            'semester' => (int) $data['semester'],
            'mapel' => $data['mapel'],
            'kelas' => $data['kelas'],
            'file_path' => $filePath,
            'youtube_link' => $youtubeLink,
        ]);

        return redirect()->route('pengajar.materi')->with('success', 'Materi berhasil ditambahkan.');
    }

    public function editMateri(int $id)
    {
        $user = Auth::user();
        if (!$user || ($user->role ?? '') !== 'pengajar') {
            abort(403);
        }

        $material = Material::with('subject')->findOrFail($id);
        $subjects = $this->resolveTeacherSubjects($user->id)->sortBy('name')->values();
        if ($subjects->isEmpty() || !$subjects->pluck('id')->contains($material->subject_id)) {
            abort(403);
        }

        $jadwalRows = $this->fetchPengajarJadwalRows($user->id);
        $teacherMeta = $this->resolveTeacherMeta($user->id, $jadwalRows);
        $defaultSubject = $subjects->firstWhere('id', $material->subject_id) ?? $subjects->first();
        $tingkat = $this->resolveTeacherTingkat($user);

        $sameTrackMaterials = Material::query()
            ->where('subject_id', $material->subject_id)
            ->where('type', $material->type)
            ->whereIn('semester', [1, 2])
            ->where(function ($query) use ($tingkat) {
                if ($tingkat) {
                    $query->where('kelas', $tingkat)
                        ->orWhere('kelas', 'Kelas ' . $tingkat);
                }
                $query->orWhereNull('kelas')
                    ->orWhere('kelas', '');
            })
            ->get(['id', 'semester']);

        $semesterMaterialIds = [
            1 => null,
            2 => null,
        ];
        foreach ($sameTrackMaterials as $row) {
            $sem = (int) $row->semester;
            if (in_array($sem, [1, 2], true) && !$semesterMaterialIds[$sem]) {
                $semesterMaterialIds[$sem] = (int) $row->id;
            }
        }
        $semesterMaterialIds[(int) $material->semester] = (int) $material->id;

        return view('pengajar_materi_edit', compact('user', 'teacherMeta', 'subjects', 'defaultSubject', 'material', 'semesterMaterialIds'));
    }

    public function updateMateri(Request $request, int $id)
    {
        $user = Auth::user();
        if (!$user || ($user->role ?? '') !== 'pengajar') {
            abort(403);
        }

        $material = Material::findOrFail($id);
        $teacherSubjects = $this->resolveTeacherSubjects($user->id);
        if ($teacherSubjects->isEmpty() || !$teacherSubjects->pluck('id')->contains($material->subject_id)) {
            abort(403);
        }
        $tingkat = $this->resolveTeacherTingkat($user);
        if (!$tingkat) {
            return back()->with('error', 'Kelas pengajar belum ditetapkan. Hubungi admin.');
        }

        $data = $request->validate([
            'subject_id' => ['required', 'integer', Rule::in($teacherSubjects->pluck('id')->all())],
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'type' => 'required|in:ppt,rangkuman,video',
            'semester' => 'required|in:1,2',
            'file' => 'nullable|file|mimes:pdf,ppt,pptx|max:512000',
            'youtube_link' => [
                'nullable',
                'required_if:type,video',
                'url',
                'max:255',
                function ($attribute, $value, $fail) {
                    if ($value && !$this->normalizeYoutubeUrl((string) $value)) {
                        $fail('Link YouTube harus berupa URL video YouTube yang valid.');
                    }
                },
            ],
        ], [
            'file.max' => 'Ukuran file maksimal 500MB.',
        ]);

        $subject = $teacherSubjects->firstWhere('id', (int) $data['subject_id']);
        if (!$subject) {
            return back()->with('error', 'Mapel tidak valid untuk akun pengajar ini.');
        }

        $data['kelas'] = $tingkat;
        $data['mapel'] = $subject->name;

        $filePath = $material->file_path;
        $youtubeLink = $material->youtube_link;

        if (in_array($data['type'], ['ppt', 'rangkuman'], true) && $request->hasFile('file')) {
            if ($material->file_path) {
                Storage::disk('public')->delete($material->file_path);
            }
            $extension = $request->file('file')->getClientOriginalExtension();
            $safeName = Str::slug(($subject?->slug ?? 'materi') . '-' . $data['type'] . '-sem' . $data['semester'] . '-' . Str::limit($data['title'], 30, ''));
            $filename = $safeName . '-' . time() . '.' . $extension;
            $filePath = $request->file('file')->storeAs('materi/' . $data['type'], $filename, 'public');
            $youtubeLink = null;
        }

        if ($data['type'] === 'video') {
            $youtubeLink = $this->normalizeYoutubeUrl($data['youtube_link'] ?? null);
            if (!$youtubeLink) {
                return back()->withInput()->with('error', 'Link video harus berupa URL YouTube yang valid.');
            }
            $filePath = null;
        }

        $material->update([
            'subject_id' => $data['subject_id'],
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'type' => $data['type'],
            'semester' => (int) $data['semester'],
            'mapel' => $data['mapel'],
            'kelas' => $data['kelas'],
            'file_path' => $filePath,
            'youtube_link' => $youtubeLink,
        ]);

        return redirect()->route('pengajar.materi')->with('success', 'Materi berhasil diperbarui.');
    }

    public function destroyMateri(int $id)
    {
        $user = Auth::user();
        if (!$user || ($user->role ?? '') !== 'pengajar') {
            abort(403);
        }

        $material = Material::findOrFail($id);
        $subject = $this->resolveTeacherSubject();
        if (!$subject || $material->subject_id !== $subject->id) {
            abort(403);
        }

        if ($material->file_path) {
            Storage::disk('public')->delete($material->file_path);
        }

        $material->delete();

        return redirect()->route('pengajar.materi')->with('success', 'Materi berhasil dihapus.');
    }

    public function pengaturan()
    {
        $user = Auth::user();
        if (!$user || ($user->role ?? '') !== 'pengajar') {
            abort(403);
        }

        $jadwalRows = $this->fetchPengajarJadwalRows($user->id);
        $teacherMeta = $this->resolveTeacherMeta($user->id, $jadwalRows);

        return view('pengajar_pengaturan', compact('user', 'teacherMeta'));
    }

    public function updatePhoto(Request $request)
    {
        $user = Auth::user();
        if (!$user || ($user->role ?? '') !== 'pengajar') {
            abort(403);
        }

        $request->validate([
            'profile_photo' => 'required|image|max:2048',
        ]);

        $file = $request->file('profile_photo');
        $extension = strtolower((string) ($file->getClientOriginalExtension() ?: $file->extension() ?: 'jpg'));
        $filename = 'profile-' . Str::slug((string) ($user->name ?: 'pengajar')) . '-' . $user->id . '-' . time() . '.' . $extension;
        $targetDirectory = $this->resolveProfilePhotoDirectory();
        $file->move($targetDirectory, $filename);
        $path = 'profiles/' . $filename;

        if (!empty($user->profile_photo)) {
            $this->deleteProfilePhotoFromKnownLocations((string) $user->profile_photo);
        }

        $user->update([
            'profile_photo' => $path,
        ]);

        return back()->with('success', 'Foto profil berhasil diperbarui.');
    }

    private function storageBaseDirectories(): array
    {
        return array_values(array_unique([
            public_path('storage'),
            base_path('htdocs/storage'),
            storage_path('app/public'),
        ]));
    }

    private function resolveProfilePhotoDirectory(): string
    {
        $baseDirectory = null;
        foreach ($this->storageBaseDirectories() as $candidate) {
            if (is_dir($candidate)) {
                $baseDirectory = $candidate;
                break;
            }
        }

        if (!$baseDirectory) {
            $baseDirectory = public_path('storage');
        }

        $profileDirectory = rtrim((string) $baseDirectory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'profiles';
        if (!is_dir($profileDirectory)) {
            mkdir($profileDirectory, 0755, true);
        }

        return $profileDirectory;
    }

    private function normalizeProfilePhotoRelativePath(string $path): string
    {
        $normalized = str_replace('\\', '/', trim($path));
        if ($normalized === '') {
            return '';
        }

        if (Str::contains($normalized, '/storage/')) {
            $normalized = Str::after($normalized, '/storage/');
        }

        $normalized = ltrim($normalized, '/');

        if (Str::startsWith($normalized, 'storage/')) {
            $normalized = Str::after($normalized, 'storage/');
        }

        return ltrim($normalized, '/');
    }

    private function deleteProfilePhotoFromKnownLocations(string $path): void
    {
        $relativePath = $this->normalizeProfilePhotoRelativePath($path);
        if ($relativePath === '') {
            return;
        }

        foreach ($this->storageBaseDirectories() as $baseDirectory) {
            $fullPath = rtrim((string) $baseDirectory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
            if (is_file($fullPath)) {
                @unlink($fullPath);
            }
        }

        Storage::disk('public')->delete($relativePath);
    }

    public function updateProfile(Request $request)
    {
        $user = Auth::user();
        if (!$user || ($user->role ?? '') !== 'pengajar') {
            abort(403);
        }

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $user->id,
            'no_hp' => 'nullable|string|max:20',
            'pengalaman' => 'nullable|string|max:2000',
        ]);

        $user->update([
            'name' => $data['name'],
            'email' => $data['email'],
        ]);

        if ($user->pengajar) {
            $user->pengajar->update([
                'no_hp' => $data['no_hp'] ?? $user->pengajar->no_hp,
                'pengalaman' => $data['pengalaman'] ?? $user->pengajar->pengalaman,
            ]);
        } elseif (!empty($data['no_hp'])) {
            DB::table('pengajar')->insert([
                'user_id' => $user->id,
                'no_hp' => $data['no_hp'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    public function updatePassword(Request $request)
    {
        $user = Auth::user();
        if (!$user || ($user->role ?? '') !== 'pengajar') {
            abort(403);
        }

        $request->validate([
            'current_password' => 'required',
            'password' => 'required|string|min:6|confirmed',
        ]);

        if (!Hash::check($request->input('current_password'), $user->password)) {
            return back()->withErrors(['current_password' => 'Password lama tidak sesuai.']);
        }

        $user->update([
            'password' => Hash::make($request->input('password')),
        ]);

        return back()->with('success', 'Password berhasil diperbarui.');
    }
    public function approve($id)
{
    $pengajar = User::findOrFail($id);

    $pengajar->status = 'approved';
    $pengajar->save();

    Mail::raw('Halo, pengajuan Anda sebagai pengajar telah disetujui. Sekarang Anda sudah bisa login dan menggunakan sistem. Terima kasih.', function ($message) use ($pengajar) {
        $message->to($pengajar->email)
                ->subject('Pengajuan Pengajar Disetujui')
                ->from('jatimprivatestay@gmail.com', 'JatimPrivateStay');
    });

    return back()->with('success', 'Pengajar berhasil di-approve');
}
public function reject($id)
{
    $pengajar = User::findOrFail($id);

    $pengajar->status = 'rejected';
    $pengajar->save();

    Mail::raw('Mohon maaf, pengajuan Anda sebagai pengajar belum dapat kami setujui saat ini. Silakan periksa kembali data Anda.', function ($message) use ($pengajar) {
        $message->to($pengajar->email)
                ->subject('Pengajuan Pengajar Ditolak')
                ->from('jatimprivatestay@gmail.com', 'JatimPrivateStay');
    });

    return back()->with('success', 'Pengajar ditolak');
}
}
