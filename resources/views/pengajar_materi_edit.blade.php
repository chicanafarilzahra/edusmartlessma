<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>Edit Materi</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link rel="stylesheet" href="{{ asset('css/style.css') . '?v=' . filemtime(public_path('css/style.css')) }}">
</head>
<body class="teacher-body" data-auth="{{ auth()->check() ? '1' : '0' }}">
@php
    $name = $user?->name ?? 'Pengajar';
    $initial = collect(explode(' ', trim($name)))->filter()->map(fn($part) => strtoupper(substr($part, 0, 1)))->take(2)->implode('');
    $fileUrl = $material->file_path
        ? (\Illuminate\Support\Str::startsWith($material->file_path, ['http://', 'https://']) ? $material->file_path : asset('storage/' . ltrim($material->file_path, '/')))
        : null;
    $fileExtension = strtolower(pathinfo((string) $material->file_path, PATHINFO_EXTENSION));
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
            <div class="teacher-avatar">{{ $initial ?: 'P' }}</div>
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
                <h2>Edit Materi</h2>
                <p>Perbarui materi yang sudah ada.</p>
            </div>
            <div class="d-flex align-items-center gap-2">
                @include('components.notifications-dropdown')
                <a href="{{ route('pengajar.materi') }}" class="btn btn-outline-primary">
                    <i class="bi bi-arrow-left"></i> Kembali
                </a>
            </div>
        </header>

        <section class="teacher-section">
            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form class="teacher-schedule-card" action="{{ route('pengajar.materi.update', $material->id) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Mata Pelajaran</label>
                        @if (($subjects ?? collect())->isNotEmpty())
                            <select name="subject_id" class="form-select" required>
                                @foreach ($subjects as $subject)
                                    <option value="{{ $subject->id }}" @selected((int) old('subject_id', $material->subject_id) === (int) $subject->id)>
                                        {{ $subject->name }}
                                    </option>
                                @endforeach
                            </select>
                        @else
                            <div class="alert alert-warning mb-0">
                                Mapel belum ditetapkan oleh admin. Silakan hubungi admin terlebih dahulu.
                            </div>
                        @endif
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Jenis Materi</label>
                        <select name="type" class="form-select" required id="materiType">
                            <option value="ppt" @selected($material->type === 'ppt')>PPT</option>
                            @if ($material->type === 'rangkuman')
                                <option value="rangkuman" selected>Rangkuman (Legacy)</option>
                            @endif
                            <option value="video" @selected($material->type === 'video')>Video YouTube</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Semester</label>
                        <select name="semester" class="form-select" required id="semesterSelect">
                            <option value="1" @selected((int) $material->semester === 1)>Semester 1</option>
                            <option value="2" @selected((int) $material->semester === 2)>Semester 2</option>
                        </select>
                    </div>
                    <div class="col-md-12">
                        <label class="form-label">Judul Materi</label>
                        <input type="text" name="title" class="form-control" value="{{ $material->title }}" required>
                    </div>
                    <div class="col-md-12">
                        <label class="form-label">Deskripsi (opsional)</label>
                        <textarea name="description" class="form-control" rows="2">{{ $material->description }}</textarea>
                    </div>
                    <div class="col-md-12" id="fileField">
                        <label class="form-label">File Materi</label>
                        <input type="file" name="file" class="form-control" accept=".pdf,.ppt,.pptx,application/pdf,application/vnd.ms-powerpoint,application/vnd.openxmlformats-officedocument.presentationml.presentation">
                        <small class="text-muted">Format: PDF, PPT, PPTX (maks 500MB). Kosongkan jika tidak mengganti file.</small>
                        <div class="mt-2 text-sm text-muted" id="filePreview">
                            {{ $material->file_path ? 'File saat ini: ' . $material->file_path : 'Belum ada file.' }}
                        </div>
                        <div class="ratio ratio-16x9 mt-3 {{ $fileUrl && $fileExtension === 'pdf' ? '' : 'd-none' }}" id="pdfPreviewWrapper">
                            <iframe id="pdfPreview" src="{{ $fileUrl && $fileExtension === 'pdf' ? $fileUrl : '' }}" title="Preview PDF"></iframe>
                        </div>
                    </div>
                    <div class="col-md-12 d-none" id="youtubeField">
                        <label class="form-label">Link YouTube</label>
                        <input type="url" name="youtube_link" class="form-control" value="{{ $material->youtube_link }}" placeholder="https://www.youtube.com/watch?v=...">
                        <small class="text-muted">Wajib diisi jika jenis materi Video YouTube.</small>
                        <div class="mt-2 text-sm text-danger d-none" id="youtubeError">Masukkan link video YouTube yang valid.</div>
                        <div class="ratio ratio-16x9 mt-3 d-none" id="youtubePreviewWrapper">
                            <iframe id="youtubePreview" src="" title="Preview YouTube" allowfullscreen></iframe>
                        </div>
                    </div>
                </div>
                <div class="mt-4">
                    <button type="submit" class="btn btn-primary" {{ ($subjects ?? collect())->isEmpty() ? 'disabled' : '' }}>
                        <i class="bi bi-save"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </section>
    </main>
</div>

