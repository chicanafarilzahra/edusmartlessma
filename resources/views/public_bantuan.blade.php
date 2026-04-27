@extends('layouts.app')

@section('title','Pusat Bantuan - EduSmart')

@section('content')
<main class="landing-home">
    <section class="landing-hero">
        <div class="container landing-container">
            <div class="landing-hero-gradient">
                <h1>Pusat Bantuan</h1>
                <p>Butuh bantuan? Kami siap bantu dari pendaftaran sampai belajar.</p>
                <a class="landing-login-link" href="{{ route('home') }}"><i class="bi bi-arrow-left"></i> Kembali ke Home</a>
                <div class="landing-auth-actions">
                    <a class="landing-login-link" href="{{ route('login') }}">Masuk</a>
                    <a class="btn landing-register-btn" href="{{ route('register') }}">Daftar Sekarang</a>
                </div>
            </div>
        </div>
    </section>

    <section class="landing-features" id="faq">
        <div class="container landing-container">
            <div class="landing-section-head">
                <h3>FAQ</h3>
            </div>
            <div class="landing-feature-grid">
                <article class="landing-feature-card">
                    <div class="landing-feature-top top-blue">
                        <span class="feature-icon"><i class="bi bi-question-circle"></i></span>
                        <h4>Bagaimana cara daftar?</h4>
                    </div>
                    <div class="landing-feature-body">
                        <p>Klik tombol daftar, lengkapi data, lalu aktivasi akun.</p>
                    </div>
                </article>
                <article class="landing-feature-card">
                    <div class="landing-feature-top top-purple">
                        <span class="feature-icon"><i class="bi bi-credit-card"></i></span>
                        <h4>Bagaimana pembayaran?</h4>
                    </div>
                    <div class="landing-feature-body">
                        <p>Pembayaran bisa via Transfer Bank atau E-Wallet.</p>
                    </div>
                </article>
                <article class="landing-feature-card">
                    <div class="landing-feature-top top-orange">
                        <span class="feature-icon"><i class="bi bi-shield-check"></i></span>
                        <h4>Keamanan data</h4>
                    </div>
                    <div class="landing-feature-body">
                        <p>Data disimpan aman dan hanya dipakai untuk layanan.</p>
                    </div>
                </article>
            </div>
        </div>
    </section>

    <section class="landing-subjects" id="syarat">
        <div class="container landing-container">
            <h2>Syarat & Ketentuan</h2>
            <p>Gunakan layanan dengan bertanggung jawab sesuai aturan.</p>
            <div class="landing-subject-grid">
                <a href="{{ route('register') }}" class="landing-subject-item">
                    <span class="icon-bg bg-green"><i class="bi bi-check2-square"></i></span>
                    <span>Pelajari Ketentuan</span>
                </a>
            </div>
        </div>
    </section>

    <section class="landing-subjects" id="privasi">
        <div class="container landing-container">
            <h2>Kebijakan Privasi</h2>
            <p>Kami menjaga keamanan data dan transparansi penggunaan.</p>
            <div class="landing-subject-grid">
                <a href="{{ route('register') }}" class="landing-subject-item">
                    <span class="icon-bg bg-blue"><i class="bi bi-lock"></i></span>
                    <span>Baca Kebijakan</span>
                </a>
            </div>
        </div>
    </section>

    <section class="landing-subjects" id="kontak">
        <div class="container landing-container">
            <h2>Kontak</h2>
            <p>Hubungi kami untuk bantuan lebih lanjut.</p>
            <div class="landing-subject-grid">
                <a href="mailto:support@edusmart.id" class="landing-subject-item">
                    <span class="icon-bg bg-orange"><i class="bi bi-envelope"></i></span>
                    <span>Email Support</span>
                </a>
            </div>
        </div>
    </section>
</main>
@endsection
