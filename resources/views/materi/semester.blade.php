@extends('layouts.app')

@section('title', 'Semester - ' . $subject->name)

@section('content')
<div class="p-6 bg-gradient-to-br from-gray-50 to-gray-100">
    <div class="max-w-7xl mx-auto">
        <div class="flex flex-col gap-2 mb-8">
            <x-materi.breadcrumb :items="$breadcrumbs" />
            <h1 class="text-3xl sm:text-4xl font-bold text-gray-900">Pilih Semester</h1>
            <p class="text-gray-600">
                Pilih semester untuk memulai alur belajar pada
                <span class="font-semibold text-gray-900">{{ $subject->name }}</span>.
            </p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
            @foreach ([1, 2] as $semester)
                <a href="{{ route('materi.list', [$subject->slug, $type, $semester]) }}"
                   class="group cursor-pointer rounded-xl bg-white p-5 shadow-md transition transform hover:scale-105 hover:shadow-lg">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-xl font-semibold text-gray-900">Semester {{ $semester }}</h3>
                            <p class="mt-2 text-sm text-gray-600">1 file PPT semester + video, ringkasan, dan latihan per semester.</p>
                        </div>
                        <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-blue-100 text-blue-600">
                            <span class="text-lg font-bold">{{ $semester }}</span>
                        </div>
                    </div>
                </a>
            @endforeach
        </div>
    </div>
</div>
@endsection
