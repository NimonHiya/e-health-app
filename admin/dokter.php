<?php
// admin/dokter.php
require_once __DIR__ . '/../loader.php';
require_role('admin');
include __DIR__ . '/../config/koneksi.php';
include __DIR__ . '/../config/function_upload.php';

// Cek koneksi
if ($koneksi->connect_error) {
    die("Koneksi gagal: " . $koneksi->connect_error);
}

$message = '';
$action = $_GET['action'] ?? 'read'; 
$id_dokter = $_GET['id'] ?? null;
$data_dokter = ['nama' => '', 'id_spesialisasi' => null, 'telepon' => '', 'alamat' => '', 'foto' => null];
$list_dokter = null;

// 1. Ambil semua Spesialisasi untuk Dropdown Form
$result_spesialisasi = $koneksi->query("SELECT id, nama_spesialisasi FROM spesialisasi ORDER BY nama_spesialisasi ASC");
$all_spesialisasi = [];
if ($result_spesialisasi) {
    while ($row = $result_spesialisasi->fetch_assoc()) {
        $all_spesialisasi[] = $row;
    }
} else {
     // Jika tabel spesialisasi belum dibuat
     die("Gagal mengambil data spesialisasi. Pastikan tabel 'spesialisasi' sudah dibuat.");
}


// --- LOGIKA CRUD DOKTER DENGAN PREPARED STATEMENTS (KEAMANAN) ---

// 2. TAMBAH/EDIT DOKTER (LOGIKA PEMROSESAN FORM)
if (isset($_POST['submit_dokter'])) {
    // Ambil input tanpa real_escape_string
    $nama = trim($_POST['nama']);
    // Pastikan ID Spesialisasi adalah integer
    $id_spesialisasi = (int)$_POST['id_spesialisasi']; 
    $telepon = trim($_POST['telepon']);
    $alamat = trim($_POST['alamat']);
    $id_edit = $_POST['id_dokter'] ?? null;
    $nama_file_foto = $_POST['foto_lama'] ?? null;

    $target_dir = "../uploads/foto_dokter/";

    // LOGIKA UPLOAD FOTO BARU
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] !== 4) { 
        $upload_result = uploadFile($_FILES['foto'], $target_dir, $id_edit ? $nama_file_foto : null);
        if ($upload_result['success']) {
            $nama_file_foto = $upload_result['fileName']; 
        } else {
            $message_text = "Gagal Upload Foto: " . $upload_result['message'];
            header("Location: dokter.php?message=" . urlencode($message_text));
            exit;
        }
    }

    if ($id_edit) {
        // Logika EDIT (Prepared Statement)
        $query = "UPDATE dokter SET 
                  nama=?, 
                  id_spesialisasi=?, 
                  telepon=?, 
                  alamat=?, 
                  foto=? 
                WHERE id=?";
        $stmt = $koneksi->prepare($query);
        // Tipe: string, integer, string, string, string, integer
        $stmt->bind_param("sisssi", $nama, $id_spesialisasi, $telepon, $alamat, $nama_file_foto, $id_edit);
        $message_text = $stmt->execute() ? "Data Dokter berhasil diupdate!" : "Gagal mengupdate data: " . $stmt->error;
    } else {
        // Logika TAMBAH (Prepared Statement)
        $query = "INSERT INTO dokter (nama, id_spesialisasi, telepon, alamat, foto) VALUES (?, ?, ?, ?, ?)";
        $stmt = $koneksi->prepare($query);
        // Tipe: string, integer, string, string, string
        $stmt->bind_param("sisss", $nama, $id_spesialisasi, $telepon, $alamat, $nama_file_foto);
        $message_text = $stmt->execute() ? "Data Dokter berhasil ditambahkan!" : "Gagal menambah data: " . $stmt->error;
    }
    $stmt->close();
    header("Location: dokter.php?message=" . urlencode($message_text));
    exit;
}

// 3. AMBIL DATA DOKTER UNTUK EDIT (Prepared Statement)
if ($action === 'edit' && $id_dokter) {
    $stmt = $koneksi->prepare("SELECT * FROM dokter WHERE id = ?");
    $stmt->bind_param("i", $id_dokter);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows === 1) { 
        $data_dokter = $result->fetch_assoc();
    } else {
        header('Location: dokter.php'); 
        exit;
    }
    $stmt->close();
}

