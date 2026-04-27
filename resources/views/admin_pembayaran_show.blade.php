@extends('layouts.admin')

@section('content')
<div class="admin-page-header">
    <div>
        <h2>Preview Bukti Pembayaran</h2>
        <p>Tinjau bukti pembayaran sebelum verifikasi.</p>
    </div>
    <a href="{{ route('admin.pembayaran') }}" class="admin-back-btn">
        <i class="bi bi-arrow-left"></i> Kembali
    </a>
</div>

<section class="admin-panel-card">
    @if ($pembayaran->bukti_transfer)
        <div class="payment-preview">
            <img src="{{ asset('storage/' . $pembayaran->bukti_transfer) }}" alt="Bukti pembayaran siswa">
        </div>
    @else
        <p>Tidak ada bukti pembayaran.</p>
    @endif
</section>
@endsection
