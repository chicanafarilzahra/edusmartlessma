<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>Jadwal Pengajar</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link rel="stylesheet" href="{{ asset('css/style.css') . '?v=' . filemtime(public_path('css/style.css')) }}">
</head>
<body class="teacher-body" data-auth="{{ auth()->check() ? '1' : '0' }}">
@php
    $name = $user?->name ?? 'Pengajar';
    $initial = collect(explode(' ', trim($name)))->filter()->map(fn($part) => strtoupper(substr($part, 0, 1)))->take(2)->implode('');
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
        <header class="teacher-topbar d-flex justify-content-between align-items-center">
            <div>
                <h2>Jadwal Mengajar</h2>
                <p>Ringkasan jadwal berdasarkan data kelas di DB.</p>
            </div>
            <div class="teacher-actions">
                @include('components.notifications-dropdown')
            </div>
        </header>

        <section class="teacher-section">
            <div class="teacher-section-head">
                <div>
                    <h4>Daftar Sesi</h4>
                    <p>Semua jadwal pengajar yang terdaftar.</p>
                </div>
                <span class="teacher-count">{{ count($jadwalList) }} sesi</span>
            </div>

            <div class="teacher-schedule-grid">
                @forelse ($jadwalList as $jadwal)
                    <article class="teacher-schedule-card">
                        <div class="teacher-schedule-top">
                            <div>
                                <h5>{{ $jadwal['mapel'] }}</h5>
                                <span>{{ $jadwal['hari'] }} · Kelas {{ $jadwal['tingkat'] }}</span>
                            </div>
                            <span class="teacher-tag">{{ $jadwal['jam'] }}</span>
                        </div>
                        <div class="teacher-schedule-meta">
                            <div><i class="bi bi-door-open"></i> {{ $jadwal['kelas'] }}</div>
                            <div><i class="bi bi-clock"></i> {{ $jadwal['jam'] }}</div>
                        </div>
                    </article>
                @empty
                    <article class="teacher-schedule-card empty">
                        <h5>Belum ada jadwal.</h5>
                        <p>Admin belum mengisi jadwal mengajar di DB.</p>
                    </article>
                @endforelse
            </div>
        </section>
    </main>
</div>
</body>
</html>


