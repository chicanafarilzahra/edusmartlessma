<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>CV Pengajar</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; color: #0f172a; font-size: 12px; }
        .header { text-align: center; margin-bottom: 24px; }
        .header h1 { font-size: 20px; margin: 0; }
        .header p { margin: 4px 0 0 0; color: #475569; }
        .section { margin-bottom: 16px; }
        .section h2 { font-size: 14px; margin-bottom: 6px; border-bottom: 1px solid #e2e8f0; padding-bottom: 4px; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 4px 0; vertical-align: top; }
        .label { width: 140px; color: #64748b; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Curriculum Vitae Pengajar</h1>
        <p>EduSmart SMA</p>
    </div>

    <div class="section">
        <h2>Informasi Dasar</h2>
        <table>
            <tr>
                <td class="label">Nama</td>
                <td>{{ $pengajar->user?->name ?? '-' }}</td>
            </tr>
            <tr>
                <td class="label">Mata Pelajaran</td>
                <td>{{ $pengajar->mataPelajaran?->nama_mapel ?? '-' }}</td>
            </tr>
            <tr>
                <td class="label">Kontak</td>
                <td>{{ $pengajar->user?->email ?? '-' }} {{ $pengajar->no_hp ? '• ' . $pengajar->no_hp : '' }}</td>
            </tr>
            <tr>
                <td class="label">Tingkat</td>
                <td>{{ $pengajar->tingkat ? 'Kelas ' . $pengajar->tingkat : '-' }}</td>
            </tr>
        </table>
    </div>

    <div class="section">
        <h2>Pengalaman</h2>
        <p>{{ $pengajar->pengalaman ?: 'Belum ada data pengalaman yang diinput.' }}</p>
    </div>
</body>
</html>
