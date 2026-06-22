<?php
/**
 * =========================================================================
 * FILE: index.php
 * SISTEM MANAJEMEN DATA MAHASISWA
 * Deskripsi: Halaman utama (Dashboard & CRUD) yang mengintegrasikan 
 * logika OOP, algoritma Sorting/Searching, dan penanganan antarmuka.
 * =========================================================================
 */

// Menjaga sesi login agar halaman tidak bisa diakses langsung via URL (Bypass Prevention)
session_start();

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

require_once 'Mahasiswa.php';

// Inisialisasi object manager utama
$app = new ManajemenMahasiswa();
$pesanError = '';
$pesanSukses = '';
$hasilPencarian = null;

// Routing sederhana untuk menentukan halaman yang sedang aktif (Dashboard / Data Mahasiswa)
$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';

// =========================================================================
// 1. PENANGANAN INPUT DATA (CRUD OPERATIONS)
// Memproses Request POST untuk Tambah, Edit, dan Hapus data.
// Menggunakan blok Try-Catch untuk menangani Exception yang dilempar dari backend.
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['tambah'])) {
            $app->tambahData(
                $_POST['nim'], $_POST['nama'], $_POST['tgl_lahir'], 
                $_POST['prodi'], $_POST['semester'], $_POST['kelas'], $_POST['email']
            );
            $pesanSukses = "Data mahasiswa berhasil ditambahkan!";
        } elseif (isset($_POST['hapus'])) {
            $app->hapusData($_POST['nim_hapus']);
            $pesanSukses = "Data berhasil dihapus!";
        } elseif (isset($_POST['edit'])) {
            $app->editData(
                $_POST['nim_lama'], $_POST['nim_baru'], $_POST['nama_baru'],
                $_POST['tgl_lahir_baru'], $_POST['prodi_baru'], $_POST['semester_baru'],
                $_POST['kelas_baru'], $_POST['email_baru']
            );
            $pesanSukses = "Data berhasil diperbarui!";
        }
    } catch (Exception $e) {
        // Menangkap dan menampilkan pesan error secara elegan tanpa merusak UI
        $pesanError = $e->getMessage();
    }
}

// =========================================================================
// 2. FITUR SEARCHING (SEQUENTIAL VS BINARY SEARCH)
// =========================================================================
if (isset($_GET['cari_nim']) && !empty($_GET['cari_nim'])) {
    $metode = $_GET['metode'] ?? 'binary'; 
    
    // Mengeksekusi algoritma pencarian sesuai pilihan user
    if ($metode === 'sequential') {
        $hasilPencarian = $app->cariSequentialNim($_GET['cari_nim']);
    } else {
        $hasilPencarian = $app->cariBinaryNim($_GET['cari_nim']);
    }
    
    if (!$hasilPencarian) $pesanError = "Data tidak ditemukan.";
}

// =========================================================================
// 3. FITUR SORTING (BUBBLE SORT & INSERTION SORT)
// =========================================================================
if (isset($_GET['sort'])) {
    if ($_GET['sort'] === 'nama') {
        $app->sortByNamaBubble(); // Mengurutkan by Nama (O(N^2))
        $pesanSukses = "Berhasil diurutkan berdasarkan Nama!";
    } elseif ($_GET['sort'] === 'nim') {
        $app->sortByNimInsertion(); // Mengurutkan by NIM
        $pesanSukses = "Berhasil diurutkan berdasarkan NIM!";
    }
}

// Mengambil seluruh data mahasiswa terbaru untuk dirender ke tabel
$daftarMahasiswa = $app->getData();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Akademik</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link rel="stylesheet" href="style.css">
    
    <style>
        .table-responsive { overflow-x: auto; }
        .form-label { font-size: 0.85rem; font-weight: 600; margin-bottom: 0.2rem; }
    </style>
</head>
<body>

