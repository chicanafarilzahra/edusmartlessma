<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title')</title>

<!-- Bootstrap -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<!-- Bootstrap Icons -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">

<!-- Tailwind (Materi pages only) -->
@php
    $useTailwind = request()->is('materi*');
@endphp
@if ($useTailwind)
    <script src="https://cdn.tailwindcss.com"></script>
@endif

<!-- CSS -->
<link rel="stylesheet" href="{{ asset('css/style.css') . '?v=' . filemtime(public_path('css/style.css')) }}">

</head>

@php
    $isStudentMateri = $useTailwind && auth()->check() && (auth()->user()->role ?? null) === 'siswa';
    $user = auth()->user();
    $name = $user?->name ?? 'Siswa';
    $initial = collect(explode(' ', trim($name)))->filter()->map(fn($part) => strtoupper(substr($part, 0, 1)))->take(2)->implode('');
    $profilePhotoUrl = $user?->profile_photo ? asset('storage/' . $user->profile_photo) : null;
@endphp

<body class="{{ $isStudentMateri ? 'student-body' : '' }}" data-auth="{{ auth()->check() ? '1' : '0' }}">
@if ($isStudentMateri)
    <div class="student-layout">
        <aside class="student-sidebar">
            <div class="student-logo">
                <i class="bi bi-mortarboard-fill"></i>
                <h1>Sistem Manajemen Les SMA</h1>
            </div>

            <nav class="student-menu">
                <a href="{{ route('siswa.dashboard') }}"><i class="bi bi-house-door-fill"></i> Dashboard</a>
                <a href="{{ route('siswa.jadwal') }}"><i class="bi bi-calendar-week-fill"></i> Jadwal Kelas</a>
                <a class="active" href="{{ url('/materi') }}"><i class="bi bi-journal-text"></i> Materi</a>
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
                <span><i class="bi bi-journal-text"></i> Materi Pembelajaran</span>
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

            @if (session('subscription_warning'))
                <div class="alert alert-warning mx-4 mt-3 mb-0">
                    {{ session('subscription_warning') }}
                </div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger mx-4 mt-3 mb-0">
                    {{ session('error') }}
                </div>
            @endif

            @yield('content')
        </main>
    </div>
@else
    @include('layouts.navbar')
    @if (session('subscription_warning'))
        <div class="container mt-3">
            <div class="alert alert-warning mb-0">{{ session('subscription_warning') }}</div>
        </div>
    @endif
    @if (session('error'))
        <div class="container mt-3">
            <div class="alert alert-danger mb-0">{{ session('error') }}</div>
        </div>
    @endif
    @yield('content')
@endif

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')

</body>
</html>

