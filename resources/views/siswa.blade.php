<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>Dashboard Siswa</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link rel="stylesheet" href="{{ asset('css/style.css') . '?v=' . filemtime(public_path('css/style.css')) }}">
</head>
<body class="student-body" data-auth="{{ auth()->check() ? '1' : '0' }}">
@php
    $user = auth()->user();
    $name = $user?->name ?? 'Siswa';
    $nis = $user?->nis ?: '-';
    $school = $user?->school ?: '-';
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
            <a class="active" href="{{ route('siswa.dashboard') }}"><i class="bi bi-house-door-fill"></i> Dashboard</a>
            <a href="{{ route('siswa.jadwal') }}"><i class="bi bi-calendar-week-fill"></i> Jadwal Kelas</a>
            <a class="{{ request()->is('materi*') || request()->is('siswa/materi*') ? 'active' : '' }}" href="{{ url('/materi') }}"><i class="bi bi-journal-text"></i> Materi</a>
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
            <span><i class="bi bi-bar-chart-line-fill"></i> Dashboard</span>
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

        <section class="student-page-hero">
            <div class="student-hero-card">
                <h2>Selamat Datang, {{ $name }}!</h2>
                <p>NIS: {{ $nis }} · {{ $school }} · {{ $kelasLabel }}</p>
                <div class="student-hero-meta">
                    <span class="student-pill"><i class="bi bi-mortarboard-fill"></i> {{ $kelasLabel }}</span>
                    <span class="student-pill"><i class="bi bi-calendar-event"></i> {{ $todayLabel }}</span>
                    <span class="student-pill"><i class="bi bi-check-circle-fill"></i> Status: {{ $paymentStatusLabel }}</span>
                    <span class="student-pill"><i class="bi bi-lightning-charge-fill"></i> Kelas hari ini: {{ $todayClassCount }}</span>
                </div>
                <div class="student-hero-actions">
                    <a class="btn auth-btn" href="{{ route('siswa.jadwal') }}"><i class="bi bi-calendar-week-fill"></i> Lihat Jadwal</a>
                    <a class="btn btn-outline-primary" href="{{ route('siswa.pembayaran') }}"><i class="bi bi-receipt-cutoff"></i> Pembayaran</a>
                </div>
            </div>
            <div class="student-hero-side">
                <div class="student-hero-tile">
                    <span>Kelas Anda</span>
                    <strong>{{ $kelasLabel }}</strong>
                </div>
                <div class="student-hero-tile">
                    <span>Progress Belajar</span>
                    <strong>{{ $progressPercent }}%</strong>
                </div>
                <div class="student-hero-tile">
                    <span>Status Pembayaran</span>
                    <strong>{{ $paymentStatusLabel }}</strong>
                </div>
            </div>
        </section>

        <section class="student-grid">
            <div class="student-card">
                <div class="student-card-title">Jadwal Belajar Hari Ini</div>
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <small class="text-muted">Progress: {{ $completedDays }}/{{ $plannedDays }} mapel selesai</small>
                    <a href="{{ route('siswa.jadwal') }}" class="text-decoration-none">Lihat Detail <i class="bi bi-chevron-right"></i></a>
                </div>
                <table class="table student-table mb-0">
                    <thead>
                    <tr>
                        <th>Hari</th>
                        <th>Mapel</th>
                        <th>Materi</th>
                        <th>Status</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse ($weeklyPlanPreview as $plan)
                        <tr>
                            <td>{{ $plan['day'] }} ({{ $plan['date_label'] }})</td>
                            <td>{{ $plan['subject'] ?? '-' }}</td>
                            <td>{{ $plan['material'] }}</td>
                            <td><span class="status-tag {{ $plan['status_key'] === 'done' ? 'green' : ($plan['status_key'] === 'today' ? 'yellow' : 'gray') }}">{{ $plan['status_label'] }}</span></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4">Jadwal belajar belum tersedia.</td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            <aside class="student-card reminder">
                <div class="student-card-title">Pengingat</div>
                @php
                    $todayWeeklyPlan = collect($weeklyPlanPreview)->first();
                @endphp
                <div class="mb-3 p-2 rounded border bg-light">
                    <small class="text-muted d-block">Jadwal Mingguan Hari Ini</small>
                    @if ($todayWeeklyPlan)
                        <strong>{{ $todayWeeklyPlan['subject'] ?? '-' }}</strong>
                        <p class="mb-1">{{ $todayWeeklyPlan['material'] }}</p>
                        <span class="status-tag {{ $todayWeeklyPlan['status_key'] === 'done' ? 'green' : ($todayWeeklyPlan['status_key'] === 'today' ? 'yellow' : 'gray') }}">{{ $todayWeeklyPlan['status_label'] }}</span>
                    @else
                        <p class="mb-0">Belum ada jadwal mingguan untuk hari ini.</p>
                    @endif
                </div>
                <div class="reminder-list">
                    @foreach ($upcomingItems as $reminder)
                    <div class="reminder-item">
                        <span class="dot {{ $reminder['dot_class'] }}"></span>
                        <div>
                            <strong>{{ $reminder['mapel'] }}</strong>
                            <p>{{ $reminder['tanggal'] }}</p>
                            <p>Pukul {{ $reminder['jam'] }}</p>
                        </div>
                        <b>{{ $reminder['tanggal_angka'] }}</b>
                    </div>
                    @endforeach
                </div>
            </aside>
        </section>

        <section class="student-card payment-card">
            <div class="payment-head">
                <h3>Riwayat Pembayaran Terakhir</h3>
                <a href="{{ route('siswa.pembayaran') }}">Lihat Semua <i class="bi bi-chevron-right"></i></a>
            </div>
            <table class="table student-table payment-table">
                <thead>
                <tr>
                    <th>No</th>
                    <th>Tanggal</th>
                    <th>Periode</th>
                    <th>Nominal</th>
                    <th>Metode</th>
                    <th>Status</th>
                </tr>
                </thead>
                <tbody>
                @if ($pembayaranTerakhir)
                <tr>
                    <td>1</td>
                    <td>{{ $pembayaranTerakhir['tanggal_bayar'] }} {{ $pembayaranTerakhir['jam_bayar'] }}</td>
                    <td>{{ ucfirst($pembayaranTerakhir['periode']) }}</td>
                    <td>{{ $pembayaranTerakhir['nominal'] }}</td>
                    <td>{{ $pembayaranTerakhir['metode'] }}</td>
                    <td>
                        <span class="status-tag {{ strtolower($pembayaranTerakhir['status']) === 'berhasil' ? 'green' : (strtolower($pembayaranTerakhir['status']) === 'ditolak' ? 'gray' : 'yellow') }}">
                            {{ $pembayaranTerakhir['status'] }}
                        </span>
                    </td>
                </tr>
                @endif
                </tbody>
            </table>
        </section>
    </main>
</div>
</body>
</html>

