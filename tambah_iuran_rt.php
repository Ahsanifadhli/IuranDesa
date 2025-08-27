<?php
// Memanggil header yang sudah berisi session_start() dan koneksi
require_once 'header.php';

// Proteksi Halaman: Pastikan yang akses adalah RT
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'RT') {
    header("Location: login.php");
    exit();
}

$error_message = '';
// Logika untuk memproses dan menyimpan data form saat di-submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_iuran = $_POST['nama_iuran'];
    $nominal = $_POST['nominal'];
    $deskripsi = $_POST['deskripsi'];

    // Ambil data penting dari session dan database untuk kelengkapan data
    $id_user_rt = $_SESSION['user_id'];
    $query_rt = $koneksi->query("SELECT id_rt, id_rw FROM rt WHERE id_user = $id_user_rt")->fetch_assoc();
    $id_rt = $query_rt['id_rt'];
    $id_rw = $query_rt['id_rw'];

    // Simpan ke database menggunakan prepared statement yang aman
    $stmt = $koneksi->prepare("INSERT INTO jenis_iuran (nama_iuran, nominal, deskripsi, id_rw, id_rt, dibuat_oleh) VALUES (?, ?, ?, ?, ?, ?)");
    // 'sdsiii' adalah tipe data untuk setiap parameter: string, double, string, integer, integer, integer
    $stmt->bind_param("sdsiii", $nama_iuran, $nominal, $deskripsi, $id_rw, $id_rt, $id_user_rt);
    
    if ($stmt->execute()) {
        // Jika berhasil, arahkan kembali ke halaman manajemen iuran
        header("Location: manajemen_iuran_rt.php?status=tambah_sukses");
        exit();
    } else {
        $error_message = "Gagal menambahkan iuran baru. Silakan coba lagi.";
    }
}
?>

<!-- ======================================================================= -->
<!-- BAGIAN SIDEBAR (Sama seperti di halaman manajemen_iuran_rt.php)        -->
<!-- ======================================================================= -->
<div class="d-flex flex-column flex-shrink-0 p-3 text-white bg-dark" style="width: 280px; min-height: 100vh;">
    <a href="dashboard_rt.php" class="d-flex align-items-center mb-3 text-white text-decoration-none">
        <i class="fas fa-hand-holding-usd me-2 fs-4"></i>
        <span class="fs-4">SIM IURAN</span>
    </a>
    <hr>
    <ul class="nav nav-pills flex-column mb-auto">
        <li class="nav-item">
            <a href="dashboard_rt.php" class="nav-link text-white">
                <i class="fas fa-users me-2"></i>Daftar Warga
            </a>
        </li>
        <li class="nav-item">
            <!-- Tandai menu ini sebagai aktif karena halaman ini adalah bagian darinya -->
            <a href="manajemen_iuran_rt.php" class="nav-link active"> 
                <i class="fas fa-file-invoice-dollar me-2"></i>Manajemen Iuran
            </a>
        </li>
    </ul>
    <hr>
    <div class="dropdown">
        <a href="#" class="d-flex align-items-center text-white text-decoration-none dropdown-toggle" data-bs-toggle="dropdown">
            <img src="https://ui-avatars.com/api/?name=<?= urlencode($_SESSION['nama_lengkap']) ?>" alt="" width="32" height="32" class="rounded-circle me-2">
            <strong><?= htmlspecialchars($_SESSION['nama_lengkap']) ?></strong>
        </a>
        <ul class="dropdown-menu dropdown-menu-dark text-small shadow">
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
    <h1 class="mb-4">Tambah Iuran Baru</h1>
    <p class="text-muted">Buat jenis iuran baru yang akan berlaku untuk semua warga di RT Anda.</p>

    <div class="card shadow-sm">
        <div class="card-body">
            <?php if($error_message): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error_message) ?></div>
            <?php endif; ?>

            <form action="tambah_iuran_rt.php" method="POST">
                <div class="mb-3">
                    <label for="nama_iuran" class="form-label">Nama Iuran</label>
                    <input type="text" class="form-control" name="nama_iuran" id="nama_iuran" placeholder="Contoh: Iuran Kas Sosial Kematian" required>
                </div>
                <div class="mb-3">
                    <label for="nominal" class="form-label">Nominal (Rp)</label>
                    <input type="number" class="form-control" name="nominal" id="nominal" placeholder="Contoh: 10000" required>
                </div>
                <div class="mb-3">
                    <label for="deskripsi" class="form-label">Deskripsi (Opsional)</label>
                    <textarea class="form-control" name="deskripsi" id="deskripsi" rows="3" placeholder="Jelaskan tujuan dari iuran ini..."></textarea>
                </div>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save me-2"></i>Simpan Iuran</button>
                <a href="manajemen_iuran_rt.php" class="btn btn-secondary">Batal</a>
            </form>
        </div>
    </div>
</main>

<?php 
// Panggil footer
require_once 'footer.php'; 
?>
