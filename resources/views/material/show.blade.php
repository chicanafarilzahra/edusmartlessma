@extends('layouts.app')

@section('title', 'Materi - ' . $material->title)

@section('content')
<div class="min-h-full bg-gradient-to-br from-blue-50 via-white to-sky-50 p-4 md:p-6">
    <div class="mx-auto max-w-6xl space-y-5">
        <section class="rounded-3xl border border-blue-100 bg-white p-5 shadow-[0_16px_40px_-28px_rgba(15,23,42,0.45)]">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-blue-700">EduSmart Self-Learning</p>
                    <h1 class="mt-1 text-2xl font-bold text-slate-900">{{ $material->title }}</h1>
                    <p class="mt-1 text-sm text-slate-500">
                        Mapel: {{ $material->mapel ?? $material->subject?->name ?? '-' }} ·
                        Kelas: {{ $material->kelas ?? '-' }} ·
                        Semester: {{ $material->semester ?? '-' }}
                    </p>
                </div>
                <div class="flex gap-2">
                    <a href="{{ route('siswa.dashboard') }}" class="rounded-xl border border-blue-200 px-3 py-2 text-sm font-semibold text-blue-700 hover:bg-blue-50">Dashboard</a>
                    <a href="{{ route('schedule.index') }}" class="rounded-xl border border-blue-200 px-3 py-2 text-sm font-semibold text-blue-700 hover:bg-blue-50">Jadwal Belajar</a>
                    <a href="{{ route('siswa.pengaturan') }}" class="rounded-xl border border-blue-200 px-3 py-2 text-sm font-semibold text-blue-700 hover:bg-blue-50">Pengaturan</a>
                </div>
            </div>
        </section>

        <section class="grid gap-5 lg:grid-cols-2">
            <article class="rounded-3xl border border-blue-100 bg-white p-5 shadow-[0_14px_35px_-24px_rgba(15,23,42,0.45)]">
                <div class="mb-3 flex items-center justify-between">
                    <h2 class="text-lg font-bold text-slate-900">Video YouTube</h2>
                </div>
                @if ($videoEmbedUrl)
                    <div class="overflow-hidden rounded-2xl border border-blue-100">
                        <iframe class="aspect-video w-full"
                            src="{{ $videoEmbedUrl }}"
                            title="{{ $material->title }}"
                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                            allowfullscreen></iframe>
                    </div>
                @else
                    <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-4 py-8 text-center text-sm text-slate-500">
                        Video pembelajaran belum tersedia.
                    </div>
                @endif
            </article>

            <article class="rounded-3xl border border-blue-100 bg-white p-5 shadow-[0_14px_35px_-24px_rgba(15,23,42,0.45)]">
                <div class="mb-3 flex items-center justify-between">
                    <h2 class="text-lg font-bold text-slate-900">PPT (PDF Viewer)</h2>
                </div>
                @if ($pptUrl)
                    <div class="overflow-hidden rounded-2xl border border-blue-100 bg-slate-50">
                        <iframe class="h-80 w-full md:h-[28rem]" src="{{ $pptUrl }}" title="Materi PDF"></iframe>
                    </div>
                @else
                    <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-4 py-8 text-center text-sm text-slate-500">
                        File PPT/PDF belum tersedia.
                    </div>
                @endif
            </article>
        </section>

        <section class="rounded-3xl border border-blue-100 bg-white p-5 shadow-[0_14px_35px_-24px_rgba(15,23,42,0.45)]">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm text-slate-600">
                    Latihan soal tersedia untuk menguji pemahaman materi ini.
                </p>
                <a href="{{ route('public.latihan_soal', ['material_id' => $material->id]) }}"
                    class="rounded-xl bg-blue-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-blue-700">
                    Mulai Latihan Soal
                </a>
            </div>
        </section>
    </div>
</div>
@endsection

