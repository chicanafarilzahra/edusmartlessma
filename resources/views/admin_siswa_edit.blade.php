@extends('layouts.admin')

@section('title', 'Edit Siswa - EduSmart')
@section('admin_title', 'Edit Siswa')
@section('admin_subtitle', 'Perbarui data profil dan status siswa')

@section('content')
<section class="es-panel-soft overflow-hidden border border-slate-200">
    <div class="flex items-center justify-between border-b border-blue-100 bg-gradient-to-r from-blue-50 to-slate-50 px-5 py-4">
        <div>
            <h2 class="section-title">Form Edit Siswa</h2>
            <p class="text-xs text-slate-500">Perbarui data akun siswa sesuai kebutuhan.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.siswa.show', $user) }}" class="btn-ghost-modern">Detail</a>
            <a href="{{ route('admin.siswa') }}" class="btn-ghost-modern">Kembali</a>
        </div>
    </div>

    @if ($errors->any())
        <div class="mx-5 mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
            <ul class="list-disc space-y-1 pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.siswa.update', $user) }}" class="bg-slate-50/80 px-5 py-5">
        @csrf

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div class="rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
                <label for="name" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Nama Lengkap</label>
                <input id="name" name="name" type="text" class="es-input" value="{{ old('name', $user->name) }}" required>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
                <label for="email" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Email</label>
                <input id="email" name="email" type="email" class="es-input" value="{{ old('email', $user->email) }}" required>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
                <label for="nis" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">NIS</label>
                <input id="nis" name="nis" type="text" class="es-input" value="{{ old('nis', $user->nis) }}">
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
                <label for="school" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Asal Sekolah</label>
                <input id="school" name="school" type="text" class="es-input" value="{{ old('school', $user->school) }}">
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
                <label for="tingkat" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Tingkat</label>
                @php $selectedTingkat = (string) old('tingkat', (string) ($user->tingkat ?? '')); @endphp
                <select id="tingkat" name="tingkat" class="es-input" required>
                    <option value="" disabled {{ $selectedTingkat === '' ? 'selected' : '' }}>Pilih Tingkat</option>
                    <option value="10" {{ $selectedTingkat === '10' ? 'selected' : '' }}>10</option>
                    <option value="11" {{ $selectedTingkat === '11' ? 'selected' : '' }}>11</option>
                    <option value="12" {{ $selectedTingkat === '12' ? 'selected' : '' }}>12</option>
                </select>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
                <label for="no_hp" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">No HP</label>
                <input id="no_hp" name="no_hp" type="text" class="es-input" value="{{ old('no_hp', $user->siswa?->no_hp) }}">
            </div>

        </div>

        <div class="mt-5 flex items-center justify-end gap-2 border-t border-slate-200 pt-4">
            <a href="{{ route('admin.siswa.show', $user) }}" class="btn-ghost-modern">Batal</a>
            <button type="submit" class="btn-primary-modern">Simpan Perubahan</button>
        </div>
    </form>
</section>
@endsection
