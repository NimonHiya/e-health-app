<?php
// config/function_upload.php

/**
 * Fungsi untuk mengelola proses upload file foto.
 *
 * @param array $fileData Data array dari $_FILES['nama_field']
 * @param string $targetDir Direktori tempat file akan disimpan (misal: '../uploads/foto_dokter/')
 * @param string|null $oldFileName Nama file lama yang akan dihapus (opsional)
 * @return array Hasil upload: ['success' => bool, 'message' => string, 'fileName' => string|null]
 */
function uploadFile(array $fileData, string $targetDir, ?string $oldFileName = null): array
{
    // Pastikan folder target ada
    if (!is_dir($targetDir)) {
        // Coba buat direktori jika belum ada
        if (!mkdir($targetDir, 0777, true)) {
            return ['success' => false, 'message' => "Gagal membuat direktori upload: " . $targetDir, 'fileName' => null];
        }
    }

    if ($fileData['error'] !== 0) {
        // Error bukan karena ukuran atau tipe, tapi error lain (misal: file tidak dipilih)
        return ['success' => false, 'message' => "Terjadi kesalahan upload (Kode Error: {$fileData['error']}).", 'fileName' => null];
    }

    $allowedTypes = ['jpg', 'jpeg', 'png'];
    $maxSize = 5000000; // 5 MB

    $fileExtension = strtolower(pathinfo($fileData['name'], PATHINFO_EXTENSION));
    
    // 1. Validasi Ukuran File
    if ($fileData['size'] > $maxSize) {
        return ['success' => false, 'message' => "Ukuran file terlalu besar (Maksimal 5MB).", 'fileName' => null];
    }

    // 2. Validasi Tipe File
    if (!in_array($fileExtension, $allowedTypes)) {
        return ['success' => false, 'message' => "Hanya file JPG, JPEG, dan PNG yang diizinkan.", 'fileName' => null];
    }

    // 3. Generate Nama File Unik
    $fileName = uniqid('dok_', true) . '.' . $fileExtension;
    $targetFile = $targetDir . $fileName;

    // 4. Pindahkan File
    if (move_uploaded_file($fileData['tmp_name'], $targetFile)) {
        
        // 5. Hapus File Lama jika ada
        if ($oldFileName && file_exists($targetDir . $oldFileName)) {
            unlink($targetDir . $oldFileName);
        }

        return ['success' => true, 'message' => "File berhasil diupload.", 'fileName' => $fileName];
    } else {
        return ['success' => false, 'message' => "Gagal memindahkan file yang diupload.", 'fileName' => null];
    }
}
?>