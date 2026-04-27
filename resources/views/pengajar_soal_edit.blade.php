<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>Edit Soal</title>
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
        <header class="teacher-topbar d-flex justify-content-between align-items-center">
            <div>
                <h2>Edit Soal</h2>
                <p>Perbarui pertanyaan dan penjelasan.</p>
            </div>
            <div class="teacher-actions">
                @include('components.notifications-dropdown')
                <a href="{{ route('pengajar.soal') }}" class="teacher-btn teacher-btn-outline">Kembali</a>
            </div>
        </header>

        <section class="teacher-section">
            <div class="teacher-section-head">
                <div>
                    <h4>Form Soal</h4>
                    <p>Pastikan setiap soal memiliki penjelasan.</p>
                </div>
            </div>

            <form method="POST" action="{{ route('pengajar.soal.update', $question->id) }}" class="teacher-settings-form">
                @csrf
                @method('PUT')
                <div class="teacher-form-row">
                    <label>Mapel</label>
                    <input type="text" class="form-control" value="{{ $subject?->name ?? '-' }}" disabled>
                </div>
                <div class="teacher-form-row">
                    <label>Kelas</label>
                    <input type="text" class="form-control" value="{{ $teacherMeta['tingkat'] ?? 'Belum ditetapkan' }}" disabled>
                </div>
                <div class="teacher-form-row">
                    <label for="semester">Semester</label>
                    <select id="semester" name="semester" class="form-control" required>
                        <option value="1" {{ (string) old('semester', (string) ($question->semester ?? 1)) === '1' ? 'selected' : '' }}>Semester 1</option>
                        <option value="2" {{ (string) old('semester', (string) ($question->semester ?? 1)) === '2' ? 'selected' : '' }}>Semester 2</option>
                    </select>
                    @error('semester')
                        <small class="text-danger">{{ $message }}</small>
                    @enderror
                </div>
                <div class="teacher-form-row">
                    <label for="question">Pertanyaan</label>
                    <textarea id="question" name="question" class="form-control" rows="3" required>{{ old('question', $question->question) }}</textarea>
                    @error('question')
                        <small class="text-danger">{{ $message }}</small>
                    @enderror
                </div>
                <div class="teacher-form-row">
                    <label>Pilihan Jawaban</label>
                    <div class="d-grid" style="grid-template-columns:1fr 1fr; gap:12px;">
                        @foreach ([0,1,2,3] as $idx)
                            <div>
                                <label class="small text-muted">Opsi {{ chr(65 + $idx) }}</label>
                                <input type="text" name="options[{{ $idx }}]" class="form-control" value="{{ old('options.' . $idx, $question->options[$idx] ?? '') }}" required>
                            </div>
                        @endforeach
                    </div>
                    @error('options')
                        <small class="text-danger">{{ $message }}</small>
                    @enderror
                </div>
                <div class="teacher-form-row">
                    <label for="answer_index">Jawaban Benar</label>
                    <select id="answer_index" name="answer_index" class="form-control" required>
                        @foreach ([0,1,2,3] as $idx)
                            <option value="{{ $idx }}" {{ (string) old('answer_index', $question->answer_index) === (string) $idx ? 'selected' : '' }}>Opsi {{ chr(65 + $idx) }}</option>
                        @endforeach
                    </select>
                    @error('answer_index')
                        <small class="text-danger">{{ $message }}</small>
                    @enderror
                </div>
                <div class="teacher-form-row">
                    <label for="explanation">Penjelasan</label>
                    <textarea id="explanation" name="explanation" class="form-control" rows="3" required>{{ old('explanation', $question->explanation) }}</textarea>
                    @error('explanation')
                        <small class="text-danger">{{ $message }}</small>
                    @enderror
                </div>
                <div class="teacher-form-row">
                    <div class="form-check">
                        <input type="hidden" name="is_active" value="0">
                        <input class="form-check-input" type="checkbox" value="1" id="is_active" name="is_active" {{ old('is_active', $question->is_active) ? 'checked' : '' }}>
                        <label class="form-check-label" for="is_active">Tampilkan soal di latihan</label>
                    </div>
                </div>
                <button type="submit" class="teacher-btn teacher-btn-primary">Simpan Perubahan</button>
            </form>
        </section>
    </main>
</div>
</body>
</html>
