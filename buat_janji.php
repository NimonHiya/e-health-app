<?php
require_once __DIR__ . '/loader.php';
include __DIR__ . '/config/koneksi.php';

require_role('user');

$user_id = (int)($_SESSION['user_id'] ?? 0);
$message = '';

// Jika form disubmit, proses penyimpanan
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dokter_id = (int)($_POST['dokter_id'] ?? 0);
    $tanggal = $_POST['tanggal_janji'] ?? '';
    $waktu = $_POST['waktu_janji'] ?? '';
    $keluhan = trim($_POST['keluhan'] ?? '');
    // Basic required fields
    if ($dokter_id <= 0 || !$tanggal || !$waktu || !$keluhan) {
        $message = 'Lengkapi semua field.';
    } else {
        // Validate dokter exists
        $chk = $koneksi->prepare("SELECT id FROM dokter WHERE id = ? LIMIT 1");
        if ($chk) {
            $chk->bind_param('i', $dokter_id);
            $chk->execute();
            $res = $chk->get_result();
            if ($res->num_rows === 0) {
                $message = 'Dokter tidak ditemukan.';
                $chk->close();
            } else {
                $chk->close();

                // Validate date/time server-side (no past selection + buffer 30 minutes)
                $dt_str = $tanggal . ' ' . $waktu;
                $dt = DateTime::createFromFormat('Y-m-d H:i', $dt_str);
                $now = new DateTime('now');
                $minAllowed = (new DateTime('now'))->add(new DateInterval('PT30M')); // minimal 30 menit dari sekarang
                if (!$dt) {
                    $message = 'Format tanggal/waktu tidak valid.';
                } elseif ($dt < $now) {
                    $message = 'Tanggal/waktu tidak boleh di masa lalu.';
                } elseif ($dt < $minAllowed) {
                    $message = 'Pilih waktu minimal 30 menit dari sekarang.';
                } else {
                    // Insert
                    // Double-booking check: pastikan tidak ada janji lain pada dokter yang sama pada slot ini
                    $chk2 = $koneksi->prepare("SELECT id FROM janji_temu WHERE dokter_id = ? AND tanggal_janji = ? AND waktu_janji = ? AND status IN ('pending','diterima') LIMIT 1");
                    if ($chk2) {
                        $chk2->bind_param('iss', $dokter_id, $tanggal, $waktu);
                        $chk2->execute();
                        $res2 = $chk2->get_result();
                        if ($res2 && $res2->num_rows > 0) {
                            $message = 'Waktu tersebut sudah dipesan untuk dokter ini. Silakan pilih waktu lain.';
                            $chk2->close();
                            // skip insert
                        } else {
                            $chk2->close();

                            $stmt = $koneksi->prepare("INSERT INTO janji_temu (user_id, dokter_id, tanggal_janji, waktu_janji, keluhan, status, created_at) VALUES (?,?,?,?,?,'pending', NOW())");
                            if ($stmt) {
                                $stmt->bind_param('iisss', $user_id, $dokter_id, $tanggal, $waktu, $keluhan);
                                if ($stmt->execute()) {
                                    $stmt->close();
                                    header('Location: riwayat_janji.php?message=' . urlencode('Janji berhasil diajukan.'));
                                    exit;
                                } else {
                                    $message = 'Gagal menyimpan: ' . $stmt->error;
                                    $stmt->close();
                                }
                            } else {
                                $message = 'Query gagal: ' . $koneksi->error;
                            }
                        }
                    } else {
                        $message = 'Gagal memeriksa ketersediaan: ' . $koneksi->error;
                    }
                }
            }
        } else {
            $message = 'Gagal mengecek dokter: ' . $koneksi->error;
        }
    }
}

// Jika ada dokter_id di querystring, preselect
$prefill_dokter = (int)($_GET['dokter_id'] ?? 0);

