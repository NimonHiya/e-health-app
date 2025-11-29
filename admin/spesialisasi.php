<?php
// admin/spesialisasi.php
require_once __DIR__ . '/../loader.php';
require_role('admin');
include __DIR__ . '/../config/koneksi.php';

// Cek koneksi
if ($koneksi->connect_error) {
    die("Koneksi gagal: " . $koneksi->connect_error);
}

// INISIALISASI VARIABEL
$message = '';
$action = $_GET['action'] ?? 'read'; 
// Pastikan ID Spesialisasi adalah integer
$id_spesialisasi = isset($_GET['id']) ? (int)$_GET['id'] : null; 
$data_spesialisasi = ['nama_spesialisasi' => ''];
$list_spesialisasi = null;


// --- LOGIKA CRUD SPESIALISASI DENGAN PREPARED STATEMENTS ---

// 1. TAMBAH/EDIT SPESIALISASI
if (isset($_POST['submit_spesialisasi'])) {
    // Input
    $nama = trim($_POST['nama_spesialisasi']);
    $id_edit = $_POST['id_spesialisasi'] ?? null;

    if ($id_edit) {
        // Logika EDIT (Prepared Statement)
        $query = "UPDATE spesialisasi SET nama_spesialisasi=? WHERE id=?";
        $stmt = $koneksi->prepare($query);
        $stmt->bind_param("si", $nama, $id_edit); // string, integer
        $message_text = $stmt->execute() ? "Spesialisasi berhasil diupdate!" : "Gagal mengupdate: " . $stmt->error;
    } else {
        // Logika TAMBAH (Prepared Statement)
        $query = "INSERT INTO spesialisasi (nama_spesialisasi) VALUES (?)";
        $stmt = $koneksi->prepare($query);
        $stmt->bind_param("s", $nama); // string
        $message_text = $stmt->execute() ? "Spesialisasi berhasil ditambahkan!" : "Gagal menambah: " . $stmt->error;
    }
    $stmt->close();
    header("Location: spesialisasi.php?message=" . urlencode($message_text));
    exit;
}

// 2. AMBIL DATA UNTUK EDIT
if ($action === 'edit' && $id_spesialisasi) {
    $stmt = $koneksi->prepare("SELECT * FROM spesialisasi WHERE id = ?");
    $stmt->bind_param("i", $id_spesialisasi);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows === 1) { 
        $data_spesialisasi = $result->fetch_assoc();
    } else {
        header('Location: spesialisasi.php'); 
        exit;
    }
    $stmt->close();
}

// 3. HAPUS SPESIALISASI
if ($action === 'delete' && $id_spesialisasi) {
    // Cek apakah spesialisasi ini digunakan oleh dokter
    $stmt_check = $koneksi->prepare("SELECT COUNT(*) FROM dokter WHERE id_spesialisasi = ?");
    $stmt_check->bind_param("i", $id_spesialisasi);
    $stmt_check->execute();
    $count_result = $stmt_check->get_result()->fetch_row()[0];
    $stmt_check->close();

    if ($count_result > 0) {
        $message_text = "Gagal menghapus! Terdapat **{$count_result}** dokter yang masih menggunakan spesialisasi ini. Hapus atau ubah spesialisasi dokter tersebut terlebih dahulu.";
    } else {
        // Lakukan penghapusan (Prepared Statement)
        $stmt_delete = $koneksi->prepare("DELETE FROM spesialisasi WHERE id = ?");
        $stmt_delete->bind_param("i", $id_spesialisasi);
        $message_text = $stmt_delete->execute() ? "Spesialisasi berhasil dihapus!" : "Gagal menghapus: " . $stmt_delete->error;
        $stmt_delete->close();
    }

    header("Location: spesialisasi.php?message=" . urlencode($message_text));
    exit;
}

// 4. BACA SEMUA SPESIALISASI
$query_read = "SELECT * FROM spesialisasi ORDER BY nama_spesialisasi ASC";
$result_read = $koneksi->query($query_read);

