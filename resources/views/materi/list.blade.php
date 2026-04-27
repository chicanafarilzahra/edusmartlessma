@extends('layouts.app')

@section('title', 'Materi Siswa - ' . $subject->name)

@php
    $kelas = $kelas ?? '-';
@endphp

@section('content')
<div class="min-h-full bg-gradient-to-br from-blue-50 via-white to-sky-50 p-4 md:p-6">
    <div class="mx-auto flex max-w-7xl flex-col gap-5">
        <section class="rounded-3xl border border-blue-100 bg-white p-5 shadow-[0_16px_45px_-25px_rgba(15,23,42,0.35)] md:p-6">
            <x-materi.breadcrumb :items="$breadcrumbs" />
            <div class="mt-2 flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold text-slate-900 md:text-3xl">{{ $subject->name }} - Semester {{ $semester }}</h1>
                    <p class="mt-1 text-sm text-slate-600">
                        Materi disajikan penuh per semester, tanpa pembagian per bab.
                    </p>
                </div>
                <div class="rounded-2xl border border-blue-100 bg-blue-50/80 px-4 py-3 text-sm">
                    <p class="font-semibold text-blue-700">Semester Aktif</p>
                    <p class="text-base font-bold text-slate-900">Semester {{ $semester }}</p>
                    <p class="text-xs text-slate-500">Kelas {{ $kelas }}</p>
                </div>
            </div>

            <div class="mt-4 grid gap-3 md:grid-cols-2">
                <div class="rounded-2xl border border-blue-100 bg-white p-4">
                    <p class="text-xs font-semibold uppercase tracking-wide text-blue-700">Materi PPT Semester</p>
                    <p class="mt-1 text-sm font-semibold text-slate-900">{{ $pptTitle }}</p>
                </div>
                <div class="rounded-2xl border border-blue-100 bg-white p-4">
                    <p class="text-xs font-semibold uppercase tracking-wide text-blue-700">Mode Belajar</p>
                    <p class="mt-1 text-sm font-semibold text-slate-900">Materi Semester {{ $semester }}</p>
                </div>
            </div>
        </section>

        <div class="grid gap-5 xl:grid-cols-4">
            <aside class="space-y-4 xl:col-span-1">
                <section class="rounded-3xl border border-blue-100 bg-white p-5 shadow-[0_14px_35px_-24px_rgba(15,23,42,0.45)] md:p-6">
                    <h2 class="text-base font-bold text-slate-900">Navigasi Belajar</h2>
                    <div class="mt-4 grid gap-2">
                        <a href="{{ $activeChapter['latihan_url'] }}"
                           class="rounded-xl border border-emerald-200 px-3 py-2 text-center text-sm font-semibold text-emerald-700 hover:bg-emerald-50">
                            Kerjakan Latihan Semester Ini
                        </a>
                    </div>
                </section>
            </aside>

            <div class="space-y-5 xl:col-span-3">
                <section class="rounded-3xl border border-blue-100 bg-white p-5 shadow-[0_14px_35px_-24px_rgba(15,23,42,0.45)] md:p-6">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="text-lg font-bold text-slate-900">Materi Semester {{ $semester }}</h2>
                            <p class="text-sm text-slate-500">{{ $subject->name }} - Kelas {{ $kelas }}</p>
                        </div>
                        <span class="rounded-full bg-blue-100 px-3 py-1 text-xs font-semibold text-blue-700">Semester {{ $semester }}</span>
                    </div>
                    <div class="grid gap-5 lg:grid-cols-2">
                        <div class="rounded-2xl border border-blue-100 bg-sky-50/50 p-4">
                            <h3 class="text-sm font-bold uppercase tracking-wide text-sky-700">Video Pembelajaran</h3>
                            <p class="mt-1 text-sm font-semibold text-slate-800">Video materi semester {{ $semester }}</p>
                            @if (($semesterVideoEmbeds ?? collect())->count() > 0)
                                <div class="mt-3 space-y-3">
                                    @foreach ($semesterVideoEmbeds as $index => $embedUrl)
                                        <div class="overflow-hidden rounded-xl border border-blue-100">
                                            <iframe class="aspect-video w-full"
                                                src="{{ $embedUrl }}"
                                                title="Video Semester {{ $semester }} #{{ $index + 1 }}"
                                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                                                allowfullscreen></iframe>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="mt-3 rounded-xl border border-dashed border-slate-300 bg-slate-50 px-3 py-6 text-center text-sm text-slate-500">
                                    Video untuk materi ini belum tersedia.
                                </div>
                            @endif
                        </div>
                        <div class="rounded-2xl border border-blue-100 bg-blue-50/40 p-4">
                            <h3 class="text-sm font-bold uppercase tracking-wide text-blue-700">Ringkasan Materi</h3>
                            <ul class="mt-3 space-y-2 text-sm text-slate-700">
                                @foreach ($activeChapter['summary_points'] as $point)
                                    <li class="flex items-start gap-2">
                                        <span class="mt-1 h-2 w-2 rounded-full bg-blue-500"></span>
                                        <span>{{ $point }}</span>
                                    </li>
                                @endforeach
                            </ul>
                            <a href="{{ $activeChapter['latihan_url'] }}"
                               class="mt-4 block rounded-xl bg-emerald-600 px-4 py-3 text-center text-sm font-semibold text-white transition hover:bg-emerald-700">
                                Latihan Soal Semester {{ $semester }}
                            </a>
                        </div>
                    </div>
                </section>

                <section class="rounded-3xl border border-blue-100 bg-white p-5 shadow-[0_14px_35px_-24px_rgba(15,23,42,0.45)] md:p-6">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="text-lg font-bold text-slate-900">PPT Semester (1 File untuk Semua Materi)</h2>
                            <p class="text-sm text-slate-500">
                                Viewer ini menggunakan satu file untuk seluruh materi semester {{ $semester }}.
                            </p>
                        </div>
                        <div class="flex gap-2">
                            <a href="{{ $pptUrl ?? '#' }}" target="_blank"
                               class="rounded-xl border border-blue-200 px-3 py-2 text-sm font-semibold text-blue-700 transition hover:bg-blue-50 {{ $pptUrl ? '' : 'pointer-events-none opacity-40' }}">
                                Download PPT
                            </a>
                            <a href="{{ $pptViewerUrl ?? '#' }}" target="_blank"
                               class="rounded-xl bg-blue-600 px-3 py-2 text-sm font-semibold text-white transition hover:bg-blue-700 {{ $pptViewerUrl ? '' : 'pointer-events-none opacity-40' }}">
                                Fullscreen
                            </a>
                        </div>
                    </div>
                    @if ($pptViewerUrl)
                        <div class="overflow-hidden rounded-2xl border border-blue-100 bg-slate-50">
                            <iframe class="h-[28rem] w-full md:h-[36rem]" src="{{ $pptViewerUrl }}" title="Viewer PPT Semester"></iframe>
                        </div>
                    @else
                        <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-4 py-8 text-center text-sm text-slate-500">
                            File PPT semester belum tersedia.
                        </div>
                    @endif
                </section>

            </div>
        </div>
    </div>
</div>
@endsection
