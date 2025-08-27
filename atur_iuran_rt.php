<?php
// =======================================================================
// KODE UNTUK FILE: atur_iuran_rt.php
// (Untuk CRUD Jenis Iuran)
// =======================================================================
require_once 'includes/config.php';
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'RT') { header("Location: login.php"); exit(); }
$id_user_rt = $_SESSION['user_id'];
$rt_data = $koneksi->query("SELECT id_rt, id_rw FROM rt WHERE id_user = $id_user_rt")->fetch_assoc();
if (!$rt_data) { die("ERROR: Data RT tidak ditemukan."); }
$id_rt = $rt_data['id_rt'];
$id_rw_parent = $rt_data['id_rw'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah_iuran'])) {
    $nama_iuran = $_POST['nama_iuran'];
    $nominal = $_POST['nominal'];
    $deskripsi = $_POST['deskripsi'];
    $stmt = $koneksi->prepare("INSERT INTO jenis_iuran (nama_iuran, nominal, deskripsi, id_rt, id_rw, dibuat_oleh) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sdsiii", $nama_iuran, $nominal, $deskripsi, $id_rt, $id_rw_parent, $id_user_rt);
    $stmt->execute();
    header("Location: atur_iuran_rt.php?status=sukses"); exit();
}
if (isset($_GET['aksi']) && $_GET['aksi'] == 'hapus' && isset($_GET['id'])) {
    $id_iuran_hapus = (int)$_GET['id'];
    $stmt = $koneksi->prepare("DELETE FROM jenis_iuran WHERE id_iuran = ? AND id_rt = ?");
    $stmt->bind_param("ii", $id_iuran_hapus, $id_rt);
    $stmt->execute();
    header("Location: atur_iuran_rt.php?status=sukses_hapus"); exit();
}

$stmt_read = $koneksi->prepare("SELECT * FROM jenis_iuran WHERE id_rt = ? ORDER BY nama_iuran ASC");
$stmt_read->bind_param("i", $id_rt);
$stmt_read->execute();
$result = $stmt_read->get_result();
?>
<!DOCTYPE html><html lang="id"><head><title>Atur Iuran RT</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"></head><body>
<div class="container py-5">
<a href="dashboard_rt.php" class="btn btn-secondary mb-4"><i class="fas fa-arrow-left me-2"></i>Kembali ke Dashboard</a>
<h1 class="mb-4">Kelola Jenis Iuran RT Anda</h1>
<div class="card shadow-sm mb-4"><div class="card-header"><h5 class="mb-0">Tambah Iuran Baru</h5></div><div class="card-body">
<form action="atur_iuran_rt.php" method="POST"><div class="row g-3"><div class="col-md-4"><input type="text" class="form-control" name="nama_iuran" placeholder="Nama Iuran" required></div><div class="col-md-3"><input type="number" class="form-control" name="nominal" placeholder="Nominal (Rp)" required></div><div class="col-md-3"><input type="text" class="form-control" name="deskripsi" placeholder="Deskripsi (Opsional)"></div><div class="col-md-2"><button type="submit" name="tambah_iuran" class="btn btn-success w-100">Tambah</button></div></div></form>
</div></div>
<div class="card shadow-sm"><div class="card-header"><h5 class="mb-0">Daftar Iuran Anda</h5></div><div class="card-body"><div class="table-responsive"><table class="table table-bordered table-hover">
<thead><tr><th>Nama</th><th>Deskripsi</th><th>Nominal</th><th>Aksi</th></tr></thead>
<tbody><?php if($result->num_rows > 0): while($row = $result->fetch_assoc()): ?><tr><td><?= htmlspecialchars($row['nama_iuran']) ?></td><td><?= htmlspecialchars($row['deskripsi']) ?></td><td>Rp <?= number_format($row['nominal']) ?></td><td><a href="atur_iuran_rt.php?aksi=hapus&id=<?= $row['id_iuran'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Yakin?')">Hapus</a></td></tr><?php endwhile; else: ?><tr><td colspan="4" class="text-center">Belum ada iuran.</td></tr><?php endif; ?></tbody>
</table></div></div></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script></body></html>
