@extends('layouts.app')
@section('title','Kelas '.$tingkat)

@section('content')
@php
    $mapelMeta = [
        'Matematika' => ['icon' => 'bi-calculator-fill', 'theme' => 'theme-indigo'],
        'Matematika Dasar' => ['icon' => 'bi-calculator', 'theme' => 'theme-blue'],
        'Matematika Tingkat Lanjut' => ['icon' => 'bi-calculator-fill', 'theme' => 'theme-indigo'],
        'Bahasa Indonesia' => ['icon' => 'bi-book', 'theme' => 'theme-red'],
        'Bahasa Inggris' => ['icon' => 'bi-globe2', 'theme' => 'theme-purple'],
        'Fisika' => ['icon' => 'bi-lightning-charge', 'theme' => 'theme-pink'],
        'Kimia' => ['icon' => 'bi-droplet', 'theme' => 'theme-orange'],
        'Biologi' => ['icon' => 'bi-eyedropper', 'theme' => 'theme-green'],
        'Ekonomi' => ['icon' => 'bi-coin', 'theme' => 'theme-gold'],
        'IPA' => ['icon' => 'bi-bezier2', 'theme' => 'theme-cyan'],
        'IPS' => ['icon' => 'bi-geo-alt', 'theme' => 'theme-slate'],
    ];
@endphp

<section class="kelas-page">
<div class="container kelas-container py-5">

    <a href="{{ route('home') }}" class="mapel-back-btn" onclick="if (window.history.length > 1) { history.back(); return false; }">
        <i class="bi bi-arrow-left"></i> Kembali
    </a>

    <div class="kelas-hero mb-4">
        <span class="kelas-badge">Kelas {{ $tingkat }}</span>
        <h2>Pilih Mata Pelajaran Favoritmu</h2>
        <p>Klik salah satu mapel untuk lihat detail materi, benefit kelas, dan form pendaftaran.</p>
    </div>

    <div class="row g-4">
        @foreach($mapel as $m)
        @php
            $meta = $mapelMeta[$m] ?? ['icon' => 'bi-journal-bookmark', 'theme' => 'theme-blue'];
            $desc = 'Materi interaktif + latihan soal bertahap';
            if ((string) $tingkat === '11' && $m === 'Matematika') {
                $desc = 'Semester 1 & 2: 9 bab inti Matematika Kelas 11';
            }
        @endphp
        <div class="col-lg-3 col-md-4 col-sm-6">
            <div class="mapel-card-v2 {{ $meta['theme'] }}">
                <div class="mapel-card-glow"></div>
                <div class="mapel-card-icon">
                    <i class="bi {{ $meta['icon'] }}"></i>
                </div>
                <div class="mapel-card-body">
                    <h6>{{ $m }}</h6>
                    <p>{{ $desc }}</p>
                </div>
                <a href="{{ route('kelas.detail',['tingkat'=>$tingkat,'mapel'=>$m]) }}" class="stretched-link" aria-label="Buka mapel {{ $m }}"></a>
            </div>
        </div>
        @endforeach
    </div>

</div>
</section>

@endsection
