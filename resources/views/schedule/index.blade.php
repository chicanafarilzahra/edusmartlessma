@extends('layouts.app')

@section('title', 'Jadwal Belajar - EduSmart')

@php
    $statusMap = [
        'selesai' => ['label' => 'Selesai', 'icon' => 'bi-check-circle-fill', 'class' => 'bg-emerald-100 text-emerald-700'],
        'belum_mulai' => ['label' => 'Hari ini', 'icon' => 'bi-hourglass-split', 'class' => 'bg-blue-100 text-blue-700'],
        'belum_tersedia' => ['label' => 'Belum tersedia', 'icon' => 'bi-lock-fill', 'class' => 'bg-slate-200 text-slate-600'],
    ];
@endphp

@section('content')
<div class="min-h-screen bg-gradient-to-br from-blue-50 via-white to-sky-50 p-4 md:p-6">
    <div class="mx-auto max-w-6xl space-y-5">
        <section class="rounded-3xl border border-blue-100 bg-white p-5 shadow-[0_16px_40px_-28px_rgba(15,23,42,0.45)]">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-blue-700">EduSmart</p>
                    <h1 class="mt-1 text-2xl font-bold text-slate-900">Jadwal Belajar Mingguan</h1>
                    <p class="mt-1 text-sm text-slate-500">Roadmap belajar Senin sampai Minggu, terhubung langsung ke materi.</p>
                </div>
                <div class="flex gap-2">
                    <a href="{{ route('siswa.dashboard') }}" class="rounded-xl border border-blue-200 px-3 py-2 text-sm font-semibold text-blue-700 hover:bg-blue-50">Dashboard</a>
                    <a href="{{ route('schedule.index') }}" class="rounded-xl bg-blue-600 px-3 py-2 text-sm font-semibold text-white">Jadwal Belajar</a>
                    <a href="{{ route('siswa.pengaturan') }}" class="rounded-xl border border-blue-200 px-3 py-2 text-sm font-semibold text-blue-700 hover:bg-blue-50">Pengaturan</a>
                </div>
            </div>
        </section>

        <section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            @foreach ($weeklySchedules as $schedule)
                @php
                    $meta = $statusMap[$schedule['status']] ?? $statusMap['belum_tersedia'];
                @endphp
                <article class="rounded-2xl border border-blue-100 bg-white p-4 shadow-[0_14px_30px_-24px_rgba(15,23,42,0.45)]">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-base font-bold text-slate-900">{{ $schedule['day'] }}</h3>
                        <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $meta['class'] }}">
                            <i class="bi {{ $meta['icon'] }}"></i> {{ $meta['label'] }}
                        </span>
                    </div>
                    <p class="mt-3 text-sm font-semibold text-slate-800">{{ $schedule['material_title'] }}</p>

                    <div class="mt-4">
                        @if ($schedule['can_start'] && $schedule['material_id'])
                            <a href="{{ route('material.show', $schedule['material_id']) }}"
                               class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-3 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                                <i class="bi bi-play-circle-fill"></i> Mulai
                            </a>
                        @else
                            <button type="button" disabled
                                class="inline-flex items-center gap-2 rounded-xl bg-slate-200 px-3 py-2 text-sm font-semibold text-slate-500">
                                <i class="bi bi-lock-fill"></i> Mulai
                            </button>
                        @endif
                    </div>
                </article>
            @endforeach
        </section>
    </div>
</div>
@endsection

