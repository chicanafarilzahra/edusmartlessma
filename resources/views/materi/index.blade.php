@extends('layouts.app')

@section('title', 'Materi Siswa')

@section('content')
<div class="p-6 bg-gradient-to-br from-gray-50 to-gray-100">
    <div class="max-w-7xl mx-auto">
        <div class="flex flex-col gap-2 mb-8">
            <x-materi.breadcrumb :items="$breadcrumbs" />
            <h1 class="text-3xl sm:text-4xl font-bold text-gray-900">Materi Siswa</h1>
            <p class="text-gray-600">
                Pilih mata pelajaran yang ingin kamu pelajari. Semua materi sudah disusun rapi per jenis dan semester.
            </p>
        </div>

        <div id="loadingState" class="hidden grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
            @for ($i = 0; $i < 4; $i++)
                <div class="rounded-xl bg-white p-5 shadow-md">
                    <div class="h-10 w-10 animate-pulse rounded-xl bg-gray-200"></div>
                    <div class="mt-4 h-4 w-3/4 animate-pulse rounded bg-gray-200"></div>
                    <div class="mt-2 h-3 w-1/2 animate-pulse rounded bg-gray-100"></div>
                </div>
            @endfor
        </div>

        <div id="contentState" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6 transition-opacity duration-300">
            @foreach ($subjects as $subject)
                <a href="{{ route('materi.type', $subject->slug) }}"
                   class="group cursor-pointer rounded-xl bg-white p-5 shadow-md transition transform hover:scale-105 hover:shadow-lg">
                    <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-blue-100 text-blue-600">
                        <x-materi.icon :name="$subject->icon ?? 'book'" class="h-6 w-6" />
                    </div>
                    <h3 class="mt-4 text-lg font-semibold text-gray-900">{{ $subject->name }}</h3>
                    <p class="mt-1 text-sm text-gray-600">Materi lengkap & terstruktur</p>
                </a>
            @endforeach
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const loadingState = document.getElementById('loadingState');
        const contentState = document.getElementById('contentState');
        if (!loadingState || !contentState) return;
        loadingState.classList.remove('hidden');
        contentState.classList.add('opacity-0');
        window.addEventListener('load', () => {
            loadingState.classList.add('hidden');
            contentState.classList.remove('opacity-0');
        });
    });
</script>
@endpush
