@extends('layouts.app')

@section('title','Materi Pembelajaran - EduSmart')

@section('content')
<main class="landing-home">
    <section class="landing-hero">
        <div class="container landing-container">
            <div class="landing-hero-gradient">
                <h1>Materi Pembelajaran</h1>
                <p>Latihan soal, latihan, dan pembahasan soal untuk semua mapel.</p>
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
            <h2>Jelajahi Materi</h2>
            <p>Pilih tingkat kelas dan mapel untuk mulai belajar.</p>
            <div class="landing-subject-grid">
                <a href="{{ route('kelas.show', 10) }}" class="landing-subject-item">
                    <span class="icon-bg bg-blue"><i class="bi bi-1-circle-fill"></i></span>
                    <span>Kelas 10</span>
                </a>
                <a href="{{ route('kelas.show', 11) }}" class="landing-subject-item">
                    <span class="icon-bg bg-green"><i class="bi bi-2-circle-fill"></i></span>
                    <span>Kelas 11</span>
                </a>
                <a href="{{ route('kelas.show', 12) }}" class="landing-subject-item">
                    <span class="icon-bg bg-orange"><i class="bi bi-3-circle-fill"></i></span>
                    <span>Kelas 12</span>
                </a>
                <a href="{{ route('home') }}#materi" class="landing-subject-item">
                    <span class="icon-bg bg-purple"><i class="bi bi-grid-fill"></i></span>
                    <span>Pilihan Mapel</span>
                </a>
            </div>
        </div>
    </section>

</main>
@endsection
