<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>Ruang Kelas</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link rel="stylesheet" href="{{ asset('css/style.css') . '?v=' . filemtime(public_path('css/style.css')) }}">
</head>
<body class="student-body" data-auth="{{ auth()->check() ? '1' : '0' }}">
@php
    $user = auth()->user();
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
            <a class="active" href="{{ route('siswa.ruang_kelas') }}"><i class="bi bi-camera-video-fill"></i> Ruang Kelas</a>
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
            <span><i class="bi bi-camera-video-fill"></i> Ruang Kelas</span>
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
                <h2>Ruang Kelas Online</h2>
                <p>Pastikan kamera dan mikrofon siap sebelum masuk kelas.</p>
                <div class="student-hero-meta">
                    <span class="student-pill"><i class="bi bi-book"></i> {{ $mapel }}</span>
                    <span class="student-pill"><i class="bi bi-calendar-event"></i> Pertemuan {{ $pertemuan }}</span>
                </div>
            </div>
            <div class="student-hero-side">
                <div class="student-hero-tile">
                    <span>Status Link</span>
                    <strong>{{ $isZoomValid ? 'Siap' : 'Tidak Valid' }}</strong>
                </div>
                @if ($jadwal)
                <div class="student-hero-tile">
                    <span>Jadwal</span>
                    <strong>{{ $jadwal }}</strong>
                </div>
                @endif
            </div>
        </section>

        <section class="student-card">
            <div class="student-card-title">Konfirmasi Masuk Kelas</div>
            <div class="student-jadwal-meta">
                <div class="student-jadwal-row">
                    <span class="student-jadwal-label"><i class="bi bi-book"></i> Mata Pelajaran</span>
                    <span class="student-jadwal-value">{{ $mapel }}</span>
                </div>
                <div class="student-jadwal-row">
                    <span class="student-jadwal-label"><i class="bi bi-calendar-event"></i> Pertemuan</span>
                    <span class="student-jadwal-value">Pertemuan {{ $pertemuan }}</span>
                </div>
                @if ($jadwal)
                <div class="student-jadwal-row">
                    <span class="student-jadwal-label"><i class="bi bi-calendar-week"></i> Jadwal</span>
                    <span class="student-jadwal-value">{{ $jadwal }}</span>
                </div>
                @endif
            </div>

            <div class="ruang-kelas-actions">
                <button type="button" class="btn btn-outline-primary" id="check-camera">
                    <i class="bi bi-camera-video"></i> Cek Kamera
                </button>
                @if ($isZoomValid)
                    <a href="{{ $zoomLink }}" target="_blank" rel="noopener" class="btn auth-btn">
                        <i class="bi bi-box-arrow-up-right"></i> Join Zoom
                    </a>
                @else
                    <button type="button" class="btn btn-secondary" disabled>Link Zoom Tidak Valid</button>
                @endif
            </div>
            <div class="ruang-kelas-status" id="camera-status">
                Klik "Cek Kamera" untuk meminta izin kamera dan mikrofon.
            </div>
        </section>
    </main>
</div>

<script>
const checkBtn = document.getElementById('check-camera');
const statusEl = document.getElementById('camera-status');

if (checkBtn) {
  checkBtn.addEventListener('click', async () => {
    try {
      statusEl.textContent = 'Meminta akses kamera & mikrofon...';
      const stream = await navigator.mediaDevices.getUserMedia({ video: true, audio: true });
      stream.getTracks().forEach(t => t.stop());
      statusEl.textContent = 'Kamera & mikrofon siap. Silakan klik Join Zoom.';
      statusEl.classList.add('success');
      statusEl.classList.remove('error');
    } catch (err) {
      statusEl.textContent = 'Akses kamera/mikrofon ditolak. Izinkan di browser lalu coba lagi.';
      statusEl.classList.add('error');
      statusEl.classList.remove('success');
    }
  });
}
</script>
</body>
</html>

