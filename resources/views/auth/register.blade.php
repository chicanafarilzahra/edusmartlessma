<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Register - EduSmart SMA</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link href="{{ asset('css/style.css') . '?v=' . filemtime(public_path('css/style.css')) }}" rel="stylesheet">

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

            <h3>Buat Akun Baru di EduSmart SMA</h3>
            <p class="auth-subtitle">Silakan daftar untuk mulai belajar bersama kami</p>

            <form method="POST" action="{{ route('register.post') }}">
            @csrf

            <div class="auth-field-wrap mb-3">
                <i class="bi bi-person-fill"></i>
                <input type="text" name="name" value="{{ old('name', request('name')) }}" class="form-control auth-input" placeholder="Nama Lengkap" required>
            </div>

            <div class="auth-field-wrap mb-3">
                <i class="bi bi-envelope-fill"></i>
                <input type="email" name="email" value="{{ old('email', request('email')) }}" class="form-control auth-input" placeholder="Email" required>
            </div>

            <div class="auth-field-wrap mb-3">
                <i class="bi bi-person-vcard-fill"></i>
                <input type="text" name="nis" value="{{ old('nis') }}" class="form-control auth-input" placeholder="NIS" required>
            </div>

            <div class="auth-field-wrap mb-3">
                <i class="bi bi-telephone-fill"></i>
                <input type="text" name="no_hp" value="{{ old('no_hp') }}" class="form-control auth-input" placeholder="No HP" required>
            </div>

            <div class="auth-field-wrap mb-3">
                <i class="bi bi-buildings-fill"></i>
                <input type="text" name="school" value="{{ old('school') }}" class="form-control auth-input" placeholder="Asal Sekolah" required>
            </div>

            <div class="auth-field-wrap mb-3">
                <i class="bi bi-list-ol"></i>
                <select name="tingkat" class="form-control auth-input" required>
                    <option value="">Pilih Tingkat</option>
                    <option value="10" {{ old('tingkat', request('tingkat')) == '10' ? 'selected' : '' }}>Kelas 10</option>
                    <option value="11" {{ old('tingkat', request('tingkat')) == '11' ? 'selected' : '' }}>Kelas 11</option>
                    <option value="12" {{ old('tingkat', request('tingkat')) == '12' ? 'selected' : '' }}>Kelas 12</option>
                </select>
            </div>

            <div class="auth-field-wrap mb-3">
                <i class="bi bi-lock-fill"></i>
                <input type="password" name="password" class="form-control auth-input" placeholder="Password" required>
            </div>

            <div class="auth-field-wrap mb-3">
                <i class="bi bi-lock-fill"></i>
                <input type="password" name="password_confirmation" class="form-control auth-input" placeholder="Konfirmasi Password" required>
            </div>

            @if ($errors->any())
                <div class="alert alert-danger mt-3 mb-3 py-2">
                    {{ $errors->first() }}
                </div>
            @endif

            <button class="btn auth-btn w-100" type="submit">
                Daftar
            </button>

            </form>

            <div class="auth-bottom">
                Sudah punya akun?
                <a href="{{ route('login') }}">Login</a>
            </div>

        </div>

    </div>

</div>

</body>
</html>

