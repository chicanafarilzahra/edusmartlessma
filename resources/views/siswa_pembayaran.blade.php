<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>Riwayat Pembayaran Siswa</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link rel="stylesheet" href="{{ asset('css/style.css') . '?v=' . filemtime(public_path('css/style.css')) }}">
</head>
<body class="student-body" data-auth="{{ auth()->check() ? '1' : '0' }}">
@php
    $user = auth()->user();
    $name = $user?->name ?? 'Siswa';
    $initial = collect(explode(' ', trim($name)))->filter()->map(fn($part) => strtoupper(substr($part, 0, 1)))->take(2)->implode('');
    $profilePhotoUrl = $user?->profile_photo ? asset('storage/' . $user->profile_photo) : null;
    $riwayatList = collect($riwayatPembayaran);
    $lastPayment = $riwayatList->first();
    $lastStatus = $lastPayment['status'] ?? 'Menunggu';
@endphp
<div class="student-layout">
    <aside class="student-sidebar">
        <div class="student-logo">
            <i class="bi bi-mortarboard-fill"></i>
            <h1>Sistem Manajemen Les SMA</h1>
        </div>

        <nav class="student-menu">
            <a href="{{ route('siswa.dashboard') }}"><i class="bi bi-house-door-fill"></i> Dashboard</a>
            <a href="{{ route('siswa.jadwal') }}"><i class="bi bi-calendar-week-fill"></i> Jadwal Kelas</a>
            <a class="{{ request()->is('materi*') || request()->is('siswa/materi*') ? 'active' : '' }}" href="{{ url('/materi') }}"><i class="bi bi-journal-text"></i> Materi</a>
            <a class="active" href="{{ route('siswa.pembayaran') }}"><i class="bi bi-receipt-cutoff"></i> Riwayat Pembayaran</a>
            <a href="{{ route('siswa.pengaturan') }}"><i class="bi bi-gear-fill"></i> Pengaturan</a>
        </nav>

        <div class="student-profile">
            <div class="student-profile-head">
                <div class="student-avatar">
                    @if ($profilePhotoUrl)
                        <img src="{{ $profilePhotoUrl }}" alt="Foto profil {{ $name }}">
                    @else
                        {{ $initial ?: 'S' }}
                    @endif
                </div>
                <div>
                    <strong>{{ $name }}</strong>
                    <span>Siswa</span>
                </div>
            </div>
            <a href="{{ route('home') }}" class="student-logout"><i class="bi bi-box-arrow-left"></i> Logout</a>
        </div>
    </aside>

    <main class="student-main">
        <header class="student-topbar">
            <span><i class="bi bi-receipt-cutoff"></i> Riwayat Pembayaran</span>
            <div class="student-top-actions">
                @include('components.notifications-dropdown')
                <div class="student-user">
                    <div class="student-avatar small">
                        @if ($profilePhotoUrl)
                            <img src="{{ $profilePhotoUrl }}" alt="Foto profil {{ $name }}">
                        @else
                            {{ $initial ?: 'S' }}
                        @endif
                    </div>
                    <strong>{{ $name }}</strong>
                </div>
            </div>
        </header>

        <section class="payment-hero">
            <div class="payment-hero-card">
                <div>
                    <span class="payment-hero-label">Paket Bulanan</span>
                    <h3>{{ $paymentPlan['nominal_label'] }}</h3>
                    <p>{{ $paymentPlan['note'] }}</p>
                </div>
                <div class="payment-hero-status {{ strtolower($lastStatus) === 'berhasil' ? 'green' : 'yellow' }}">
                    <span>Status Terakhir</span>
                    <strong>{{ $lastStatus }}</strong>
                </div>
            </div>
            <div class="payment-hero-grid">
                <div class="payment-hero-mini">
                    <span>Total Transaksi</span>
                    <strong>{{ $riwayatList->count() }}</strong>
                    <small>Sejak awal bergabung</small>
                </div>
                <div class="payment-hero-mini">
                    <span>Pembayaran Terakhir</span>
                    <strong>{{ $lastPayment['tanggal_bayar'] ?? '-' }}</strong>
                    <small>{{ $lastPayment['metode'] ?? 'Belum ada' }}</small>
                </div>
            </div>
        </section>

        <section class="student-section">
            <div class="student-card">
            @if (session('subscription_warning'))
                <div class="payment-alert">
                    <i class="bi bi-exclamation-circle"></i>
                    <div>
                        <strong>Perhatian</strong>
                        <p>{{ session('subscription_warning') }}</p>
                    </div>
                </div>
            @endif

            @if (session('error'))
                <div class="payment-alert danger">
                    <i class="bi bi-exclamation-triangle"></i>
                    <div>
                        <strong>Akses terbatas</strong>
                        <p>{{ session('error') }}</p>
                    </div>
                </div>
            @endif

            @if (session('payment_prompt'))
                <div class="payment-alert">
                    <i class="bi bi-info-circle"></i>
                    <div>
                        <strong>Selamat datang, {{ $name }}!</strong>
                        <p>{{ session('payment_prompt') }}</p>
                    </div>
                </div>

                <div class="payment-instruction">
                    <div class="student-card-title">Cara Pembayaran Les</div>
                    <ol class="payment-steps">
                        <li>Pilih metode pembayaran: Transfer Bank atau E-Wallet.</li>
                        <li>Gunakan nominal sesuai paket: {{ $paymentPlan['nominal_label'] }} / bulan.</li>
                        <li>Tulis keterangan: Nama siswa + Tingkat + Bulan pembayaran.</li>
                        <li>Setelah transfer, simpan bukti pembayaran.</li>
                        <li>Konfirmasi ke admin agar status menjadi Berhasil.</li>
                    </ol>
                    <div class="payment-methods">
                        <div>
                            <strong>Transfer Bank</strong>
                            <p>Rekening: 1234567890 a.n. EduSmart SMA</p>
                        </div>
                        <div>
                            <strong>E-Wallet</strong>
                            <p>OVO / DANA / GoPay ke 0812-0000-0000</p>
                        </div>
                    </div>
                </div>
            @endif

            @if (session('success'))
                <div class="payment-alert success">
                    <i class="bi bi-check-circle"></i>
                    <div>
                        <strong>Berhasil!</strong>
                        <p>{{ session('success') }}</p>
                    </div>
                </div>
            @endif

            @if ($errors->any())
                <div class="payment-alert danger">
                    <i class="bi bi-exclamation-triangle"></i>
                    <div>
                        <strong>Gagal mengirim bukti pembayaran.</strong>
                        <p>{{ $errors->first() }}</p>
                    </div>
                </div>
            @endif

            <div class="payment-form-card">
                <div class="student-card-title">Konfirmasi Pembayaran</div>
                <form method="POST" action="{{ route('siswa.pembayaran.konfirmasi') }}" enctype="multipart/form-data" class="payment-form" id="payment-form">
                    @csrf
                    <div class="payment-form-grid">
                        <div>
                            <label for="metode" class="payment-label">Metode Pembayaran</label>
                            <select id="metode" name="metode" class="form-control auth-input" required>
                                <option value="">Pilih metode</option>
                                <option value="Transfer Bank">Transfer Bank</option>
                                <option value="E-Wallet">E-Wallet</option>
                            </select>
                        </div>
                        <div id="bank-wrap" class="d-none">
                            <label for="bank_select" class="payment-label">Pilih Bank</label>
                            <select id="bank_select" class="form-control auth-input">
                                <option value="">Pilih bank</option>
                                <option value="BCA" data-no="1234567890">BCA - 1234567890</option>
                                <option value="BRI" data-no="0987654321">BRI - 0987654321</option>
                                <option value="Mandiri" data-no="1122334455">Mandiri - 1122334455</option>
                            </select>
                            <input type="hidden" name="bank_name" id="bank_name">
                            <input type="hidden" name="bank_no" id="bank_no">
                            <small class="payment-note" id="bank-info"></small>
                        </div>
                        <div id="ewallet-wrap" class="d-none">
                            <label for="ewallet_select" class="payment-label">Pilih E-Wallet</label>
                            <select id="ewallet_select" class="form-control auth-input">
                                <option value="">Pilih e-wallet</option>
                                <option value="OVO" data-no="081200000001">OVO - 081200000001</option>
                                <option value="DANA" data-no="081200000002">DANA - 081200000002</option>
                                <option value="GoPay" data-no="081200000003">GoPay - 081200000003</option>
                            </select>
                            <input type="hidden" name="ewallet_name" id="ewallet_name">
                            <input type="hidden" name="ewallet_no" id="ewallet_no">
                            <small class="payment-note" id="ewallet-info"></small>
                        </div>
                        <div>
                            <label for="nominal" class="payment-label">Nominal Pembayaran</label>
                            <input id="nominal_display" type="text" class="form-control auth-input" value="{{ $paymentPlan['nominal_label'] }}" readonly>
                            <input id="nominal" type="hidden" name="nominal" value="{{ $paymentPlan['nominal'] }}">
                            <small class="payment-note">{{ $paymentPlan['note'] }}</small>
                        </div>
                        <div class="payment-consent">
                            <label class="payment-check">
                                <input type="checkbox" id="paid_check" disabled>
                                <span>Saya sudah melakukan pembayaran</span>
                            </label>
                            <small class="payment-note">Centang setelah pembayaran sukses agar bisa upload bukti.</small>
                        </div>
                        <div class="payment-upload d-none">
                            <label for="bukti_transfer" class="payment-label">Upload Bukti</label>
                            <input id="bukti_transfer" type="file" name="bukti_transfer" class="form-control auth-input" accept=".jpg,.jpeg,.png,.webp,.pdf" required>
                        </div>
                    </div>
                    <button class="btn auth-btn payment-submit d-none" type="submit" id="submit-payment">
                        Kirim Bukti Pembayaran
                    </button>
                </form>
            </div>
            </div>

            <div class="student-card">
                <div class="student-card-title">Riwayat Pembayaran Bulanan ({{ $paymentPlan['nominal_label'] }} / bulan)</div>
                <div class="student-table-wrap">
                    <table class="table student-table payment-table mb-0">
                        <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Siswa</th>
                            <th>Tingkat</th>
                            <th>Periode</th>
                            <th>Nominal</th>
                            <th>Metode</th>
                            <th>Tanggal Bayar</th>
                            <th>Jam Bayar</th>
                            <th>Status</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse ($riwayatPembayaran as $index => $item)
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td>{{ $item['nama_siswa'] }}</td>
                                <td>{{ $item['tingkat'] !== '-' ? 'Kelas ' . $item['tingkat'] : '-' }}</td>
                                <td>{{ ucfirst($item['periode']) }}</td>
                                <td>{{ $item['nominal'] }}</td>
                                <td>{{ $item['metode'] }}</td>
                                <td>{{ $item['tanggal_bayar'] }}</td>
                                <td>{{ $item['jam_bayar'] }}</td>
                                <td>
                                    <span class="status-tag {{ strtolower($item['status']) === 'berhasil' ? 'green' : (strtolower($item['status']) === 'ditolak' ? 'gray' : 'yellow') }}">
                                        {{ $item['status'] }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9">Belum ada pembayaran. Silakan kirim bukti pembayaran pertama.</td>
                            </tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </main>
</div>
<script>
const metodeSelect = document.getElementById('metode');
const bankWrap = document.getElementById('bank-wrap');
const bankSelect = document.getElementById('bank_select');
const bankName = document.getElementById('bank_name');
const bankNo = document.getElementById('bank_no');
const bankInfo = document.getElementById('bank-info');
const ewalletWrap = document.getElementById('ewallet-wrap');
const ewalletSelect = document.getElementById('ewallet_select');
const ewalletName = document.getElementById('ewallet_name');
const ewalletNo = document.getElementById('ewallet_no');
const ewalletInfo = document.getElementById('ewallet-info');
const paidCheck = document.getElementById('paid_check');
const paymentUpload = document.querySelector('.payment-upload');
const submitPayment = document.getElementById('submit-payment');
const paymentForm = document.getElementById('payment-form');
const nominalInput = document.getElementById('nominal');

const updateBankInfo = () => {
    const option = bankSelect.options[bankSelect.selectedIndex];
    const name = option?.value || '';
    const no = option?.dataset?.no || '';
    bankName.value = name;
    bankNo.value = no;
    bankInfo.textContent = name && no ? `No rekening ${name}: ${no}` : '';
};

const updateEwalletInfo = () => {
    const option = ewalletSelect.options[ewalletSelect.selectedIndex];
    const name = option?.value || '';
    const no = option?.dataset?.no || '';
    ewalletName.value = name;
    ewalletNo.value = no;
    ewalletInfo.textContent = name && no ? `No ${name}: ${no}` : '';
};

const toggleMetode = () => {
    const metode = metodeSelect.value;
    const isBank = metode === 'Transfer Bank';
    const isEwallet = metode === 'E-Wallet';
    bankWrap.classList.toggle('d-none', !isBank);
    ewalletWrap.classList.toggle('d-none', !isEwallet);
    bankSelect.required = isBank;
    ewalletSelect.required = isEwallet;
    if (!isBank) {
        bankSelect.value = '';
        bankName.value = '';
        bankNo.value = '';
        bankInfo.textContent = '';
    } else {
        updateBankInfo();
    }
    if (!isEwallet) {
        ewalletSelect.value = '';
        ewalletName.value = '';
        ewalletNo.value = '';
        ewalletInfo.textContent = '';
    } else {
        updateEwalletInfo();
    }
};

const toggleUpload = () => {
    const checked = !!paidCheck?.checked;
    paymentUpload?.classList.toggle('d-none', !checked);
    submitPayment?.classList.toggle('d-none', !checked);
};

paidCheck?.addEventListener('change', toggleUpload);

const updatePrereq = () => {
    const metodeReady = !!metodeSelect.value;
    const nominalReady = !!nominalInput?.value;
    const canCheck = metodeReady && nominalReady;
    if (paidCheck) {
        paidCheck.disabled = !canCheck;
        if (!canCheck) {
            paidCheck.checked = false;
        }
    }
    toggleUpload();
};

metodeSelect?.addEventListener('change', toggleMetode);
metodeSelect?.addEventListener('change', updatePrereq);
nominalInput?.addEventListener('input', updatePrereq);
bankSelect?.addEventListener('change', updateBankInfo);
ewalletSelect?.addEventListener('change', updateEwalletInfo);
toggleMetode();
updatePrereq();

if ({{ $errors->any() ? 'true' : 'false' }}) {
    if (paidCheck) {
        paidCheck.disabled = false;
        paidCheck.checked = true;
    }
    toggleUpload();
}

paymentForm?.addEventListener('submit', () => {
    if (!submitPayment) {
        return;
    }
    submitPayment.disabled = true;
    submitPayment.textContent = 'Mengirim...';
});
</script>
</body>
</html>

