<?php
require_once 'layouts/header.php';
require_once 'layouts/sidebar.php';

// Keamanan
if ($_SESSION['role'] !== 'RT') { header("Location: dashboard.php"); exit(); }

// Logika Hapus Pembayaran
if (isset($_GET['aksi']) && $_GET['aksi'] == 'hapus_bayar' && isset($_GET['id'])) {
    $id_pembayaran_hapus = (int)$_GET['id'];
    $id_user_rt = $_SESSION['user_id'];
    // Keamanan ekstra: hanya bisa hapus pembayaran yang dia catat sendiri
    $stmt_hapus = $koneksi->prepare("DELETE FROM pembayaran WHERE id_pembayaran = ? AND dicatat_oleh = ?");
    $stmt_hapus->bind_param("ii", $id_pembayaran_hapus, $id_user_rt);
    $stmt_hapus->execute();
    header("Location: riwayat_pembayaran_rt.php?status=hapus_sukses");
    exit();
}

// Logika Read: Tampilkan semua pembayaran yang DICATAT OLEH RT ini
$id_user_rt = $_SESSION['user_id'];
$stmt = $koneksi->prepare("SELECT p.id_pembayaran, p.tanggal_bayar, u.nama_lengkap, ji.nama_iuran, p.jumlah_bayar FROM pembayaran p JOIN warga w ON p.id_warga = w.id_warga JOIN users u ON w.id_user = u.id_user JOIN jenis_iuran ji ON p.id_iuran = ji.id_iuran WHERE p.dicatat_oleh = ? ORDER BY p.tanggal_bayar DESC");
$stmt->bind_param("i", $id_user_rt);
$stmt->execute();
$result = $stmt->get_result();
?>

<h1 class="mb-4">Riwayat Pembayaran yang Anda Catat</h1>
<div class="card shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-hover">
                <thead><tr><th>Tanggal</th><th>Nama Warga</th><th>Iuran</th><th>Jumlah</th><th>Aksi</th></tr></thead>
                <tbody>
                    <?php if($result->num_rows > 0): while($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= date('d M Y H:i', strtotime($row['tanggal_bayar'])) ?></td>
                        <td><?= htmlspecialchars($row['nama_lengkap']) ?></td>
                        <td><?= htmlspecialchars($row['nama_iuran']) ?></td>
                        <td>Rp <?= number_format($row['jumlah_bayar']) ?></td>
                        <td>
                            <a href="riwayat_pembayaran_rt.php?aksi=hapus_bayar&id=<?= $row['id_pembayaran'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Yakin hapus pembayaran ini? Tindakan ini tidak bisa dibatalkan.')">Hapus</a>
                        </td>
                    </tr>
                    <?php endwhile; else: ?>
                    <tr><td colspan="5" class="text-center">Anda belum mencatat pembayaran apapun.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once 'layouts/footer.php'; ?>
