<?php
// dashboard.php

// 1. Memuat dependensi dan koneksi
require_once __DIR__ . '/loader.php';
include __DIR__ . '/config/koneksi.php';

// Pastikan hanya pengguna terautentikasi yang bisa mengakses
require_role('user');

// Mengambil data pengguna dari session
$user_id = (int) ($_SESSION['user_id'] ?? 0);
$user_name = htmlspecialchars($_SESSION['user_nama'] ?? 'Pengguna', ENT_QUOTES);

// --- 2. Mengambil Data Spesialisasi untuk Filter ---
$spesialisasi_list = $koneksi->query("SELECT id, nama_spesialisasi FROM spesialisasi ORDER BY nama_spesialisasi ASC");

// --- 3. Memproses Filter dan Pencarian ---
$filter_spesialisasi_id = (int) ($_GET['spesialisasi_id'] ?? 0);
$search_keyword = trim($_GET['search'] ?? '');

$doctor_query = "
    SELECT d.id, d.nama, d.telepon, d.foto, s.nama_spesialisasi 
    FROM dokter d 
    LEFT JOIN spesialisasi s ON d.id_spesialisasi = s.id 
    WHERE 1=1 
";
$params = [];
$types = '';

if ($filter_spesialisasi_id > 0) {
    $doctor_query .= " AND d.id_spesialisasi = ? ";
    $params[] = $filter_spesialisasi_id;
    $types .= 'i';
}

if (!empty($search_keyword)) {
    // Cari berdasarkan nama dokter atau spesialisasi
    $doctor_query .= " AND (d.nama LIKE ? OR s.nama_spesialisasi LIKE ?) ";
    $search_param = '%' . $search_keyword . '%';
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= 'ss';
}

$doctor_query .= " ORDER BY d.nama ASC";

// --- 4. Mengambil Data Dokter yang Sudah Difilter ---
$stmt_doctors = $koneksi->prepare($doctor_query);
if ($stmt_doctors) {
    if (!empty($types)) {
        // Gabungkan $types dan $params menjadi satu array untuk bind_param
        $bind_array = array_merge([$types], $params);
        $stmt_doctors->bind_param(...$bind_array);
    }
    $stmt_doctors->execute();
    $doctors = $stmt_doctors->get_result();
    $stmt_doctors->close();
} else {
    // Jika query gagal (misal error syntax), gunakan query default (tanpa filter/search)
    $doctors = $koneksi->query("SELECT d.id, d.nama, d.telepon, d.foto, s.nama_spesialisasi FROM dokter d LEFT JOIN spesialisasi s ON d.id_spesialisasi = s.id ORDER BY d.nama ASC");
}

