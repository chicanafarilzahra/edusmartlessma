@extends('layouts.app')

@section('title','EduSmart')

@section('content')
<main class="landing-home" id="home">
    <section class="landing-hero">
        <div class="container landing-container">
            <div class="landing-hero-gradient">
                <h1>Halo, Pelajar! <span><i class="bi bi-hand-index-thumb"></i></span></h1>
                <p>Apa yang ingin kamu pelajari hari ini?</p>

                <div class="landing-search-panel" id="landingSearchPanel" data-base-url="{{ url('/kelas') }}">
                    <div class="landing-search-box">
                        <i class="bi bi-search"></i>
                        <input type="text" placeholder="Cari materi pelajaran yang kamu butuhkan..." aria-label="Cari materi pelajaran">
                    </div>

                    <div class="landing-class-picker">
                        <label for="kelas">Pilih Kelas:</label>
                        <select id="kelas" aria-label="Pilih kelas">
                            <option value="" selected disabled>Pilih Kelas</option>
                            <option value="10">Kelas 10 - SMA</option>
                            <option value="11">Kelas 11 - SMA</option>
                            <option value="12">Kelas 12 - SMA</option>
                        </select>
                    </div>
                </div>

            </div>
        </div>
    </section>

    <section class="landing-subjects" id="materi">
        <div class="container landing-container">
            <h2>Pilih Mata Pelajaran</h2>
            <p>Akses ribuan materi belajar untuk setiap mata pelajaran</p>

                <div class="landing-subject-grid" id="landingMapelGrid">
                    <div class="landing-subject-item is-static">
                        <span class="icon-bg bg-blue"><i class="bi bi-calculator-fill"></i></span>
                        <span>Matematika</span>
                    </div>
                    <div class="landing-subject-item is-static">
                        <span class="icon-bg bg-red"><i class="bi bi-book-fill"></i></span>
                        <span>Bahasa Indonesia</span>
                    </div>
                <div class="landing-subject-item is-static">
                    <span class="icon-bg bg-purple"><i class="bi bi-translate"></i></span>
                    <span>Bahasa Inggris</span>
                </div>
                    <div class="landing-subject-item is-static">
                        <span class="icon-bg bg-cyan"><i class="bi bi-bezier2"></i></span>
                        <span>IPA</span>
                    </div>
                    <div class="landing-subject-item is-static">
                        <span class="icon-bg bg-slate"><i class="bi bi-geo-alt"></i></span>
                        <span>IPS</span>
                    </div>
                </div>
        </div>
    </section>

    <section class="landing-features" id="fitur">
        <div class="container landing-container">
            <div class="landing-section-head">
                <h3>Fitur Unggulan EduSmart</h3>
                <div class="landing-arrows">
                    <button type="button" data-target="#materi" aria-label="Ke bagian materi"><i class="bi bi-chevron-left"></i></button>
                    <button type="button" data-target="#tentang" aria-label="Ke bagian tentang"><i class="bi bi-chevron-right"></i></button>
                </div>
            </div>

            <div class="landing-feature-grid">
                <article class="landing-feature-card">
                    <div class="landing-feature-top top-blue">
                        <span class="feature-icon"><i class="bi bi-camera-video"></i></span>
                        <h4>Ruang Kelas Virtual</h4>
                    </div>
                    <div class="landing-feature-body">
                        <p>Masuk ke kelas sesuai jadwal yang terdaftar</p>
                        <a href="{{ route('public.ruang_kelas') }}">Selengkapnya <i class="bi bi-chevron-right"></i></a>
                    </div>
                </article>

                <article class="landing-feature-card">
                    <div class="landing-feature-top top-purple">
                        <span class="feature-icon"><i class="bi bi-calendar3"></i></span>
                        <h4>Jadwal Pelajaran</h4>
                    </div>
                    <div class="landing-feature-body">
                        <p>Lihat dan kelola jadwal kelas kamu</p>
                        <a href="{{ route('public.jadwal') }}">Selengkapnya <i class="bi bi-chevron-right"></i></a>
                    </div>
                </article>

                <article class="landing-feature-card">
                    <div class="landing-feature-top top-orange">
                        <span class="feature-icon"><i class="bi bi-file-earmark-text"></i></span>
                        <h4>Materi Pembelajaran</h4>
                    </div>
                    <div class="landing-feature-body">
                        <p class="mb-2"><strong>Bahasa Inggris Kelas 10 (Semester 1 &amp; 2)</strong></p>
                        <p class="mb-1"><small>1. Interpersonal Expressions: introducing oneself and others, greetings and partings, expressing sympathy and care, expressing intention.</small></p>
                        <p class="mb-1"><small>2. Functional Text / Genres: descriptive text, recount text, narrative text, procedure text.</small></p>
                        <p class="mb-1"><small>3. Functional Expressions: giving announcement, congratulating and complimenting others, showing care and sympathy, expressing intentions and plans.</small></p>
                        <p class="mb-1"><small>4. Grammar: simple present tense, simple past tense, passive voice, pronouns, possessive pronouns and adjectives, adjectives, prepositions of time and place.</small></p>
                        <p class="mb-2"><small>5. Kurikulum Merdeka (Chapter 1-4): Great Athletes, Sport Events, Sports and Health, Healthy Foods.</small></p>
                        <a href="{{ route('public.materi') }}">Selengkapnya <i class="bi bi-chevron-right"></i></a>
                    </div>
                </article>
            </div>
        </div>
    </section>

    <section class="landing-teacher" id="pengajar">
        <div class="container landing-container">
            <div class="landing-teacher-grid">
                <div class="landing-teacher-info">
                    <h3>Gabung sebagai Pengajar</h3>
                    <p>Daftarkan diri kamu sebagai pengajar EduSmart. Kirim data dan CV, lalu admin akan melakukan verifikasi.</p>
                    <ul class="landing-teacher-steps">
                        <li>1. Isi data dan unggah CV</li>
                        <li>2. Admin verifikasi pengajuan</li>
                        <li>3. Akun dibuat dan diserahkan</li>
                    </ul>
                </div>
                <div class="landing-teacher-card">
                    <h4>Form Pengajuan Pengajar</h4>
                    @if (session('success_pengajar'))
                        <div class="alert alert-success">{{ session('success_pengajar') }}</div>
                    @endif
                    <form method="POST" action="{{ route('public.pengajar.register') }}" enctype="multipart/form-data">
                        @csrf
                        <div class="landing-form-row">
                            <label for="pengajar-name">Nama Lengkap</label>
                            <input id="pengajar-name" type="text" name="name" value="{{ old('name') }}" required>
                        </div>
                        <div class="landing-form-row">
                            <label for="pengajar-email">Email</label>
                            <input id="pengajar-email" type="email" name="email" value="{{ old('email') }}" required>
                        </div>
                        <div class="landing-form-row">
                            <label for="pengajar-phone">No HP</label>
                            <input id="pengajar-phone" type="text" name="no_hp" value="{{ old('no_hp') }}" required>
                        </div>
                        <div class="landing-form-row">
                            <label for="pengajar-mapel">Mata Pelajaran Utama</label>
                            <select id="pengajar-mapel" name="mapel" required>
                                <option value="" disabled @selected(!old('mapel'))>Pilih Mapel</option>
                                <option value="Bahasa Indonesia" @selected(old('mapel') === 'Bahasa Indonesia')>Bahasa Indonesia</option>
                                <option value="Bahasa Inggris" @selected(old('mapel') === 'Bahasa Inggris')>Bahasa Inggris</option>
                                <option value="IPA" @selected(old('mapel') === 'IPA')>IPA</option>
                                <option value="IPS" @selected(old('mapel') === 'IPS')>IPS</option>
                                <option value="Matematika" @selected(old('mapel') === 'Matematika')>Matematika</option>
                            </select>
                        </div>
                        <div class="landing-form-row">
                            <label for="pengajar-tingkat">Preferensi Kelas</label>
                            <select id="pengajar-tingkat" name="tingkat" required>
                                <option value="" disabled @selected(!old('tingkat'))>Pilih Kelas</option>
                                <option value="10" @selected(old('tingkat') === '10')>Kelas 10</option>
                                <option value="11" @selected(old('tingkat') === '11')>Kelas 11</option>
                                <option value="12" @selected(old('tingkat') === '12')>Kelas 12</option>
                            </select>
                        </div>
                        <div class="landing-form-row">
                            <label for="pengajar-pengalaman">Pengalaman Mengajar</label>
                            <textarea id="pengajar-pengalaman" name="pengalaman" rows="4" placeholder="Tulis pengalaman mengajar singkat (opsional)">{{ old('pengalaman') }}</textarea>
                        </div>
                        <div class="landing-form-row">
                            <label for="pengajar-cv">CV (PDF/DOC, max 4MB)</label>
                            <input id="pengajar-cv" type="file" name="cv" accept=".pdf,.doc,.docx">
                        </div>
                        <button type="submit" class="btn landing-register-btn">Kirim Pengajuan</button>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <section class="landing-contact" id="kontak">
        <div class="container landing-container">
            <div class="landing-contact-grid">
                <div class="landing-contact-info">
                    <h3>Siap mulai belajar bersama EduSmart?</h3>
                    <p>Hubungi kami untuk informasi pendaftaran, jadwal, dan paket belajar.</p>
                    <div class="landing-contact-actions">
                        <a href="mailto:admin@edusmart.id" class="btn btn-outline-light">Hubungi Kami</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <footer class="landing-footer" id="tentang">
        <div class="container landing-container">
            <div class="landing-footer-grid">
                <div id="tentang-info">
                    <a class="landing-brand footer-brand" href="{{ route('home') }}">
                        <span class="landing-brand-badge">ES</span>
                        <span class="landing-brand-text">EduSmart</span>
                    </a>
                    <p>Platform belajar online terpercaya untuk pelajar Indonesia</p>
                    <div class="landing-socials">
                        <a href="https://facebook.com" aria-label="Facebook"><i class="bi bi-facebook"></i></a>
                        <a href="https://instagram.com" aria-label="Instagram"><i class="bi bi-instagram"></i></a>
                        <a href="https://twitter.com" aria-label="Twitter"><i class="bi bi-twitter"></i></a>
                        <a href="https://youtube.com" aria-label="YouTube"><i class="bi bi-youtube"></i></a>
                    </div>
                </div>

                <div id="program">
                    <h5>Program</h5>
                    <a href="{{ route('public.ruang_kelas') }}">Kelas Online</a>
                    <a href="{{ route('public.jadwal') }}">Jadwal Pelajaran</a>
                    <a href="{{ route('public.materi') }}">Materi Pembelajaran</a>
                </div>

                <div id="tentang-menu">
                    <h5>Tentang</h5>
                    <a href="{{ route('public.tentang') }}">Tentang EduSmart</a>
                    <a href="{{ route('public.tentang') }}#guru">Guru Kami</a>
                    <a href="{{ route('public.tentang') }}#karir">Karir</a>
                    <a href="{{ route('public.tentang') }}#blog">Blog</a>
                </div>

                <div id="bantuan">
                    <h5>Bantuan</h5>
                    <a href="{{ route('public.bantuan') }}">Pusat Bantuan</a>
                    <a href="{{ route('public.bantuan') }}#faq">FAQ</a>
                    <a href="{{ route('public.bantuan') }}#syarat">Syarat &amp; Ketentuan</a>
                    <a href="{{ route('public.bantuan') }}#privasi">Kebijakan Privasi</a>
                </div>
            </div>

            <div class="landing-copyright">&copy; 2026 EduSmart. All rights reserved.</div>
        </div>
    </footer>