$doctors = $koneksi->query("SELECT id, nama, id_spesialisasi FROM dokter ORDER BY nama ASC");

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Buat Janji - E-Health</title>
    <style>
        body{font-family:Poppins, sans-serif;background:#eef1f7;margin:0}
        .wrap{max-width:760px;margin:30px auto;padding:0 16px}
        .card{background:#fff;padding:18px;border-radius:12px;box-shadow:0 8px 24px rgba(20,30,60,0.06)}
        input,select,textarea{width:100%;padding:10px;border:1px solid #ddd;border-radius:8px;margin-top:8px}
        button{padding:10px 14px;background:#28a745;color:#fff;border-radius:8px;border:0;font-weight:700}
        .muted{color:#666}
        .msg{background:#f0fff0;border-left:4px solid #28a745;padding:10px;margin-bottom:12px}
    </style>
</head>
<body>
    <div class="wrap">
        <div class="card">
            <h2>Buat Janji Temu</h2>
            <p class="muted">Isi formulir di bawah untuk mengajukan janji temu.</p>

            <?php if ($message): ?>
                <div class="msg"><?= htmlspecialchars($message) ?></div>
            <?php endif; ?>

            <form method="POST" id="form-janji">
                <label>Dokter</label>
                <select name="dokter_id" required>
                    <option value="">-- Pilih Dokter --</option>
                    <?php while ($d = $doctors->fetch_assoc()): ?>
                        <option value="<?= (int)$d['id'] ?>" <?= $prefill_dokter === (int)$d['id'] ? 'selected' : '' ?>><?= htmlspecialchars($d['nama']) ?></option>
                    <?php endwhile; ?>
                </select>

                <label>Tanggal</label>
                <input type="date" name="tanggal_janji" required min="<?= date('Y-m-d') ?>">

                <label>Waktu</label>
                <input type="time" name="waktu_janji" required>

                <label>Keluhan</label>
                <textarea name="keluhan" required></textarea>

                <div style="margin-top:12px;text-align:right">
                    <a href="dashboard.php" style="margin-right:8px;text-decoration:none;color:#007bff">Kembali</a>
                    <button type="submit">Ajukan Janji</button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>

<!-- Modal Konfirmasi -->
<div id="confirmModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.4);align-items:center;justify-content:center;">
    <div style="background:#fff;padding:18px;border-radius:10px;max-width:560px;margin:0 auto;">
        <h3>Konfirmasi Janji</h3>
        <div id="confirmDetails" style="margin:12px 0;color:#333"></div>
        <div style="text-align:right">
            <button id="cancelConfirm" style="margin-right:8px;padding:8px 12px;border-radius:8px;border:0;background:#6c757d;color:#fff">Batal</button>
            <button id="okConfirm" style="padding:8px 12px;border-radius:8px;border:0;background:#28a745;color:#fff">Kirim</button>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function(){
    const form = document.getElementById('form-janji');
    const modal = document.getElementById('confirmModal');
    const confirmDetails = document.getElementById('confirmDetails');
    const ok = document.getElementById('okConfirm');
    const cancel = document.getElementById('cancelConfirm');

    function validateFields(dokterId, tanggal, waktu, keluhan) {
        if (!dokterId || !tanggal || !waktu || !keluhan) return 'Lengkapi semua field.';
        const now = new Date();
        const selDate = new Date(tanggal + 'T' + waktu);
        if (isNaN(selDate.getTime())) return 'Format tanggal/waktu tidak valid.';
        // minimal 30 menit dari sekarang
        const minAllowed = new Date(Date.now() + 30 * 60 * 1000);
        if (selDate < minAllowed) return 'Pilih waktu minimal 30 menit dari sekarang.';
        return '';
    }

    if (!form) return;

    form.addEventListener('submit', function(e){
        e.preventDefault();
        const dokterId = form.querySelector('[name="dokter_id"]').value;
        const tanggal = form.querySelector('[name="tanggal_janji"]').value;
        const waktu = form.querySelector('[name="waktu_janji"]').value;
        const keluhan = form.querySelector('[name="keluhan"]').value.trim();

        const err = validateFields(dokterId, tanggal, waktu, keluhan);
        if (err) {
            alert(err);
            return;
        }

        // show modal
        confirmDetails.innerHTML = `<p><strong>Dokter:</strong> ` + form.querySelector('[name="dokter_id"]').selectedOptions[0].text + `</p>`+
                                   `<p><strong>Waktu:</strong> ` + tanggal + ' ' + waktu + `</p>`+
                                   `<p><strong>Keluhan:</strong> ` + (keluhan.length>150? keluhan.substr(0,150)+'...': keluhan) + `</p>`;
        modal.style.display = 'flex';
    });

    cancel.addEventListener('click', function(){ modal.style.display = 'none'; });
    ok.addEventListener('click', function(){ modal.style.display = 'none'; form.submit(); });
});
</script>
