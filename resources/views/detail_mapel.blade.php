@extends('layouts.app')
@section('title',$mapel.' Kelas '.$tingkat)

@section('content')
<section class="mapel-detail-page">
    <div class="container mapel-detail-container">
        <div class="mapel-detail-hero">
            <a href="{{ route('home') }}" class="mapel-back-btn" onclick="if (window.history.length > 1) { history.back(); return false; }">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
            <span class="mapel-badge">KELAS {{ $tingkat }}</span>
            <h1>{{ $mapel }}</h1>
            <p>
                Belajar lebih fokus dengan materi interaktif, latihan terarah,
                dan pendampingan mentor berpengalaman.
            </p>
        </div>

        <div class="mapel-detail-grid">
            <article class="mapel-info-card">
                <h3>Kenapa ambil kelas ini?</h3>
                <p>
                    Program {{ $mapel }} dirancang untuk bantu kamu memahami konsep inti
                    sampai siap menghadapi ujian sekolah dan seleksi berikutnya.
                </p>

                <ul class="mapel-benefits">
                    <li><i class="bi bi-check-circle-fill"></i> Modul ringkas dan terstruktur</li>
                    <li><i class="bi bi-check-circle-fill"></i> Latihan soal bertahap + pembahasan</li>
                    <li><i class="bi bi-check-circle-fill"></i> Rekap progres belajar tiap minggu</li>
                    <li><i class="bi bi-check-circle-fill"></i> Kelas live + rekaman materi</li>
                </ul>

                <div class="mapel-stats">
                    <div>
                        <strong>24+</strong>
                        <span>Sesi Materi</span>
                    </div>
                    <div>
                        <strong>300+</strong>
                        <span>Bank Soal</span>
                    </div>
                    <div>
                        <strong>4.9</strong>
                        <span>Rating Kelas</span>
                    </div>
                </div>
            </article>

            <article class="mapel-form-card">
                <h3>Apa Yang Dipelajari</h3>
                <p>Daftar bab untuk {{ $mapel }} kelas {{ $tingkat }}.</p>

                @if (!empty($babList))
                    <ul class="mapel-benefits">
                        @foreach ($babList as $bab)
                            <li><i class="bi bi-check-circle-fill"></i> {{ $bab }}</li>
                        @endforeach
                    </ul>
                @else
                    <div class="mapel-benefits">
                        <div><i class="bi bi-info-circle-fill"></i> Bab akan diisi setelah kamu kirimkan daftarnya.</div>
                    </div>
                @endif
            </article>

        </div>
    </div>
</section>

@endsection
