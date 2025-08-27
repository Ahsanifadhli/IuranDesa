<?php
// Memanggil header yang sudah berisi session_start() dan koneksi
require_once 'header.php';

// Proteksi Halaman: Pastikan yang akses adalah RT
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'RT') {
    header("Location: login.php");
    exit();
}

// Ambil ID iuran dari URL dan pastikan itu adalah angka
$id_iuran = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id_iuran === 0) {
    // Jika tidak ada ID, tendang kembali
    header("Location: manajemen_iuran_rt.php");
    exit();
}

$error_message = '';

// --- LOGIKA UNTUK PROSES UPDATE ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_iuran = $_POST['nama_iuran'];
    $nominal = $_POST['nominal'];
    $deskripsi = $_POST['deskripsi'];
    
    // Ambil ID RT dari session untuk validasi keamanan
    $id_user_rt = $_SESSION['user_id'];
    $id_rt = $koneksi->query("SELECT id_rt FROM rt WHERE id_user = $id_user_rt")->fetch_assoc()['id_rt'];

    // Update data di database
    // Menambahkan `AND id_rt = ?` adalah langkah keamanan agar RT tidak bisa mengedit iuran milik RT lain
    $stmt = $koneksi->prepare("UPDATE jenis_iuran SET nama_iuran = ?, nominal = ?, deskripsi = ? WHERE id_iuran = ? AND id_rt = ?");
    $stmt->bind_param("sdsii", $nama_iuran, $nominal, $deskripsi, $id_iuran, $id_rt);

    if ($stmt->execute()) {
        header("Location: manajemen_iuran_rt.php?status=edit_sukses");
        exit();
    } else {
        $error_message = "Gagal mengupdate iuran. Silakan coba lagi.";
    }
}

// --- LOGIKA UNTUK MENGAMBIL DATA AWAL ---
// Ambil data iuran yang akan diedit untuk ditampilkan di form
$stmt_select = $koneksi->prepare("SELECT * FROM jenis_iuran WHERE id_iuran = ?");
$stmt_select->bind_param("i", $id_iuran);
$stmt_select->execute();
$iuran = $stmt_select->get_result()->fetch_assoc();

// Jika data iuran tidak ditemukan (misal karena ID-nya salah), tendang kembali
if (!$iuran) {
    header("Location: manajemen_iuran_rt.php");
    exit();
}
?>

<!-- ======================================================================= -->
<!-- BAGIAN SIDEBAR                                                          -->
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
    <h1 class="mb-4">Edit Iuran RT</h1>
    <p class="text-muted">Perbarui detail untuk jenis iuran ini.</p>

    <div class="card shadow-sm">
        <div class="card-body">
            <?php if($error_message): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error_message) ?></div>
            <?php endif; ?>

            <form action="edit_iuran_rt.php?id=<?= $id_iuran ?>" method="POST">
                <div class="mb-3">
                    <label for="nama_iuran" class="form-label">Nama Iuran</label>
                    <input type="text" class="form-control" name="nama_iuran" id="nama_iuran" value="<?= htmlspecialchars($iuran['nama_iuran']) ?>" required>
                </div>
                <div class="mb-3">
                    <label for="nominal" class="form-label">Nominal (Rp)</label>
                    <input type="number" class="form-control" name="nominal" id="nominal" value="<?= htmlspecialchars($iuran['nominal']) ?>" required>
                </div>
                <div class="mb-3">
                    <label for="deskripsi" class="form-label">Deskripsi (Opsional)</label>
                    <textarea class="form-control" name="deskripsi" id="deskripsi" rows="3"><?= htmlspecialchars($iuran['deskripsi']) ?></textarea>
                </div>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save me-2"></i>Update Iuran</button>
                <a href="manajemen_iuran_rt.php" class="btn btn-secondary">Batal</a>
            </form>
        </div>
    </div>
</main>

<?php 
// Panggil footer
require_once 'footer.php'; 
?>
