<?php
// riwayat_janji.php

require_once __DIR__ . '/loader.php';
include __DIR__ . '/config/koneksi.php';

// Memastikan hanya user yang bisa mengakses
require_role('user');

$user_id = (int)($_SESSION['user_id'] ?? 0);
$message = htmlspecialchars($_GET['message'] ?? ''); // Ambil pesan dan bersihkan

// Query untuk mengambil seluruh riwayat janji temu user
$q = "
    SELECT 
        jt.*, 
        d.nama AS nama_dokter, 
        s.nama_spesialisasi 
    FROM janji_temu jt
    JOIN dokter d ON jt.dokter_id = d.id
    LEFT JOIN spesialisasi s ON d.id_spesialisasi = s.id
    WHERE jt.user_id = ?
    ORDER BY jt.tanggal_janji DESC, jt.waktu_janji DESC
";

$stmt = $koneksi->prepare($q);
$appointments = null;

if ($stmt) {
    // Penggunaan Prepared Statement untuk keamanan
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $appointments = $stmt->get_result();
    $stmt->close();
} else {
    // Handle error jika query gagal disiapkan
    die('Query gagal: ' . $koneksi->error);
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Riwayat Janji - E-Health</title>
    <style>
        body{font-family:Poppins, sans-serif;background:#eef1f7;margin:0;color:#222}
        .navbar{background:#fff; padding:15px 30px; display:flex; justify-content:space-between; box-shadow:0 2px 8px rgba(0,0,0,0.1); align-items:center;}
        .navbar a{text-decoration:none; padding:8px 12px; color:#fff; font-weight:600; background:#007bff; border-radius:6px; margin-left:8px;}
        .wrap{max-width:1000px;margin:28px auto;padding:0 16px}
        .card{background:#fff;padding:25px;border-radius:12px;box-shadow:0 8px 24px rgba(20,30,60,0.06)}
        h2{margin-top:0;}
        table{width:100%;border-collapse:collapse;margin-top:20px}
        th,td{padding:12px;border-bottom:1px solid #ddd;text-align:left; font-size:14px;}
        th{background:#f8f9fa; font-weight:600;}
        .status{padding:4px 8px;border-radius:4px;font-weight:700; display:inline-block;}
        /* Status Styling */
        .status.pending{background:#fff3cd; color:#8a6d3b}
        .status.diterima{background:#d4edda; color:#155724}
        .status.ditolak{background:#f8d7da; color:#721c24}
        .message{padding:12px; background:#d7ffd7; border-left:6px solid #28a745; margin-bottom:20px; font-weight:600}
        .muted{color:#666; text-align:center; padding:15px;}
    </style>
</head>
<body>

<div class="navbar">
    <div style="font-size:1.4em; font-weight:700;">Riwayat Janji Temu</div>
    <div>
        <a href="dashboard.php">Dashboard</a>
        <a href="buat_janji.php" style="background:#28a745;">Buat Janji</a>
        <a href="logout.php" style="background:#dc3545;">Logout</a>
    </div>
</div>

<div class="wrap">
    <div class="card">
        
        <?php if ($message): ?>
            <div class="message"><?= $message ?></div>
        <?php endif; ?>

        <?php if ($appointments && $appointments->num_rows > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Dokter</th>
                        <th>Spesialisasi</th>
                        <th>Waktu</th>
                        <th>Keluhan</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $i=1; while($r = $appointments->fetch_assoc()): ?>
                        <tr>
                            <td><?= $i++ ?></td>
                            <td><?= htmlspecialchars($r['nama_dokter']) ?></td>
                            <td><?= htmlspecialchars($r['nama_spesialisasi'] ?? 'N/A') ?></td>
                            <td><?= date('d M Y', strtotime($r['tanggal_janji'])) ?> <?= date('H:i', strtotime($r['waktu_janji'])) ?></td>
                            <td><?= htmlspecialchars($r['keluhan']) ?></td>
                            <td><span class="status <?= htmlspecialchars($r['status']) ?>"><?= ucfirst(htmlspecialchars($r['status'])) ?></span></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="muted">Belum ada riwayat janji temu.</p>
        <?php endif; ?>
    </div>
</div>

</body>
</html>