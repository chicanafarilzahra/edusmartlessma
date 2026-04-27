<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Login - EduSmart SMA</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link href="{{ asset('css/style.css') . '?v=' . filemtime(public_path('css/style.css')) }}" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js" defer></script>

</head>

<body class="auth-body">

<div class="auth-bg-glow auth-bg-glow-1"></div>
<div class="auth-bg-glow auth-bg-glow-2"></div>
<div class="auth-bg-wave auth-bg-wave-1"></div>
<div class="auth-bg-wave auth-bg-wave-2"></div>

<div class="auth-container">

    <div class="auth-left">
        <img src="{{ asset('storage/images/login.png') }}" class="auth-image" alt="Ilustrasi belajar online">
        <h2>Sistem Manajemen Les SMA</h2>
        <p>Belajar Efektif dan Interaktif</p>
    </div>

    <div class="auth-right">

        <div class="auth-card">
            <a href="{{ route('home') }}" class="auth-back-btn" onclick="if (window.history.length > 1) { history.back(); return false; }">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>

            <div class="auth-logo">
                <i class="bi bi-mortarboard-fill"></i>
                <span>EduSmart SMA</span>
            </div>

            <h3>Selamat Datang di EduSmart SMA</h3>
            <p class="auth-subtitle">Silakan masuk untuk melanjutkan belajar</p>

            <x-toast />

           <a href="/auth/google" style="text-decoration: none;">
    <button type="button" class="auth-google-btn">
        <span class="google-mark">G</span>
        <span>Login dengan Google</span>
    </button>
</a>

            <div class="auth-divider">
                <span>atau</span>
            </div>

            <form method="POST" action="{{ route('login.post') }}">
            @csrf

            <div class="auth-field-wrap mb-3">
                <i class="bi bi-envelope-fill"></i>
                <input type="email" name="email" value="{{ old('email') }}" class="form-control auth-input" placeholder="Email" required>
            </div>

            <div class="auth-field-wrap mb-2">
                <i class="bi bi-lock-fill"></i>
                <input type="password" name="password" class="form-control auth-input" placeholder="Password" required>
            </div>

            @if ($errors->any())
                <div class="alert alert-danger mt-3 mb-3 py-2">
                    {{ $errors->first() }}
                </div>
            @endif

            <div class="auth-forgot-wrap">
                <a href="#" class="auth-forgot">Lupa password?</a>
            </div>

            <button class="btn auth-btn w-100" type="submit">
                Login
            </button>

            </form>

            <div class="auth-bottom">
                Belum punya akun?
                <a href="{{ route('register') }}">Daftar sekarang</a>
            </div>

        </div>

    </div>

</div>

</body>
</html>

