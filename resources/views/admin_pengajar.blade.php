@extends('layouts.admin')

@section('title', 'Data Pengajar - EduSmart')
@section('admin_title', 'Data Pengajar')
@section('admin_subtitle', 'Daftar pengajar dan bidang ajarnya')

@section('content')
@if (session('success'))
    <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
        {{ session('success') }}
    </div>
@endif
@if (session('error'))
    <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
        {{ session('error') }}
    </div>
@endif

<section class="es-panel-soft">
    <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
        <div>
            <h2 class="section-title">Daftar Pengajar</h2>
            <p class="text-xs text-slate-500">Informasi akun pengajar per tingkat kelas</p>
        </div>
        <span class="rounded-full bg-primary-50 px-3 py-1 text-xs font-semibold text-primary-700">{{ $pengajarList->count() }} pengajar</span>
    </div>

    <div class="px-5 pt-4">
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.pengajar', ['tingkat' => 'all']) }}" class="rounded-full px-3 py-1.5 text-xs font-semibold {{ ($activeTingkat ?? 'all') === 'all' ? 'bg-primary-600 text-white' : 'bg-primary-50 text-primary-700' }}">Semua</a>
            <a href="{{ route('admin.pengajar', ['tingkat' => 10]) }}" class="rounded-full px-3 py-1.5 text-xs font-semibold {{ ($activeTingkat ?? 'all') === '10' ? 'bg-primary-600 text-white' : 'bg-primary-50 text-primary-700' }}">Kelas 10</a>
            <a href="{{ route('admin.pengajar', ['tingkat' => 11]) }}" class="rounded-full px-3 py-1.5 text-xs font-semibold {{ ($activeTingkat ?? 'all') === '11' ? 'bg-primary-600 text-white' : 'bg-primary-50 text-primary-700' }}">Kelas 11</a>
            <a href="{{ route('admin.pengajar', ['tingkat' => 12]) }}" class="rounded-full px-3 py-1.5 text-xs font-semibold {{ ($activeTingkat ?? 'all') === '12' ? 'bg-primary-600 text-white' : 'bg-primary-50 text-primary-700' }}">Kelas 12</a>
        </div>
    </div>

    <div class="overflow-x-auto px-5 py-4">
        <table class="es-table min-w-full divide-y divide-slate-200 text-sm">
            <thead>
                <tr class="text-left">
                    <th class="px-3 py-3">Nama</th>
                    <th class="px-3 py-3">Email</th>
                    <th class="px-3 py-3">Mata Pelajaran</th>
                    <th class="px-3 py-3">Tingkat Ajar</th>
                    <th class="px-3 py-3">Status</th>
                    <th class="px-3 py-3">CV</th>
                    <th class="px-3 py-3">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($pengajarList as $pengajar)
                    @php
                        $status = $pengajar->status ?? 'pending';
                        $statusClass = match($status) {
                            'accepted' => 'bg-emerald-100 text-emerald-700',
                            'pending' => 'bg-amber-100 text-amber-700',
                            'rejected' => 'bg-rose-100 text-rose-700',
                            default => 'bg-slate-100 text-slate-700',
                        };
                        $statusLabel = match($status) {
                            'accepted' => 'Aktif',
                            'pending' => 'Menunggu',
                            'rejected' => 'Ditolak',
                            default => ucfirst($status),
                        };
                    @endphp
                    <tr>
                        <td class="px-3 py-3 font-semibold text-slate-800">{{ $pengajar->user?->name ?? '-' }}</td>
                        <td class="px-3 py-3 text-slate-600">{{ $pengajar->user?->email ?? '-' }}</td>
                        <td class="px-3 py-3 text-slate-600">{{ $pengajar->mataPelajaran?->nama_mapel ?? '-' }}</td>
                        <td class="px-3 py-3 text-slate-600">{{ $pengajar->tingkat ? 'Kelas ' . $pengajar->tingkat : '-' }}</td>
                        <td class="px-3 py-3">
                            <span class="badge-modern {{ $statusClass }}">
                                {{ $statusLabel }}
                            </span>
                        </td>
                        <td class="px-3 py-3">
                            @if (!empty($pengajar->cv_path))
                                <a href="{{ asset('storage/' . ltrim($pengajar->cv_path, '/')) }}" target="_blank" class="rounded-lg border border-primary-200 bg-primary-50 px-2.5 py-1 text-xs font-semibold text-primary-700 hover:bg-primary-100">Lihat CV</a>
                            @else
                                <span class="text-xs text-slate-400">Tidak ada</span>
                            @endif
                        </td>
                        <td class="px-3 py-3">
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($status === 'pending')
                                    <form method="POST" action="{{ route('admin.pengajar.verify', $pengajar) }}">
                                        @csrf
                                        <button type="submit" onclick="return confirm('Setujui pengajuan pengajar ini?')" class="rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-700 hover:bg-emerald-100">Approve</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.pengajar.reject', $pengajar) }}">
                                        @csrf
                                        <button type="submit" onclick="return confirm('Tolak pengajuan pengajar ini?')" class="rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-100">Reject</button>
                                    </form>
                                @elseif ($status === 'accepted')
                                    <form method="POST" action="{{ route('admin.pengajar.resend', $pengajar) }}">
                                        @csrf
                                        <button type="submit" class="rounded-xl border border-primary-200 bg-primary-50 px-3 py-2 text-xs font-semibold text-primary-700 hover:bg-primary-100">Kirim Ulang Email</button>
                                    </form>
                                @else
                                    <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-500">Sudah diproses</span>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-3 py-8 text-center text-slate-500">Belum ada data pengajar.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
