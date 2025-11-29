<?php
http_response_code(403);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>403 - Akses Ditolak</title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; background: #f3f6fb; color: #333; margin:0; }
        .wrap { max-width: 820px; margin: 8vh auto; background: #fff; padding: 36px; border-radius: 12px; box-shadow: 0 10px 30px rgba(20,30,60,0.06); text-align: center; }
        h1 { margin: 0 0 8px; font-size: 48px; color: #c0392b; }
        p { margin: 8px 0 20px; font-size: 18px; color: #555; }
        a.button { display: inline-block; padding: 12px 18px; background: #007bff; color: #fff; text-decoration: none; border-radius: 8px; font-weight: 600; }
        a.button.secondary { background: #6c757d; margin-left: 10px; }
        .hint { margin-top: 16px; font-size: 14px; color: #888; }
    </style>
</head>
<body>
    <div class="wrap">
        <h1>403</h1>
        <h2>Akses Ditolak</h2>
        <p>Anda tidak memiliki hak untuk mengakses halaman ini. Jika ini seharusnya dapat diakses, silakan hubungi administrator.</p>
        <p>
            <a class="button" href="/index.php">Kembali ke Beranda</a>
            <a class="button secondary" href="/login.php">Masuk/Logout</a>
        </p>
        <div class="hint">Jika Anda baru saja login, cobalah untuk logout lalu login kembali.</div>
    </div>
</body>
</html>
