<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $title }}</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; color: #0f172a; font-size: 12px; }
        h1 { font-size: 18px; margin-bottom: 8px; }
        p { margin: 0 0 12px 0; color: #475569; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #e2e8f0; padding: 6px 8px; text-align: left; }
        th { background: #f8fafc; }
    </style>
</head>
<body>
    <h1>{{ $title }}</h1>
    <p>Periode: {{ $rekapBulan }}</p>

    <table>
        <thead>
            <tr>
                <th>Nama Siswa</th>
                <th>Bulan</th>
                <th>Status Bayar</th>
                <th>Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rekapList as $row)
                <tr>
                    <td>{{ $row['nama_siswa'] }}</td>
                    <td>{{ $row['bulan'] }}</td>
                    <td>{{ ucfirst($row['status']) }}</td>
                    <td>{{ $row['total_label'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4">Belum ada data rekap pembayaran.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
