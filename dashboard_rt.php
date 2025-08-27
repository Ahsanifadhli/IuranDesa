<?php
// Panggil header yang sudah berisi session_start dan koneksi DB
require_once 'header.php';

// Proteksi halaman spesifik untuk RT
if ($_SESSION['role'] !== 'RT') {
    header("Location: login.php");
    exit();
}

// Logika untuk mengambil data RT dan Warga (tetap sama)
$id_user_rt = $_SESSION['user_id'];
$query_rt = $koneksi->query("SELECT id_rt, no_rt FROM rt WHERE id_user = $id_user_rt")->fetch_assoc();
$id_rt = $query_rt['id_rt'];
$no_rt = $query_rt['no_rt'];

$daftar_warga = $koneksi->query("SELECT u.nama_lengkap, w.id_warga, w.no_kk FROM warga w JOIN users u ON w.id_user = u.id_user WHERE w.id_rt = $id_rt AND u.is_active = 1 ORDER BY u.nama_lengkap ASC");
?>

<!-- Sidebar -->
<div class="bg-dark" id="sidebar-wrapper">
    <div class="sidebar-heading text-center py-4 text-light fs-4 fw-bold text-uppercase">
        <i class="fas fa-hand-holding-usd me-2"></i>SIM Iuran
    </div>
    <div class="list-group list-group-flush">
        <a href="dashboard_rt.php" class="list-group-item list-group-item-action active">
            <i class="fas fa-users fa-fw me-2"></i>Daftar Warga
        </a>
        <a href="manajemen_iuran_rt.php" class="list-group-item list-group-item-action">
            <i class="fas fa-file-invoice-dollar fa-fw me-2"></i>Manajemen Iuran
        </a>
        <a href="logout.php" class="list-group-item list-group-item-action">
            <i class="fas fa-sign-out-alt fa-fw me-2"></i>Logout
        </a>
    </div>
</div>
<!-- /#sidebar-wrapper -->

<!-- Konten Utama Halaman -->
<div id="page-content-wrapper">
    <nav class="navbar navbar-expand-lg navbar-light bg-light border-bottom shadow-sm">
        <div class="container-fluid">
            <!-- Tombol Hamburger -->
            <button class="btn btn-primary" id="menu-toggle"><i class="fas fa-bars"></i></button>

            <div class="ms-auto">
                <span class="navbar-text">
                    Login sebagai: <strong><?= htmlspecialchars($_SESSION['nama_lengkap']) ?></strong>
                </span>
            </div>
        </div>
    </nav>

    <main class="container-fluid p-3 p-md-4">
        <h1 class="h3 mb-1">Dashboard Ketua RT <?= htmlspecialchars($no_rt) ?></h1>
        <p class="text-muted">Kelola pembayaran iuran untuk warga di wilayah Anda.</p>

        <?php if(isset($_GET['status']) && $_GET['status'] == 'bayar_sukses'): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i>Pembayaran berhasil dicatat!
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="card shadow-sm mt-4">
            <div class="card-header"><h5 class="mb-0"><i class="fas fa-list-ul me-2"></i>Daftar Warga</h5></div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Nama Lengkap</th>
                                <th class="d-none d-md-table-cell">No. KK</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($daftar_warga->num_rows > 0): ?>
                                <?php while($warga = $daftar_warga->fetch_assoc()): ?>
                                <tr>
                                    <td><?= htmlspecialchars($warga['nama_lengkap']) ?></td>
                                    <td class="d-none d-md-table-cell"><?= htmlspecialchars($warga['no_kk']) ?></td>
                                    <td class="text-center">
                                        <a href="pembayaran_warga.php?warga_id=<?= $warga['id_warga'] ?>" class="btn btn-success btn-sm">
                                            <i class="fas fa-money-bill-wave d-none d-sm-inline-block"></i> Catat Bayar
                                        </a>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="3" class="text-center p-4 text-muted">Belum ada data warga di RT Anda.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>
</div>
<!-- /#page-content-wrapper -->

<?php require_once 'footer.php'; ?>
