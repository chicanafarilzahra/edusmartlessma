@extends('layouts.admin')

@section('title', 'Data Siswa - EduSmart')
@section('admin_title', 'Data Siswa')
@section('admin_subtitle', 'Kelola akun siswa dan status langganan')

@section('content')
<section class="es-panel-soft">
    <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
        <div>
            <h2 class="section-title">Daftar Siswa</h2>
            <p class="text-xs text-slate-500">Status langganan dan tanggal berakhir akses</p>
        </div>
        <span class="rounded-full bg-primary-50 px-3 py-1 text-xs font-semibold text-primary-700">{{ count($siswaList) }} siswa</span>
    </div>

    @if (session('success'))
        <div class="mx-5 mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
            {{ session('success') }}
        </div>
    @endif

    <div class="px-5 pt-4">
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.siswa', ['tingkat' => 10, 'q' => $keyword ?? '']) }}" class="rounded-full px-3 py-1.5 text-xs font-semibold {{ ($activeTingkat ?? '10') === '10' ? 'bg-primary-600 text-white' : 'bg-primary-50 text-primary-700' }}">Kelas 10</a>
            <a href="{{ route('admin.siswa', ['tingkat' => 11, 'q' => $keyword ?? '']) }}" class="rounded-full px-3 py-1.5 text-xs font-semibold {{ ($activeTingkat ?? '10') === '11' ? 'bg-primary-600 text-white' : 'bg-primary-50 text-primary-700' }}">Kelas 11</a>
            <a href="{{ route('admin.siswa', ['tingkat' => 12, 'q' => $keyword ?? '']) }}" class="rounded-full px-3 py-1.5 text-xs font-semibold {{ ($activeTingkat ?? '10') === '12' ? 'bg-primary-600 text-white' : 'bg-primary-50 text-primary-700' }}">Kelas 12</a>
        </div>
    </div>

    <div class="px-5 pt-4">
        <form method="GET" action="{{ route('admin.siswa') }}" class="flex flex-wrap items-center gap-2">
            <input type="hidden" name="tingkat" value="{{ $activeTingkat ?? '10' }}">
            <input
                type="text"
                name="q"
                value="{{ $keyword ?? '' }}"
                placeholder="Cari nama, email, NIS, kelas, status..."
                class="es-input w-full max-w-md"
            >
            <button type="submit" class="btn-primary-modern">Cari</button>
            @if (!empty($keyword))
                <a href="{{ route('admin.siswa', ['tingkat' => $activeTingkat ?? '10']) }}" class="btn-ghost-modern">Reset</a>
            @endif
        </form>
    </div>

    <div class="overflow-x-auto px-5 py-4">
        <table class="es-table min-w-full divide-y divide-slate-200 text-sm">
            <thead>
                <tr class="text-left">
                    <th class="px-3 py-3">Nama</th>
                    <th class="px-3 py-3">Email</th>
                    <th class="px-3 py-3">Kelas</th>
                    <th class="px-3 py-3">Status</th>
                    <th class="px-3 py-3">Expired_at</th>
                    <th class="px-3 py-3">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($siswaList as $row)
                    <tr>
                        <td class="px-3 py-3 font-semibold text-slate-800">{{ $row['nama'] }}</td>
                        <td class="px-3 py-3 text-slate-600">{{ $row['email'] }}</td>
                        <td class="px-3 py-3 text-slate-600">{{ $row['kelas'] }}</td>
                        <td class="px-3 py-3">
                            <span class="badge-modern {{ $row['status_class'] === 'green' ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                                {{ $row['status'] }}
                            </span>
                        </td>
                        <td class="px-3 py-3 text-slate-600">{{ $row['expired_at'] }}</td>
                        <td class="px-3 py-3">
                            <div class="flex items-center gap-2">
                                <a href="{{ route('admin.siswa.edit', $row['id']) }}" class="btn-ghost-modern">Edit</a>
                                <form method="POST" action="{{ route('admin.siswa.destroy', $row['id']) }}" onsubmit="return confirm('Hapus data siswa ini?')">
                                    @csrf
                                    <button type="submit" class="rounded-xl border border-rose-200 bg-white px-3 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-50">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-3 py-8 text-center text-slate-500">Belum ada data siswa.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
