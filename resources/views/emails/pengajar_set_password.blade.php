<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengajuan Disetujui</title>
</head>
<body style="font-family:Arial, sans-serif; background:#f5f7fb; color:#1e293b;">
    <div style="max-width:600px; margin:20px auto; background:#ffffff; padding:20px; border-radius:10px; border:1px solid #e2e8f0;">

        <h2 style="margin:0 0 10px;">Halo {{ $name }} 👋</h2>

        <p style="margin:0 0 12px;">
            <b>Selamat!</b> Pengajuan Anda sebagai <b>pengajar</b> di <b>EduSmart</b> telah disetujui.
        </p>

        <p style="margin:0 0 16px;">
            Silakan klik tombol di bawah ini untuk membuat password dan mulai menggunakan akun Anda:
        </p>

        <p style="margin:0 0 16px;">
            <a href="{{ $url }}" style="display:inline-block; background:#2a63ea; color:#fff; text-decoration:none; padding:12px 18px; border-radius:8px; font-weight:600;">
                Buat Password
            </a>
        </p>

        <p style="margin:0 0 12px;">Atau buka link berikut di browser:</p>

        <p style="word-break:break-all; color:#1d5ef2; margin:0 0 16px;">
            {{ $url }}
        </p>

        <p style="margin:0 0 12px;">
            ⚠️ Link ini hanya berlaku selama <b>60 menit</b>.
        </p>

        <hr style="border:none; border-top:1px solid #e2e8f0; margin:20px 0;">

        <p style="margin:0;">
            Terima kasih,<br>
            <b>Tim EduSmart</b>
        </p>

    </div>
</body>
</html>