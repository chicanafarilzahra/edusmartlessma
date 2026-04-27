<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>Materi Pengajar</title>
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link rel="stylesheet" href="{{ asset('css/style.css') . '?v=' . filemtime(public_path('css/style.css')) }}">
<style>
/* Optimasi render khusus halaman materi pengajar agar scroll lebih ringan */
.teacher-materi-perf{
    content-visibility:auto;
    contain:layout paint style;
}
</style>
</head>
<body class="teacher-body" data-auth="{{ auth()->check() ? '1' : '0' }}">
@php
    $name = $user?->name ?? 'Pengajar';
    $initial = collect(explode(' ', trim($name)))->filter()->map(fn($part) => strtoupper(substr($part, 0, 1)))->take(2)->implode('');
    $kelasLabel = $teacherMeta['tingkat'] ?? 'Kelas 11';
    $kelasAngka = str_replace('Kelas ', '', $kelasLabel);
    $firstMaterial = $materials->first();
    $pptMaterial = collect($materials->items())->first(fn($item) => $item->type === 'ppt');
    $pptExternal = $pptMaterial?->file_path && \Illuminate\Support\Str::startsWith($pptMaterial->file_path, ['http://', 'https://']);
    $pptUrl = $pptMaterial?->file_path ? ($pptExternal ? $pptMaterial->file_path : asset('storage/' . $pptMaterial->file_path)) : null;
    $semesterOneUrl = $semesterPptLinks[1] ?? null;
    $semesterTwoUrl = $semesterPptLinks[2] ?? null;
    $semesterOneVideos = $semesterVideoLinks[1] ?? [];
    $semesterTwoVideos = $semesterVideoLinks[2] ?? [];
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

    <main class="teacher-main bg-gradient-to-br from-blue-50 via-white to-sky-50">
        @include('components.toast')
        <header class="teacher-topbar d-flex justify-content-between align-items-center">
            <div>
                <h2>Materi Pembelajaran</h2>
                <p>Fokus membuat materi yang rapi dan siap dipelajari siswa.</p>
            </div>
            <div class="d-flex align-items-center gap-2">
                @include('components.notifications-dropdown')
                <a href="{{ route('pengajar.materi.create') }}" class="rounded-xl bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                    <i class="bi bi-plus-lg"></i> Tambah Materi
                </a>
            </div>
        </header>

        <section class="space-y-5 p-1">
            <div class="teacher-materi-perf rounded-3xl border border-blue-100 bg-white p-5 shadow-sm md:p-6">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <h3 class="text-lg font-bold text-slate-900">Informasi Materi</h3>
                    <span class="rounded-full bg-blue-100 px-3 py-1 text-xs font-semibold text-blue-700">Role: Pengajar</span>
                </div>
                <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    <div class="rounded-2xl border border-blue-100 bg-blue-50/80 p-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-blue-700">Mapel</p>
                        <p class="mt-1 text-lg font-bold text-slate-900">{{ $teacherMeta['mapel'] ?? 'Matematika' }}</p>
                    </div>
                    <div class="rounded-2xl border border-blue-100 bg-white p-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-blue-700">Kelas</p>
                        <p class="mt-1 text-lg font-bold text-slate-900">{{ $kelasAngka }}</p>
                    </div>
                    <div class="rounded-2xl border border-blue-100 bg-white p-4 sm:col-span-2">
                        <p class="text-xs font-semibold uppercase tracking-wide text-blue-700">Judul Bab</p>
                        <p class="mt-1 text-lg font-bold text-slate-900">{{ $firstMaterial?->title ?? 'Bab Persamaan & Fungsi' }}</p>
                    </div>
                </div>
            </div>

            <div class="grid gap-5 xl:grid-cols-3">
                <div class="space-y-5 xl:col-span-2">
                    <section class="teacher-materi-perf rounded-3xl border border-blue-100 bg-white p-5 shadow-sm md:p-6">
                        <h3 class="text-lg font-bold text-slate-900">Section Video</h3>
                        <form method="POST" action="{{ route('pengajar.materi.video_semester.update') }}" class="mt-4 space-y-4">
                            @csrf
                            <div class="grid gap-4 md:grid-cols-2">
                                <div>
                                    <label class="mb-2 block text-sm font-semibold text-slate-700">Link YouTube Semester 1</label>
                                    <textarea
                                        name="youtube_links_sem1"
                                        rows="4"
                                        placeholder="Satu link per baris&#10;https://www.youtube.com/watch?v=...&#10;https://youtu.be/..."
                                        class="w-full rounded-xl border border-blue-200 px-3 py-2 text-sm outline-none ring-blue-200 focus:ring"
                                    >{{ old('youtube_links_sem1', implode("\n", $semesterOneVideos)) }}</textarea>
                                </div>
                                <div>
                                    <label class="mb-2 block text-sm font-semibold text-slate-700">Link YouTube Semester 2</label>
                                    <textarea
                                        name="youtube_links_sem2"
                                        rows="4"
                                        placeholder="Satu link per baris&#10;https://www.youtube.com/watch?v=...&#10;https://youtu.be/..."
                                        class="w-full rounded-xl border border-blue-200 px-3 py-2 text-sm outline-none ring-blue-200 focus:ring"
                                    >{{ old('youtube_links_sem2', implode("\n", $semesterTwoVideos)) }}</textarea>
                                </div>
                            </div>
                            <button
                                type="submit"
                                class="rounded-xl bg-blue-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-700"
                            >
                                Simpan Link Video Semester
                            </button>
                        </form>

                        <div class="mt-4 grid gap-4 md:grid-cols-2">
                            <div class="overflow-hidden rounded-2xl border border-blue-100 bg-slate-50">
                                <div class="border-b border-blue-100 bg-blue-50 px-3 py-2 text-sm font-semibold text-blue-700">Preview Semester 1</div>
                                @if (count($semesterOneVideos) > 0)
                                    <div class="space-y-3 p-3">
                                        @foreach ($semesterOneVideos as $idx => $videoUrl)
                                            @php $embedUrl = \App\Models\Material::make(['youtube_link' => $videoUrl])->youtube_embed_url; @endphp
                                            @if ($embedUrl)
                                                <iframe
                                                    class="aspect-video w-full rounded-xl border border-blue-100"
                                                    src="{{ $embedUrl }}"
                                                    title="Video Semester 1 #{{ $idx + 1 }}"
                                                    loading="lazy"
                                                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                                                    allowfullscreen
                                                ></iframe>
                                            @endif
                                        @endforeach
                                    </div>
                                @else
                                    <div class="flex aspect-video items-center justify-center text-sm text-slate-500">
                                        Link video semester 1 belum diisi.
                                    </div>
                                @endif
                            </div>
                            <div class="overflow-hidden rounded-2xl border border-blue-100 bg-slate-50">
                                <div class="border-b border-blue-100 bg-blue-50 px-3 py-2 text-sm font-semibold text-blue-700">Preview Semester 2</div>
                                @if (count($semesterTwoVideos) > 0)
                                    <div class="space-y-3 p-3">
                                        @foreach ($semesterTwoVideos as $idx => $videoUrl)
                                            @php $embedUrl = \App\Models\Material::make(['youtube_link' => $videoUrl])->youtube_embed_url; @endphp
                                            @if ($embedUrl)
                                                <iframe
                                                    class="aspect-video w-full rounded-xl border border-blue-100"
                                                    src="{{ $embedUrl }}"
                                                    title="Video Semester 2 #{{ $idx + 1 }}"
                                                    loading="lazy"
                                                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                                                    allowfullscreen
                                                ></iframe>
                                            @endif
                                        @endforeach
                                    </div>
                                @else
                                    <div class="flex aspect-video items-center justify-center text-sm text-slate-500">
                                        Link video semester 2 belum diisi.
                                    </div>
                                @endif
                            </div>
                        </div>
                    </section>

                    <section class="teacher-materi-perf rounded-3xl border border-blue-100 bg-white p-5 shadow-sm md:p-6">
                        <h3 class="text-lg font-bold text-slate-900">Section PPT</h3>
                        <div class="mt-4 grid gap-4 md:grid-cols-5">
                            <div class="md:col-span-2">
                                <label class="mb-2 block text-sm font-semibold text-slate-700">Upload File PPT</label>
                                <input type="file" class="w-full rounded-xl border border-blue-200 px-3 py-2 text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-blue-100 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-blue-700">
                                <button type="button" class="mt-2 w-full rounded-xl border border-blue-200 px-3 py-2 text-sm font-semibold text-blue-700 transition hover:bg-blue-50">
                                    Edit atau Ganti File
                                </button>
                                <p class="mt-2 text-xs text-slate-500">Format: .pdf, .ppt, .pptx</p>
                            </div>
                            <div class="md:col-span-3 overflow-hidden rounded-2xl border border-blue-100 bg-slate-50">
                                @if ($pptUrl)
                                    <iframe class="h-72 w-full md:h-80" src="{{ $pptUrl }}" title="Preview slide" loading="lazy"></iframe>
                                @else
                                    <div class="flex h-72 items-center justify-center text-sm text-slate-500 md:h-80">
                                        Preview slide akan tampil setelah file tersedia.
                                    </div>
                                @endif
                            </div>
                        </div>
                    </section>

                    <section class="teacher-materi-perf rounded-3xl border border-blue-100 bg-white p-5 shadow-sm md:p-6">
                        <h3 class="text-lg font-bold text-slate-900">Ringkasan Materi</h3>
                        <label class="sr-only" for="summary-editor">Text editor ringkasan</label>
                        <textarea
                            id="summary-editor"
                            rows="7"
                            class="mt-4 w-full rounded-2xl border border-blue-200 p-4 text-sm text-slate-700 outline-none ring-blue-200 focus:ring"
                            placeholder="Tuliskan ringkasan materi untuk siswa..."
                        >{{ $firstMaterial?->description }}</textarea>
                    </section>
                </div>

                <aside class="space-y-5">
                    <section class="teacher-materi-perf rounded-3xl border border-blue-100 bg-white p-5 shadow-sm">
                        <h3 class="text-base font-bold text-slate-900">Tombol Aksi</h3>
                        <div class="mt-4 space-y-3">
                            <a href="{{ route('pengajar.materi.create') }}" class="block rounded-xl bg-blue-600 px-4 py-3 text-center text-sm font-semibold text-white transition hover:bg-blue-700">
                                Simpan Materi
                            </a>
                            @if ($firstMaterial)
                                <a href="{{ route('pengajar.materi.edit', $firstMaterial->id) }}" class="block rounded-xl border border-blue-200 px-4 py-3 text-center text-sm font-semibold text-blue-700 transition hover:bg-blue-50">
                                    Edit Materi
                                </a>
                            @else
                                <span class="block rounded-xl border border-slate-200 px-4 py-3 text-center text-sm text-slate-400">Edit Materi</span>
                            @endif
                            <a href="{{ route('pengajar.soal') }}" class="block rounded-xl border border-blue-200 px-4 py-3 text-center text-sm font-semibold text-blue-700 transition hover:bg-blue-50">
                                Kelola Soal
                            </a>
                        </div>
                    </section>

                    <section class="teacher-materi-perf rounded-3xl border border-blue-100 bg-white p-5 shadow-sm">
                        <h3 class="text-base font-bold text-slate-900">Materi Terpublikasi</h3>
                        <p class="mt-2 text-sm text-slate-600">Klik semester untuk langsung membuka file PPT yang dipublikasikan.</p>
                        <div class="mt-3 grid grid-cols-2 gap-2">
                            @if ($semesterOneUrl)
                                <a href="{{ $semesterOneUrl }}" target="_blank" rel="noopener" class="rounded-xl border border-blue-200 bg-blue-50 px-3 py-2 text-center text-sm font-semibold text-blue-700 transition hover:bg-blue-100">
                                    Semester 1
                                </a>
                            @else
                                <span class="rounded-xl border border-slate-200 px-3 py-2 text-center text-sm text-slate-400">Semester 1</span>
                            @endif
                            @if ($semesterTwoUrl)
                                <a href="{{ $semesterTwoUrl }}" target="_blank" rel="noopener" class="rounded-xl border border-blue-200 bg-blue-50 px-3 py-2 text-center text-sm font-semibold text-blue-700 transition hover:bg-blue-100">
                                    Semester 2
                                </a>
                            @else
                                <span class="rounded-xl border border-slate-200 px-3 py-2 text-center text-sm text-slate-400">Semester 2</span>
                            @endif
                        </div>
                        <div class="mt-3 space-y-2">
                            @forelse ($materials as $material)
                                <div class="rounded-xl border border-slate-100 bg-slate-50 px-3 py-2">
                                    <p class="text-sm font-semibold text-slate-800">{{ $material->title }}</p>
                                    <p class="text-xs text-slate-500">{{ strtoupper($material->type) }} · Semester {{ $material->semester }}</p>
                                </div>
                            @empty
                                <p class="text-sm text-slate-500">Belum ada materi yang dipublikasikan.</p>
                            @endforelse
                        </div>
                    </section>
                </aside>
            </div>
        </section>

        <div class="teacher-materi-perf mt-5 rounded-2xl border border-blue-100 bg-white p-4 shadow-sm">
            {{ $materials->links('pagination::tailwind') }}
        </div>
    </main>
</div>

</body>
</html>