</main>

@push('scripts')
<script>
    (function () {
        var panel = document.getElementById('landingSearchPanel');
        if (!panel) return;

        var input = panel.querySelector('input');
        var select = panel.querySelector('select');
        var baseUrl = panel.getAttribute('data-base-url') || '';

        function getSelectedTingkat() {
            var value = select ? select.value : '';
            return value ? value : '';
        }

        function goToKelas() {
            var tingkat = getSelectedTingkat();
            if (!tingkat) return;
            var query = input && input.value ? input.value.trim() : '';
            var url = baseUrl.replace(/\/$/, '') + '/' + encodeURIComponent(tingkat);
            if (query) {
                url += '?q=' + encodeURIComponent(query);
            }
            window.location.href = url;
        }

        if (input) {
            input.addEventListener('keydown', function (event) {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    goToKelas();
                }
            });
        }

        if (select) {
            select.addEventListener('change', function () {
                goToKelas();
            });
        }

        var arrowButtons = document.querySelectorAll('.landing-arrows button[data-target]');
        arrowButtons.forEach(function (button) {
            button.addEventListener('click', function () {
                var target = button.getAttribute('data-target');
                var section = target ? document.querySelector(target) : null;
                if (section) {
                    section.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            });
        });

    })();

</script>
@endpush
@endsection
