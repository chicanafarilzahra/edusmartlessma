<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>Dashboard Pengajar</title>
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
        @include('components.toast')
        <header class="teacher-topbar">
            <div>
                <h2>Dashboard Pengajar</h2>
                <p>{{ $todayLabel }}</p>
            </div>
            <div class="teacher-actions">
                @include('components.notifications-dropdown')
                <div class="teacher-mini-profile">
                    <div class="teacher-mini-avatar">{{ $initial ?: 'P' }}</div>
                    <span>{{ $name }}</span>
                </div>
            </div>
        </header>

        <section class="teacher-hero">
            <div class="teacher-hero-content">
                <span class="teacher-chip"><i class="bi bi-lightning-charge"></i> Mapel Utama: {{ $teacherMeta['mapel'] ?? '-' }}</span>
                <h3>Selamat datang, {{ $name }}.</h3>
                <p>Fokus mengajar hari ini untuk {{ $teacherMeta['tingkat'] ?? 'jadwal yang sudah ditentukan' }}.</p>
            </div>
            <div class="teacher-hero-card">
                <div>
                    <h4>Info Pengajar</h4>
                    <p>Data utama untuk aktivitas mengajar hari ini.</p>
                </div>
                <div class="w-100 mt-3">
                    <div class="d-flex justify-content-between small mb-1">
                        <span>Mapel</span>
                        <span>{{ $teacherMeta['mapel'] ?? '-' }}</span>
                    </div>
                    <div class="d-flex justify-content-between small mb-1">
                        <span>Kelas Fokus</span>
                        <span>{{ $teacherMeta['tingkat'] ?? '-' }}</span>
                    </div>
                    <a href="{{ route('pengajar.materi') }}" class="btn btn-sm btn-light w-100 mt-3">Buka Materi</a>
                </div>
            </div>
        </section>

        <section class="teacher-stats">
            @foreach ($summary as $item)
                <article class="teacher-stat-card {{ $item['theme'] }}">
                    <div>
                        <span>{{ $item['label'] }}</span>
                        <strong>{{ $item['value'] }}</strong>
                    </div>
                    <i class="bi {{ $item['icon'] }}"></i>
                </article>
            @endforeach
        </section>

    </main>
</div>
</body>
</html>

