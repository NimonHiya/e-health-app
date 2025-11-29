<?php
require_once __DIR__ . '/loader.php';
include __DIR__ . '/config/koneksi.php';

$error = '';
if (isset($_POST['register'])) {
    $nama = $koneksi->real_escape_string($_POST['nama']);
    $email = $koneksi->real_escape_string($_POST['email']);
    $password = $_POST['password'];
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    $role = 'user';

    $check_email = $koneksi->query("SELECT id FROM users WHERE email = '$email'");
    if ($check_email->num_rows > 0) {
        $error = "Email sudah terdaftar. Silakan gunakan email lain.";
    } else {
        $query = "INSERT INTO users (nama, email, password, role) VALUES ('$nama', '$email', '$hashed_password', '$role')";
        if ($koneksi->query($query)) {
            $_SESSION['success_message'] = "Registrasi berhasil! Silakan login.";
            header('Location: login.php');
            exit;
        } else {
            $error = "Registrasi gagal: " . $koneksi->error;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <title>Daftar Akun</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <style>
        body {
            background: #eef1f7;
            margin: 0;
            display: flex;
            height: 100vh;
            align-items: center;
            justify-content: center;
            font-family: "Poppins", sans-serif;
        }

        .card {
            background: #fff;
            width: 380px;
            padding: 30px;
            border-radius: 14px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            text-align: center;
        }

        h2 {
            margin-top: 0;
            color: #333;
        }

        input {
            width: 100%;
            padding: 12px;
            margin: 12px 0;
            border-radius: 8px;
            border: 1px solid #ccc;
            font-size: 1em;
        }

        button {
            width: 100%;
            padding: 12px;
            background: #28a745;
            color: #fff;
            font-weight: 600;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            margin-top: 10px;
            transition: 0.2s;
        }

        button:hover {
            background: #1f7a34;
        }

        .msg-error {
            background: #ffd7d7;
            padding: 12px;
            border-left: 5px solid #ff3b3b;
            margin-bottom: 15px;
            font-weight: 600;
        }

        a {
            color: #007bff;
            font-weight: 600;
            text-decoration: none;
        }

        a:hover {
            color: #0056b3;
        }
    </style>
</head>

<body>

    <div class="card">

        <h2>Registrasi Akun E-Health</h2>

        <?php if ($error): ?>
            <div class="msg-error"><?= $error ?></div>
        <?php endif; ?>

        <form method="POST">
            <input type="text" name="nama" placeholder="Nama Lengkap" required>
            <input type="email" name="email" placeholder="Email" required>
            <input type="password" name="password" placeholder="Password" required>

            <button type="submit" name="register">Daftar</button>
        </form>

        <p style="margin-top: 15px;">Sudah punya akun? <a href="login.php">Login di sini</a></p>
    </div>

</body>

</html>
