<nav class="navbar navbar-expand-lg landing-navbar">
    <div class="container landing-nav-wrap">
        <a class="navbar-brand landing-brand" href="{{ route('home') }}">
            <span class="landing-brand-badge">ES</span>
            <span class="landing-brand-text">EduSmart</span>
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#landingNavbar" aria-controls="landingNavbar" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="landingNavbar">
            <ul class="navbar-nav landing-menu me-auto mb-2 mb-lg-0">
                <li class="nav-item"><a class="nav-link" href="{{ route('home') }}">Beranda</a></li>
                <li class="nav-item"><a class="nav-link" href="{{ route('public.ruang_kelas') }}">Ruang Kelas</a></li>
                <li class="nav-item"><a class="nav-link" href="{{ route('public.jadwal') }}">Jadwal</a></li>
                <li class="nav-item"><a class="nav-link" href="{{ route('public.materi') }}">Materi</a></li>
                <li class="nav-item"><a class="nav-link" href="{{ route('public.tentang') }}">Tentang</a></li>
            </ul>

            <div class="landing-auth-actions">
                <a class="landing-login-link" href="{{ route('login') }}">Masuk</a>
                <a class="btn landing-register-btn" href="{{ route('register') }}">Daftar Sekarang</a>
            </div>
        </div>
    </div>
</nav>
