<?php
require '../loader.php';
include __DIR__ . '/../config/koneksi.php';

$admin_nama = htmlspecialchars($_SESSION['user_nama'] ?? 'Admin');

// Statistik
$jml_dokter = $koneksi->query("SELECT COUNT(id) AS total FROM dokter")->fetch_assoc()['total'] ?? 0;
$jml_janji_pending = $koneksi->query("SELECT COUNT(id) AS total FROM janji_temu WHERE status = 'pending'")->fetch_assoc()['total'] ?? 0;

// Statistik Tambahan (Contoh data statis)
// Sebaiknya Anda mengganti ini dengan query SQL nyata jika data tersedia di DB
$jml_janji_selesai = 45; 
$jml_pasien = 210; 
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        /* Variabel CSS untuk kemudahan */
        :root {
            --primary-color: #5d53ff; /* Warna ungu utama */
            --dark-sidebar: #283046; /* Warna gelap sidebar */
            --text-light: #b4b7bd;
            --text-dark: #3a3f51;
            --background-light: #f4f5fa;
            --card-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
        }

        body {
            margin: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: var(--background-light);
            display: flex;
            min-height: 100vh;
        }

        /* --- SIDEBAR (Menu Kiri) --- */
        .sidebar {
            width: 260px;
            background: var(--dark-sidebar);
            color: white;
            padding: 20px 0;
            box-shadow: 2px 0 5px rgba(0, 0, 0, 0.1);
            z-index: 10;
        }
        .logo {
            font-size: 1.5em;
            font-weight: bold;
            text-align: center;
            padding-bottom: 30px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            margin: 0 20px;
        }
        .sidebar-menu a {
            display: flex;
            align-items: center;
            padding: 15px 20px;
            color: var(--text-light);
            text-decoration: none;
            transition: background 0.3s, color 0.3s;
        }
        .sidebar-menu a:hover, .sidebar-menu a.active {
            background: rgba(255, 255, 255, 0.08);
            color: white;
        }
        .sidebar-menu a i {
            margin-right: 15px;
        }
        .sidebar-section-title {
            color: var(--text-light);
            font-size: 0.8em;
            text-transform: uppercase;
            padding: 20px;
        }

        /* --- CONTENT UTAMA --- */
        .main-content {
            flex-grow: 1;
            padding: 25px;
        }
        
        /* --- HEADER ATAS (Search Bar & Avatar) --- */
        .header-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: white;
            padding: 15px 25px;
            border-radius: 8px;
            box-shadow: var(--card-shadow);
            margin-bottom: 25px;
        }
        .search-bar input {
            padding: 10px 15px;
            border: 1px solid #ddd;
            border-radius: 6px;
            width: 300px;
        }
        .user-profile {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        .user-profile img {
            /* Perubahan: Ukuran Avatar Lebih Besar */
            width: 50px; 
            height: 50px;
            border-radius: 50%;
            cursor: pointer;
            border: 3px solid var(--primary-color);
        }
        .user-profile .notification-icon {
            font-size: 1.2em;
            color: var(--text-dark);
            cursor: pointer;
            position: relative;
        }
        .user-profile .notification-icon:hover {
            color: var(--primary-color);
        }

        /* --- DASHBOARD HEADER --- */
        .dashboard-header {
            background: var(--primary-color);
            padding: 30px;
            color: white;
            border-radius: 8px;
            margin-bottom: 25px;
        }
        .dashboard-header h1 {
            margin: 0 0 10px 0;
            font-size: 1.8em;
        }

        /* --- CARD GRID (Statistik) --- */
        .card-grid {
            display: grid;
            /* Perubahan: Mengatur 4 Kolom */
            grid-template-columns: repeat(4, 1fr); 
            gap: 20px;
            margin-bottom: 25px;
        }
        .card {
            background: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: var(--card-shadow);
            position: relative;
            overflow: hidden;
        }
        .card-icon {
            position: absolute;
            top: 20px;
            right: 20px;
            font-size: 2em;
            color: rgba(0, 0, 0, 0.1);
        }
        .card h3 {
            margin: 0;
            font-size: 0.9em;
            color: var(--text-dark);
            text-transform: uppercase;
        }
        .count {
            font-size: 2.5em;
            font-weight: 700;
            color: var(--primary-color);
            margin-top: 5px;
        }
        .card-info {
            font-size: 0.8em;
            color: var(--text-light);
            margin-top: 5px;
        }
        
        /* --- Aksi Cepat Styling --- */
        .quick-actions a {
            padding: 10px 14px; 
            color: white; 
            text-decoration: none; 
            border-radius: 6px;
            font-weight: 600;
            transition: background 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .btn-green { background: #28a745; }
        .btn-green:hover { background: #218838; }
        .btn-yellow { background: #ffc107; color: #333; }
        .btn-yellow:hover { background: #e0a800; }
    </style>
</head>
<body>

    <div class="sidebar">
        <div class="logo">ADMIN</div>
        <div class="sidebar-menu">
            <a href="#" class="active"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            
            <div class="sidebar-section-title">Kelola Data</div>
            <a href="dokter.php"><i class="fas fa-user-md"></i> Kelola Dokter</a>
            <a href="kelola_janji.php"><i class="fas fa-calendar-check"></i> Janji Temu (<?= $jml_janji_pending ?>)</a>
            <a href="spesialisasi.php"><i class="fas fa-tags"></i> Kelola Spesialisasi</a>
            
            <div class="sidebar-section-title">Sistem</div>
            <a href="../logout.php" style="color:#d9534f; background: none;"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>
    <div class="main-content">
        
        <div class="header-top">
            <div class="search-bar">
                <input type="text" placeholder="Search...">
            </div>
            <div class="user-profile">
                <img src="https://avatar.iran.liara.run/public" alt="Avatar">
            </div>
        </div>
        <div class="dashboard-header">
            <h1>Halo, <?= $admin_nama ?>!</h1>
            <p>Selamat datang di Dashboard Admin Klinik</p>
        </div>
        <div class="card-grid">
            <div class="card">
                <i class="fas fa-user-md card-icon"></i>
                <h3>Total Dokter</h3>
                <div class="count"><?= $jml_dokter ?></div>
                <div class="card-info">Data Dokter Terdaftar</div>
            </div>

            <div class="card">
                <i class="fas fa-clock card-icon"></i>
                <h3>Janji Pending</h3>
                <div class="count"><?= $jml_janji_pending ?></div>
                <div class="card-info">Menunggu Persetujuan</div>
            </div>
            
            <div class="card">
                <i class="fas fa-calendar-alt card-icon"></i>
                <h3>Janji Selesai</h3>
                <div class="count"><?= $jml_janji_selesai ?></div> 
                <div class="card-info">Janji Temu Hari Ini </div>
            </div>
            <div class="card">
                <i class="fas fa-users card-icon"></i>
                <h3>Total Pasien</h3>
                <div class="count"><?= $jml_pasien ?></div> 
                <div class="card-info">Pasien Terdaftar </div>
            </div>

        </div>
        <div class="quick-actions" style="background: white; padding: 25px; border-radius: 8px; box-shadow: var(--card-shadow);">
            <h2>Aksi Cepat</h2>
            <div style="display: flex; gap: 15px; margin-top: 15px;">
                <a href="dokter.php?action=create" class="btn-green"><i class="fas fa-plus"></i> Tambah Dokter Baru</a>
                <a href="kelola_janji.php" class="btn-yellow"><i class="fas fa-clipboard-list"></i> Lihat Janji Pending</a>
            </div>
        </div>
        </div>
    </body>
</html>