<div class="wrapper">
        <div class="sidebar">
            <div class="sidebar-brand">
                <h5 class="mt-2 fw-bold lh-base">
                    Selamat Datang,<br>
                    <span class="text-secondary fs-6 text-uppercase"><?= htmlspecialchars($_SESSION['user']) ?></span>
                </h5>
            </div>

            <div class="sidebar-menu">
                <small class="text-secondary px-4 d-block mb-2 mt-3" style="font-size: 11px;">MENU NAVIGASI</small>
                
                <a href="?page=dashboard" class="<?= $page === 'dashboard' ? 'active' : '' ?>">
                    <i class="bi bi-grid-1x2"></i> Dashboard
                </a>
                <a href="?page=mahasiswa" class="<?= $page === 'mahasiswa' ? 'active' : '' ?>">
                    <i class="bi bi-people"></i> Data Mahasiswa
                </a>
            </div>
        </div>

        <div class="main-content">
            
            <div class="d-flex justify-content-end align-items-center mb-4 pb-3 border-bottom">
                <div class="dropdown">
                    <button class="btn btn-outline-secondary dropdown-toggle d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-person-circle fs-5"></i>
                        <span class="fw-bold text-uppercase" style="font-size: 14px;">
                            <?= htmlspecialchars($_SESSION['user']) ?>
                        </span>
                    </button>
                    
                    <ul class="dropdown-menu dropdown-menu-end mt-2">
                        <li><a class="dropdown-item py-2 fw-bold" href="#"><i class="bi bi-person me-2"></i> Data Pribadi</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item py-2 text-danger fw-bold" href="#" data-bs-toggle="modal" data-bs-target="#logoutModal">
                            <i class="bi bi-box-arrow-right me-2"></i> LOGOUT
                        </a></li>
                    </ul>
                </div>
            </div>

        <?php if ($page === 'dashboard'): 
            // =========================================================================
            // DATA AGGREGATION UTILITY (DASHBOARD)
            // Menghitung jumlah Prodi dan Kelas unik tanpa query database ganda
            // =========================================================================
            $listProdi = [];
            $listKelas = [];
            foreach ($daftarMahasiswa as $mhs) {
                if ($mhs->getProdi()) $listProdi[] = strtoupper(trim($mhs->getProdi()));
                if ($mhs->getKelas()) $listKelas[] = strtoupper(trim($mhs->getKelas()));
            }
            // array_unique digunakan agar nilai duplikat tidak dihitung
            $totalProdi = count(array_unique($listProdi));
            $totalKelas = count(array_unique($listKelas));
        ?>

        <p class="text-secondary fw-bold mb-0" style="font-size: 12px; letter-spacing: 1.5px; text-transform: uppercase;">Manajemen Data Mahasiswa</p>
        <h3 class="fw-bold mb-1 mt-1">Dashboard Academic</h3>
        
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card p-3 shadow-sm border-0 h-100">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1 fw-bold" style="font-size: 12px;">MAHASISWA AKTIF</p>
                            <h2 class="fw-bold mb-0"><?= count($daftarMahasiswa) ?></h2>
                        </div>
                        <div class="bg-dark text-white rounded p-2 d-flex align-items-center justify-content-center" style="width: 45px; height: 45px;">
                            <i class="bi bi-people fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card p-3 shadow-sm border-0 h-100">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1 fw-bold" style="font-size: 12px;">PROGRAM STUDI</p>
                            <h2 class="fw-bold mb-0"><?= $totalProdi ?></h2>
                        </div>
                        <div class="bg-secondary text-white rounded p-2 d-flex align-items-center justify-content-center" style="width: 45px; height: 45px;">
                            <i class="bi bi-journal-bookmark fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card p-3 shadow-sm border-0 h-100">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1 fw-bold" style="font-size: 12px;">KELAS TERDAFTAR</p>
                            <h2 class="fw-bold mb-0"><?= $totalKelas ?></h2>
                        </div>
                        <div class="bg-light text-dark border rounded p-2 d-flex align-items-center justify-content-center" style="width: 45px; height: 45px;">
                            <i class="bi bi-buildings fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="p-4 card shadow-sm border-0">
            <h5 class="text-dark fw-bold">Selamat datang, <?= htmlspecialchars(ucfirst($_SESSION['user'])) ?>!</h5>
            <p class="text-muted mb-0">Klik menu <b>Data Mahasiswa</b> di sebelah kiri untuk mengelola data operasional kampus.</p>
        </div>

        <?php elseif ($page === 'mahasiswa'): ?>
        
        <h3 class="fw-bold mb-1">Data Mahasiswa</h3>
        <p class="text-muted mb-4">Kelola data Mahasiswa</p>

        <?php if ($pesanError): ?><div class="alert alert-danger"><?= htmlspecialchars($pesanError) ?></div><?php endif; ?>
        <?php if ($pesanSukses): ?><div class="alert alert-success"><?= htmlspecialchars($pesanSukses) ?></div><?php endif; ?>

        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        
                        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-3">
                            <div class="d-flex align-items-center gap-3">
                                <h5 class="card-title fw-bold m-0">Daftar Mahasiswa</h5>
                                <form method="GET" action="index.php" class="m-0 d-flex gap-2">
                                    <input type="hidden" name="page" value="mahasiswa">
                                    <div class="input-group input-group-sm">
                                        <input type="text" name="cari_nim" class="form-control" style="min-width: 220px;" placeholder="Cari NIM (12 Angka/digit)" value="<?= htmlspecialchars($_GET['cari_nim'] ?? '') ?>">
                                        
                                        <select name="metode" class="form-select">
                                            <option value="binary" <?= (($_GET['metode'] ?? '') === 'binary') ? 'selected' : '' ?>>Binary</option>
                                            <option value="sequential" <?= (($_GET['metode'] ?? '') === 'sequential') ? 'selected' : '' ?>>Linear</option>
                                        </select>
                                        
                                        <button class="btn btn-dark" type="submit"><i class="bi bi-search"></i></button>
                                    </div>
                                </form>
                            </div>
                            
                            <div class="d-flex gap-1 flex-wrap">
                                <button type="button" class="btn btn-sm btn-dark fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#tambahModal">
                                    <i class="bi bi-plus-lg me-1"></i> Tambah
                                </button>
                                <a href="?page=mahasiswa&sort=nim" class="btn btn-sm btn-outline-secondary">Sort NIM</a>
                                <a href="?page=mahasiswa&sort=nama" class="btn btn-sm btn-outline-secondary">Sort Nama</a>
                                <a href="?page=mahasiswa" class="btn btn-sm btn-outline-danger">Reset</a>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-bordered table-hover align-middle" style="font-size: 0.9rem;">
                                <thead class="table-light">
                                    <tr>
                                        <th>NIM</th>
                                        <th>Nama</th>
                                        <th>Tgl Lahir</th>
                                        <th>Prodi</th>
                                        <th>Smt</th>
                                        <th>Kelas</th>
                                        <th>Email</th>
                                        <th style="min-width: 120px;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (isset($_GET['cari_nim']) && !empty($_GET['cari_nim']) && !$hasilPencarian): ?>
                                        <tr><td colspan="8" class="text-center py-5 text-danger fw-bold"><i class="bi bi-search me-2"></i>Data dengan NIM "<?= htmlspecialchars($_GET['cari_nim']) ?>" tidak ditemukan.</td></tr>
                                    <?php elseif ($hasilPencarian): ?>
                                        <tr class="table-warning">
                                            <td><?= htmlspecialchars($hasilPencarian->getNim()) ?></td>
                                            <td class="fw-bold"><?= htmlspecialchars(ucwords(strtolower($hasilPencarian->getNama()))) ?></td>
                                            <td><?= htmlspecialchars($hasilPencarian->getTanggalLahir()) ?></td>
                                            <td><?= htmlspecialchars($hasilPencarian->getProdi()) ?></td>
                                            <td><?= htmlspecialchars($hasilPencarian->getSemester()) ?></td>
                                            <td><?= htmlspecialchars($hasilPencarian->getKelas()) ?></td>
                                            <td><?= htmlspecialchars($hasilPencarian->getEmail()) ?></td>
                                            <td>
                                                <button type="button" class="btn btn-sm btn-outline-dark" data-bs-toggle="modal" data-bs-target="#editModalCari<?= htmlspecialchars($hasilPencarian->getNim()) ?>">Edit</button>
                                                
                                                <form method="POST" action="?page=mahasiswa" style="display:inline;">
                                                    <input type="hidden" name="nim_hapus" value="<?= htmlspecialchars($hasilPencarian->getNim()) ?>">
                                                    <button type="submit" name="hapus" class="btn btn-sm btn-outline-danger" onclick="return confirm('Yakin ingin menghapus?')">Hapus</button>
                                                </form>

                                                <div class="modal fade" id="editModalCari<?= htmlspecialchars($hasilPencarian->getNim()) ?>" tabindex="-1">
                                                    <div class="modal-dialog">
                                                        <div class="modal-content">
                                                            <form method="POST" action="?page=mahasiswa">
                                                                <div class="modal-header">
                                                                    <h5 class="modal-title fw-bold">Edit Mahasiswa</h5>
                                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                                </div>
                                                                <div class="modal-body text-start bg-white">
                                                                    <input type="hidden" name="nim_lama" value="<?= htmlspecialchars($hasilPencarian->getNim()) ?>">
                                                                    
                                                                    <div class="mb-3">
                                                                        <label class="form-label text-muted">NIM</label>
                                                                        <input type="text" name="nim_baru" class="form-control" value="<?= htmlspecialchars($hasilPencarian->getNim()) ?>" required maxlength="12">
                                                                    </div>
                                                                    <div class="mb-3">
                                                                        <label class="form-label text-muted">Nama Lengkap</label>
                                                                        <input type="text" name="nama_baru" class="form-control" value="<?= htmlspecialchars($hasilPencarian->getNama()) ?>" required>
                                                                    </div>
                                                                    <div class="mb-3">
                                                                        <label class="form-label text-muted">Tanggal Lahir</label>
                                                                        <input type="date" name="tgl_lahir_baru" class="form-control" value="<?= htmlspecialchars($hasilPencarian->getTanggalLahir() ?? '') ?>" required>
                                                                    </div>
                                                                    <div class="mb-3">
                                                                        <label class="form-label text-muted">Program Studi</label>
                                                                        <input type="text" name="prodi_baru" class="form-control" value="<?= htmlspecialchars($hasilPencarian->getProdi() ?? '') ?>" required>
                                                                    </div>
                                                                    <div class="row">
                                                                        <div class="col-6 mb-3">
                                                                            <label class="form-label text-muted">Semester</label>
                                                                            <input type="number" name="semester_baru" class="form-control" value="<?= htmlspecialchars($hasilPencarian->getSemester() ?? '') ?>" required min="1" max="14">
                                                                        </div>
                                                                        <div class="col-6 mb-3">
                                                                            <label class="form-label text-muted">Kelas</label>
                                                                            <input type="text" name="kelas_baru" class="form-control" value="<?= htmlspecialchars($hasilPencarian->getKelas() ?? '') ?>" required>
                                                                        </div>
                                                                    </div>
                                                                    <div class="mb-3">
                                                                        <label class="form-label text-muted">Email</label>
                                                                        <input type="email" name="email_baru" class="form-control" value="<?= htmlspecialchars($hasilPencarian->getEmail() ?? '') ?>" required>
                                                                    </div>

                                                                </div>
                                                                <div class="modal-footer">
                                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                                                    <button type="submit" name="edit" class="btn btn-dark">Simpan Perubahan</button>
                                                                </div>
                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php elseif (empty($daftarMahasiswa)): ?>
                                        <tr><td colspan="8" class="text-center py-4 text-muted">Belum ada data mahasiswa.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($daftarMahasiswa as $mhs): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($mhs->getNim()) ?></td>
                                            <td class="fw-bold"><?= htmlspecialchars(ucwords(strtolower($mhs->getNama()))) ?></td>
                                            <td><?= htmlspecialchars($mhs->getTanggalLahir() ?? '-') ?></td>
                                            <td><?= htmlspecialchars($mhs->getProdi() ?? '-') ?></td>
                                            <td><?= htmlspecialchars($mhs->getSemester() ?? '-') ?></td>
                                            <td><?= htmlspecialchars($mhs->getKelas() ?? '-') ?></td>
                                            <td><?= htmlspecialchars($mhs->getEmail() ?? '-') ?></td>
                                            <td>
                                                <button type="button" class="btn btn-sm btn-outline-dark" data-bs-toggle="modal" data-bs-target="#editModal<?= htmlspecialchars($mhs->getNim()) ?>">Edit</button>
                                                
                                                <form method="POST" action="?page=mahasiswa" style="display:inline;">
                                                    <input type="hidden" name="nim_hapus" value="<?= htmlspecialchars($mhs->getNim()) ?>">
                                                    <button type="submit" name="hapus" class="btn btn-sm btn-outline-danger" onclick="return confirm('Yakin ingin menghapus?')">Hapus</button>
                                                </form>

                                                <div class="modal fade" id="editModal<?= htmlspecialchars($mhs->getNim()) ?>" tabindex="-1">
                                                    <div class="modal-dialog">
                                                        <div class="modal-content">
                                                            <form method="POST" action="?page=mahasiswa">
                                                                <div class="modal-header">
                                                                    <h5 class="modal-title fw-bold">Edit Mahasiswa</h5>
                                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                                </div>
                                                                <div class="modal-body text-start">
                                                                    <input type="hidden" name="nim_lama" value="<?= htmlspecialchars($mhs->getNim()) ?>">
                                                                    
                                                                    <div class="mb-3">
                                                                        <label class="form-label text-muted">NIM</label>
                                                                        <input type="text" name="nim_baru" class="form-control" value="<?= htmlspecialchars($mhs->getNim()) ?>" required maxlength="12">
                                                                    </div>
                                                                    <div class="mb-3">
                                                                        <label class="form-label text-muted">Nama Lengkap</label>
                                                                        <input type="text" name="nama_baru" class="form-control" value="<?= htmlspecialchars($mhs->getNama()) ?>" required>
                                                                    </div>
                                                                    <div class="mb-3">
                                                                        <label class="form-label text-muted">Tanggal Lahir</label>
                                                                        <input type="date" name="tgl_lahir_baru" class="form-control" value="<?= htmlspecialchars($mhs->getTanggalLahir() ?? '') ?>" required>
                                                                    </div>
                                                                    <div class="mb-3">
                                                                        <label class="form-label text-muted">Program Studi</label>
                                                                        <input type="text" name="prodi_baru" class="form-control" value="<?= htmlspecialchars($mhs->getProdi() ?? '') ?>" required>
                                                                    </div>
                                                                    <div class="row">
                                                                        <div class="col-6 mb-3">
                                                                            <label class="form-label text-muted">Semester</label>
                                                                            <input type="number" name="semester_baru" class="form-control" value="<?= htmlspecialchars($mhs->getSemester() ?? '') ?>" required min="1" max="14">
                                                                        </div>
                                                                        <div class="col-6 mb-3">
                                                                            <label class="form-label text-muted">Kelas</label>
                                                                            <input type="text" name="kelas_baru" class="form-control" value="<?= htmlspecialchars($mhs->getKelas() ?? '') ?>" required>
                                                                        </div>
                                                                    </div>
                                                                    <div class="mb-3">
                                                                        <label class="form-label text-muted">Email</label>
                                                                        <input type="email" name="email_baru" class="form-control" value="<?= htmlspecialchars($mhs->getEmail() ?? '') ?>" required>
                                                                    </div>

                                                                </div>
                                                                <div class="modal-footer">
                                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                                                    <button type="submit" name="edit" class="btn btn-dark">Simpan Perubahan</button>
                                                                </div>
                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

    </div>
