@extends('layouts.admin')

@section('title', 'Mata Pelajaran - EduSmart')
@section('admin_title', 'Mata Pelajaran')
@section('admin_subtitle', 'Kelola mapel aktif per tingkat kelas')

@section('content')
<section class="es-panel-soft">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
        <div>
            <h2 class="section-title">List Mata Pelajaran</h2>
            <p class="text-xs text-slate-500">Tambah, edit, dan hapus mapel sesuai kebutuhan kurikulum</p>
        </div>
        <button type="button" class="btn-primary-modern">
            Tambah Mapel
        </button>
    </div>

    <div class="px-5 py-4">
        <div class="mb-4 flex flex-wrap gap-2">
            <a href="{{ route('admin.mapel', ['tingkat' => 10]) }}" class="rounded-full px-3 py-1.5 text-xs font-semibold {{ $activeTingkat === '10' ? 'bg-primary-600 text-white' : 'bg-primary-50 text-primary-700' }}">Kelas 10</a>
            <a href="{{ route('admin.mapel', ['tingkat' => 11]) }}" class="rounded-full px-3 py-1.5 text-xs font-semibold {{ $activeTingkat === '11' ? 'bg-primary-600 text-white' : 'bg-primary-50 text-primary-700' }}">Kelas 11</a>
            <a href="{{ route('admin.mapel', ['tingkat' => 12]) }}" class="rounded-full px-3 py-1.5 text-xs font-semibold {{ $activeTingkat === '12' ? 'bg-primary-600 text-white' : 'bg-primary-50 text-primary-700' }}">Kelas 12</a>
        </div>

        <div class="overflow-x-auto">
            <table class="es-table min-w-full divide-y divide-slate-200 text-sm">
                <thead>
                    <tr class="text-left">
                        <th class="px-3 py-3">Mata Pelajaran</th>
                        <th class="px-3 py-3">Kelas</th>
                        <th class="px-3 py-3">Pengajar</th>
                        <th class="px-3 py-3">Status</th>
                        <th class="px-3 py-3">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse (collect($mapelList)->where('tingkat', $activeTingkat) as $row)
                        <tr>
                            <td class="px-3 py-3 font-semibold text-slate-800">{{ $row['mapel'] }}</td>
                            <td class="px-3 py-3 text-slate-600">Kelas {{ $row['tingkat'] }}</td>
                            <td class="px-3 py-3 text-slate-600">{{ $row['pengajar'] }}</td>
                            <td class="px-3 py-3">
                                <span class="badge-modern {{ ($row['status_class'] ?? 'red') === 'green' ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                                    {{ $row['status'] ?? 'Tidak Aktif' }}
                                </span>
                            </td>
                            <td class="px-3 py-3">
                                <div class="flex items-center gap-2">
                                    <button type="button" class="btn-ghost-modern">Edit</button>
                                    <button type="button" class="rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-50">Hapus</button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-3 py-8 text-center text-slate-500">Belum ada data mapel.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>
@endsection
