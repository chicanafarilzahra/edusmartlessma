<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>Jadwal Belajar - EduSmart</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link rel="stylesheet" href="{{ asset('css/style.css') . '?v=' . filemtime(public_path('css/style.css')) }}">
<style>
    .study-page {
        padding: 1.2rem 1.2rem 2rem;
        background: linear-gradient(180deg, #eff6ff 0%, #f8fbff 40%, #ffffff 100%);
        min-height: 100%;
    }
    .study-top-nav {
        display: flex;
        flex-wrap: wrap;
        gap: .5rem;
        margin-bottom: 1rem;
    }
    .study-top-link {
        border: 1px solid #dbeafe;
        border-radius: 999px;
        padding: .45rem .9rem;
        font-size: .85rem;
        font-weight: 600;
        color: #1e3a8a;
        text-decoration: none;
        background: #fff;
    }
    .study-top-link.active {
        color: #fff;
        border-color: #2563eb;
        background: #2563eb;
    }
    .study-header {
        background: #fff;
        border: 1px solid #dbeafe;
        border-radius: 20px;
        padding: 1rem;
        box-shadow: 0 16px 40px -30px rgba(30, 58, 138, .5);
    }
    .study-progress {
        margin-top: 1rem;
        background: #eff6ff;
        border-radius: 16px;
        padding: .9rem;
        border: 1px solid #dbeafe;
    }
    .study-progress .bar {
        height: 10px;
        border-radius: 999px;
        background: #dbeafe;
        overflow: hidden;
    }
    .study-progress .bar > span {
        display: block;
        height: 100%;
        background: linear-gradient(90deg, #2563eb, #38bdf8);
    }
    .study-grid {
        margin-top: 1rem;
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: .8rem;
    }
    .study-card {
        border: 1px solid #dbeafe;
        border-radius: 16px;
        background: #fff;
        padding: .9rem;
        color: inherit;
        text-decoration: none;
        display: block;
        position: relative;
        min-height: 230px;
    }
    .study-card:hover {
        border-color: #60a5fa;
        box-shadow: 0 12px 28px -24px rgba(37, 99, 235, .8);
    }
    .study-card.today {
        border-color: #2563eb;
        background: linear-gradient(180deg, #ffffff 0%, #eff6ff 100%);
    }
    .study-card.locked {
        opacity: .9;
        background: #f8fafc;
    }
    .study-card-head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: .55rem;
    }
    .study-date {
        font-size: .78rem;
        color: #64748b;
        font-weight: 600;
    }
    .study-day {
        font-size: 1rem;
        font-weight: 800;
        color: #0f172a;
    }
    .study-status {
        border-radius: 999px;
        padding: .25rem .6rem;
        font-size: .72rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: .25rem;
        white-space: nowrap;
    }
    .study-status.done {
        color: #166534;
        background: #dcfce7;
    }
    .study-status.today {
        color: #1d4ed8;
        background: #dbeafe;
    }
    .study-status.locked {
        color: #475569;
        background: #e2e8f0;
    }
    .study-subject {
        margin: .1rem 0 .35rem;
        color: #1e3a8a;
        font-size: 1.02rem;
        font-weight: 800;
    }
    .study-material {
        font-size: .84rem;
        color: #334155;
        line-height: 1.45;
    }
    .study-actions {
        margin-top: .75rem;
        display: flex;
        flex-wrap: wrap;
        gap: .4rem;
    }
    .study-btn {
        border: 0;
        border-radius: 10px;
        padding: .4rem .62rem;
        font-size: .74rem;
        font-weight: 700;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: .3rem;
    }
    .study-btn.open {
        color: #fff;
        background: #2563eb;
    }
    .study-btn.complete {
        color: #065f46;
        background: #d1fae5;
    }
</style>
</head>
<body class="student-body" data-auth="{{ auth()->check() ? '1' : '0' }}">
@php
    $name = $user?->name ?? 'Siswa';
    $initial = collect(explode(' ', trim($name)))->filter()->map(fn($part) => strtoupper(substr($part, 0, 1)))->take(2)->implode('');
    $profilePhotoUrl = $user?->profile_photo ? asset('storage/' . $user->profile_photo) : null;
@endphp
<div class="student-layout">
    <aside class="student-sidebar">
        <div class="student-logo">
            <i class="bi bi-mortarboard-fill"></i>
            <h1>Sistem Manajemen Les SMA</h1>
        </div>

        <nav class="student-menu">
            <a href="{{ route('siswa.dashboard') }}"><i class="bi bi-house-door-fill"></i> Dashboard</a>
            <a class="active" href="{{ route('siswa.jadwal') }}"><i class="bi bi-calendar-week-fill"></i> Jadwal Belajar</a>
            <a href="{{ url('/materi') }}"><i class="bi bi-journal-text"></i> Materi</a>
            <a href="{{ route('siswa.pembayaran') }}"><i class="bi bi-receipt-cutoff"></i> Riwayat Pembayaran</a>
            <a href="{{ route('siswa.pengaturan') }}"><i class="bi bi-gear-fill"></i> Pengaturan</a>
        </nav>

        <div class="student-profile">
            <div class="student-profile-head">
                <div class="student-avatar">
                    @if ($profilePhotoUrl)
                        <img src="{{ $profilePhotoUrl }}" alt="Foto profil {{ $name }}">
                    @else
                        {{ $initial ?: 'S' }}
                    @endif
                </div>
                <div>
                    <strong>{{ $name }}</strong>
                    <span>Siswa</span>
                </div>
            </div>
            <a href="{{ route('home') }}" class="student-logout"><i class="bi bi-box-arrow-left"></i> Logout</a>
        </div>
    </aside>

    <main class="student-main">
        <header class="student-topbar">
            <span><i class="bi bi-calendar-week-fill"></i> Jadwal Belajar</span>
            <div class="student-top-actions">
                @include('components.notifications-dropdown')
                <div class="student-user">
                    <div class="student-avatar small">
                        @if ($profilePhotoUrl)
                            <img src="{{ $profilePhotoUrl }}" alt="Foto profil {{ $name }}">
                        @else
                            {{ $initial ?: 'S' }}
                        @endif
                    </div>
                    <strong>{{ $name }}</strong>
                </div>
            </div>
        </header>

        <div class="study-page">
            @if (session('success'))
                <div class="alert alert-success py-2">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger py-2">{{ session('error') }}</div>
            @endif

            <section class="study-header">
                <h2 class="mb-1 fw-bold text-primary">Roadmap Jadwal Belajar Mingguan</h2>
                <p class="mb-0 text-secondary">Belajar terarah setiap hari, fokus pada materi prioritas sesuai roadmap EduSmart.</p>
                <div class="study-progress">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <small class="fw-semibold text-primary">Progress Mingguan</small>
                        <small class="fw-bold text-primary">{{ $progressPercent }}% ({{ $completedDays }}/{{ $plannedDays }} mapel selesai)</small>
                    </div>
                    <div class="bar">
                        <span style="width: {{ $progressPercent }}%"></span>
                    </div>
                    <small class="d-block mt-2 text-secondary">Hari ini: {{ $todayLabel }}</small>
                </div>
            </section>

            <section class="study-grid">
                @foreach ($weeklyPlan as $plan)
                    @php
                        $cardClass = 'study-card';
                        if ($plan['is_today']) $cardClass .= ' today';
                        if ($plan['status_key'] === 'locked') $cardClass .= ' locked';
                    @endphp

                    <article class="{{ $cardClass }}">
                        <div class="study-card-head">
                            <div>
                                <div class="study-day">{{ $plan['day'] }}</div>
                                <div class="study-date">{{ $plan['date_label'] }}</div>
                            </div>
                            <span class="study-status {{ $plan['status_key'] }}">
                                <i class="bi {{ $plan['status_icon'] }}"></i> {{ $plan['status_label'] }}
                            </span>
                        </div>

                        <div class="study-subject">{{ $plan['subject'] ?? 'Belum tersedia' }}</div>
                        <div class="study-material">{{ $plan['material'] }}</div>

                        <div class="study-actions">
                            @if ($plan['can_open_material'] && $plan['material_url'])
                                <a href="{{ $plan['material_url'] }}" class="study-btn open">
                                    <i class="bi bi-book"></i> Buka Materi
                                </a>
                            @endif

                            @if ($plan['can_mark_done'])
                                <form method="POST" action="{{ route('siswa.jadwal.complete', $plan['date_key']) }}">
                                    @csrf
                                    <button class="study-btn complete" type="submit">
                                        <i class="bi bi-check2-circle"></i> Tandai Selesai
                                    </button>
                                </form>
                            @endif
                        </div>
                    </article>
                @endforeach
            </section>
        </div>
    </main>
</div>
</body>
</html>
