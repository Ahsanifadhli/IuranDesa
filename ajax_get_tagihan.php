<?php
// =======================================================================
// KODE UNTUK FILE: ajax_get_tagihan.php
// =======================================================================
header('Content-Type: application/json');
require_once 'includes/config.php';
session_start();
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['RT', 'Admin'])) { echo json_encode(['success' => false, 'message' => 'Akses ditolak.']); exit(); }
$warga_id = isset($_GET['warga_id']) ? (int)$_GET['warga_id'] : 0;
if ($warga_id === 0) { echo json_encode(['success' => false, 'message' => 'ID Warga tidak valid.']); exit(); }
$bulan_ini = date('m'); $tahun_ini = date('Y');
$sql = "SELECT ji.id_iuran, ji.nama_iuran, ji.nominal, ji.deskripsi FROM jenis_iuran ji WHERE NOT EXISTS (SELECT 1 FROM pembayaran p WHERE p.id_iuran = ji.id_iuran AND p.id_warga = ? AND p.periode_bulan = ? AND p.periode_tahun = ?) AND (ji.id_rt = (SELECT id_rt FROM warga WHERE id_warga = ?) OR ji.id_rw = (SELECT rt.id_rw FROM warga w JOIN rt ON w.id_rt = rt.id_rt WHERE w.id_warga = ?) OR (ji.id_rt IS NULL AND ji.id_rw IS NULL))";
$stmt = $koneksi->prepare($sql);
$stmt->bind_param("iiiii", $warga_id, $bulan_ini, $tahun_ini, $warga_id, $warga_id);
$stmt->execute();
$result = $stmt->get_result();
$tagihan = $result->fetch_all(MYSQLI_ASSOC);
echo json_encode(['success' => true, 'tagihan' => $tagihan]);
?>