<?php
// 1. Memanggil header yang sudah ada session_start() dan proteksi
require_once 'header.php';

// Proteksi Halaman: Pastikan yang akses adalah RT
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'RT') {
    header("Location: login.php");
    exit();
}

// 2. Ambil data penting dari URL dan session
$id_warga = isset($_GET['warga_id']) ? (int)$_GET['warga_id'] : 0;
$id_pencatat = $_SESSION['user_id'];
$bulan_ini = date('m');
$tahun_ini = date('Y');

// Redirect jika tidak ada ID warga
if ($id_warga === 0) {
    header("Location: dashboard_rt.php");
    exit();
}

// --- LOGIKA UNTUK MENYIMPAN PEMBAYARAN (SAAT FORM DI-SUBMIT) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $iuran_dipilih = $_POST['iuran'] ?? [];
    if (!empty($iuran_dipilih)) {
        $stmt_pembayaran = $koneksi->prepare(
            "INSERT INTO pembayaran (id_iuran, id_warga, periode_bulan, periode_tahun, jumlah_bayar, metode_bayar, status, dicatat_oleh, tanggal_bayar) 
             VALUES (?, ?, ?, ?, ?, 'Tunai', 'Lunas', ?, NOW())"
        );
        foreach ($iuran_dipilih as $id_iuran) {
            $id_iuran = (int)$id_iuran;
            $query_nominal = $koneksi->query("SELECT nominal FROM jenis_iuran WHERE id_iuran = $id_iuran")->fetch_assoc();
            $nominal = $query_nominal['nominal'];
            $stmt_pembayaran->bind_param("iiiidi", $id_iuran, $id_warga, $bulan_ini, $tahun_ini, $nominal, $id_pencatat);
            $stmt_pembayaran->execute();
        }
        $stmt_pembayaran->close();
    }
    header("Location: dashboard_rt.php?status=bayar_sukses");
    exit();
}

// --- LOGIKA UNTUK MENAMPILKAN DATA DI HALAMAN ---
$query_warga = $koneksi->prepare("SELECT u.nama_lengkap, rt.no_rt, rw.no_rw FROM warga w JOIN users u ON w.id_user = u.id_user JOIN rt ON w.id_rt = rt.id_rt JOIN rw ON rt.id_rw = rw.id_rw WHERE w.id_warga = ?");
$query_warga->bind_param("i", $id_warga);
$query_warga->execute();
$data_warga = $query_warga->get_result()->fetch_assoc();

$sql_iuran = "SELECT id_iuran, nama_iuran, nominal FROM jenis_iuran WHERE NOT EXISTS (SELECT 1 FROM pembayaran WHERE pembayaran.id_iuran = jenis_iuran.id_iuran AND pembayaran.id_warga = ? AND pembayaran.periode_bulan = ? AND pembayaran.periode_tahun = ?)";
$stmt_iuran = $koneksi->prepare($sql_iuran);
$stmt_iuran->bind_param("iii", $id_warga, $bulan_ini, $tahun_ini);
$stmt_iuran->execute();
$daftar_iuran = $stmt_iuran->get_result();
?>

<!-- ======================================================================= -->
<!-- BAGIAN HTML DIMULAI                                                     -->
<!-- ======================================================================= -->

<!-- KODE SIDEBAR SEKARANG DITARUH LANGSUNG DI SINI -->
<div class="d-flex flex-column flex-shrink-0 p-3 text-white bg-dark" style="width: 280px; min-height: 100vh;">
    <a href="dashboard_rt.php" class="d-flex align-items-center mb-3 text-white text-decoration-none">
        <i class="fas fa-hand-holding-usd me-2 fs-4"></i>
        <span class="fs-4">SIM IURAN</span>
    </a>
    <hr>
    <ul class="nav nav-pills flex-column mb-auto">
        <li class="nav-item">
            <a href="dashboard_rt.php" class="nav-link active">
                <i class="fas fa-users me-2"></i>Daftar Warga
            </a>
        </li>
        <!-- Tambahkan menu lain untuk RT di sini jika perlu -->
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

<!-- KONTEN UTAMA HALAMAN PEMBAYARAN -->
<main class="w-100 p-4" style="background-color: #f8f9fa;">
    <a href="dashboard_rt.php" class="btn btn-light mb-3"><i class="fas fa-arrow-left me-2"></i>Kembali ke Daftar Warga</a>
    <h1 class="mb-1">Catat Pembayaran Iuran</h1>
    <p class="text-muted">Periode: <strong><?= date('F Y') ?></strong></p>

    <div class="card shadow-sm">
        <div class="card-header">
            <h5 class="mb-0">Detail Warga</h5>
        </div>
        <div class="card-body">
            <p><strong>Nama:</strong> <?= htmlspecialchars($data_warga['nama_lengkap']) ?></p>
            <p class="mb-0"><strong>Wilayah:</strong> RT <?= htmlspecialchars($data_warga['no_rt']) ?> / RW <?= htmlspecialchars($data_warga['no_rw']) ?></p>
        </div>
    </div>

    <div class="card shadow-sm mt-4">
        <div class="card-header">
            <h5 class="mb-0">Tagihan Bulan Ini</h5>
        </div>
        <div class="card-body">
            <form action="pembayaran_warga.php?warga_id=<?= $id_warga ?>" method="POST">
                
                <?php if ($daftar_iuran->num_rows > 0): ?>
                    <p>Pilih iuran yang dibayarkan:</p>
                    <?php while($iuran = $daftar_iuran->fetch_assoc()): ?>
                    <div class="form-check form-check-lg mb-3 p-3 border rounded">
                        <input class="form-check-input" type="checkbox" name="iuran[]" value="<?= $iuran['id_iuran'] ?>" id="iuran-<?= $iuran['id_iuran'] ?>">
                        <label class="form-check-label w-100 d-flex justify-content-between" for="iuran-<?= $iuran['id_iuran'] ?>">
                            <span><?= htmlspecialchars($iuran['nama_iuran']) ?></span>
                            <strong>Rp <?= number_format($iuran['nominal']) ?></strong>
                        </label>
                    </div>
                    <?php endwhile; ?>
                    <hr>
                    <button type="submit" class="btn btn-success w-100 py-2">
                        <i class="fas fa-check-circle me-2"></i>Konfirmasi Pembayaran
                    </button>
                <?php else: ?>
                    <div class="alert alert-info text-center">
                        <i class="fas fa-check-circle fa-2x mb-2"></i><br>
                        Hebat! Semua tagihan untuk bulan ini sudah lunas.
                    </div>
                <?php endif; ?>

            </form>
        </div>
    </div>
</main>

<?php
// Panggil footer
require_once 'footer.php';
?>
