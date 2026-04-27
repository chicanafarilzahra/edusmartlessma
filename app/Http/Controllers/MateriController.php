<?php

namespace App\Http\Controllers;

use App\Models\Material;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class MateriController extends Controller
{
    private function allowedSubjectNames(): array
    {
        return [
            'Bahasa Indonesia',
            'Bahasa Inggris',
            'IPA',
            'IPS',
            'Matematika',
        ];
    }

    private function allowedSubjectSlugs(): array
    {
        return [
            'bahasa-indonesia',
            'bahasa-inggris',
            'ipa',
            'ips',
            'matematika',
        ];
    }

    private function subjectNameBySlug(string $slug): ?string
    {
        return [
            'bahasa-indonesia' => 'Bahasa Indonesia',
            'bahasa-inggris' => 'Bahasa Inggris',
            'ipa' => 'IPA',
            'ips' => 'IPS',
            'matematika' => 'Matematika',
        ][$slug] ?? null;
    }

    public function index()
    {
        $allowedNamesLower = array_map('strtolower', $this->allowedSubjectNames());
        $dbSubjects = Subject::query()
            ->whereIn('slug', $this->allowedSubjectSlugs())
            ->orWhereIn(DB::raw('LOWER(name)'), $allowedNamesLower)
            ->get();

        $subjects = $this->fallbackSubjects()->map(function ($fallback) use ($dbSubjects) {
            $dbMatch = $dbSubjects->first(function ($subject) use ($fallback) {
                return strtolower((string) $subject->slug) === strtolower((string) $fallback->slug)
                    || strtolower((string) $subject->name) === strtolower((string) $fallback->name);
            });

            if (!$dbMatch) {
                return $fallback;
            }

            return (object) [
                'id' => $dbMatch->id,
                'name' => $dbMatch->name ?: $fallback->name,
                'slug' => $fallback->slug,
                'icon' => $dbMatch->icon ?? $fallback->icon ?? 'book',
            ];
        });

        return view('materi.index', [
            'subjects' => $subjects,
            'breadcrumbs' => [
                ['label' => 'Materi', 'url' => route('materi.index')],
            ],
        ]);
    }

    public function showType(string $slug)
    {
        $subjectName = $this->subjectNameBySlug($slug);
        $subjectQuery = Subject::where('slug', $slug);
        if ($subjectName) {
            $subjectQuery->orWhereRaw('LOWER(name) = ?', [strtolower((string) $subjectName)]);
        }
        $subject = $subjectQuery->first();
        if (!$subject) {
            $subject = $this->fallbackSubjects()->firstWhere('slug', $slug);
        }
        if (!$subject) {
            abort(404);
        }

        return view('materi.type', [
            'subject' => $subject,
            'types' => $this->typeMeta(),
            'breadcrumbs' => [
                ['label' => 'Materi', 'url' => route('materi.index')],
                ['label' => $subject->name, 'url' => route('materi.type', $subject->slug)],
            ],
        ]);
    }

    public function showSemester(string $slug, string $type)
    {
        $subjectName = $this->subjectNameBySlug($slug);
        $subjectQuery = Subject::where('slug', $slug);
        if ($subjectName) {
            $subjectQuery->orWhereRaw('LOWER(name) = ?', [strtolower((string) $subjectName)]);
        }
        $subject = $subjectQuery->first();
        if (!$subject) {
            $subject = $this->fallbackSubjects()->firstWhere('slug', $slug);
        }
        if (!$subject) {
            abort(404);
        }
        $type = $this->resolveType($type);

        return view('materi.semester', [
            'subject' => $subject,
            'type' => $type,
            'typeMeta' => $this->typeMeta()[$type],
            'breadcrumbs' => [
                ['label' => 'Materi', 'url' => route('materi.index')],
                ['label' => $subject->name, 'url' => route('materi.type', $subject->slug)],
                ['label' => $this->typeMeta()[$type]['label'], 'url' => route('materi.semester', [$subject->slug, $type])],
            ],
        ]);
    }

    public function showMaterials(Request $request, string $slug, string $type, string $semester)
    {
        $subjectName = $this->subjectNameBySlug($slug);
        $subjectQuery = Subject::where('slug', $slug);
        if ($subjectName) {
            $subjectQuery->orWhereRaw('LOWER(name) = ?', [strtolower((string) $subjectName)]);
        }
        $subject = $subjectQuery->first();
        if (!$subject) {
            $subject = $this->fallbackSubjects()->firstWhere('slug', $slug);
        }
        if (!$subject) {
            abort(404);
        }
        $type = $this->resolveType($type);
        $semester = (int) $semester;

        if (!in_array($semester, [1, 2], true)) {
            abort(404);
        }

        $activeBab = max(1, (int) $request->integer('bab', 1));
        $studentTingkat = $this->resolveStudentTingkat();

        $useFallback = !Subject::query()->exists() || !Material::query()->exists() || !$subject instanceof Subject;
        $materials = collect();
        if ($useFallback) {
            $materials = $this->fallbackMaterials($subject, $semester, null)->values();
        } else {
            $baseQuery = $subject->materials()
                ->where('semester', $semester);

            if ($studentTingkat) {
                $kelasSpecificQuery = (clone $baseQuery)->where(function ($query) use ($studentTingkat) {
                    $query->where('kelas', $studentTingkat)
                        ->orWhere('kelas', 'Kelas ' . $studentTingkat);
                });
                $kelasSpecificMaterials = $kelasSpecificQuery
                    ->orderBy('type')
                    ->orderBy('title')
                    ->get()
                    ->values();

                $globalMaterials = (clone $baseQuery)
                    ->where(function ($query) {
                        $query->whereNull('kelas')
                            ->orWhere('kelas', '');
                    })
                    ->orderBy('type')
                    ->orderBy('title')
                    ->get()
                    ->values();

                // Gabungkan materi spesifik kelas + global.
                // Ini mencegah kasus ketika kelas-specific hanya berisi video,
                // sehingga PPT global tetap tampil untuk siswa.
                $materials = $kelasSpecificMaterials
                    ->concat($globalMaterials)
                    ->unique('id')
                    ->sortBy([
                        ['type', 'asc'],
                        ['title', 'asc'],
                    ])
                    ->values();
            } else {
                $materials = $baseQuery
                    ->orderBy('type')
                    ->orderBy('title')
                    ->get()
                    ->values();
            }
        }

        $chapters = $this->buildChapterPlans($subject, $semester, $materials, $studentTingkat);
        if ($chapters->isEmpty()) {
            $chapters = collect($this->defaultChapterBlueprint($subject->name, $semester))
                ->map(fn (array $chapter) => array_merge($chapter, [
                    'video_title' => 'Video belum tersedia',
                    'video_embed_url' => null,
                    'summary_points' => $chapter['summary_points'] ?? [],
                    'latihan_url' => route('public.latihan_soal', [
                        'mapel' => $subject->slug,
                        'semester' => $semester,
                        'bab' => $chapter['number'],
                        'tingkat' => $studentTingkat,
                    ]),
                ]));
        }

        $activeBab = min($activeBab, $chapters->count());
        $activeChapter = $chapters->firstWhere('number', $activeBab) ?? $chapters->first();

        $pptMaterial = $materials->first(fn ($item) => ($item->type ?? null) === 'ppt');
        $pptUrl = $this->resolvePublicFileUrl($pptMaterial->file_path ?? null);
        $pptViewerUrl = $this->buildPptViewerUrl($pptUrl, 1);
        $semesterVideoEmbeds = $materials
            ->where('type', 'video')
            ->pluck('youtube_embed_url')
            ->filter()
            ->unique()
            ->values();

        $currentIndex = $chapters->search(fn ($item) => ($item['number'] ?? null) === ($activeChapter['number'] ?? null));
        $previousChapter = $currentIndex !== false && $currentIndex > 0 ? $chapters->get($currentIndex - 1) : null;
        $nextChapter = $currentIndex !== false && $currentIndex < $chapters->count() - 1 ? $chapters->get($currentIndex + 1) : null;

        return view('materi.list', [
            'subject' => $subject,
            'type' => $type,
            'typeMeta' => $this->typeMeta(),
            'semester' => $semester,
            'materials' => $materials,
            'chapters' => $chapters,
            'activeChapter' => $activeChapter,
            'activeBab' => $activeBab,
            'previousChapter' => $previousChapter,
            'nextChapter' => $nextChapter,
            'pptUrl' => $pptUrl,
            'pptViewerUrl' => $pptViewerUrl,
            'pptTitle' => $pptMaterial->title ?? ('PPT ' . $subject->name . ' Semester ' . $semester),
            'semesterVideoEmbeds' => $semesterVideoEmbeds,
            'kelas' => $studentTingkat,
            'breadcrumbs' => [
                ['label' => 'Materi', 'url' => route('materi.index')],
                ['label' => $subject->name, 'url' => route('materi.type', $subject->slug)],
                ['label' => 'Alur Belajar', 'url' => route('materi.semester', [$subject->slug, $type])],
                ['label' => "Semester {$semester}", 'url' => route('materi.list', [$subject->slug, $type, $semester])],
            ],
        ]);
    }

    private function resolveType(string $type): string
    {
        $type = strtolower($type);
        $types = array_keys($this->typeMeta());

        if (!in_array($type, $types, true)) {
            abort(404);
        }

        return $type;
    }

    private function typeMeta(): array
    {
        return [
            'ppt' => [
                'label' => 'Alur Materi',
                'description' => 'Video, PPT, ringkasan, dan latihan terstruktur per semester.',
                'icon' => 'presentation',
            ],
            'rangkuman' => [
                'label' => 'Alur Materi',
                'description' => 'Video, PPT, ringkasan, dan latihan terstruktur per semester.',
                'icon' => 'notes',
            ],
            'video' => [
                'label' => 'Alur Materi',
                'description' => 'Video, PPT, ringkasan, dan latihan terstruktur per semester.',
                'icon' => 'video',
            ],
        ];
    }

    private function buildChapterPlans(object $subject, int $semester, Collection $materials, ?string $studentTingkat = null): Collection
    {
        $isKelasMatch = function ($item) use ($studentTingkat): int {
            if (!$studentTingkat) {
                return 0;
            }

            $kelas = trim((string) ($item->kelas ?? ''));
            return in_array($kelas, [$studentTingkat, 'Kelas ' . $studentTingkat], true) ? 1 : 0;
        };

        $videos = $materials
            ->where('type', 'video')
            ->sortByDesc(fn ($item) => $isKelasMatch($item))
            ->values();
        $summaries = $materials->where('type', 'rangkuman')->values();
        $baseBlueprint = $this->defaultChapterBlueprint($subject->name, $semester);

        return collect($baseBlueprint)->map(function (array $chapter, int $index) use ($videos, $summaries, $subject, $semester, $studentTingkat) {
            $chapterNumber = (int) $chapter['number'];

            $videoMaterial = $this->findChapterMaterial($videos, $chapterNumber)
                ?? $videos->first(fn ($item) => !empty($item->youtube_embed_url))
                ?? $videos->get($index);
            $summaryMaterial = $this->findChapterMaterial($summaries, $chapterNumber) ?? $summaries->get($index);

            $summaryText = trim((string) ($summaryMaterial->description ?? ''));
            $summaryPoints = $this->extractSummaryPoints($summaryText);
            if ($summaryPoints->isEmpty()) {
                $summaryPoints = collect($chapter['summary_points'] ?? []);
            }

            return [
                'number' => $chapterNumber,
                'title' => $chapter['title'],
                'slide_start' => (int) $chapter['slide_start'],
                'slide_end' => (int) $chapter['slide_end'],
                'video_title' => $videoMaterial->title ?? ('Video Pembelajaran Bab ' . $chapterNumber),
                'video_embed_url' => $videoMaterial->youtube_embed_url ?? $chapter['video_embed_url'] ?? null,
                'summary_points' => $summaryPoints->take(5)->values()->all(),
                'latihan_url' => route('public.latihan_soal', [
                    'mapel' => $subject->slug,
                    'semester' => $semester,
                    'bab' => $chapterNumber,
                    'tingkat' => $studentTingkat,
                ]),
            ];
        })->values();
    }

    private function findChapterMaterial(Collection $items, int $chapterNumber): ?object
    {
        $needleList = [
            'bab ' . $chapterNumber,
            'bab-' . $chapterNumber,
            'chapter ' . $chapterNumber,
            'ch ' . $chapterNumber,
        ];

        return $items->first(function ($item) use ($needleList) {
            $haystack = strtolower(trim(($item->title ?? '') . ' ' . ($item->description ?? '')));

            foreach ($needleList as $needle) {
                if (str_contains($haystack, $needle)) {
                    return true;
                }
            }

            return false;
        });
    }

    private function extractSummaryPoints(string $text): Collection
    {
        if ($text === '') {
            return collect();
        }

        $normalized = preg_replace('/\r\n|\r/', "\n", $text);
        $lines = collect(explode("\n", (string) $normalized))
            ->map(fn ($line) => trim($line))
            ->filter()
            ->values();

        if ($lines->count() >= 2) {
            return $lines->map(fn ($line) => ltrim($line, "- \t"));
        }

        return collect(preg_split('/(?<=[.?!])\s+/', $text))
            ->map(fn ($line) => trim($line))
            ->filter()
            ->values();
    }

    private function resolvePublicFileUrl(?string $filePath): ?string
    {
        if (!$filePath) {
            return null;
        }

        if (Str::startsWith($filePath, ['http://', 'https://'])) {
            return $filePath;
        }

        return asset('storage/' . ltrim($filePath, '/'));
    }

    private function buildPptViewerUrl(?string $pptUrl, int $slideStart = 1): ?string
    {
        if (!$pptUrl) {
            return null;
        }

        $path = (string) parse_url($pptUrl, PHP_URL_PATH);
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        if (in_array($extension, ['ppt', 'pptx'], true)) {
            return 'https://view.officeapps.live.com/op/embed.aspx?src=' . urlencode($pptUrl);
        }

        if ($extension === 'pdf') {
            return $pptUrl . '#page=' . max(1, $slideStart);
        }

        return $pptUrl;
    }

    private function defaultChapterBlueprint(string $subjectName, int $semester): array
    {
        $topicPools = [
            1 => [
                'Konsep Dasar',
                'Pendalaman Materi',
                'Analisis Contoh Kasus',
                'Strategi Penyelesaian Soal',
                'Evaluasi Akhir Semester',
            ],
            2 => [
                'Review Dasar Semester 2',
                'Materi Inti Lanjutan',
                'Aplikasi dan Studi Kasus',
                'Latihan Level Menengah',
                'Persiapan Penilaian Semester',
            ],
        ];

        $videoIds = [
            'mJgBOIoGihA',
            'H1fA9-UE9BE',
            'WUvTyaaNkzM',
            '3vEI5vk6zkg',
            '2ePf9rue1Ao',
        ];

        return collect($topicPools[$semester] ?? $topicPools[1])
            ->values()
            ->map(function (string $topic, int $index) use ($subjectName, $videoIds) {
                $chapterNumber = $index + 1;
                $slideStart = ($index * 10) + 1;
                $slideEnd = $slideStart + 9;

                return [
                    'number' => $chapterNumber,
                    'title' => 'Bab ' . $chapterNumber . ': ' . $topic . ' ' . $subjectName,
                    'slide_start' => $slideStart,
                    'slide_end' => $slideEnd,
                    'video_embed_url' => 'https://www.youtube.com/embed/' . $videoIds[$index],
                    'summary_points' => [
                        'Pahami tujuan utama bab sebelum masuk latihan.',
                        'Catat konsep kunci dan kaitannya dengan topik sebelumnya.',
                        'Gunakan contoh soal untuk mengecek pemahaman langkah demi langkah.',
                    ],
                ];
            })
            ->all();
    }

    private function resolveStudentTingkat(): ?string
    {
        $user = auth()->user();
        if (!$user) {
            return null;
        }

        $tingkat = $this->sanitizeTingkat($user->tingkat ?? null);
        if ($tingkat) {
            return $tingkat;
        }

        $siswaId = DB::table('siswa')
            ->where('user_id', $user->id)
            ->value('id');

        if (!$siswaId) {
            return null;
        }

        $namaKelas = DB::table('kelas_siswa as ks')
            ->join('kelas as k', 'ks.kelas_id', '=', 'k.id')
            ->where('ks.siswa_id', $siswaId)
            ->orderByDesc('ks.id')
            ->value('k.nama_kelas');

        return $this->extractTingkatFromNamaKelas($namaKelas);
    }

    private function sanitizeTingkat(?string $tingkat): ?string
    {
        $tingkat = trim((string) $tingkat);
        return in_array($tingkat, ['10', '11', '12'], true) ? $tingkat : null;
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

    private function fallbackSubjects(): Collection
    {
        return collect([
            ['name' => 'Matematika', 'slug' => 'matematika', 'icon' => 'calculator'],
            ['name' => 'Bahasa Indonesia', 'slug' => 'bahasa-indonesia', 'icon' => 'book'],
            ['name' => 'Bahasa Inggris', 'slug' => 'bahasa-inggris', 'icon' => 'globe'],
            ['name' => 'IPA', 'slug' => 'ipa', 'icon' => 'bezier2'],
            ['name' => 'IPS', 'slug' => 'ips', 'icon' => 'geo'],
        ])->map(fn ($item) => (object) $item);
    }

    private function fallbackMaterials(object $subject, int $semester, ?string $type = null): Collection
    {
        $base = [
            [
                'title' => 'PPT Ringkas Bab 1',
                'description' => 'Pengenalan konsep dasar.',
                'type' => 'ppt',
                'semester' => 1,
                'file_path' => 'materi/ppt/' . $subject->slug . '-bab-1.pdf',
            ],
            [
                'title' => 'Latihan Soal Bab 1',
                'description' => 'Latihan soal untuk memperkuat pemahaman.',
                'type' => 'rangkuman',
                'semester' => 1,
                'file_path' => 'materi/rangkuman/' . $subject->slug . '-bab-1.pdf',
            ],
            [
                'title' => 'Video Pembelajaran Bab 1',
                'description' => 'Video penjelasan lengkap.',
                'type' => 'video',
                'semester' => 1,
                'youtube_link' => 'https://www.youtube.com/watch?v=ysz5S6PUM-U',
                'youtube_embed_url' => 'https://www.youtube.com/embed/ysz5S6PUM-U',
            ],
            [
                'title' => 'PPT Ringkas Bab 2',
                'description' => 'Materi lanjutan semester 2.',
                'type' => 'ppt',
                'semester' => 2,
                'file_path' => 'materi/ppt/' . $subject->slug . '-bab-2.pdf',
            ],
            [
                'title' => 'Latihan Soal Bab 2',
                'description' => 'Latihan soal materi lanjutan.',
                'type' => 'rangkuman',
                'semester' => 2,
                'file_path' => 'materi/rangkuman/' . $subject->slug . '-bab-2.pdf',
            ],
            [
                'title' => 'Video Pembelajaran Bab 2',
                'description' => 'Pembahasan materi lanjutan.',
                'type' => 'video',
                'semester' => 2,
                'youtube_link' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                'youtube_embed_url' => 'https://www.youtube.com/embed/dQw4w9WgXcQ',
            ],
        ];

        $materials = collect($base)
            ->filter(fn ($item) => $item['semester'] === $semester)
            ->when($type, fn ($collection) => $collection->filter(fn ($item) => $item['type'] === $type))
            ->values()
            ->map(fn ($item) => (object) $item);

        return $materials;
    }

    private function paginateCollection(Collection $items, int $perPage, Request $request): LengthAwarePaginator
    {
        $page = LengthAwarePaginator::resolveCurrentPage();
        $results = $items->slice(($page - 1) * $perPage, $perPage)->values();

        return new LengthAwarePaginator(
            $results,
            $items->count(),
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );
    }
}
