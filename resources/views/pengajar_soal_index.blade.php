<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>Bank Soal Pengajar</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link rel="stylesheet" href="{{ asset('css/style.css') . '?v=' . filemtime(public_path('css/style.css')) }}">
</head>
<body class="teacher-body" data-auth="{{ auth()->check() ? '1' : '0' }}">
@php
    $name = $user?->name ?? 'Pengajar';
    $initial = collect(explode(' ', trim($name)))->filter()->map(fn($part) => strtoupper(substr($part, 0, 1)))->take(2)->implode('');
    $resolveProfilePhotoUrl = function ($rawPath) {
        $rawPath = trim((string) $rawPath);
        if ($rawPath === '') {
            return null;
        }
        if (\Illuminate\Support\Str::startsWith($rawPath, ['http://', 'https://', '//'])) {
            return $rawPath;
        }

        $normalized = str_replace('\\', '/', $rawPath);
        if (\Illuminate\Support\Str::contains($normalized, '/storage/')) {
            $normalized = ltrim(\Illuminate\Support\Str::after($normalized, '/storage/'), '/');
            return asset('storage/' . $normalized);
        }

        $normalized = ltrim($normalized, '/');
        if (\Illuminate\Support\Str::startsWith($normalized, 'storage/')) {
            return asset($normalized);
        }

        return asset('storage/' . $normalized);
    };
    $profilePhotoUrl = $resolveProfilePhotoUrl($user?->profile_photo);
    $selectedSemester = in_array((int) ($selectedSemester ?? 1), [1, 2], true) ? (int) $selectedSemester : 1;
    $selectedQuestions = $selectedSemester === 1 ? $semester1Questions : $semester2Questions;
    $baseQuery = request()->except(['semester', 'semester1_page', 'semester2_page']);
    $semester1Url = route('pengajar.soal', array_merge($baseQuery, ['semester' => 1]));
    $semester2Url = route('pengajar.soal', array_merge($baseQuery, ['semester' => 2]));
