<?php
// admin/kelola_janji.php
require_once __DIR__ . '/../loader.php';
require_role('admin');
include __DIR__ . '/../config/koneksi.php';

// Cek koneksi
if ($koneksi->connect_error) {
    die("Koneksi gagal: " . $koneksi->connect_error);
}

$message = '';
$action = $_GET['action'] ?? null;
// Pastikan ID Janji adalah integer
$id_janji = isset($_GET['id']) ? (int)$_GET['id'] : null; 
$status_baru = $_GET['status'] ?? null;

// --- LOGIKA UPDATE STATUS DENGAN PREPARED STATEMENT ---
if ($action === 'update_status' && $id_janji && $status_baru) {
    $valid_status = ['diterima', 'ditolak'];

    if (in_array($status_baru, $valid_status)) {

        // Prepared Statement untuk mencegah SQL Injection
        $stmt = $koneksi->prepare("UPDATE janji_temu SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $status_baru, $id_janji);

        if ($stmt->execute()) {
            $message = "Status Janji Temu ID $id_janji berhasil diubah menjadi " . ucfirst($status_baru);
        } else {
            $message = "Gagal mengubah status. Error: " . $stmt->error;
        }
        $stmt->close();
    } else {
        $message = "Status tidak valid.";
    }

    header("Location: kelola_janji.php?message=" . urlencode($message));
    exit;
}

// --- QUERY BACA DATA (READ) ---
// Menggunakan JOIN untuk mengambil detail Pasien (u), Dokter (d), dan Spesialisasi (s)
$q = "
    SELECT 
        jt.*, 
        u.nama AS nama_user, 
        d.nama AS nama_dokter, 
        s.nama_spesialisasi
    FROM janji_temu jt
    JOIN users u ON jt.user_id = u.id
    JOIN dokter d ON jt.dokter_id = d.id
    LEFT JOIN spesialisasi s ON d.id_spesialisasi = s.id
    ORDER BY jt.created_at DESC
";

$list_janji = $koneksi->query($q);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <title>Kelola Janji Temu</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    
    <style>
        /* --- VARIABLE & RESET --- */
        :root {
            --primary-color: #0056d2; /* Biru */
            --secondary-color: #28a745; /* Hijau */
            --danger-color: #dc3545; /* Merah */
            --warning-color: #ffc107; /* Kuning */
            --text-dark: #3a3f51;
            --background-light: #f4f5fa;
            --card-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            --border-radius: 10px;
        }
        
        body {
            margin: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: var(--background-light);
            color: var(--text-dark);
        }

        .header {
            background: var(--primary-color);
            padding: 25px;
            text-align: center;
            color: white;
            font-size: 1.6em;
            font-weight: 700;
        }

        .container {
            margin: 30px auto;
            max-width: 1200px;
            background: white;
            padding: 30px;
            border-radius: var(--border-radius);
            box-shadow: var(--card-shadow);
        }

        /* --- BUTTONS & MESSAGE --- */
        .back {
            display: inline-flex;
            align-items: center;
            padding: 10px 18px;
            background: var(--primary-color);
            color: white;
            border-radius: var(--border-radius);
            font-weight: 600;
            text-decoration: none;
            margin-bottom: 20px;
            transition: background 0.3s;
        }
        .back:hover {
            background: #0045a8;
        }
        .back i {
            margin-right: 8px;
        }

        .message {
            background: #d4edda;
            color: #155724;
            padding: 15px;
            border-left: 5px solid var(--secondary-color);
            border-radius: 6px;
            margin-bottom: 25px;
            font-weight: 600;
            display: flex;
            align-items: center;
        }
        .message i {
            margin-right: 10px;
            font-size: 1.2em;
        }

        /* --- TABLE STYLING --- */
        table {
            width: 100%;
            border-collapse: collapse;
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }

        thead {
            background: var(--primary-color);
            color: white;
        }

        th {
            padding: 15px;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 0.9em;
        }

        td {
            padding: 15px;
            background: #fff;
            border-bottom: 1px solid #eef0f5;
            font-size: 0.95em;
        }

        tr:hover td {
            background: #f5f8ff;
        }
        
        /* --- STATUS BADGES --- */
        .status {
            padding: 6px 10px;
            display: inline-block;
            border-radius: 6px;
            font-weight: 700;
            font-size: 0.85em;
            text-transform: uppercase;
        }

        .status.pending { 
            background: #fff3cd; 
            color: #856404; 
            border: 1px solid #ffeeba;
        }
        .status.diterima { 
            background: #d4edda; 
            color: #155724; 
            border: 1px solid #c3e6cb;
        }
        .status.ditolak { 
            background: #f8d7da; 
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        /* --- ACTION BUTTONS --- */
        .aksi a {
            padding: 8px 14px;
            border-radius: 6px;
            text-decoration: none;
            color: white;
            font-weight: 600;
            font-size: 0.85em;
            margin-right: 5px;
            display: inline-flex;
            align-items: center;
            transition: opacity 0.3s;
        }
        .aksi a i {
            margin-right: 5px;
        }

        .a-terima { background: var(--secondary-color); }
        .a-terima:hover { opacity: 0.9; }
        .a-tolak { background: var(--danger-color); }
        .a-tolak:hover { opacity: 0.9; }
    </style>
</head>

<body>

<div class="header">
    <i class="fas fa-calendar-check"></i> Kelola Janji Temu Pasien
</div>

<div class="container">

    <a href="index.php" class="back"><i class="fas fa-arrow-left"></i> Kembali ke Dashboard</a>

    <?php if (isset($_GET['message'])): ?>
        <div class="message">
            <i class="fas fa-info-circle"></i> 
            <?= htmlspecialchars($_GET['message']) ?>
        </div>
    <?php endif; ?>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Pasien</th>
                <th>Dokter & Spesialisasi</th>
                <th>Tanggal</th>
                <th>Waktu</th>
                <th>Keluhan</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>

        <tbody>
        <?php if ($list_janji->num_rows > 0): ?>
            <?php while ($row = $list_janji->fetch_assoc()): ?>
            <tr>
                <td><?= $row['id'] ?></td>
                <td><?= htmlspecialchars($row['nama_user']) ?></td>

                <td>
                    <i class="fas fa-stethoscope" style="color:var(--primary-color);"></i> 
                    **<?= htmlspecialchars($row['nama_dokter']) ?>**
                    <br>
                    <small style="color:#666; font-style: italic;">
                        (<?= htmlspecialchars($row['nama_spesialisasi'] ?? 'Umum') ?>)
                    </small>
                </td>

                <td>
                    <i class="fas fa-calendar-alt" style="color:#888;"></i> 
                    <?= date('d F Y', strtotime($row['tanggal_janji'])) ?>
                </td>
                
                <td>
                    <i class="fas fa-clock" style="color:#888;"></i>
                    <?= date('H:i', strtotime($row['waktu_janji'])) ?> WIB
                </td>

                <td><?= htmlspecialchars(substr($row['keluhan'], 0, 40)) . (strlen($row['keluhan']) > 40 ? '...' : '') ?></td>

                <td>
                    <span class="status <?= $row['status'] ?>">
                        <?= ucfirst($row['status']) ?>
                    </span>
                </td>

                <td class="aksi">
                    <?php if ($row['status'] === 'pending'): ?>
                        <a class="a-terima" href="kelola_janji.php?action=update_status&id=<?= $row['id'] ?>&status=diterima" onclick="return confirm('Anda yakin ingin MENERIMA janji ini?');">
                            <i class="fas fa-check"></i> Terima
                        </a>
                        <a class="a-tolak" href="kelola_janji.php?action=update_status&id=<?= $row['id'] ?>&status=ditolak" onclick="return confirm('Anda yakin ingin MENOLAK janji ini?');">
                            <i class="fas fa-times"></i> Tolak
                        </a>
                    <?php else: ?>
                        <span style="color: #ccc;">Selesai Diproses</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>

        <?php else: ?>
            <tr>
                <td colspan="8" style="text-align:center; padding:30px; color:#888; font-style: italic;">
                    <i class="fas fa-exclamation-circle"></i> Tidak ada janji temu yang menunggu diproses.
                </td>
            </tr>
        <?php endif; ?>
        </tbody>
    </table>

</div>

</body>
</html>