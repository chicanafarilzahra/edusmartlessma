@extends('layouts.admin')

@section('title', 'Kelas & Jadwal - EduSmart')
@section('admin_title', 'Kelas & Jadwal')
@section('admin_subtitle', 'Atur jadwal materi per kelas dan hari')

@section('content')
@if (session('success'))
    <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
        {{ session('success') }}
    </div>
@endif

<section class="es-panel-soft">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
        <div>
            <h2 class="section-title">List Kelas & Jadwal</h2>
            <p class="text-xs text-slate-500">Senin sampai Minggu berdasarkan mapel yang terdaftar</p>
        </div>
        <form method="POST" action="{{ route('admin.kelas.generate') }}" class="flex items-center gap-2">
            @csrf
            <input type="hidden" name="bulan" value="{{ $bulanParam ?? now()->format('Y-m') }}">
            <button type="submit" class="btn-primary-modern">
                Generate Jadwal
            </button>
        </form>
    </div>

    <div class="px-5 py-4">
        <form method="GET" action="{{ route('admin.kelas') }}" class="mb-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Kelas</label>
                <select name="tingkat" class="es-input">
                    <option value="all" {{ $activeTingkat === 'all' ? 'selected' : '' }}>Semua</option>
                    <option value="10" {{ $activeTingkat === '10' ? 'selected' : '' }}>Kelas 10</option>
                    <option value="11" {{ $activeTingkat === '11' ? 'selected' : '' }}>Kelas 11</option>
                    <option value="12" {{ $activeTingkat === '12' ? 'selected' : '' }}>Kelas 12</option>
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Bulan</label>
                <input type="month" name="bulan" value="{{ $bulanParam ?? now()->format('Y-m') }}" class="es-input">
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Tampilan</label>
                <select name="view" class="es-input">
                    <option value="near" {{ $viewMode === 'near' ? 'selected' : '' }}>Terdekat</option>
                    <option value="all" {{ $viewMode === 'all' ? 'selected' : '' }}>Semua</option>
                </select>
            </div>
            <div class="self-end">
                <button type="submit" class="w-full rounded-xl border border-primary-200 bg-white px-3 py-2 text-sm font-semibold text-primary-700 hover:bg-primary-50">
                    Terapkan
                </button>
            </div>
        </form>

        <div class="overflow-x-auto">
            <table class="es-table min-w-full divide-y divide-slate-200 text-sm">
                <thead>
                    <tr class="text-left">
                        <th class="px-3 py-3">Kelas</th>
                        <th class="px-3 py-3">Hari</th>
                        <th class="px-3 py-3">Materi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($jadwalList as $row)
                        @foreach ($row['pertemuan'] as $pertemuan)
                            <tr>
                                <td class="px-3 py-3 font-semibold text-slate-800">Kelas {{ $row['tingkat'] }}</td>
                                <td class="px-3 py-3 text-slate-600">{{ $pertemuan['hari'] }}</td>
                                <td class="px-3 py-3 text-slate-600">{{ $row['mapel'] }}</td>
                            </tr>
                        @endforeach
                    @empty
                        <tr>
                            <td colspan="3" class="px-3 py-8 text-center text-slate-500">Belum ada jadwal.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>
@endsection
