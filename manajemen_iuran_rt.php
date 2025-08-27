<?php 
require_once 'header.php'; 

// Proteksi Halaman: Pastikan yang akses adalah RT
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'RT') {
    header("Location: login.php");
    exit();
}

// Ambil ID RT dari pengguna yang sedang log masuk
$id_user_rt = $_SESSION['user_id'];
$query_rt = $koneksi->query("SELECT id_rt FROM rt WHERE id_user = $id_user_rt");
$id_rt = $query_rt->fetch_assoc()['id_rt'];

// Query untuk mengambil jenis iuran yang dibuat oleh RT ini SAHAJA
$stmt = $koneksi->prepare("SELECT * FROM jenis_iuran WHERE id_rt = ? ORDER BY id_iuran DESC");
$stmt->bind_param("i", $id_rt);
$stmt->execute();
$result = $stmt->get_result();
?>

<!-- KODE SIDEBAR -->
<div class="d-flex flex-column flex-shrink-0 p-3 text-white bg-dark" style="width: 280px; min-height: 100vh;">
    <!-- ... (kode sidebar Anda sama seperti sebelumnya) ... -->
    <ul class="nav nav-pills flex-column mb-auto">
        <li class="nav-item">
            <a href="dashboard_rt.php" class="nav-link text-white">
                <i class="fas fa-users me-2"></i>Daftar Warga
            </a>
        </li>
        <li class="nav-item">
            <a href="manajemen_iuran_rt.php" class="nav-link active"> <!-- Aktif di sini -->
                <i class="fas fa-file-invoice-dollar me-2"></i>Manajemen Iuran
            </a>
        </li>
    </ul>
    <!-- ... (sisa kode sidebar) ... -->
</div>

<!-- KONTEN UTAMA HALAMAN -->
<main class="w-100 p-4" style="background-color: #f8f9fa;">
    <h1 class="mb-4">Manajemen Jenis Iuran RT</h1>
    <p class="text-muted">Kelola jenis iuran khusus untuk wilayah RT anda.</p>

    <div class="d-flex justify-content-end mb-3">
        <a href="tambah_iuran_rt.php" class="btn btn-primary"><i class="fas fa-plus-circle me-2"></i>Tambah Iuran Baru</a>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-bordered table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>Nama Iuran</th>
                            <th>Nominal</th>
                            <th>Deskripsi</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result->num_rows > 0): ?>
                            <?php while($row = $result->fetch_assoc()): ?>
                                <tr>
                                    <td><?= htmlspecialchars($row['nama_iuran']); ?></td>
                                    <td>Rp <?= number_format($row['nominal']); ?></td>
                                    <td><?= htmlspecialchars($row['deskripsi'] ?? '-'); ?></td>
                                    <td>
                                        <!-- PERUBAHAN: TAMBAHKAN TOMBOL EDIT -->
                                        <a href="edit_iuran_rt.php?id=<?= $row['id_iuran']; ?>" class="btn btn-warning btn-sm" title="Edit"><i class="fas fa-edit"></i></a>
                                        <a href="hapus_iuran_rt.php?id=<?= $row['id_iuran']; ?>" class="btn btn-danger btn-sm" title="Hapus" onclick="return confirm('Anda yakin ingin menghapus iuran ini?')"><i class="fas fa-trash"></i></a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="4" class="text-center">Anda belum membuat jenis iuran khusus.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<?php 
require_once 'footer.php'; 
?>