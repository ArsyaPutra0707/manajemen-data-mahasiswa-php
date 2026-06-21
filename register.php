<?php
// ==========================================
// SISTEM REGISTRASI AKUN (OTENTIKASI)
// File: register.php
// ==========================================
session_start();

$usersFile = 'users.json';
$error = '';
$success = '';

// --- INISIALISASI DATABASE USER (FALLBACK) ---
// Jika file users.json belum ada, sistem akan membuat file tersebut secara otomatis
// beserta satu akun default. Ini mencegah error saat aplikasi pertama kali dijalankan.
if (!file_exists($usersFile)) {
    $defaultUsers = [
        // BEST PRACTICE (Security): Menyimpan password dalam bentuk Hash (terenkripsi), 
        // bukan plain text.
        'arsya' => password_hash('12345', PASSWORD_DEFAULT)
    ];
    file_put_contents($usersFile, json_encode($defaultUsers, JSON_PRETTY_PRINT));
}

// --- PENANGANAN FORM REGISTRASI (POST REQUEST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Membersihkan input dari spasi berlebih di awal/akhir string (Sanitasi Input)
    $username = trim($_POST['username']); 
    $password = $_POST['password'];

    // Membaca dan mem-parsing data user yang sudah ada dari file JSON ke bentuk Array
    $users = json_decode(file_get_contents($usersFile), true) ?? [];

    // --- VALIDASI INPUT ---
    if (isset($users[$username])) {
        // Pengecekan agar tidak ada duplikasi entri (Primary Key constraint manual)
        $error = 'Username sudah terdaftar! Gunakan nama lain.';
    } elseif (strlen($username) < 3) {
        // Validasi panjang minimal karakter
        $error = 'Username minimal 3 karakter.';
    } else {
        // --- PENYIMPANAN DATA BARU ---
        // Mengenkripsi password menggunakan algoritma Bcrypt bawaan PHP
        $users[$username] = password_hash($password, PASSWORD_DEFAULT);
        
        // Menyimpan dan menimpa (overwrite) file JSON dengan data yang sudah diperbarui
        file_put_contents($usersFile, json_encode($users, JSON_PRETTY_PRINT));
        $success = 'Registrasi berhasil! Silakan login.';
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Register - Manajemen Mahasiswa</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        /* Pengaturan Layout Tengah (Centered Flexbox) */
        body { 
            background-color: #f4f6f9; 
            font-family: 'Poppins', sans-serif; 
            display: flex; align-items: center; justify-content: center;
            height: 100vh; margin: 0;
        }
        /* Styling Kotak Formulir Registrasi */
        .auth-card {
            width: 100%; max-width: 400px;
            padding: 30px; border-radius: 12px;
            background: #fff; border: 1px solid #ddd;
        }
    </style>
</head>
<body>

<div class="auth-card">
    <h3 class="text-center fw-bold mb-4">Buat Akun Baru</h3>
    
    <?php if ($error): ?>
        <div class="alert alert-danger py-2 text-center"><?= $error ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert alert-success py-2 text-center">
            <?= $success ?> <br>
            <a href="login.php" class="fw-bold text-success">Ke Halaman Login</a>
        </div>
    <?php endif; ?>

    <form method="POST">
        <div class="mb-3">
            <label class="form-label text-muted">Username</label>
            <input type="text" name="username" class="form-control" required autofocus placeholder="Contoh: budi_99">
        </div>
        <div class="mb-4">
            <label class="form-label text-muted">Password</label>
            <input type="password" name="password" class="form-control" required placeholder="Buat password">
        </div>
        <button type="submit" class="btn btn-dark w-100 fw-bold mb-3">Daftar Sekarang</button>
        <div class="text-center">
            <small class="text-muted">Sudah punya akun? <a href="login.php" class="text-dark fw-bold">Login di sini</a></small>
        </div>
    </form>
</div>

</body>
</html>