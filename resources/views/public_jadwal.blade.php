@extends('layouts.app')

@section('title','Jadwal Pelajaran - EduSmart')

@section('content')
<main class="landing-home">
    <section class="landing-hero">
        <div class="container landing-container">
            <div class="landing-hero-gradient">
                <h1>Jadwal Pelajaran</h1>
                <p>Atur ritme belajar mingguan dengan jadwal yang jelas dan mudah diikuti.</p>
                <a class="landing-login-link" href="{{ route('home') }}"><i class="bi bi-arrow-left"></i> Kembali ke Home</a>
                <div class="landing-auth-actions">
                    <a class="landing-login-link" href="{{ route('login') }}">Masuk</a>
                    <a class="btn landing-register-btn" href="{{ route('register') }}">Daftar Sekarang</a>
                </div>
            </div>
        </div>
    </section>

    <section class="landing-subjects">
        <div class="container landing-container">
            <h2>Contoh Alur Belajar</h2>
            <p>Pilih kelas, ikuti jadwal, lalu cek perkembangan belajar setiap minggu.</p>
            <div class="landing-subject-grid">
                <a href="{{ route('public.ruang_kelas') }}" class="landing-subject-item">
                    <span class="icon-bg bg-blue"><i class="bi bi-calendar3"></i></span>
                    <span>Jadwal Harian</span>
                </a>
                <a href="{{ route('public.materi') }}" class="landing-subject-item">
                    <span class="icon-bg bg-green"><i class="bi bi-book-half"></i></span>
                    <span>Materi Mingguan</span>
                </a>
                <a href="{{ route('public.tentang') }}" class="landing-subject-item">
                    <span class="icon-bg bg-orange"><i class="bi bi-people"></i></span>
                    <span>Guru & Mentor</span>
                </a>
                <a href="{{ route('register') }}" class="landing-subject-item">
                    <span class="icon-bg bg-purple"><i class="bi bi-check2-circle"></i></span>
                    <span>Mulai Belajar</span>
                </a>
            </div>
        </div>
    </section>
</main>
@endsection
