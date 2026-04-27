@extends('layouts.admin')

@section('title', 'Dashboard Admin - EduSmart')
@section('admin_title', 'Dashboard')

@php
    $iconPaths = [
        'users' => 'M17 20h5v-1a4 4 0 00-5-3.87M9 20H2v-1a4 4 0 015-3.87m10-4.63a4 4 0 11-8 0 4 4 0 018 0zM7 10a4 4 0 11-8 0 4 4 0 018 0z',
        'academic-cap' => 'M12 14l9-5-9-5-9 5 9 5zm0 0v6m0-6L5.84 10.58M18.16 10.58L12 14',
        'book-open' => 'M12 6.253v11.494m-5.247-8.247h10.494M4.5 6.75l7.5-3 7.5 3v10.5l-7.5 3-7.5-3V6.75z',
        'currency-dollar' => 'M12 8c-1.657 0-3 .672-3 1.5S10.343 11 12 11s3 .672 3 1.5S13.657 14 12 14m0-6v6m0 0v2m0-8V6',
    ];

    $iconBg = ['bg-blue-100 text-blue-600', 'bg-emerald-100 text-emerald-600', 'bg-violet-100 text-violet-600', 'bg-amber-100 text-amber-600'];

    $trendValues = collect($paymentTrend ?? [])->pluck('total');
    $count = max(1, $trendValues->count());
    $maxValue = max(1, (int) $trendValues->max());
    $points = collect($paymentTrend ?? [])->values()->map(function ($item, $index) use ($count, $maxValue) {
        $x = $count > 1 ? ($index * 100 / ($count - 1)) : 50;
        $y = 100 - (((int) $item['total']) / $maxValue * 100);
        return round($x, 2) . ',' . round($y, 2);
    })->implode(' ');
    $fillPoints = trim('0,100 ' . $points . ' 100,100');

    $statusPill = [
        'berhasil' => 'bg-emerald-100 text-emerald-700',
        'pending' => 'bg-amber-100 text-amber-700',
        'ditolak' => 'bg-rose-100 text-rose-700',
    ];
@endphp

@section('content')
<section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
    @foreach ($stats as $index => $stat)
        @php
            $isPaymentCard = ($stat['icon'] ?? '') === 'currency-dollar';
            $isMaterialCard = ($stat['icon'] ?? '') === 'book-open';
        @endphp
        @continue($isMaterialCard)
        <article class="metric-card flex items-start gap-4 p-4">
            <span class="inline-flex h-14 w-14 items-center justify-center rounded-full {{ $iconBg[$index % 4] }}">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="{{ $iconPaths[$stat['icon']] ?? $iconPaths['users'] }}" />
                </svg>
            </span>
            <div class="min-w-0 flex-1">
                <p class="min-h-[20px] text-sm font-semibold text-slate-500">{{ $stat['label'] }}</p>
                <p class="min-h-[38px] font-extrabold leading-tight tracking-tight text-slate-800 {{ $isPaymentCard ? 'whitespace-nowrap text-2xl sm:text-[2rem]' : 'text-2xl sm:text-3xl' }}">{{ $stat['value'] }}</p>
                <p class="mt-0.5 min-h-[18px] truncate text-xs font-medium text-emerald-600">{{ $stat['note'] }}</p>
            </div>
        </article>
    @endforeach
</section>

