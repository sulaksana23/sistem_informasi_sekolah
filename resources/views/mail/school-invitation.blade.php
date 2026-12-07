<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Undangan bergabung</title>
</head>
<body style="margin:0;padding:24px;background:#f5f5f4;font-family:system-ui,-apple-system,'Segoe UI',sans-serif;color:#1c1917;">
    <div style="max-width:520px;margin:0 auto;background:#ffffff;border:1px solid #e7e5e4;border-radius:12px;padding:28px;">
        <p style="margin:0 0 8px;font-size:13px;font-weight:600;color:#005f33;">Sistem Informasi Sekolah</p>
        <h1 style="margin:0 0 16px;font-size:20px;">Undangan bergabung di {{ $schoolName }}</h1>

        <p style="margin:0 0 12px;font-size:14px;line-height:1.6;">
            @if ($inviterName)
                {{ $inviterName }} mengundang Anda
            @else
                Anda diundang
            @endif
            untuk bergabung di <strong>{{ $schoolName }}</strong> dengan peran
            <strong>{{ $roleLabel }}</strong>.
        </p>

        <p style="margin:0 0 20px;font-size:14px;line-height:1.6;">
            Buka tautan berikut, lalu masuk atau daftar memakai email ini untuk menerima undangan.
            Tautan berlaku sampai {{ $expiresAt->format('d/m/Y H:i') }}.
        </p>

        <p style="margin:0 0 20px;">
            <a href="{{ $url }}" style="display:inline-block;background:#005f33;color:#ffffff;text-decoration:none;font-weight:600;font-size:14px;padding:11px 18px;border-radius:8px;">
                Terima undangan
            </a>
        </p>

        <p style="margin:0 0 4px;font-size:12px;color:#78716c;">Bila tombol tidak berfungsi, salin tautan ini ke peramban:</p>
        <p style="margin:0;font-size:12px;color:#57534e;word-break:break-all;">{{ $url }}</p>

        <hr style="border:none;border-top:1px solid #e7e5e4;margin:24px 0 12px;">
        <p style="margin:0;font-size:12px;color:#78716c;">
            Abaikan email ini bila Anda tidak mengenal sekolah tersebut. Undangan hanya dapat dipakai sekali.
        </p>
    </div>
</body>
</html>