<script>
const typeSelect = document.getElementById('materiType');
const fileField = document.getElementById('fileField');
const youtubeField = document.getElementById('youtubeField');
const fileInput = document.querySelector('input[name="file"]');
const filePreview = document.getElementById('filePreview');
const youtubeInput = document.querySelector('input[name="youtube_link"]');
const youtubeError = document.getElementById('youtubeError');
const youtubePreviewWrapper = document.getElementById('youtubePreviewWrapper');
const youtubePreview = document.getElementById('youtubePreview');
const pdfPreviewWrapper = document.getElementById('pdfPreviewWrapper');
const pdfPreview = document.getElementById('pdfPreview');
const semesterSelect = document.getElementById('semesterSelect');
const semesterMaterialIds = @json($semesterMaterialIds ?? [1 => null, 2 => null]);
const currentMaterialId = @json((int) $material->id);
const editRouteTemplate = @json(route('pengajar.materi.edit', ['id' => '__ID__']));

let currentPdfObjectUrl = null;
const defaultFilePreviewText = filePreview.textContent.trim();
const initialPdfSrc = pdfPreview?.getAttribute('src') || '';

const extractYoutubeId = (url) => {
    if (!url) {
        return null;
    }

    try {
        const parsed = new URL(url);
        const host = parsed.hostname.toLowerCase();

        if (host.includes('youtu.be')) {
            const id = parsed.pathname.replace(/^\/+/, '').split('/')[0];
            return /^[0-9A-Za-z_-]{11}$/.test(id) ? id : null;
        }

        if (host.includes('youtube.com') || host.includes('youtube-nocookie.com')) {
            const videoId = parsed.searchParams.get('v');
            if (videoId && /^[0-9A-Za-z_-]{11}$/.test(videoId)) {
                return videoId;
            }

            const segments = parsed.pathname.split('/').filter(Boolean);
            const markerIndex = ['embed', 'shorts'].find((marker) => segments.includes(marker));
            if (markerIndex) {
                const idx = segments.indexOf(markerIndex);
                const id = segments[idx + 1] || '';
                return /^[0-9A-Za-z_-]{11}$/.test(id) ? id : null;
            }
        }
    } catch (error) {
        return null;
    }

    return null;
};

const updateYoutubePreview = () => {
    const id = extractYoutubeId(youtubeInput?.value);
    if (id) {
        youtubePreview.src = `https://www.youtube.com/embed/${id}`;
        youtubePreviewWrapper.classList.remove('d-none');
        youtubeError.classList.add('d-none');
    } else {
        youtubePreview.src = '';
        youtubePreviewWrapper.classList.add('d-none');
        if ((youtubeInput?.value || '').trim() !== '') {
            youtubeError.classList.remove('d-none');
        } else {
            youtubeError.classList.add('d-none');
        }
    }
};

const restoreInitialPdfPreview = () => {
    if (initialPdfSrc) {
        pdfPreview.src = initialPdfSrc;
        pdfPreviewWrapper.classList.remove('d-none');
    } else {
        pdfPreview.src = '';
        pdfPreviewWrapper.classList.add('d-none');
    }
};

const clearPdfPreview = () => {
    if (currentPdfObjectUrl) {
        URL.revokeObjectURL(currentPdfObjectUrl);
        currentPdfObjectUrl = null;
    }
    restoreInitialPdfPreview();
};

const updateFilePreview = () => {
    const file = fileInput.files?.[0];
    if (!file) {
        filePreview.textContent = defaultFilePreviewText;
        clearPdfPreview();
        return;
    }

    filePreview.textContent = `File dipilih: ${file.name}`;
    if (currentPdfObjectUrl) {
        URL.revokeObjectURL(currentPdfObjectUrl);
        currentPdfObjectUrl = null;
    }

    const extension = (file.name.split('.').pop() || '').toLowerCase();
    if (extension === 'pdf') {
        currentPdfObjectUrl = URL.createObjectURL(file);
        pdfPreview.src = currentPdfObjectUrl;
        pdfPreviewWrapper.classList.remove('d-none');
    } else {
        pdfPreview.src = '';
        pdfPreviewWrapper.classList.add('d-none');
    }
};

const toggleFields = () => {
    const isVideo = typeSelect.value === 'video';
    youtubeField.classList.toggle('d-none', !isVideo);
    fileField.classList.toggle('d-none', isVideo);
    if (isVideo) {
        updateYoutubePreview();
        if (currentPdfObjectUrl) {
            URL.revokeObjectURL(currentPdfObjectUrl);
            currentPdfObjectUrl = null;
        }
        pdfPreview.src = '';
        pdfPreviewWrapper.classList.add('d-none');
    } else {
        youtubePreview.src = '';
        youtubePreviewWrapper.classList.add('d-none');
        youtubeError.classList.add('d-none');
        updateFilePreview();
    }
};

fileInput?.addEventListener('change', updateFilePreview);
youtubeInput?.addEventListener('input', updateYoutubePreview);
typeSelect?.addEventListener('change', toggleFields);
toggleFields();
updateYoutubePreview();

semesterSelect?.addEventListener('change', () => {
    const selectedSemester = parseInt(semesterSelect.value, 10);
    const targetId = semesterMaterialIds[selectedSemester] ?? null;

    if (targetId && targetId !== currentMaterialId) {
        window.location.href = editRouteTemplate.replace('__ID__', String(targetId));
    }
});
</script>
</body>
</html>
