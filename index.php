<?php
require_once __DIR__ . '/loader.php';
include __DIR__ . '/config/koneksi.php';

if (isset($_SESSION['user_id'])) {
    $role = $_SESSION['user_role'] ?? '';
    if ($role === 'admin') {
        header('Location: admin/index.php');
        exit;
    } else {
        header('Location: janji_temu.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Health - Solusi Janji Temu Dokter Online</title>

    <style>
        body {
            margin: 0;
            padding: 0;
            font-family: "Poppins", sans-serif;
            background: #eef1f7;
        }

        .header {
            background: linear-gradient(135deg, #007bff, #0056b3);
            padding: 40px 20px;
            text-align: center;
            color: white;
        }

        .header h1 {
            margin: 0;
            font-size: 2.2em;
            letter-spacing: 1px;
        }

        .nav {
            display: flex;
            justify-content: flex-end;
            padding: 15px 30px;
            background: white;
            box-shadow: 0 1px 5px rgba(0,0,0,0.1);
        }

        .nav a {
            margin-left: 20px;
            text-decoration: none;
            font-weight: 600;
            color: #007bff;
        }

        .nav a:hover {
            color: #0056b3;
        }

        .container {
            max-width: 900px;
            margin: 50px auto;
            background: white;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.07);
            text-align: center;
        }

        .container h2 {
            font-size: 1.9em;
            margin-bottom: 10px;
            color: #333;
        }

        .container p {
            font-size: 1.05em;
            color: #555;
            margin: 8px 0;
        }

        .cta {
            margin-top: 30px;
        }

        .cta a {
            display: inline-block;
            padding: 12px 25px;
            margin: 10px;
            text-decoration: none;
            background: #28a745;
            color: white;
            border-radius: 8px;
            font-weight: 600;
            transition: 0.2s;
        }

        .cta a.yellow {
            background: #ffc107;
            color: #333;
        }

        .cta a:hover {
            transform: translateY(-3px);
            box-shadow: 0 4px 10px rgba(0,0,0,0.15);
        }

        .step-box {
            margin-top: 40px;
            text-align: left;
        }

        .step-box h3 {
            font-size: 1.4em;
            margin-bottom: 15px;
            color: #444;
        }

        .step {
            background: #f8f9fc;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 10px;
            border-left: 5px solid #007bff;
        }

    </style>
</head>

<body>

    <div class="header">
        <h1>🏥 E-Health Platform</h1>
    </div>

    <div class="nav">
        <a href="login.php">Login</a>
        <a href="register.php">Register</a>
    </div>

    <div class="container">
        <h2>Pesan Janji Temu Dokter Anda Lebih Mudah</h2>
        <p>E-Health membantu Anda terhubung dengan dokter spesialis secara cepat dan praktis.</p>
        <p>Tanpa antri. Tanpa ribet.</p>

        <div class="cta">
            <a href="register.php">Daftar Sekarang</a>
            <a href="login.php" class="yellow">Saya Sudah Punya Akun</a>
        </div>

        <div class="step-box">
            <h3>Cara Kerja:</h3>

            <div class="step">1. Daftar atau login ke akun Anda.</div>
            <div class="step">2. Pilih dokter sesuai kebutuhan Anda.</div>
            <div class="step">3. Atur tanggal, waktu, dan keluhan.</div>
            <div class="step">4. Tunggu konfirmasi dari admin.</div>

        </div>
    </div>

</body>
</html>
