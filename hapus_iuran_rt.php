<?php
require_once 'includes/config.php';
session_start();

// Proteksi: Hanya RT yang boleh menghapus
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'RT') {
    header("Location: login.php");
    exit();
}

$id_iuran = (int)$_GET['id'];
$id_user_rt = $_SESSION['user_id'];

// Ambil ID RT dari user
$id_rt = $koneksi->query("SELECT id_rt FROM rt WHERE id_user = $id_user_rt")->fetch_assoc()['id_rt'];

// Keamanan: Pastikan iuran yang dihapus adalah milik RT yang sedang login
$stmt = $koneksi->prepare("DELETE FROM jenis_iuran WHERE id_iuran = ? AND id_rt = ?");
$stmt->bind_param("ii", $id_iuran, $id_rt);

if ($stmt->execute() && $stmt->affected_rows > 0) {
    header("Location: manajemen_iuran_rt.php?status=hapus_sukses");
} else {
    // Gagal menghapus (mungkin karena mencoba hapus iuran RT lain)
    header("Location: manajemen_iuran_rt.php?status=hapus_gagal");
}
exit();
?>