if ($result_read === false) {
    die("Query Gagal: " . $koneksi->error);
} else {
    $list_spesialisasi = $result_read;
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <title>Kelola Spesialisasi</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        /* --- VARIABLE & RESET (Sama seperti dokter.php) --- */
        :root {
            --primary-color: #5d53ff; /* Ungu */
            --secondary-color: #28a745; /* Hijau */
            --danger-color: #dc3545; /* Merah */
            --info-color: #007bff; /* Biru */
            --text-dark: #3a3f51;
            --background-light: #f4f5fa;
            --card-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            --border-radius: 10px;
        }

        body { 
            background: var(--background-light); 
            margin: 0; 
            padding: 30px; 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: var(--text-dark);
        }
        .container { 
            max-width: 800px; /* Lebar lebih kecil untuk form ini */
            margin: auto; 
            background: #fff; 
            padding: 30px; 
            border-radius: var(--border-radius); 
            box-shadow: var(--card-shadow); 
        }
        h1, h2 { 
            color: var(--primary-color); 
            border-bottom: 2px solid #eee;
            padding-bottom: 10px;
            margin-top: 20px;
        }

        /* --- BUTTONS & ACTIONS --- */
        .action-bar {
            margin-bottom: 25px;
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }
        .action-bar a.button { 
            padding: 10px 18px; 
            color: white; 
            text-decoration: none; 
            border-radius: var(--border-radius); 
            font-weight: 600;
            transition: background 0.3s;
            display: inline-flex;
            align-items: center;
        }
        .action-bar a.button i {
            margin-right: 8px;
        }
        .btn-primary { background: var(--primary-color); }
        .btn-primary:hover { background: #4a42c3; }
        .btn-info { background: var(--info-color); }
        .btn-info:hover { background: #0056b3; }
        .btn-success { background: var(--secondary-color); }
        .btn-success:hover { background: #218838; }

        .message { 
            padding: 15px; 
            margin: 20px 0; 
            border-radius: var(--border-radius);
            font-weight: 600;
            display: flex;
            align-items: center;
        }
        .message i {
            margin-right: 10px;
            font-size: 1.2em;
        }
        .message.success { 
            background: #d4edda; 
            color: #155724; 
            border: 1px solid #c3e6cb;
        }
        .message.error { 
            background: #f8d7da; 
            color: #721c24; 
            border: 1px solid #f5c6cb;
        }
        .message.warning { 
            background: #fff3cd; 
            color: #856404; 
            border: 1px solid #ffeeba;
        }
        
        /* --- FORM STYLING --- */
        form input, form textarea { 
            width: 100%; 
            padding: 12px; 
            border-radius: 6px; 
            margin: 8px 0 15px 0; 
            border: 1px solid #ccc; 
            font-size: 15px; 
            box-sizing: border-box;
            transition: border-color 0.3s;
        }
        form input:focus {
            border-color: var(--primary-color);
            outline: none;
            box-shadow: 0 0 5px rgba(93, 83, 255, 0.3);
        }
        button[type="submit"] { 
            width: 100%; 
            padding: 14px; 
            background: var(--primary-color); 
            color: #fff; 
            font-weight: 600; 
            border: none; 
            border-radius: var(--border-radius); 
            cursor: pointer; 
            margin-top: 15px; 
            transition: background 0.3s;
        }
        button[type="submit"]:hover { 
            background: #4a42c3; 
        }

        /* --- TABLE STYLING --- */
        table { 
            width: 100%; 
            border-collapse: separate; 
            border-spacing: 0;
            margin-top: 25px; 
            background: #fff;
            border-radius: var(--border-radius);
            overflow: hidden; 
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }
        table th, table td { 
            padding: 15px; 
            text-align: left;
        }
        table thead th { 
            background: var(--primary-color); 
            color: white;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 0.9em;
        }
        table tbody tr:nth-child(even) {
            background-color: #f8f9fa;
        }
        table tbody tr:hover {
            background-color: #e9ecef;
        }
        table td {
            border-bottom: 1px solid #eee;
        }

        .aksi a { 
            font-weight: 600; 
            text-decoration: none; 
            margin-right: 10px;
            transition: color 0.3s;
            display: inline-flex;
            align-items: center;
        }
        .aksi a i {
            margin-right: 5px;
        }
        .aksi a.edit-btn { color: var(--info-color); }
        .aksi a.edit-btn:hover { color: #0056b3; }
        .aksi a.delete-btn { color: var(--danger-color); }
        .aksi a.delete-btn:hover { color: #9d1c24; }
    </style>
</head>

<body>
<div class="container">

    <h1><i class="fas fa-tags"></i> Kelola Data Spesialisasi Dokter</h1>

    <div class="action-bar">
        <a href="index.php" class="button btn-primary"><i class="fas fa-arrow-left"></i> Kembali ke Dashboard</a>
        <a href="dokter.php" class="button btn-info"><i class="fas fa-user-md"></i> Kelola Dokter</a>
        <a href="spesialisasi.php?action=create" class="button btn-success"><i class="fas fa-plus"></i> Tambah Spesialisasi Baru</a>
    </div>

    <?php if (isset($_GET['message'])): 
        // Logika untuk menampilkan pesan error/warning berdasarkan konten pesan
        $msg = htmlspecialchars($_GET['message']);
        $msg_class = 'success';
        $icon = 'fas fa-check-circle';

        if (strpos($msg, 'Gagal menghapus!') !== false || strpos($msg, 'Gagal mengupdate') !== false) {
            $msg_class = 'error';
            $icon = 'fas fa-times-circle';
        } elseif (strpos($msg, 'Terdapat') !== false && strpos($msg, 'dokter') !== false) {
             // Spesifik untuk warning bahwa spesialisasi masih digunakan
            $msg_class = 'warning';
            $icon = 'fas fa-exclamation-triangle';
        }
    ?>
        <div class="message <?= $msg_class ?>">
            <i class="<?= $icon ?>"></i> <?= $msg ?>
        </div>
    <?php endif; ?>

    <?php if ($action === 'create' || $action === 'edit'): ?>
        <h2><i class="fas fa-<?= $action === 'create' ? 'plus-square' : 'edit' ?>"></i> <?= $action === 'create' ? 'Tambah Spesialisasi' : 'Edit Spesialisasi' ?></h2>

        <form action="spesialisasi.php" method="POST">
            <input type="hidden" name="id_spesialisasi" value="<?= $id_spesialisasi ?>">

            <input type="text" name="nama_spesialisasi" placeholder="Nama Spesialisasi (cth: Anak, Gigi)" value="<?= htmlspecialchars($data_spesialisasi['nama_spesialisasi'] ?? '') ?>" required>
            
            <button type="submit" name="submit_spesialisasi">
                <i class="fas fa-save"></i> Simpan Spesialisasi
            </button>
        </form>
    <?php endif; ?>

    <h2><i class="fas fa-list-alt"></i> Daftar Spesialisasi</h2>

    <table>
        <thead>
            <tr>
                <th style="width: 10%;">No</th>
                <th>Nama Spesialisasi</th>
                <th style="width: 25%;">Aksi</th>
            </tr>
        </thead>
        <tbody>
        <?php 
        if ($list_spesialisasi && $list_spesialisasi->num_rows > 0):
            $no = 1; 
            while ($row = $list_spesialisasi->fetch_assoc()): ?>
            <tr>
                <td><?= $no++ ?></td>
                <td><?= htmlspecialchars($row['nama_spesialisasi']) ?></td>
                <td class="aksi">
                    <a href="spesialisasi.php?action=edit&id=<?= $row['id'] ?>" class="edit-btn"><i class="fas fa-edit"></i> Edit</a>
                    |
                    <a href="spesialisasi.php?action=delete&id=<?= $row['id'] ?>" class="delete-btn" onclick="return confirm('Yakin ingin menghapus spesialisasi \'<?= htmlspecialchars($row['nama_spesialisasi']) ?>\'? Tindakan ini tidak dapat dibatalkan!');"><i class="fas fa-trash-alt"></i> Hapus</a>
                </td>
            </tr>
            <?php endwhile; 
        else: ?>
            <tr>
                <td colspan="3" style="text-align: center; padding: 20px; color: #888; font-style: italic;">
                    <i class="fas fa-info-circle"></i> Belum ada data spesialisasi.
                </td>
            </tr>
        <?php endif; ?>

        </tbody>
    </table>

</div>
</body>
</html>