// 4. HAPUS DOKTER (Prepared Statement)
if ($action === 'delete' && $id_dokter) {
    
    // 1. Ambil foto lama untuk dihapus
    $stmt_foto = $koneksi->prepare("SELECT foto FROM dokter WHERE id = ?");
    $stmt_foto->bind_param("i", $id_dokter);
    $stmt_foto->execute();
    $result_foto = $stmt_foto->get_result();
    
    if ($result_foto && $result_foto->num_rows === 1) {
        $foto_to_delete = $result_foto->fetch_assoc()['foto'];
        if ($foto_to_delete && file_exists("../uploads/foto_dokter/" . $foto_to_delete)) {
            unlink("../uploads/foto_dokter/" . $foto_to_delete); 
        }
    }
    $stmt_foto->close();
    
    // 2. Hapus data
    $stmt = $koneksi->prepare("DELETE FROM dokter WHERE id = ?");
    $stmt->bind_param("i", $id_dokter);
    $message_text = $stmt->execute() ? "Data Dokter berhasil dihapus!" : "Gagal menghapus data: " . $stmt->error;
    $stmt->close();
    
    header("Location: dokter.php?message=" . urlencode($message_text));
    exit;
}

// 5. BACA SEMUA DOKTER (Menggunakan JOIN)
$query_read = "SELECT 
                    d.*, 
                    s.nama_spesialisasi 
                FROM dokter d
                LEFT JOIN spesialisasi s ON d.id_spesialisasi = s.id
                ORDER BY d.nama ASC";

$result_read = $koneksi->query($query_read);

