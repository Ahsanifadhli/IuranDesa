<?php
// =======================================================================
// KODE UNTUK FILE: proses_pembayaran.php
// =======================================================================
require_once 'includes/config.php';
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'RT') { die("Akses ditolak."); }
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_warga']) && !empty($_POST['iuran'])) {
    $id_warga = (int)$_POST['id_warga'];
    $iuran_dipilih = $_POST['iuran'];
    $metode_bayar = $_POST['metode_bayar'] ?? 'Tunai';
    $id_pencatat = $_SESSION['user_id'];
    $bulan_ini = date('m'); $tahun_ini = date('Y'); $tanggal_bayar = date('Y-m-d H:i:s');
    $stmt = $koneksi->prepare("INSERT INTO pembayaran (id_iuran, id_warga, periode_bulan, periode_tahun, jumlah_bayar, metode_bayar, status, dicatat_oleh, tanggal_bayar) VALUES (?, ?, ?, ?, (SELECT nominal FROM jenis_iuran WHERE id_iuran = ?), ?, 'Lunas', ?, ?)");
    foreach ($iuran_dipilih as $id_iuran) {
        $id_iuran_int = (int)$id_iuran;
        $stmt->bind_param("iiiisiss", $id_iuran_int, $id_warga, $bulan_ini, $tahun_ini, $id_iuran_int, $metode_bayar, $id_pencatat, $tanggal_bayar);
        $stmt->execute();
    }
    $stmt->close(); $koneksi->close();
    header("Location: pembayaran_warga.php?status=pembayaran_sukses");
    exit();
} else {
    header("Location: dashboard.php");
    exit();
}
?>