</div>

<div class="modal fade" id="tambahModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="?page=mahasiswa">
                <div class="modal-header border-0 pb-0 mt-2">
                    <h5 class="modal-title fw-bold px-2">Tambah Data Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-start px-4">
                    <div class="mb-3 mt-2">
                        <label class="form-label text-muted">NIM</label>
                        <input type="text" name="nim" class="form-control" required placeholder="12 Digit Angka" maxlength="12">
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted">Nama Lengkap</label>
                        <input type="text" name="nama" class="form-control" required placeholder="Nama sesuai KTP">
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted">Tanggal Lahir</label>
                        <input type="date" name="tgl_lahir" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted">Program Studi</label>
                        <input type="text" name="prodi" class="form-control" required placeholder="Contoh: Teknik Informatika">
                    </div>
                    <div class="row">
                        <div class="col-6 mb-3">
                            <label class="form-label text-muted">Semester</label>
                            <input type="number" name="semester" class="form-control" required placeholder="Cth: 3" min="1" max="14">
                        </div>
                        <div class="col-6 mb-3">
                            <label class="form-label text-muted">Kelas</label>
                            <input type="text" name="kelas" class="form-control" required placeholder="Cth: 03TPLE005">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted">Email</label>
                        <input type="email" name="email" class="form-control" required placeholder="mhs@contoh.com">
                    </div>
                </div>
                <div class="modal-footer border-0 px-4 pb-4">
                    <button type="button" class="btn btn-light fw-bold" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="tambah" class="btn btn-dark fw-bold px-4">Simpan Mahasiswa</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="logoutModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-0 pb-0">
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center pb-4 px-4">
                <i class="bi bi-exclamation-circle text-dark mb-3 d-block" style="font-size: 4rem;"></i>
                <h4 class="fw-bold mb-3">Yakin mau keluar?</h4>
                <p class="text-muted mb-4">Anda harus login kembali untuk masuk ke sistem.</p>
                <div class="d-flex justify-content-center gap-3">
                    <button type="button" class="btn btn-outline-secondary px-4 py-2" data-bs-dismiss="modal">Batal</button>
                    <a href="logout.php" class="btn btn-dark px-4 py-2">Ya, Keluar</a>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>