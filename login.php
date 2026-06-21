<?php
// ==========================================
// SISTEM OTENTIKASI (LOGIN)
// File: login.php
// ==========================================
session_start();

// Cek apakah user sudah login sebelumnya (Mencegah user masuk ke halaman login jika sudah punya sesi)
if (isset($_SESSION['user'])) {
    header("Location: index.php");
    exit;
}

$usersFile = 'users.json';

// --- INISIALISASI DATA USER ---
// Memastikan file database user tersedia. Jika tidak, sistem akan membuat default admin.
if (!file_exists($usersFile)) {
    $defaultUsers = [
        'arsya' => password_hash('12345', PASSWORD_DEFAULT)
    ];
    file_put_contents($usersFile, json_encode($defaultUsers, JSON_PRETTY_PRINT));
}

$error = '';

// --- PENANGANAN PROSES LOGIN ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    // Membaca data user dari database JSON
    $users = json_decode(file_get_contents($usersFile), true) ?? [];

    // --- VERIFIKASI IDENTITAS ---
    // password_verify() digunakan untuk mencocokkan password input dengan hash yang tersimpan
    // Ini adalah cara paling aman untuk otentikasi di PHP
    if (isset($users[$username]) && password_verify($password, $users[$username])) {
        // Jika sukses, buat sesi user
        $_SESSION['user'] = $username;
        header("Location: index.php");
        exit;
    } else {
        // Jika gagal, tampilkan pesan error tanpa membocorkan info sistem (Keamanan)
        $error = 'Username atau password salah!';
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Login - Manajemen Mahasiswa</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        /* Layout Login Centered */
        body { 
            background-color: #f4f6f9; 
            font-family: 'Poppins', sans-serif; 
            display: flex; align-items: center; justify-content: center;
            height: 100vh; margin: 0;
        }
        .auth-card {
            width: 100%; max-width: 400px;
            padding: 30px; border-radius: 12px;
            background: #fff; border: 1px solid #ddd;
        }
    </style>
</head>
<body>

<div class="auth-card">
    <h3 class="text-center fw-bold mb-4">Login Sistem</h3>
    
    <?php if ($error): ?>
        <div class="alert alert-danger py-2 text-center"><?= $error ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="mb-3">
            <label class="form-label text-muted">Username</label>
            <input type="text" name="username" class="form-control" required autofocus placeholder="Ketik username">
        </div>
        <div class="mb-4">
            <label class="form-label text-muted">Password</label>
            <input type="password" name="password" class="form-control" required placeholder="Ketik password">
        </div>
        <button type="submit" class="btn btn-dark w-100 fw-bold mb-3">Masuk</button>
        <div class="text-center">
            <small class="text-muted">Belum punya akun? <a href="register.php" class="text-dark fw-bold">Daftar sekarang</a></small>
        </div>
    </form>
</div>

</body>
</html>