if ($result_read === false) {
    die("Query Gagal: " . $koneksi->error . " | Query: " . $query_read);
} else {
    $list_dokter = $result_read;
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <title>Kelola Dokter</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        /* --- VARIABLE & RESET --- */
        :root {
            --primary-color: #5d53ff; /* Ungu */
            --secondary-color: #28a745; /* Hijau */
            --danger-color: #dc3545; /* Merah */
            --warning-color: #ffc107; /* Kuning */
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
            max-width: 1200px; 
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
        .btn-success { background: var(--secondary-color); }
        .btn-success:hover { background: #218838; }
        .btn-warning { background: var(--warning-color); color: var(--text-dark); }
        .btn-warning:hover { background: #e0a800; }
        .btn-danger { background: var(--danger-color); }
        .btn-danger:hover { background: #c82333; }

        .success { 
            background: #d4edda; 
            color: #155724; 
            border: 1px solid #c3e6cb;
            padding: 15px; 
            margin: 20px 0; 
            border-radius: var(--border-radius);
            font-weight: 600;
        }

        /* --- FORM STYLING --- */
        form input:not([type="file"]):not([type="submit"]):not([type="hidden"]), 
        form textarea, 
        form select { 
            width: 100%; 
            padding: 12px; 
            border-radius: 6px; 
            margin: 8px 0 15px 0; 
            border: 1px solid #ccc; 
            font-size: 15px; 
            box-sizing: border-box;
            transition: border-color 0.3s;
        }
        form input:focus, form textarea:focus, form select:focus {
            border-color: var(--primary-color);
            outline: none;
            box-shadow: 0 0 5px rgba(93, 83, 255, 0.3);
        }
        form label {
            display: block;
            margin-top: 10px;
            font-weight: 600;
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
            overflow: hidden; /* Penting untuk border-radius */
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
        .table-image {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 50%;
            border: 2px solid #eee;
        }

        .aksi a { 
            font-weight: 600; 
            text-decoration: none; 
            margin-right: 10px;
            transition: color 0.3s;
        }
        .aksi a.edit-btn { color: #007bff; }
        .aksi a.edit-btn:hover { color: #0056b3; }
        .aksi a.delete-btn { color: var(--danger-color); }
        .aksi a.delete-btn:hover { color: #9d1c24; }
    </style>
</head>

<body>
<div class="container">

    <h1><i class="fas fa-user-md"></i> Kelola Data Dokter</h1>

    <div class="action-bar">
        <a href="index.php" class="button btn-primary"><i class="fas fa-arrow-left"></i> Kembali ke Dashboard</a>
        <a href="spesialisasi.php" class="button btn-warning"><i class="fas fa-tags"></i> Kelola Spesialisasi</a> 
        <a href="dokter.php?action=create" class="button btn-success"><i class="fas fa-plus"></i> Tambah Dokter Baru</a>
    </div>

    <?php if (isset($_GET['message'])): ?>
        <div class="success"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($_GET['message']) ?></div>
    <?php endif; ?>

    <?php if ($action === 'create' || $action === 'edit'): ?>
        <div class="form-card">
            <h2><i class="fas fa-<?= $action === 'create' ? 'plus-circle' : 'edit' ?>"></i> <?= $action === 'create' ? 'Tambah Dokter' : 'Edit Dokter' ?></h2>

            <form action="dokter.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="id_dokter" value="<?= $id_dokter ?>">
                <input type="hidden" name="foto_lama" value="<?= htmlspecialchars($data_dokter['foto'] ?? '') ?>">

                <label for="nama_dokter">Nama Dokter:</label>
                <input type="text" id="nama_dokter" name="nama" placeholder="Nama Lengkap Dokter" value="<?= htmlspecialchars($data_dokter['nama']) ?>" required>
                
                <label for="spesialisasi">Spesialisasi:</label>
                <select name="id_spesialisasi" id="spesialisasi" required>
                    <option value="">-- Pilih Spesialisasi --</option>
                    <?php foreach ($all_spesialisasi as $spesialisasi): ?>
                        <option 
                            value="<?= $spesialisasi['id'] ?>"
                            <?= ($data_dokter['id_spesialisasi'] == $spesialisasi['id']) ? 'selected' : '' ?>
                        >
                            <?= htmlspecialchars($spesialisasi['nama_spesialisasi']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <label for="telepon">Nomor Telepon:</label>
                <input type="text" id="telepon" name="telepon" placeholder="Contoh: 081234567890" value="<?= htmlspecialchars($data_dokter['telepon']) ?>">

                <label for="alamat">Alamat:</label>
                <textarea name="alamat" id="alamat" placeholder="Alamat Lengkap Dokter"><?= htmlspecialchars($data_dokter['alamat']) ?></textarea>
                
                <label for="foto_upload">Foto Dokter (JPG/PNG):</label>
                <input type="file" name="foto" id="foto_upload">

                <?php if ($action === 'edit' && $data_dokter['foto']): ?>
                    <p style="margin-top: 15px;">Foto saat ini:</p>
                    <img src="../uploads/foto_dokter/<?= htmlspecialchars($data_dokter['foto']) ?>" alt="Foto <?= htmlspecialchars($data_dokter['nama']) ?>" class="table-image" style="width: 100px; height: 100px;">
                    <p style="font-size: 0.9em; color: gray; margin-top: 5px;">Kosongkan kolom foto di atas jika tidak ingin mengganti.</p>
                <?php endif; ?>

                <button type="submit" name="submit_dokter">
                    <i class="fas fa-save"></i> Simpan Data Dokter
                </button>
            </form>
        </div>
    <?php endif; ?>

    <h2><i class="fas fa-list-alt"></i> Daftar Dokter</h2>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Foto</th>
                <th>Nama</th>
                <th>Spesialisasi</th> 
                <th>Telepon</th>
                <th style="text-align: center;">Aksi</th>
            </tr>
        </thead>
        <tbody>
        <?php 
        if ($list_dokter && $list_dokter->num_rows > 0):
            $no = 1; 
            while ($row = $list_dokter->fetch_assoc()): ?>
            <tr>
                <td><?= $no++ ?></td>
                <td>
                    <?php if ($row['foto']): ?>
                        <img src="../uploads/foto_dokter/<?= htmlspecialchars($row['foto']) ?>" alt="Foto <?= htmlspecialchars($row['nama']) ?>" class="table-image">
                    <?php else: ?>
                        <i class="fas fa-user-circle" style="font-size: 3em; color: #ccc;"></i>
                    <?php endif; ?>
                </td>
                <td><?= htmlspecialchars($row['nama']) ?></td>
                <td><?= htmlspecialchars($row['nama_spesialisasi'] ?? 'N/A') ?></td>
                <td><?= htmlspecialchars($row['telepon']) ?></td>
                <td class="aksi" style="text-align: center;">
                    <a href="dokter.php?action=edit&id=<?= $row['id'] ?>" class="edit-btn">Edit</a>
                    |
                    <a href="dokter.php?action=delete&id=<?= $row['id'] ?>" class="delete-btn" onclick="return confirm('Yakin ingin menghapus dokter <?= htmlspecialchars($row['nama']) ?>? Tindakan ini tidak dapat dibatalkan!');">Hapus</a>
                </td>
            </tr>
            <?php endwhile; 
        else: ?>
            <tr>
                <td colspan="6" style="text-align: center; padding: 20px; color: #888; font-style: italic;">
                    <i class="fas fa-info-circle"></i> Belum ada data dokter yang terdaftar.
                </td>
            </tr>
        <?php endif; ?>

        </tbody>
    </table>

</div>
</body>
</html>