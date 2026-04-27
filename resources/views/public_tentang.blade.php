@extends('layouts.app')

@section('title','Tentang EduSmart')

@section('content')
<main class="landing-home">
    <section class="landing-hero">
        <div class="container landing-container">
            <div class="landing-hero-gradient">
                <h1>Tentang EduSmart</h1>
                <p>Platform belajar yang rapi, terukur, dan fokus pada target ujian.</p>
                <a class="landing-login-link" href="{{ route('home') }}"><i class="bi bi-arrow-left"></i> Kembali ke Home</a>
                <div class="landing-auth-actions">
                    <a class="landing-login-link" href="{{ route('login') }}">Masuk</a>
                    <a class="btn landing-register-btn" href="{{ route('register') }}">Daftar Sekarang</a>
                </div>
            </div>
        </div>
    </section>

    <section class="landing-features" id="guru">
        <div class="container landing-container">
            <div class="landing-section-head">
                <h3>Guru & Mentor</h3>
            </div>
            <div class="landing-feature-grid">
                <article class="landing-feature-card">
                    <div class="landing-feature-top top-blue">
                        <span class="feature-icon"><i class="bi bi-mortarboard"></i></span>
                        <h4>Pengajar Berpengalaman</h4>
                    </div>
                    <div class="landing-feature-body">
                        <p>Materi dirancang oleh pengajar yang paham kebutuhan siswa SMA.</p>
                    </div>
                </article>
                <article class="landing-feature-card">
                    <div class="landing-feature-top top-purple">
                        <span class="feature-icon"><i class="bi bi-people"></i></span>
                        <h4>Mentor Pendamping</h4>
                    </div>
                    <div class="landing-feature-body">
                        <p>Diskusi rutin untuk membantu siswa tetap konsisten belajar.</p>
                    </div>
                </article>
                <article class="landing-feature-card">
                    <div class="landing-feature-top top-orange">
                        <span class="feature-icon"><i class="bi bi-award"></i></span>
                        <h4>Target Ujian</h4>
                    </div>
                    <div class="landing-feature-body">
                        <p>Latihan terarah dengan pembahasan ringkas dan jelas.</p>
                    </div>
                </article>
            </div>
        </div>
    </section>

    <section class="landing-subjects" id="karir">
        <div class="container landing-container">
            <h2>Karir</h2>
            <p>Bergabung dan bertumbuh bersama EduSmart.</p>
            <div class="landing-subject-grid">
                <a href="{{ route('public.lowongan_pengajar') }}" class="landing-subject-item">
                    <span class="icon-bg bg-green"><i class="bi bi-briefcase-fill"></i></span>
                    <span>Lihat Lowongan</span>
                </a>
                <a href="{{ route('home') }}#pengajar" class="landing-subject-item">
                    <span class="icon-bg bg-blue"><i class="bi bi-envelope"></i></span>
                    <span>Kontak Rekrutmen</span>
                </a>
            </div>
        </div>
    </section>

    <section class="landing-subjects" id="blog">
        <div class="container landing-container">
            <h2>Blog</h2>
            <p>Tips belajar, strategi ujian, dan update pendidikan.</p>
            <div class="landing-subject-grid">
                <a href="{{ route('public.materi') }}" class="landing-subject-item">
                    <span class="icon-bg bg-orange"><i class="bi bi-journal-text"></i></span>
                    <span>Artikel Terbaru</span>
                </a>
                <a href="{{ route('public.jadwal') }}" class="landing-subject-item">
                    <span class="icon-bg bg-purple"><i class="bi bi-calendar-event"></i></span>
                    <span>Kalender Belajar</span>
                </a>
            </div>
        </div>
    </section>
</main>
@endsection
