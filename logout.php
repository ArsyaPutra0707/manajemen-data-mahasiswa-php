<?php
// ==========================================
// SISTEM OTENTIKASI (LOGOUT & SESSION DESTROY)
// File: logout.php
// ==========================================

// Memulai atau mengakses data sesi pengguna yang sedang aktif saat ini
session_start();

// --- PENGHAPUSAN JEJAK SESI (SECURITY BEST PRACTICE) ---

// session_unset(): Menghapus seluruh variabel sesi ($_SESSION) dari memori sementara
session_unset();

// session_destroy(): Menghancurkan file/token sesi secara fisik di sisi server 
// agar sesi lama tidak bisa dipakai ulang (mencegah celah keamanan Session Hijacking)
session_destroy();

// --- REDIRECTION (PENGALIHAN) ---
// Melemparkan pengguna kembali ke pintu masuk (halaman login)
header("Location: login.php");

// BEST PRACTICE: Selalu gunakan perintah 'exit' setelah fungsi 'header redirect' 
// untuk memastikan tidak ada sisa skrip PHP di bawahnya yang tereksekusi secara diam-diam.
exit;
?>