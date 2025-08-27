<?php
// Selalu mulai session di paling atas
session_start();
// Panggil file konfigurasi
require_once 'includes/config.php';

// Proteksi Halaman: Cek apakah pengguna sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Proteksi Halaman: Hanya Warga yang boleh mengakses halaman ini
if ($_SESSION['role'] !== 'Warga') {
    // Jika bukan warga, tendang ke halaman login (atau halaman lain yang sesuai)
    header("Location: login.php");
    exit();
}

// --- LOGIKA UNTUK MENGAMBIL DATA KHUSUS WARGA INI ---

// Ambil ID warga dari user yang sedang login
$id_user_warga = $_SESSION['user_id'];
$query_id_warga = $koneksi->query("SELECT id_warga FROM warga WHERE id_user = $id_user_warga")->fetch_assoc();
$id_warga = $query_id_warga['id_warga'];

$bulan_ini = date('m');
$tahun_ini = date('Y');

// 1. Query untuk mengambil TAGIHAN YANG BELUM DIBAYAR bulan ini
$sql_tagihan = "SELECT * FROM jenis_iuran ji 
                WHERE NOT EXISTS (
                    SELECT 1 FROM pembayaran p 
                    WHERE p.id_iuran = ji.id_iuran 
                    AND p.id_warga = ? 
                    AND p.periode_bulan = ? 
                    AND p.periode_tahun = ?
                )";
$stmt_tagihan = $koneksi->prepare($sql_tagihan);
$stmt_tagihan->bind_param("iii", $id_warga, $bulan_ini, $tahun_ini);
$stmt_tagihan->execute();
$daftar_tagihan = $stmt_tagihan->get_result();
$total_tagihan = 0;

// 2. Query untuk mengambil RIWAYAT PEMBAYARAN
$sql_riwayat = "SELECT p.tanggal_bayar, ji.nama_iuran, p.periode_bulan, p.periode_tahun, p.jumlah_bayar 
                FROM pembayaran p
                JOIN jenis_iuran ji ON p.id_iuran = ji.id_iuran
                WHERE p.id_warga = ? 
                ORDER BY p.tanggal_bayar DESC";
$stmt_riwayat = $koneksi->prepare($sql_riwayat);
$stmt_riwayat->bind_param("i", $id_warga);
$stmt_riwayat->execute();
$riwayat_pembayaran = $stmt_riwayat->get_result();

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Warga - SIM Iuran</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Hubungkan ke CSS Anda jika ada -->
    <link rel="stylesheet" href="assets/css/style.css"> 
</head>
<body>
<div class="d-flex">
    
    <!-- ======================================================================= -->
    <!-- BAGIAN SIDEBAR                                                          -->
    <!-- ======================================================================= -->
    <div class="d-flex flex-column flex-shrink-0 p-3 text-white bg-dark" style="width: 280px; min-height: 100vh;">
        <a href="dashboard_warga.php" class="d-flex align-items-center mb-3 text-white text-decoration-none">
            <i class="fas fa-hand-holding-usd me-2 fs-4"></i>
            <span class="fs-4">SIM IURAN</span>
        </a>
        <hr>
        <ul class="nav nav-pills flex-column mb-auto">
            <li class="nav-item mb-2">
                <a href="dashboard_warga.php" class="nav-link active">
                    <i class="fas fa-home fa-fw me-2"></i>Dashboard
                </a>
            </li>
            <!-- Anda bisa menambahkan link ke halaman edit profil di sini nanti -->
        </ul>
        <hr>
        <div class="dropdown">
            <a href="#" class="d-flex align-items-center text-white text-decoration-none dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                <img src="https://ui-avatars.com/api/?name=<?= urlencode($_SESSION['nama_lengkap']) ?>&background=random&color=fff" alt="" width="32" height="32" class="rounded-circle me-2">
                <strong><?= htmlspecialchars($_SESSION['nama_lengkap']) ?></strong>
            </a>
            <ul class="dropdown-menu dropdown-menu-dark text-small shadow" aria-labelledby="dropdownUser1">
                <li><a class="dropdown-item" href="#">Edit Profil</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="logout.php">Logout</a></li>
            </ul>
        </div>
    </div>

    <!-- ======================================================================= -->
    <!-- KONTEN UTAMA HALAMAN                                                    -->
    <!-- ======================================================================= -->
    <main class="w-100 p-4" style="background-color: #f8f9fa;">
        <h1 class="mb-4">Dashboard Warga</h1>
        <p class="text-muted">Selamat datang, <?= htmlspecialchars($_SESSION['nama_lengkap']) ?>!</p>

        <!-- BAGIAN TAGIHAN BULAN INI -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-danger text-white">
                <h5 class="mb-0"><i class="fas fa-file-invoice-dollar me-2"></i>Tagihan Anda untuk Bulan <?= date('F Y') ?></h5>
            </div>
            <div class="card-body">
                <?php if ($daftar_tagihan->num_rows > 0): ?>
                    <ul class="list-group list-group-flush">
                        <?php while($tagihan = $daftar_tagihan->fetch_assoc()): ?>
                        <?php $total_tagihan += $tagihan['nominal']; ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <?= htmlspecialchars($tagihan['nama_iuran']) ?>
                            <span class="badge bg-danger rounded-pill fs-6">Rp <?= number_format($tagihan['nominal']) ?></span>
                        </li>
                        <?php endwhile; ?>
                    </ul>
                <?php else: ?>
                    <div class="alert alert-success text-center border-0">
                        <i class="fas fa-check-circle fa-2x mb-2 text-success"></i><br>
                        <h5 class="alert-heading">Lunas!</h5>
                        <p class="mb-0">Semua tagihan untuk bulan ini sudah terbayarkan. Terima kasih!</p>
                    </div>
                <?php endif; ?>
            </div>
            <?php if ($total_tagihan > 0): ?>
            <div class="card-footer bg-light">
                <div class="d-flex justify-content-between fw-bold fs-5">
                    <span>Total Tagihan:</span>
                    <span>Rp <?= number_format($total_tagihan) ?></span>
                </div>
                <small class="d-block text-center mt-2 text-muted">Silakan lakukan pembayaran ke Bendahara RT Anda.</small>
            </div>
            <?php endif; ?>
        </div>

        <!-- BAGIAN RIWAYAT PEMBAYARAN -->
        <div class="card shadow-sm">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-history me-2"></i>Riwayat Pembayaran Anda</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Tanggal Bayar</th>
                                <th>Jenis Iuran</th>
                                <th>Periode</th>
                                <th class="text-end">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($riwayat_pembayaran->num_rows > 0): ?>
                                <?php while($row = $riwayat_pembayaran->fetch_assoc()): ?>
                                <tr>
                                    <td><?= date('d M Y, H:i', strtotime($row['tanggal_bayar'])) ?></td>
                                    <td><?= htmlspecialchars($row['nama_iuran']) ?></td>
                                    <td><?= date('F Y', mktime(0, 0, 0, $row['periode_bulan'], 1, $row['periode_tahun'])) ?></td>
                                    <td class="text-end">Rp <?= number_format($row['jumlah_bayar']) ?></td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="4" class="text-center text-muted py-4">Anda belum memiliki riwayat pembayaran.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
