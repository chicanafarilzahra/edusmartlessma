@extends('layouts.app')

@section('title', 'Jenis Materi - ' . $subject->name)

@section('content')
<div class="p-6 bg-gradient-to-br from-gray-50 to-gray-100">
    <div class="max-w-7xl mx-auto">
        <div class="flex flex-col gap-2 mb-8">
            <x-materi.breadcrumb :items="$breadcrumbs" />
            <h1 class="text-3xl sm:text-4xl font-bold text-gray-900">Mulai Belajar</h1>
            <p class="text-gray-600">
                Mata pelajaran <span class="font-semibold text-blue-600">{{ $subject->name }}</span> menggunakan alur belajar terintegrasi:
                video pembelajaran, PPT semester, ringkasan, dan latihan per semester.
            </p>
        </div>

        <div class="max-w-xl">
            <a href="{{ route('materi.semester', [$subject->slug, 'ppt']) }}"
               class="group block cursor-pointer rounded-2xl bg-white p-6 shadow-md transition transform hover:scale-[1.02] hover:shadow-lg">
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-blue-100 text-blue-600">
                    <x-materi.icon name="presentation" class="h-6 w-6" />
                </div>
                <h3 class="mt-4 text-xl font-semibold text-gray-900">Materi Terintegrasi Per Semester</h3>
                <p class="mt-2 text-sm text-gray-600">
                    1 file PPT per semester dengan alur materi terstruktur, video pembelajaran, ringkasan, dan latihan soal.
                </p>
                <span class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-blue-700">
                    Lanjut pilih semester
                    <i class="bi bi-arrow-right"></i>
                </span>
            </a>
        </div>
    </div>
</div>
@endsection
