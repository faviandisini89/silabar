<!DOCTYPE html>
<html lang="id">
<head><meta charset="utf-8"></head>
<body style="font-family: 'Plus Jakarta Sans', Arial, sans-serif; background:#F8FAFC; color:#0F172A; padding:24px;">
    <div style="max-width:480px; margin:0 auto; background:#FFFFFF; border:1px solid #E2E8F0; border-radius:12px; padding:28px;">
        <h2 style="margin:0 0 8px; font-size:20px; color:#0F172A;">Kode Token Masuk SILABAR</h2>
        <p style="margin:0 0 18px; font-size:14px; color:#475569; line-height:1.6;">
            Halo <b>{{ $name }}</b>, gunakan kode token berikut untuk masuk ke akun SILABAR Anda. Kode ini berlaku selama <b>{{ $minutes }} menit</b>.
        </p>
        <div style="background:#F0FDFA; border:1px solid #99F6E4; border-radius:10px; padding:16px; text-align:center; font-size:28px; font-weight:800; letter-spacing:0.25em; color:#0F766E; margin-bottom:18px;">
            {{ $code }}
        </div>
        <p style="margin:0; font-size:12.5px; color:#64748B;">
            Jika Anda tidak meminta kode ini, abaikan email ini. Jangan bagikan kode ini kepada siapa pun.
        </p>
    </div>
</body>
</html>
