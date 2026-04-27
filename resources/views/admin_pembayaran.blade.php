@extends('layouts.admin')

@section('title', 'Pembayaran - EduSmart')
@section('admin_title', 'Pembayaran')
@section('admin_subtitle', 'Kelola verifikasi pembayaran siswa')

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

<section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    @foreach ($ringkasan as $index => $item)
        @php
            $bg = ['from-blue-600 to-cyan-500', 'from-emerald-600 to-teal-500', 'from-amber-500 to-orange-500', 'from-rose-600 to-pink-500'][$index] ?? 'from-blue-600 to-cyan-500';
        @endphp
        <article class="metric-card relative overflow-hidden border border-slate-200 p-5">
            <div class="absolute -right-8 -top-8 h-24 w-24 rounded-full bg-slate-100"></div>
            <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">{{ $item['label'] }}</p>
            <p class="mt-2 text-2xl font-extrabold tracking-tight text-slate-900">{{ $item['value'] }}</p>
            <span class="mt-4 inline-flex h-2 w-24 rounded-full bg-gradient-to-r {{ $bg }}"></span>
        </article>
    @endforeach
</section>

<section class="es-panel-soft mt-5">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
        <div>
            <h2 class="section-title">Daftar Pembayaran</h2>
            <p class="text-xs text-slate-500">Verifikasi pembayaran siswa dan pantau status terbaru.</p>
        </div>
        <span class="rounded-full bg-primary-50 px-3 py-1 text-xs font-semibold text-primary-700">{{ count($pembayaranList) }} transaksi</span>
    </div>

    <div class="px-5 pt-4">
        <form method="GET" action="{{ route('admin.pembayaran') }}" class="flex flex-wrap items-center gap-2">
            <input
                type="text"
                name="q"
                value="{{ $keyword ?? '' }}"
                placeholder="Cari nama siswa, email, NIS, kelas, metode, status..."
                class="es-input w-full max-w-md"
            >
            <button type="submit" class="btn-primary-modern">Cari</button>
            @if (!empty($keyword))
                <a href="{{ route('admin.pembayaran') }}" class="btn-ghost-modern">Reset</a>
            @endif
        </form>
    </div>

    <div class="overflow-x-auto px-5 py-4">
        <table class="es-table min-w-full divide-y divide-slate-200 text-sm">
            <thead>
                <tr class="text-left">
                    <th class="px-3 py-3">Siswa</th>
                    <th class="px-3 py-3">Pembayaran</th>
                    <th class="px-3 py-3">Bukti Pembayaran</th>
                    <th class="px-3 py-3">Status</th>
                    <th class="px-3 py-3">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($pembayaranList as $row)
                    <tr>
                        <td class="px-3 py-3 align-top">
                            <p class="font-semibold text-slate-800">{{ $row['siswa'] }}</p>
                            <p class="mt-1 text-xs text-slate-500">NIS: {{ $row['nis'] }} · Kelas {{ $row['tingkat'] }}</p>
                        </td>
                        <td class="px-3 py-3 align-top text-slate-600">
                            <p class="font-semibold text-slate-700">{{ $row['nominal'] }}</p>
                            <p class="mt-1 text-xs text-slate-500">{{ $row['tanggal'] }}</p>
                            <p class="mt-1 text-xs text-slate-500">{{ $row['metode'] }}</p>
                        </td>
                        <td class="px-3 py-3">
                            @if (!empty($row['bukti_transfer']))
                                @php
                                    $buktiUrl = asset('storage/' . ltrim($row['bukti_transfer'], '/'));
                                    $ext = strtolower(pathinfo($row['bukti_transfer'], PATHINFO_EXTENSION));
                                    $isImage = in_array($ext, ['jpg','jpeg','png','webp','gif'], true);
                                    $isPdf = $ext === 'pdf';
                                @endphp
                                @if ($isImage)
                                    <a href="{{ $buktiUrl }}" target="_blank" class="inline-block">
                                        <img src="{{ $buktiUrl }}" alt="Bukti bayar {{ $row['siswa'] }}" class="h-16 w-24 rounded-xl border border-slate-200 object-cover shadow-sm">
                                    </a>
                                @elseif ($isPdf)
                                    <a href="{{ $buktiUrl }}" target="_blank" class="inline-block">
                                        <iframe
                                            src="{{ $buktiUrl }}#toolbar=0&navpanes=0&scrollbar=0"
                                            title="Bukti bayar PDF {{ $row['siswa'] }}"
                                            class="h-16 w-24 rounded-xl border border-slate-200 bg-white shadow-sm"
                                        ></iframe>
                                    </a>
                                @else
                                    <a href="{{ $buktiUrl }}" target="_blank" class="inline-flex rounded-lg border border-primary-200 bg-primary-50 px-2.5 py-1 text-xs font-semibold text-primary-700 hover:bg-primary-100">Lihat File</a>
                                @endif
                            @else
                                <span class="text-slate-400">Tidak ada</span>
                            @endif
                        </td>
                        <td class="px-3 py-3">
                            @php
                                $statusClass = match($row['status']) {
                                    'berhasil' => 'bg-emerald-100 text-emerald-700',
                                    'pending' => 'bg-amber-100 text-amber-700',
                                    'ditolak' => 'bg-rose-100 text-rose-700',
                                    default => 'bg-slate-100 text-slate-700',
                                };
                            @endphp
                            <span class="badge-modern {{ $statusClass }}">
                                {{ ucfirst($row['status']) }}
                            </span>
                        </td>
                        <td class="px-3 py-3 align-top">
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($row['status'] === 'pending')
                                    <form method="POST" action="{{ route('admin.pembayaran.approve', $row['id']) }}">
                                        @csrf
                                        <button type="submit" onclick="return confirm('Approve pembayaran ini?')" class="rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-700 hover:bg-emerald-100">
                                            Terima
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.pembayaran.reject', $row['id']) }}">
                                        @csrf
                                        <button type="submit" onclick="return confirm('Reject pembayaran ini?')" class="rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-100">
                                            Tolak
                                        </button>
                                    </form>
                                @else
                                    <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-500">Sudah diproses</span>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-3 py-8 text-center text-slate-500">Belum ada data pembayaran.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
