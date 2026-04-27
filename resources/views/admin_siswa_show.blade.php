@extends('layouts.admin')

@section('title', 'Detail Siswa - EduSmart')
@section('admin_title', 'Detail Siswa')
@section('admin_subtitle', 'Informasi lengkap akun siswa')

@section('content')
@php
    $isActiveSubscription = $user->hasActiveSubscription();
    $expiredAt = $user->expired_at ?: $user->subscription_expired_at;
@endphp
<section class="es-panel-soft overflow-hidden border border-slate-200">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-blue-100 bg-gradient-to-r from-blue-50 to-slate-50 px-5 py-4">
        <div>
            <h2 class="section-title">Profil Siswa</h2>
            <p class="text-xs text-slate-500">Lihat ringkasan data akun dan akademik siswa.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.siswa') }}" class="btn-ghost-modern">Kembali</a>
            <a href="{{ route('admin.siswa.edit', $user) }}" class="btn-primary-modern">Edit</a>
        </div>
    </div>

    @if (session('success'))
        <div class="mx-5 mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
            {{ session('success') }}
        </div>
    @endif

    <div class="grid grid-cols-1 gap-4 bg-slate-50/80 px-5 py-5 md:grid-cols-2">
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <h3 class="text-sm font-bold text-slate-800">Data Profil</h3>
            <div class="mt-3 space-y-3 text-sm">
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-2">
                    <span class="text-slate-500">Nama</span>
                    <strong class="text-right text-slate-800">{{ $user->name ?? '-' }}</strong>
                </div>
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-2">
                    <span class="text-slate-500">Email</span>
                    <strong class="text-right text-slate-800">{{ $user->email ?? '-' }}</strong>
                </div>
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-2">
                    <span class="text-slate-500">NIS</span>
                    <strong class="text-right text-slate-800">{{ $user->nis ?? '-' }}</strong>
                </div>
                <div class="flex items-start justify-between gap-3">
                    <span class="text-slate-500">No HP</span>
                    <strong class="text-right text-slate-800">{{ $user->siswa?->no_hp ?? '-' }}</strong>
                </div>
            </div>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <h3 class="text-sm font-bold text-slate-800">Data Akademik</h3>
            <div class="mt-3 space-y-3 text-sm">
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-2">
                    <span class="text-slate-500">Tingkat</span>
                    <strong class="text-right text-slate-800">{{ $user->tingkat ?? '-' }}</strong>
                </div>
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-2">
                    <span class="text-slate-500">Status Langganan</span>
                    <span class="badge-modern {{ $isActiveSubscription ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                        {{ $isActiveSubscription ? 'Aktif' : 'Nonaktif' }}
                    </span>
                </div>
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-2">
                    <span class="text-slate-500">Akses Sampai</span>
                    <strong class="text-right text-slate-800">{{ $expiredAt ? \Carbon\Carbon::parse($expiredAt)->format('d M Y') : '-' }}</strong>
                </div>
                <div class="flex items-start justify-between gap-3">
                    <span class="text-slate-500">Aktivasi Akun</span>
                    <strong class="text-right text-slate-800">{{ ($user->status ?? 'tidak_aktif') === 'aktif' ? 'Aktif (otomatis dari biodata)' : 'Belum Aktif (biodata belum lengkap)' }}</strong>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