// --- 5. Mengambil Janji Mendatang User (Tidak berubah) ---
$stmt = $koneksi->prepare("
    SELECT jt.*, d.nama AS nama_dokter, s.nama_spesialisasi 
    FROM janji_temu jt 
    JOIN dokter d ON jt.dokter_id = d.id 
    LEFT JOIN spesialisasi s ON d.id_spesialisasi = s.id 
    WHERE jt.user_id = ? 
    ORDER BY jt.tanggal_janji ASC, jt.waktu_janji ASC 
    LIMIT 8
");

$stmt->bind_param('i', $user_id);
$stmt->execute();
$upcoming = $stmt->get_result();
$stmt->close();

// AJAX endpoint: server-side validation for booking (called from client before final submit)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['validate_booking'])) {
    header('Content-Type: application/json; charset=utf-8');
    $dokter_id = (int)($_POST['dokter_id'] ?? 0);
    $tanggal = $_POST['tanggal_janji'] ?? '';
    $waktu = $_POST['waktu_janji'] ?? '';
    $keluhan = trim($_POST['keluhan'] ?? '');

    // Basic check
    if ($dokter_id <= 0 || !$tanggal || !$waktu || !$keluhan) {
        echo json_encode(['success' => false, 'message' => 'Lengkapi semua field.']);
        exit;
    }

    // cek dokter
    $chk = $koneksi->prepare("SELECT id FROM dokter WHERE id = ? LIMIT 1");
    if (!$chk) {
        echo json_encode(['success' => false, 'message' => 'Gagal mengecek dokter: ' . $koneksi->error]);
        exit;
    }
    $chk->bind_param('i', $dokter_id);
    $chk->execute();
    $res = $chk->get_result();
    if ($res->num_rows === 0) {
        $chk->close();
        echo json_encode(['success' => false, 'message' => 'Dokter tidak ditemukan.']);
        exit;
    }
    $chk->close();

    // validate datetime and buffer
    $dt_str = $tanggal . ' ' . $waktu;
    $dt = DateTime::createFromFormat('Y-m-d H:i', $dt_str);
    if (!$dt) {
        echo json_encode(['success' => false, 'message' => 'Format tanggal/waktu tidak valid.']);
        exit;
    }
    $minAllowed = (new DateTime('now'))->add(new DateInterval('PT30M'));
    if ($dt < $minAllowed) {
        echo json_encode(['success' => false, 'message' => 'Pilih waktu minimal 30 menit dari sekarang.']);
        exit;
    }

    // double-booking check
    $chk2 = $koneksi->prepare("SELECT id FROM janji_temu WHERE dokter_id = ? AND tanggal_janji = ? AND waktu_janji = ? AND status IN ('pending','diterima') LIMIT 1");
    if (!$chk2) {
        echo json_encode(['success' => false, 'message' => 'Gagal memeriksa ketersediaan: ' . $koneksi->error]);
        exit;
    }
    $chk2->bind_param('iss', $dokter_id, $tanggal, $waktu);
    $chk2->execute();
    $res2 = $chk2->get_result();
    if ($res2 && $res2->num_rows > 0) {
        $chk2->close();
        echo json_encode(['success' => false, 'message' => 'Waktu tersebut sudah dipesan untuk dokter ini. Silakan pilih waktu lain.']);
        exit;
    }
    $chk2->close();

    echo json_encode(['success' => true]);
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Dashboard - E-Health</title>

<style>
body { font-family:Poppins, sans-serif; margin:0; background:#eef1f7; color:#222 }
.top { background:linear-gradient(135deg,#007bff,#0056b3); color:white; padding:22px 20px }
.top-header { display: flex; justify-content: space-between; align-items: center; }
.top-header h1 { margin-bottom: 0; }
.btn-logout { background: #dc3545; padding: 8px 14px; font-size: 14px; }
.wrap { max-width:1100px; margin:24px auto; padding:0 16px }
.panel { background:#fff; padding:18px; border-radius:12px; box-shadow:0 8px 24px rgba(20,30,60,0.06) }
.flex { display:flex; gap:18px }
.col { flex:1 }
.col.small { flex:0 0 360px }
.btn { padding:10px 14px; background:#28a745; color:#fff; border-radius:8px; text-decoration:none; font-weight:600; border:none; cursor:pointer; display:inline-block }
.btn.alt { background:#007bff }
.doctors { display:grid; grid-template-columns:repeat(2,1fr); gap:12px; margin-top:12px }
.doc { background:#fafbff; padding:12px; border-radius:10px; display:flex; gap:12px; align-items:center; justify-content:space-between; } 
.doc img { width:64px; height:64px; border-radius:8px; object-fit:cover }
.meta h4 { margin:0 0 6px; font-size:16px }
.meta p { margin:0; font-size:14px; color:#666 }
input,select,textarea{width:100%; padding:10px; border-radius:8px; border:1px solid #ddd; margin-bottom:12px; box-sizing:border-box}
label { display:block; margin-bottom:4px; font-weight:500; font-size:14px; margin-top:10px;}
textarea{min-height:90px}
table{width:100%; border-collapse:collapse; margin-top:12px}
th,td{padding:10px; border-bottom:1px solid #eee; text-align:left}
.status.pending{color:#8a6d3b; font-weight:700}
.status.diterima{color:green; font-weight:700}
.status.ditolak{color:red; font-weight:700}
/* New styles for filter/search */
.filter-form { display: flex; gap: 10px; margin-bottom: 20px; align-items: flex-end; }
.filter-form > div { flex: 1; }
.filter-form button { margin-bottom: 12px; }
</style>
</head>

<body>
<div class="top">
    <div class="wrap">
        <div class="top-header">
            <div>
                <h1>Halo, <?= $user_name ?></h1>
                <p>Selamat datang di E-Health</p>
            </div>
            <a class="btn btn-logout" href="logout.php">Logout</a>
        </div>
    </div>
</div>

<div class="wrap">
<div class="flex">

<div class="col">
    <div class="panel">
        <h2>Daftar Dokter</h2>

        <form method="GET" class="filter-form">
            <div>
                <label for="spesialisasi_id">Filter Spesialisasi</label>
                <select name="spesialisasi_id" id="spesialisasi_id">
                    <option value="0">Semua Spesialisasi</option>
                    <?php while($s = $spesialisasi_list->fetch_assoc()): ?>
                        <option value="<?= $s['id'] ?>" <?= ($filter_spesialisasi_id == $s['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($s['nama_spesialisasi']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div>
                <label for="search">Cari Dokter/Spesialisasi</label>
                <input type="text" name="search" id="search" placeholder="Nama Dokter atau Spesialisasi" value="<?= htmlspecialchars($search_keyword) ?>">
            </div>
            <button class="btn alt" type="submit" style="padding:10px 14px;">Cari</button>
            <?php if ($filter_spesialisasi_id > 0 || !empty($search_keyword)): ?>
                <a class="btn" href="dashboard.php" style="background:#6c757d; padding:10px 14px;">Reset</a>
            <?php endif; ?>
        </form>
        <div class="doctors">
                <?php if ($doctors && $doctors->num_rows > 0): ?>
                    <?php while ($d = $doctors->fetch_assoc()): ?>
                <div class="doc">
                    <div style="display:flex; gap:12px; align-items:center;">
                        <img src="<?= $d['foto'] ? 'uploads/foto_dokter/'.$d['foto'] : 'https://via.placeholder.com/64?text=Dr' ?>" alt="Foto Dokter">
                        <div class="meta">
                            <h4><?= htmlspecialchars($d['nama']) ?></h4>
                            <p><?= htmlspecialchars($d['nama_spesialisasi'] ?? 'Umum') ?></p>
                        </div>
                    </div>
                    <a class="btn alt" href="#form" onclick="setDokter(<?= (int)$d['id'] ?>)">Pesan</a>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p style="grid-column: 1 / -1; text-align: center; color: #666;">Tidak ada dokter yang ditemukan dengan kriteria tersebut.</p>
            <?php endif; ?>
        </div>
    </div>

    <div style="height:16px"></div>

    <div class="panel">
        <h2>Janji Mendatang <a href="riwayat_janji.php" style="float:right; font-size:14px; text-decoration:none;">Lihat Riwayat &raquo;</a></h2>

        <?php if ($upcoming->num_rows > 0): ?>
        <table>
            <tr><th>#</th><th>Dokter</th><th>Waktu</th><th>Status</th></tr>
            <?php $i=1; while($r=$upcoming->fetch_assoc()): ?>
            <tr>
                <td><?= $i++ ?></td>
                <td><?= htmlspecialchars($r['nama_dokter']) ?></td>
                <td><?= date('d M Y', strtotime($r['tanggal_janji'])) ?> <?= date('H:i', strtotime($r['waktu_janji'])) ?></td>
                <td><span class="status <?= htmlspecialchars($r['status']) ?>"><?= ucfirst(htmlspecialchars($r['status'])) ?></span></td>
            </tr>
            <?php endwhile; ?>
        </table>
        <?php else: ?>
            <p>Belum ada janji temu mendatang.</p>
        <?php endif; ?>
    </div>
</div>

<div class="col small">
    <div class="panel" id="form">
        <h3>Buat Janji</h3>

        <form method="POST" action="buat_janji.php" id="form-janji-dashboard">
            <label for="dokter_id">Dokter</label>
            <select name="dokter_id" id="dokter_id" required>
                <option value="">-- Pilih Dokter --</option>
                <?php
                // Reset pointer hasil query $doctors ke awal untuk mengisi dropdown
                // Catatan: Karena $doctors mungkin sudah difilter/search, ini mungkin hanya berisi subset.
                // Jika ingin semua dokter, query ulang. Untuk saat ini, kita akan query ulang spesifik:
                $all_doctors_for_form = $koneksi->query("SELECT id, nama FROM dokter ORDER BY nama ASC");
                while($row = $all_doctors_for_form->fetch_assoc()):
                ?>
                    <option value="<?= $row['id'] ?>"><?= htmlspecialchars($row['nama']) ?></option>
                <?php endwhile; ?>
            </select>

            <label for="tanggal_janji">Tanggal</label>
            <input type="date" name="tanggal_janji" required min="<?= date('Y-m-d') ?>">

            <label for="waktu_janji">Waktu</label>
            <input type="time" name="waktu_janji" required>

            <label for="keluhan">Keluhan</label>
            <textarea name="keluhan" required></textarea>

            <button class="btn" type="submit">Ajukan Janji</button>
        </form>
    </div>
</div>

</div>
</div>

<script>
/**
 * Fungsi ini digunakan oleh tombol 'Pesan' di Daftar Dokter.
 * Ia akan mengisi nilai <select> dokter di form 'Buat Janji' 
 * dengan ID dokter yang dipilih dan melakukan scroll.
 */
function setDokter(id) {
    document.getElementById('dokter_id').value = id;
    
    // Opsional: scroll ke formulir agar user bisa langsung mengisi detail janji
    document.getElementById('form').scrollIntoView({ behavior: 'smooth', block: 'start' });
}
</script>

<!-- Modal Konfirmasi (Dashboard) -->
<div id="confirmModalDashboard" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.4);align-items:center;justify-content:center;">
    <div style="background:#fff;padding:18px;border-radius:10px;max-width:560px;margin:0 auto;">
        <h3>Konfirmasi Janji</h3>
        <div id="confirmDetailsDashboard" style="margin:12px 0;color:#333"></div>
        <div style="text-align:right">
            <button id="cancelConfirmDashboard" style="margin-right:8px;padding:8px 12px;border-radius:8px;border:0;background:#6c757d;color:#fff">Batal</button>
            <button id="okConfirmDashboard" style="padding:8px 12px;border-radius:8px;border:0;background:#28a745;color:#fff">Kirim</button>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function(){
    const form = document.getElementById('form-janji-dashboard');
    if (!form) return;
    const modal = document.getElementById('confirmModalDashboard');
    const details = document.getElementById('confirmDetailsDashboard');
    const ok = document.getElementById('okConfirmDashboard');
    const cancel = document.getElementById('cancelConfirmDashboard');

    function validate(dokterId, tanggal, waktu, keluhan) {
        if (!dokterId || !tanggal || !waktu || !keluhan) return 'Lengkapi semua field.';
        const now = new Date();
        const sel = new Date(tanggal + 'T' + waktu);
        if (isNaN(sel.getTime())) return 'Format tanggal/waktu tidak valid.';
        const minAllowed = new Date(Date.now() + 30 * 60 * 1000); // 30 menit buffer
        if (sel < minAllowed) return 'Pilih waktu minimal 30 menit dari sekarang.';
        return '';
    }

    form.addEventListener('submit', function(e){
        e.preventDefault();
        const dokterId = form.querySelector('[name="dokter_id"]').value;
        const tanggal = form.querySelector('[name="tanggal_janji"]').value;
        const waktu = form.querySelector('[name="waktu_janji"]').value;
        const keluhan = form.querySelector('[name="keluhan"]').value.trim();

        const err = validate(dokterId, tanggal, waktu, keluhan);
        if (err) { alert(err); return; }

        // Server-side validation via AJAX to dashboard.php
        const fd = new FormData();
        fd.append('validate_booking', '1');
        fd.append('dokter_id', dokterId);
        fd.append('tanggal_janji', tanggal);
        fd.append('waktu_janji', waktu);
        fd.append('keluhan', keluhan);

        fetch(window.location.pathname, { method: 'POST', body: fd })
            .then(r => r.json())
            .then(data => {
                if (!data.success) {
                    alert(data.message || 'Validasi server gagal.');
                    return;
                }

                const dokterText = form.querySelector('[name="dokter_id"]').selectedOptions[0].text;
                details.innerHTML = `<p><strong>Dokter:</strong> ` + dokterText + `</p>` +
                                    `<p><strong>Waktu:</strong> ` + tanggal + ' ' + waktu + `</p>` +
                                    `<p><strong>Keluhan:</strong> ` + (keluhan.length>150? keluhan.substr(0,150)+'...': keluhan) + `</p>`;
                modal.style.display = 'flex';
            })
            .catch(err => { console.error(err); alert('Terjadi kesalahan saat validasi server.'); });
    });

    cancel.addEventListener('click', function(){ modal.style.display = 'none'; });
    ok.addEventListener('click', function(){ modal.style.display = 'none'; form.submit(); });
});
</script>

</body>
</html>