<?php
// Ambil info foto profil dari database untuk pengguna yang sedang login
$user_id = $_SESSION['user_id'];
$query_user = $koneksi->query("SELECT foto FROM users WHERE id_user = $user_id");
$user_data = $query_user->fetch_assoc();
$foto = $user_data['foto'] ?? null; // Ambil nama file foto

// --- BAGIAN YANG DIPERBAIKI ---

// Path untuk ditampilkan di tag <img> HTML (dihitung dari folder /admin)
$path_display = "../assets/img/profil/" . $foto;

// Path absolut di server untuk dicek oleh PHP menggunakan file_exists()
$path_server = __DIR__ . "/../../assets/img/profil/" . $foto;

// Logika untuk menentukan gambar final yang akan ditampilkan
if ($foto && file_exists($path_server)) {
    // Jika punya foto dan filenya ada di server
    $path_foto_final = $path_display;
} else {
    // Jika tidak punya foto atau filenya tidak ditemukan, gunakan placeholder
    $path_foto_final = "https://ui-avatars.com/api/?name=" . urlencode($_SESSION['nama_lengkap']) . "&background=4361ee&color=fff";
}
?>

<div id="sidebar-wrapper">
    <div class="sidebar-heading text-center py-4">
        <i class="fas fa-hand-holding-usd me-2"></i><strong>SIM IURAN</strong>
    </div>
    
    <div class="profile-section text-center p-3 border-bottom border-top border-white-50 border-opacity-10">
        <img src="<?php echo $path_foto_final; ?>" 
            alt="Foto Profil" 
            class="img-fluid rounded-circle mb-2" 
            style="width: 80px; height: 80px; object-fit: cover; border: 3px solid var(--primary-color);">
        <h6 class="text-white mb-0"><?php echo htmlspecialchars($_SESSION['nama_lengkap']); ?></h6>
        <span class="text-white-50 small"><?php echo htmlspecialchars($_SESSION['role']); ?></span>
        <div class="mt-2">
            <a href="edit_profil.php" class="btn btn-sm btn-outline-light">
                <i class="fas fa-edit me-1"></i> Edit Profil
            </a>
        </div>
    </div>

    <div class="list-group list-group-flush">
        <a href="index.php" class="list-group-item list-group-item-action py-3">
            <i class="fas fa-tachometer-alt fa-fw me-2"></i>Dashboard
        </a>
        <a href="manajemen_pengguna.php" class="list-group-item list-group-item-action py-3">
            <i class="fas fa-users-cog fa-fw me-2"></i>Manajemen Pengguna
        </a>
        <a href="manajemen_wilayah.php" class="list-group-item list-group-item-action py-3">
            <i class="fas fa-map-marked-alt fa-fw me-2"></i>Manajemen Wilayah
        </a>
        <a href="laporan_keuangan.php" class="list-group-item list-group-item-action py-3">
            <i class="fas fa-file-invoice-dollar fa-fw me-2"></i>Laporan Keuangan
        </a>
        <a href="../logout.php" class="list-group-item list-group-item-action py-3" onclick="return confirm('Anda yakin ingin logout?')">
            <i class="fas fa-sign-out-alt fa-fw me-2"></i>Logout
        </a>
    </div>
</div>
<div id="page-content-wrapper">
    <nav class="navbar navbar-expand-lg navbar-light bg-white border-bottom shadow-sm">
        <div class="container-fluid">
            <button class="btn btn-primary" id="menu-toggle"><i class="fas fa-bars"></i></button>

            
        </div>
    </nav>