@endphp
<div class="teacher-layout">
    <aside class="teacher-sidebar">
        <div class="teacher-brand">
            <div class="teacher-badge"><i class="bi bi-stars"></i></div>
            <div>
                <h1>EduSmart</h1>
                <p>Workspace Pengajar</p>
            </div>
        </div>

        <nav class="teacher-menu">
            <a class="{{ request()->routeIs('pengajar.dashboard') ? 'active' : '' }}" href="{{ route('pengajar.dashboard') }}"><i class="bi bi-house-door"></i> Dashboard</a>
            <a class="{{ request()->routeIs('pengajar.materi') ? 'active' : '' }}" href="{{ route('pengajar.materi') }}"><i class="bi bi-journal-text"></i> Materi</a>
            <a class="{{ request()->routeIs('pengajar.soal*') ? 'active' : '' }}" href="{{ route('pengajar.soal') }}"><i class="bi bi-ui-checks"></i> Bank Soal</a>
            <a class="{{ request()->routeIs('pengajar.pengaturan') ? 'active' : '' }}" href="{{ route('pengajar.pengaturan') }}"><i class="bi bi-gear"></i> Pengaturan</a>
        </nav>

        <div class="teacher-profile-card">
            <div class="teacher-avatar">
                @if ($profilePhotoUrl)
                    <img src="{{ $profilePhotoUrl }}" alt="Foto profil {{ $name }}">
                @else
                    {{ $initial ?: 'P' }}
                @endif
            </div>
            <div class="teacher-profile-meta">
                <strong>{{ $name }}</strong>
                <span>{{ $teacherMeta['mapel'] ?? 'Pengajar' }}</span>
                <small>{{ $teacherMeta['tingkat'] ?? '' }}</small>
            </div>
            <a href="{{ route('home') }}" class="teacher-logout">
                <i class="bi bi-box-arrow-right"></i> Keluar
            </a>
        </div>
    </aside>

    <main class="teacher-main">
        @include('components.toast')
        <header class="teacher-topbar d-flex justify-content-between align-items-center">
            <div>
                <h2>Bank Soal</h2>
                <p>Kelola soal latihan beserta penjelasannya.</p>
            </div>
            <div class="d-flex align-items-center gap-2">
                @include('components.notifications-dropdown')
                <a href="{{ route('pengajar.soal.create') }}" class="teacher-btn teacher-btn-primary">
                    <i class="bi bi-plus-lg"></i> Tambah Soal
                </a>
            </div>
        </header>

        <section class="teacher-section">
            <div class="teacher-section-head">
                <div>
                    <h4>Daftar Soal</h4>
                    <p>Soal dikelompokkan per semester.</p>
                </div>
                <span class="teacher-count">{{ ($semester1Questions->total() + $semester2Questions->total()) }} soal</span>
            </div>

            @if (!$subject)
                <div class="alert alert-warning">Mapel pengajar belum ditetapkan. Hubungi admin untuk melanjutkan.</div>
            @endif

            @if (session('bulk_errors'))
                <div class="alert alert-danger mt-3">
                    <strong>Beberapa soal gagal diproses:</strong>
                    <ul class="mb-0">
                        @foreach (session('bulk_errors') as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="teacher-settings-card mt-3">
                <div class="teacher-settings-head">
                    <div>
                        <h5>Pilih Semester</h5>
                        <p>Klik semester untuk menampilkan daftar soal, jawaban, dan penjelasan.</p>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ $semester1Url }}" class="teacher-btn {{ $selectedSemester === 1 ? 'teacher-btn-primary' : 'teacher-btn-outline' }}">
                        Semester 1 ({{ $semester1Questions->total() }})
                    </a>
                    <a href="{{ $semester2Url }}" class="teacher-btn {{ $selectedSemester === 2 ? 'teacher-btn-primary' : 'teacher-btn-outline' }}">
                        Semester 2 ({{ $semester2Questions->total() }})
                    </a>
                </div>
            </div>

            <div class="teacher-settings-card mt-3">
                <div class="teacher-settings-head">
                    <div>
                        <h5>Bulk Paste Soal</h5>
                        <p>Tempel banyak soal sekaligus dengan format sederhana.</p>
                    </div>
                </div>
                <form method="POST" action="{{ route('pengajar.soal.bulk') }}" class="teacher-settings-form">
                    @csrf
                    <div class="teacher-form-row">
                        <label for="bulk_text">Format:</label>
                        <textarea id="bulk_text" name="bulk_text" class="form-control" rows="8" placeholder="#SOAL&#10;Pertanyaan: ...&#10;A. ...&#10;B) ...&#10;C - ...&#10;D: ...&#10;Jawaban Benar: C&#10;Penjelasan: ...&#10;#END" required>{{ old('bulk_text') }}</textarea>
                        @error('bulk_text')
                            <small class="text-danger">{{ $message }}</small>
                        @enderror
                        <small class="text-muted">Kelas otomatis mengikuti profil pengajar. Opsi bisa pakai format A:, A., A), atau A -.</small>
                    </div>
                    <div class="teacher-form-row">
                        <label for="bulk_semester">Semester</label>
                        <select id="bulk_semester" name="semester" class="form-control" required>
                            <option value="1" {{ old('semester', '1') === '1' ? 'selected' : '' }}>Semester 1</option>
                            <option value="2" {{ old('semester') === '2' ? 'selected' : '' }}>Semester 2</option>
                        </select>
                        @error('semester')
                            <small class="text-danger">{{ $message }}</small>
                        @enderror
                    </div>
                    <button type="submit" class="teacher-btn teacher-btn-primary">Import Soal</button>
                </form>
            </div>

            <div class="row g-3 mt-1">
                <div class="col-12">
                    <div class="teacher-settings-card h-100">
                        <div class="teacher-settings-head">
                            <div>
                                <h5>Semester {{ $selectedSemester }}</h5>
                                <p>{{ $selectedQuestions->total() }} soal</p>
                            </div>
                        </div>
                        <div class="teacher-question-list">
                            @forelse ($selectedQuestions as $question)
                                @php
                                    $options = is_array($question->options)
                                        ? $question->options
                                        : (json_decode((string) $question->options, true) ?: []);
                                @endphp
                                <details class="teacher-question-card">
                                    <summary class="teacher-question-summary">
                                        <div class="teacher-question-summary-main">
                                            <div class="teacher-question-id">#{{ $question->id }}</div>
                                            <div class="teacher-question-meta">
                                                <strong>{{ $question->subject?->name ?? '-' }}</strong>
                                                <span>Kelas {{ $question->tingkat }}</span>
                                            </div>
                                        </div>
                                        <div class="teacher-question-summary-right">
                                            @if ($question->is_active)
                                                <span class="badge bg-success">Aktif</span>
                                            @else
                                                <span class="badge bg-secondary">Nonaktif</span>
                                            @endif
                                            <span class="teacher-question-toggle">
                                                <i class="bi bi-chevron-down"></i>
                                            </span>
                                        </div>
                                    </summary>

                                    <div class="teacher-question-body">
                                        <div class="teacher-question-block">
                                            <h6>Pertanyaan</h6>
                                            <p class="mb-0">{{ $question->question }}</p>
                                        </div>

                                        <div class="teacher-question-block">
                                            <h6>Pilihan Jawaban</h6>
                                            <ul class="teacher-question-options">
                                                @foreach ($options as $idx => $option)
                                                    <li class="{{ (int) $question->answer_index === (int) $idx ? 'is-answer' : '' }}">
                                                        <span class="teacher-option-label">{{ chr(65 + $idx) }}</span>
                                                        <span>{{ $option }}</span>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </div>

                                        <div class="teacher-question-block">
                                            <h6>Penjelasan</h6>
                                            <p class="mb-0">{{ $question->explanation }}</p>
                                        </div>

                                        <div class="teacher-question-actions">
                                            <a href="{{ route('pengajar.soal.edit', $question->id) }}" class="teacher-icon-pill teacher-icon-pill-warning" aria-label="Edit soal" data-tooltip="Edit soal">
                                                <i class="bi bi-pencil-square"></i>
                                            </a>
                                            <form action="{{ route('pengajar.soal.destroy', $question->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus soal ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="teacher-icon-pill teacher-icon-pill-danger" aria-label="Hapus soal" data-tooltip="Hapus soal">
                                                    <i class="bi bi-trash3"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </details>
                            @empty
                                <div class="text-center text-muted py-4">Belum ada soal di semester ini.</div>
                            @endforelse
                        </div>
                        @if ($selectedQuestions->count() > 0)
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 border-top px-3 py-3">
                                <p class="mb-0 text-muted small">
                                    Menampilkan {{ $selectedQuestions->firstItem() }} - {{ $selectedQuestions->lastItem() }} dari {{ $selectedQuestions->total() }} soal
                                </p>
                                <div>
                                    {{ $selectedQuestions->onEachSide(1)->links('pagination::bootstrap-5') }}
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            @if (($semester1Questions->total() + $semester2Questions->total()) === 0)
                <div class="alert alert-light border mt-3 mb-0">
                    Belum ada soal. Klik <strong>Tambah Soal</strong> untuk mulai.
                </div>
            @endif
        </section>
    </main>
</div>
</body>
</html>
