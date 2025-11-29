<?php
// logout.php
require_once __DIR__ . '/loader.php';

// 1. Hapus semua variabel sesi yang terdaftar
session_unset();

// 2. Hancurkan sesi
session_destroy();

// 3. Arahkan pengguna kembali ke halaman login
header('Location: login.php');
exit;
?>