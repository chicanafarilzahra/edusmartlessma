<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Latihan Soal - Ringkasan</title>
<style>
    body{font-family:DejaVu Sans, Arial, sans-serif;color:#0f172a;font-size:12px;}
    h1{font-size:18px;margin:0 0 8px;}
    h2{font-size:14px;margin:16px 0 8px;}
    .meta{margin-bottom:12px;color:#475569;}
    .grid{width:100%;border-collapse:collapse;margin-bottom:12px;}
    .grid td{border:1px solid #e2e8f0;padding:6px;}
    .label{color:#64748b;width:120px;}
    .answer{margin-bottom:10px;padding:8px;border:1px solid #e2e8f0;border-radius:6px;}
    .answer h3{font-size:12px;margin:0 0 6px;}
    .muted{color:#64748b;}
</style>
</head>
<body>
    <h1>Ringkasan Latihan Soal</h1>
    <div class="meta">ID: {{ $attempt->id }} | Tanggal: {{ $attempt->created_at->format('d M Y H:i') }}</div>

    <table class="grid">
        <tr><td class="label">Skor</td><td>{{ $attempt->score }}</td></tr>
        <tr><td class="label">Benar</td><td>{{ $attempt->correct }}</td></tr>
        <tr><td class="label">Salah</td><td>{{ $attempt->wrong }}</td></tr>
        <tr><td class="label">Total Soal</td><td>{{ $attempt->total }}</td></tr>
    </table>

    @if (!empty($assessment))
        <h2>Penilaian Siswa</h2>
        <table class="grid">
            <tr><td class="label">Nama Siswa</td><td>{{ $assessment['student_name'] ?? '-' }}</td></tr>
            <tr><td class="label">Kelas</td><td>{{ $assessment['class_level'] ?? '-' }}</td></tr>
            <tr><td class="label">Mapel</td><td>{{ $assessment['subject'] ?? '-' }}</td></tr>
            <tr><td class="label">Predikat</td><td>{{ $assessment['predicate'] ?? '-' }}</td></tr>
        </table>
    @endif

    <h2>Jawaban Pilihan Ganda</h2>
    @foreach ($answers as $idx => $item)
        <div class="answer">
            <h3>Soal {{ $idx + 1 }}</h3>
            <div><strong>Pertanyaan:</strong> {{ $item['question'] ?? '-' }}</div>
            <div><strong>Jawaban dipilih:</strong> {{ $item['selected_label'] ?? '-' }}</div>
            <div><strong>Jawaban benar:</strong> {{ $item['correct_label'] ?? '-' }}</div>
            <div class="muted"><strong>Penjelasan:</strong> {{ $item['explanation'] ?? '-' }}</div>
        </div>
    @endforeach

    <h2>Essai</h2>
    @foreach ($essays as $idx => $item)
        <div class="answer">
            <h3>Essai {{ $idx + 1 }}</h3>
            <div><strong>Pertanyaan:</strong> {{ $item['prompt'] ?? '-' }}</div>
            <div><strong>Jawaban:</strong> {{ $item['answer'] ?? '-' }}</div>
            <div class="muted"><strong>Kunci singkat:</strong> {{ $item['key'] ?? '-' }}</div>
        </div>
    @endforeach

    <h2>HOTS</h2>
    @foreach ($hots as $idx => $item)
        <div class="answer">
            <h3>HOTS {{ $idx + 1 }}</h3>
            <div><strong>Pertanyaan:</strong> {{ $item['prompt'] ?? '-' }}</div>
            <div><strong>Jawaban:</strong> {{ $item['answer'] ?? '-' }}</div>
            <div class="muted"><strong>Kunci singkat:</strong> {{ $item['key'] ?? '-' }}</div>
        </div>
    @endforeach
</body>
</html>
