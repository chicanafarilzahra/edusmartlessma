<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>Pengaturan Pengajar</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link rel="stylesheet" href="{{ asset('css/style.css') . '?v=' . filemtime(public_path('css/style.css')) }}">
</head>
<body class="teacher-body" data-auth="{{ auth()->check() ? '1' : '0' }}">
@php
    $name = $user?->name ?? 'Pengajar';
    $initial = collect(explode(' ', trim($name)))->filter()->map(fn($part) => strtoupper(substr($part, 0, 1)))->take(2)->implode('');
    $email = $user?->email ?? '-';
    $noHp = $user?->pengajar?->no_hp ?? '';
    $pengalaman = $user?->pengajar?->pengalaman ?? '';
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
                <h2>Pengaturan Akun</h2>
                <p>Ringkasan data dan preferensi pengajar.</p>
            </div>
            <div class="teacher-actions">
                @include('components.notifications-dropdown')
            </div>
        </header>

        <section class="teacher-section">
            <div class="teacher-section-head">
                <div>
                    <h4>Profil</h4>
                    <p>Data utama akun pengajar.</p>
                </div>
            </div>

            @if (session('success'))
                <div class="alert alert-success py-2">{{ session('success') }}</div>
            @endif

            <div class="teacher-settings-grid">
                <article class="teacher-settings-card teacher-profile-panel">
                    <div class="teacher-profile-panel-top">
                        <div class="teacher-avatar large">
                            @if ($profilePhotoUrl)
                                <img src="{{ $profilePhotoUrl }}" alt="Foto profil {{ $name }}">
                            @else
                                {{ $initial ?: 'P' }}
                            @endif
                        </div>
                        <div>
                            <h5>{{ $name }}</h5>
                            <p>{{ $email }}</p>
                            <div class="teacher-tag-list">
                                <span class="teacher-tag-pill">Pengajar</span>
                                <span class="teacher-tag-pill">{{ $teacherMeta['mapel'] ?? 'Mapel' }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="teacher-info-list">
                        <div class="teacher-info-item">
                            <span class="teacher-info-label">Fokus Kelas</span>
                            <span class="teacher-info-value">{{ $teacherMeta['tingkat'] ?? '-' }}</span>
                        </div>
                        <div class="teacher-info-item">
                            <span class="teacher-info-label">Status Akun</span>
                            <span class="teacher-info-value">Aktif</span>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('pengajar.pengaturan.foto') }}" enctype="multipart/form-data" class="teacher-photo-form">
                        @csrf
                        <label for="profile_photo" class="teacher-photo-label">Upload Foto Profil</label>
                        <input id="profile_photo" type="file" name="profile_photo" class="form-control" accept=".jpg,.jpeg,.png,.webp" required>
                        @error('profile_photo')
                            <small class="text-danger">{{ $message }}</small>
                        @enderror
                        <button type="submit" class="btn auth-btn teacher-photo-btn">Simpan Foto</button>
                    </form>
                </article>

                <article class="teacher-settings-card">
                    <div class="teacher-settings-head">
                        <div>
                            <h5>Edit Profil</h5>
                            <p>Perbarui data dasar akun pengajar.</p>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('pengajar.pengaturan.profil') }}" class="teacher-settings-form">
                        @csrf
                        <div class="teacher-form-row">
                            <label for="name">Nama Lengkap</label>
                            <input id="name" type="text" name="name" class="form-control" value="{{ old('name', $name) }}" required>
                            @error('name')
                                <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>
                        <div class="teacher-form-row">
                            <label for="email">Email</label>
                            <input id="email" type="email" name="email" class="form-control" value="{{ old('email', $email) }}" required>
                            @error('email')
                                <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>
                        <div class="teacher-form-row">
                            <label for="no_hp">No. HP</label>
                            <input id="no_hp" type="text" name="no_hp" class="form-control" value="{{ old('no_hp', $noHp) }}">
                            @error('no_hp')
                                <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>
                        <div class="teacher-form-row">
                            <label for="pengalaman">Pengalaman Mengajar</label>
                            <textarea id="pengalaman" name="pengalaman" class="form-control" rows="4" placeholder="Ceritakan pengalaman mengajar singkat...">{{ old('pengalaman', $pengalaman) }}</textarea>
                            @error('pengalaman')
                                <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>
                        <button type="submit" class="btn auth-btn teacher-photo-btn">Simpan Profil</button>
                    </form>
                    <p class="teacher-muted">Perubahan mapel dan kelas tetap dikelola oleh admin.</p>
                </article>

                <article class="teacher-settings-card">
                    <div class="teacher-settings-head">
                        <div>
                            <h5>Ganti Password</h5>
                            <p>Gunakan password yang kuat dan mudah diingat.</p>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('pengajar.pengaturan.password') }}" class="teacher-settings-form">
                        @csrf
                        <div class="teacher-form-row">
                            <label for="current_password">Password Lama</label>
                            <input id="current_password" type="password" name="current_password" class="form-control" required>
                            @error('current_password')
                                <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>
                        <div class="teacher-form-row">
                            <label for="password">Password Baru</label>
                            <input id="password" type="password" name="password" class="form-control" required>
                            @error('password')
                                <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>
                        <div class="teacher-form-row">
                            <label for="password_confirmation">Konfirmasi Password Baru</label>
                            <input id="password_confirmation" type="password" name="password_confirmation" class="form-control" required>
                        </div>
                        <button type="submit" class="btn auth-btn teacher-photo-btn">Simpan Password</button>
                    </form>
                </article>
            </div>
        </section>
    </main>
</div>
</body>
</html>