<section class="mt-4 grid gap-4 xl:grid-cols-3">
    <article class="panel h-full xl:col-span-2">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
            <h2 class="section-title">Grafik Pembayaran <span class="font-semibold text-slate-400">(6 Bulan Terakhir)</span></h2>
            <span class="rounded-lg border border-slate-200 px-3 py-1 text-xs font-semibold text-slate-600">6 Bulan</span>
        </div>
        <div class="px-5 py-5">
            <div class="h-[290px] rounded-xl bg-[#f8fbff] p-4">
                <svg viewBox="0 0 100 100" preserveAspectRatio="none" class="h-full w-full">
                    <defs>
                        <linearGradient id="trendFill" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#3b82f6" stop-opacity="0.25" />
                            <stop offset="100%" stop-color="#3b82f6" stop-opacity="0.02" />
                        </linearGradient>
                    </defs>
                    <line x1="0" y1="100" x2="100" y2="100" stroke="#dbe7fb" stroke-width="0.8" />
                    <line x1="0" y1="75" x2="100" y2="75" stroke="#dbe7fb" stroke-width="0.8" />
                    <line x1="0" y1="50" x2="100" y2="50" stroke="#dbe7fb" stroke-width="0.8" />
                    <line x1="0" y1="25" x2="100" y2="25" stroke="#dbe7fb" stroke-width="0.8" />
                    <polygon points="{{ $fillPoints }}" fill="url(#trendFill)"></polygon>
                    <polyline points="{{ $points }}" fill="none" stroke="#2f6ef5" stroke-width="1.2" stroke-linejoin="round" stroke-linecap="round"></polyline>
                    @foreach ($paymentTrend as $idx => $trend)
                        @php
                            $x = $count > 1 ? ($idx * 100 / ($count - 1)) : 50;
                            $y = 100 - (((int) $trend['total']) / $maxValue * 100);
                        @endphp
                        <circle cx="{{ $x }}" cy="{{ $y }}" r="1.2" fill="#2f6ef5"></circle>
                    @endforeach
                </svg>
            </div>
            <div class="mt-3 grid grid-cols-6 text-center text-xs font-semibold text-slate-500">
                @foreach ($paymentTrend as $trend)
                    <span>{{ $trend['label'] }}</span>
                @endforeach
            </div>
        </div>
    </article>

    <article class="panel h-full">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
            <h2 class="section-title">Pembayaran Terbaru</h2>
            <a href="{{ route('admin.pembayaran') }}" class="text-xs font-bold text-blue-600 hover:text-blue-500">Lihat Semua</a>
        </div>
        <div class="divide-y divide-slate-100">
            @forelse ($pembayaranTerbaru as $row)
                @php
                    $initial = collect(explode(' ', trim($row['siswa'])))->filter()->map(fn($part) => strtoupper(substr($part, 0, 1)))->take(2)->implode('');
                @endphp
                <div class="flex items-center justify-between px-5 py-3.5">
                    <div class="flex min-w-0 items-center gap-3">
                        <span class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-blue-100 text-xs font-bold text-blue-700">{{ $initial ?: 'S' }}</span>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-slate-800">{{ $row['siswa'] }}</p>
                            <p class="text-xs text-slate-500">{{ $row['tanggal'] }}</p>
                        </div>
                    </div>
                    <div class="ml-3 shrink-0 text-right">
                        <p class="text-sm font-bold text-slate-700">{{ $row['nominal'] }}</p>
                        <span class="mt-1 inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $statusPill[$row['status']] ?? 'bg-slate-100 text-slate-600' }}">{{ ucfirst($row['status']) }}</span>
                    </div>
                </div>
            @empty
                <p class="px-5 py-8 text-sm text-slate-500">Belum ada data pembayaran.</p>
            @endforelse
        </div>
    </article>
</section>

<section class="mt-4 grid gap-4 xl:grid-cols-2">
    <article class="panel-soft h-full">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
            <h2 class="section-title">Siswa Terbaru</h2>
            <a href="{{ route('admin.siswa') }}" class="text-xs font-bold text-blue-600 hover:text-blue-500">Lihat Semua</a>
        </div>
        <div class="divide-y divide-slate-100">
            @forelse ($siswaTerbaru as $row)
                @php
                    $initial = collect(explode(' ', trim($row['nama'])))->filter()->map(fn($part) => strtoupper(substr($part, 0, 1)))->take(2)->implode('');
                @endphp
                <div class="flex items-center justify-between px-5 py-3.5">
                    <div class="flex items-center gap-3">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-slate-100 text-[11px] font-bold text-slate-600">{{ $initial ?: 'S' }}</span>
                        <div>
                            <p class="text-sm font-semibold text-slate-800">{{ $row['nama'] }}</p>
                            <p class="text-xs text-slate-500">{{ $row['tanggal'] }}</p>
                        </div>
                    </div>
                    <span class="rounded-full px-2.5 py-1 text-[11px] font-bold {{ $row['status'] === 'Aktif' ? 'bg-blue-100 text-blue-700' : 'bg-slate-100 text-slate-600' }}">{{ $row['status'] }}</span>
                </div>
            @empty
                <p class="px-5 py-8 text-sm text-slate-500">Belum ada data siswa.</p>
            @endforelse
        </div>
    </article>

    <article class="panel-soft h-full">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
            <h2 class="section-title">Pengajar Terbaru</h2>
            <a href="{{ route('admin.pengajar') }}" class="text-xs font-bold text-blue-600 hover:text-blue-500">Lihat Semua</a>
        </div>
        <div class="divide-y divide-slate-100">
            @forelse ($pengajarTerbaru as $row)
                @php
                    $initial = collect(explode(' ', trim($row['nama'])))->filter()->map(fn($part) => strtoupper(substr($part, 0, 1)))->take(2)->implode('');
                @endphp
                <div class="flex items-center justify-between px-5 py-3.5">
                    <div class="flex items-center gap-3">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-slate-100 text-[11px] font-bold text-slate-600">{{ $initial ?: 'P' }}</span>
                        <p class="text-sm font-semibold text-slate-800">{{ $row['nama'] }}</p>
                    </div>
                    <span class="text-xs font-semibold text-slate-500">{{ $row['mapel'] }}</span>
                </div>
            @empty
                <p class="px-5 py-8 text-sm text-slate-500">Belum ada data pengajar.</p>
            @endforelse
        </div>
    </article>

</section>
@endsection
