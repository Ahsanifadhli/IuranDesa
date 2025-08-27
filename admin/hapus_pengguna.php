<?php
require_once '../includes/config.php'; // Path disesuaikan karena file ini mungkin diakses langsung

session_start();
// Proteksi: Hanya Admin yang boleh menghapus
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    // Redirect ke login jika tidak berhak
    header("Location: ../login.php");
    exit();
}

// Ambil ID dari URL
if (isset($_GET['id'])) {
    $id_user_hapus = $_GET['id'];

    // Mencegah admin menghapus dirinya sendiri
    if ($id_user_hapus == $_SESSION['user_id']) {
        header("Location: manajemen_pengguna.php?status=hapus_gagal_sendiri");
        exit();
    }
    
    // Gunakan soft delete: ubah is_active menjadi 0 (tidak aktif)
    $sql = "UPDATE users SET is_active = 0 WHERE id_user = ?";
    $stmt = $koneksi->prepare($sql);
    $stmt->bind_param("i", $id_user_hapus);
    
    if ($stmt->execute()) {
        header("Location: manajemen_pengguna.php?status=hapus_sukses");
    } else {
        header("Location: manajemen_pengguna.php?status=hapus_gagal");
    }
    exit();

} else {
    // Jika tidak ada ID, kembalikan ke halaman utama
    header("Location: manajemen_pengguna.php");
    exit();
}
?>