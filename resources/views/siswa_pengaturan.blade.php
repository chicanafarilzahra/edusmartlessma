<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>Pengaturan Akun Siswa</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link rel="stylesheet" href="{{ asset('css/style.css') . '?v=' . filemtime(public_path('css/style.css')) }}">
</head>
<body class="student-body" data-auth="{{ auth()->check() ? '1' : '0' }}">
@php
    $user = auth()->user();
    $name = $user?->name ?? 'Siswa';
    $email = $user?->email ?? '-';
    $nis = $user?->nis ?? '-';
    $school = $user?->school ?? '-';
    $tingkat = $user?->tingkat ?? '';
    $noHp = $user?->siswa?->no_hp ?? '';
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
            <a href="{{ route('siswa.jadwal') }}"><i class="bi bi-calendar-week-fill"></i> Jadwal Kelas</a>
            <a class="{{ request()->is('materi*') || request()->is('siswa/materi*') ? 'active' : '' }}" href="{{ url('/materi') }}"><i class="bi bi-journal-text"></i> Materi</a>
            <a href="{{ route('siswa.pembayaran') }}"><i class="bi bi-receipt-cutoff"></i> Riwayat Pembayaran</a>
            <a class="active" href="{{ route('siswa.pengaturan') }}"><i class="bi bi-gear-fill"></i> Pengaturan</a>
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
            <span><i class="bi bi-gear-fill"></i> Pengaturan</span>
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
                <h2>Pengaturan Akun</h2>
                <p>Kelola profil, foto, dan keamanan akun kamu.</p>
                <div class="student-hero-meta">
                    <span class="student-pill"><i class="bi bi-person-badge"></i> {{ $name }}</span>
                    <span class="student-pill"><i class="bi bi-envelope"></i> {{ $email }}</span>
                </div>
            </div>
            <div class="student-hero-side">
                <div class="student-hero-tile">
                    <span>Status Akun</span>
                    <strong>Aktif</strong>
                </div>
                <div class="student-hero-tile">
                    <span>Role</span>
                    <strong>Siswa</strong>
                </div>
            </div>
        </section>

        <section class="student-card">
            <div class="student-card-title">Profil Akun</div>

            @if (session('success'))
                <div class="alert alert-success py-2">{{ session('success') }}</div>
            @endif
            @if (session('warning'))
                <div class="alert alert-warning py-2">{{ session('warning') }}</div>
            @endif

            <div class="student-photo-box">
                <div class="student-photo-preview">
                    @if ($profilePhotoUrl)
                        <img src="{{ $profilePhotoUrl }}" alt="Foto profil siswa">
                    @else
                        <div class="student-photo-fallback">{{ $initial ?: 'S' }}</div>
                    @endif
                </div>
                <form method="POST" action="{{ route('siswa.pengaturan.foto') }}" enctype="multipart/form-data" class="student-photo-form">
                    @csrf
                    <label for="profile_photo" class="student-photo-label">Upload Foto Profil</label>
                    <input id="profile_photo" type="file" name="profile_photo" class="form-control" accept=".jpg,.jpeg,.png,.webp" required>
                    <button type="submit" class="btn auth-btn student-photo-btn">Simpan Foto</button>
                </form>
            </div>

            <div class="student-settings-list">
                <form method="POST" action="{{ route('siswa.pengaturan.profil') }}" class="student-settings-form">
                    @csrf
                    <div class="student-setting-form-row">
                        <label for="name">Nama Lengkap</label>
                        <input id="name" type="text" name="name" class="form-control" value="{{ old('name', $name) }}" required>
                        @error('name')
                            <small class="text-danger">{{ $message }}</small>
                        @enderror
                    </div>
                    <div class="student-setting-form-row">
                        <label for="email">Email</label>
                        <input id="email" type="email" name="email" class="form-control" value="{{ old('email', $email) }}" required>
                        @error('email')
                            <small class="text-danger">{{ $message }}</small>
                        @enderror
                    </div>
                    <div class="student-setting-form-row">
                        <label for="nis">NIS</label>
                        <input id="nis" type="text" name="nis" class="form-control" value="{{ old('nis', $nis === '-' ? '' : $nis) }}">
                        @error('nis')
                            <small class="text-danger">{{ $message }}</small>
                        @enderror
                    </div>
                    <div class="student-setting-form-row">
                        <label for="school">Asal Sekolah</label>
                        <input id="school" type="text" name="school" class="form-control" value="{{ old('school', $school === '-' ? '' : $school) }}">
                        @error('school')
                            <small class="text-danger">{{ $message }}</small>
                        @enderror
                    </div>
                    <div class="student-setting-form-row">
                        <label for="tingkat">Tingkat</label>
                        <select id="tingkat" name="tingkat" class="form-control" required>
                            <option value="">Pilih Tingkat</option>
                            <option value="10" {{ old('tingkat', $tingkat) == '10' ? 'selected' : '' }}>Kelas 10</option>
                            <option value="11" {{ old('tingkat', $tingkat) == '11' ? 'selected' : '' }}>Kelas 11</option>
                            <option value="12" {{ old('tingkat', $tingkat) == '12' ? 'selected' : '' }}>Kelas 12</option>
                        </select>
                        @error('tingkat')
                            <small class="text-danger">{{ $message }}</small>
                        @enderror
                    </div>
                    <div class="student-setting-form-row">
                        <label for="no_hp">No HP</label>
                        <input id="no_hp" type="text" name="no_hp" class="form-control" value="{{ old('no_hp', $noHp === '-' ? '' : $noHp) }}" required>
                        @error('no_hp')
                            <small class="text-danger">{{ $message }}</small>
                        @enderror
                    </div>
                    <div class="student-setting-form-row">
                        <label>Status Akun</label>
                        <div><span class="status-tag green">Aktif</span></div>
                    </div>
                    <button type="submit" class="btn auth-btn student-photo-btn">Simpan Profil</button>
                </form>

                <form method="POST" action="{{ route('siswa.pengaturan.password') }}" class="student-settings-form">
                    @csrf
                    <div class="student-setting-form-row">
                        <label for="current_password">Password Lama</label>
                        <input id="current_password" type="password" name="current_password" class="form-control" required>
                        @error('current_password')
                            <small class="text-danger">{{ $message }}</small>
                        @enderror
                    </div>
                    <div class="student-setting-form-row">
                        <label for="password">Password Baru</label>
                        <input id="password" type="password" name="password" class="form-control" required>
                        @error('password')
                            <small class="text-danger">{{ $message }}</small>
                        @enderror
                    </div>
                    <div class="student-setting-form-row">
                        <label for="password_confirmation">Konfirmasi Password Baru</label>
                        <input id="password_confirmation" type="password" name="password_confirmation" class="form-control" required>
                    </div>
                    <button type="submit" class="btn auth-btn student-photo-btn">Simpan Password</button>
                </form>
            </div>
        </section>
    </main>
</div>
</body>
</html>

