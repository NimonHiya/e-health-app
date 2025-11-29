<?php
// login.php
// Memuat loader otentikasi. Karena ini halaman publik, loader hanya akan
// memulai sesi dan tidak akan memaksa redirect.
require __DIR__ . '/loader.php';
include __DIR__ . '/config/koneksi.php';

$error = '';
if (isset($_POST['login'])) {
    $email = $koneksi->real_escape_string($_POST['email']);
    $password = $_POST['password'];

    $query = $koneksi->query("SELECT * FROM users WHERE email = '$email'");
    
    if ($query->num_rows === 1) {
        $user = $query->fetch_assoc();
        
        if (password_verify($password, $user['password'])) {
            // Regenerate session id on successful login to prevent fixation
            if (function_exists('session_regenerate_id')) {
                session_regenerate_id(true);
            }
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_nama'] = $user['nama'];
            $_SESSION['user_role'] = $user['role'];
            
            // Cek apakah ada redirect URL yang tersimpan dari loader
            $redirect_url = 'index.php';
            if (isset($_GET['redirect']) && $_GET['redirect'] !== '') {
                 $redirect_url = urldecode($_GET['redirect']);
            } 

            // Redirect berdasarkan role atau redirect URL yang diminta
            if ($user['role'] === 'admin') {
                // Admin selalu diarahkan ke dashboard admin
                header('Location: admin/index.php');
            } else {
                // User diarahkan ke halaman yang diminta atau index.php
                 header('Location: dashboard.php');
            }
            exit;
        } else {
            $error = "Email atau password salah.";
        }
    } else {
        $error = "Email atau password salah.";
    }
}

$success_message = $_SESSION['success_message'] ?? '';
unset($_SESSION['success_message']); 
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <title>Login</title>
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

        /* Tombol Kembali ke Beranda */
        .home-link {
            display: inline-block;
            margin-bottom: 20px;
            text-decoration: none;
            color: #007bff;
            font-weight: 500;
            font-size: 0.9em;
        }
        .home-link:hover {
            text-decoration: underline;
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
            background: #007bff;
            color: #fff;
            font-weight: 600;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            margin-top: 10px;
            transition: 0.2s;
        }

        button:hover {
            background: #0056b3;
        }

        .msg-success {
            background: #d7ffd7;
            padding: 12px;
            border-left: 5px solid #28a745;
            margin-bottom: 15px;
            border-radius: 4px;
            font-weight: 600;
        }

        .msg-error {
            background: #ffd7d7;
            padding: 12px;
            border-left: 5px solid #ff3b3b;
            margin-bottom: 15px;
            border-radius: 4px;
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

        <h2>Login E-Health</h2>
        

        

        <?php if ($success_message): ?>
            <div class="msg-success"><?= $success_message ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="msg-error"><?= $error ?></div>
        <?php endif; ?>

        <form method="POST">
            <input type="email" name="email" placeholder="Email" required>
            <input type="password" name="password" placeholder="Password" required>

            <button type="submit" name="login">Masuk</button>
        </form>

        

        <p style="margin-top: 15px;">Belum punya akun? <a href="register.php">Daftar di sini</a></p>

        <a href="index.php" class="home-link">← Kembali ke Beranda</a>
    </div>

</body>

</html>