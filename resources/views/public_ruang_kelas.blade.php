@extends('layouts.app')

@section('title','Ruang Kelas - EduSmart')

@section('content')
<main class="landing-home">
    <section class="landing-hero">
        <div class="container landing-container">
            <div class="landing-hero-gradient">
                <h1>Ruang Kelas Virtual</h1>
                <p>Kelas live interaktif, materi lengkap, dan rekaman pertemuan dalam satu tempat.</p>
                <a class="landing-login-link" href="{{ route('home') }}"><i class="bi bi-arrow-left"></i> Kembali ke Home</a>
                <div class="landing-auth-actions">
                    <a class="landing-login-link" href="{{ route('login') }}">Masuk</a>
                    <a class="btn landing-register-btn" href="{{ route('register') }}">Daftar Sekarang</a>
                </div>
            </div>
        </div>
    </section>

    <section class="landing-features">
        <div class="container landing-container">
            <div class="landing-feature-grid">
                <article class="landing-feature-card">
                    <div class="landing-feature-top top-blue">
                        <span class="feature-icon"><i class="bi bi-camera-video"></i></span>
                        <h4>Kelas Live</h4>
                    </div>
                    <div class="landing-feature-body">
                        <p>Belajar langsung bersama pengajar sesuai jadwal dan tingkat kamu.</p>
                    </div>
                </article>
                <article class="landing-feature-card">
                    <div class="landing-feature-top top-purple">
                        <span class="feature-icon"><i class="bi bi-clipboard-check"></i></span>
                        <h4>Absensi & Progres</h4>
                    </div>
                    <div class="landing-feature-body">
                        <p>Kehadiran dan capaian belajar tercatat rapi di dashboard siswa.</p>
                    </div>
                </article>
                <article class="landing-feature-card">
                    <div class="landing-feature-top top-orange">
                        <span class="feature-icon"><i class="bi bi-file-earmark-text"></i></span>
                        <h4>Materi & Tugas</h4>
                    </div>
                    <div class="landing-feature-body">
                        <p>Unduh latihan soal, latihan, dan tugas dari setiap pertemuan.</p>
                    </div>
                </article>
            </div>
        </div>
    </section>
</main>
@endsection
