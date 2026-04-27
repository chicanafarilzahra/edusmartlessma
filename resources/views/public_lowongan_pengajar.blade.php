@extends('layouts.app')

@section('title','Lowongan Pengajar - EduSmart')

@section('content')
<main class="landing-home">
    <section class="landing-hero">
        <div class="container landing-container">
            <div class="landing-hero-gradient">
                <h1>Lowongan Pengajar EduSmart</h1>
                <p>Informasi pendaftaran pengajar dan kebutuhan mapel per kelas yang masih kosong.</p>
                <a class="landing-login-link" href="{{ route('public.tentang') }}#karir"><i class="bi bi-arrow-left"></i> Kembali ke Karir</a>
                <div class="landing-auth-actions">
                    <a class="landing-login-link" href="{{ route('home') }}#pengajar">Ajukan CV Pengajar</a>
                </div>
            </div>
        </div>
    </section>

    <section class="landing-subjects">
        <div class="container landing-container">
            <h2>Informasi Pendaftaran Pengajar</h2>
            <p>Isi data diri, mapel, preferensi kelas, pengalaman, dan unggah CV melalui form pengajuan.</p>
            <div class="landing-feature-grid">
                <article class="landing-feature-card">
                    <div class="landing-feature-top top-blue">
                        <span class="feature-icon"><i class="bi bi-person-vcard"></i></span>
                        <h4>Data Wajib</h4>
                    </div>
                    <div class="landing-feature-body">
                        <p>Nama, email, no HP, mapel utama, dan preferensi kelas (10/11/12).</p>
                    </div>
                </article>
                <article class="landing-feature-card">
                    <div class="landing-feature-top top-purple">
                        <span class="feature-icon"><i class="bi bi-file-earmark-text"></i></span>
                        <h4>Dokumen</h4>
                    </div>
                    <div class="landing-feature-body">
                        <p>Upload CV format PDF/DOC/DOCX maksimal 4MB.</p>
                    </div>
                </article>
                <article class="landing-feature-card">
                    <div class="landing-feature-top top-orange">
                        <span class="feature-icon"><i class="bi bi-patch-check"></i></span>
                        <h4>Proses</h4>
                    </div>
                    <div class="landing-feature-body">
                        <p>Admin verifikasi. Jika mapel+kelas tersedia, pengajuan diproses menjadi pengajar aktif.</p>
                    </div>
                </article>
            </div>
        </div>
    </section>

    <section class="landing-subjects">
        <div class="container landing-container">
            <h2>Lowongan Yang Dibutuhkan Saat Ini</h2>
            <p>Terisi: {{ $filledCount }} dari {{ $totalSlots }} slot. Daftar di bawah otomatis hilang jika posisi sudah terisi.</p>

            @if ($lowonganList->isEmpty())
                <div class="landing-feature-card">
                    <div class="landing-feature-body">
                        <p>Semua mapel dan kelas saat ini sudah memiliki pengajar aktif. Kamu tetap bisa kirim CV untuk kandidat cadangan.</p>
                        <a class="landing-login-link" href="{{ route('home') }}#pengajar">Kirim Pengajuan Pengajar</a>
                    </div>
                </div>
            @else
                <div class="landing-subject-grid">
                    @foreach ($lowonganList as $row)
                        <div class="landing-subject-item is-static">
                            <span class="icon-bg bg-green"><i class="bi bi-briefcase-fill"></i></span>
                            <span>{{ $row['mapel'] }} - Kelas {{ $row['tingkat'] }}</span>
                        </div>
                    @endforeach
                </div>
                <div class="mt-3">
                    <a class="btn landing-register-btn" href="{{ route('home') }}#pengajar">Ajukan CV Untuk Posisi Ini</a>
                </div>
            @endif
        </div>
    </section>
</main>
@endsection
