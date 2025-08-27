<?php 
require_once 'layout/header.php'; 
require_once 'layout/sidebar.php'; 

// --- BAGIAN LOGIKA UTAMA ---

// Tentukan tampilan berdasarkan parameter URL, defaultnya adalah menampilkan semua RW
$view = $_GET['view'] ?? 'default';
// Ambil ID jika ada, dan pastikan itu adalah angka (integer)
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Variabel untuk menyimpan data yang akan ditampilkan
$data_rw = [];
$data_rt = [];
$data_warga = [];
$info_rw = null;
$info_rt = null;

// Menggunakan switch-case untuk logika yang lebih rapi
switch ($view) {
    case 'rw':
        // Tampilan saat sebuah RW diklik -> tampilkan info RW dan daftar RT di bawahnya
        if ($id > 0) {
            // Ambil info detail RW yang dipilih
            $stmt_info_rw = $koneksi->prepare("SELECT rw.*, u.nama_lengkap FROM rw JOIN users u ON rw.id_user = u.id_user WHERE id_rw = ?");
            $stmt_info_rw->bind_param("i", $id);
            $stmt_info_rw->execute();
            $info_rw = $stmt_info_rw->get_result()->fetch_assoc();

            // Ambil daftar RT di bawah RW tersebut
            $stmt_rt = $koneksi->prepare("SELECT rt.*, u.nama_lengkap FROM rt JOIN users u ON rt.id_user = u.id_user WHERE id_rw = ? ORDER BY no_rt ASC");
            $stmt_rt->bind_param("i", $id);
            $stmt_rt->execute();
            $data_rt = $stmt_rt->get_result()->fetch_all(MYSQLI_ASSOC);
        }
        break;

    case 'rt':
        // Tampilan saat sebuah RT diklik -> tampilkan info RT dan daftar Warga di dalamnya
        if ($id > 0) {
            // Ambil info detail RT yang dipilih (termasuk info RW-nya)
            $stmt_info_rt = $koneksi->prepare("SELECT rt.*, u.nama_lengkap, rw.no_rw, rw.id_rw AS id_rw_parent FROM rt JOIN users u ON rt.id_user = u.id_user JOIN rw ON rt.id_rw = rw.id_rw WHERE id_rt = ?");
            $stmt_info_rt->bind_param("i", $id);
            $stmt_info_rt->execute();
            $info_rt = $stmt_info_rt->get_result()->fetch_assoc();

            // Ambil daftar Warga di dalam RT tersebut
            $stmt_warga = $koneksi->prepare("SELECT w.*, u.nama_lengkap FROM warga w JOIN users u ON w.id_user = u.id_user WHERE id_rt = ? AND u.is_active = 1 ORDER BY u.nama_lengkap ASC");
            $stmt_warga->bind_param("i", $id);
            $stmt_warga->execute();
            $data_warga = $stmt_warga->get_result()->fetch_all(MYSQLI_ASSOC);
        }
        break;
    
    default:
        // Tampilan default -> tampilkan semua RW dalam bentuk kotak/card
        $result_rw = $koneksi->query("SELECT rw.*, u.nama_lengkap, (SELECT COUNT(id_rt) FROM rt WHERE id_rw = rw.id_rw) AS jumlah_rt FROM rw JOIN users u ON rw.id_user = u.id_user ORDER BY no_rw ASC");
        $data_rw = $result_rw->fetch_all(MYSQLI_ASSOC);
        break;
}

?>

<div class="container-fluid px-4">
    <h1 class="mt-4">Manajemen Wilayah</h1>
    <p class="text-muted">Jelajahi struktur wilayah dari RW, RT, hingga Warga.</p>

    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="manajemen_wilayah.php">Daftar RW</a></li>
            <?php if ($view === 'rw' && $info_rw): ?>
                <li class="breadcrumb-item active" aria-current="page">Detail RW <?= htmlspecialchars($info_rw['no_rw']) ?></li>
            <?php elseif ($view === 'rt' && $info_rt): ?>
                <li class="breadcrumb-item"><a href="manajemen_wilayah.php?view=rw&id=<?= $info_rt['id_rw_parent'] ?>">Detail RW <?= htmlspecialchars($info_rt['no_rw']) ?></a></li>
                <li class="breadcrumb-item active" aria-current="page">Detail RT <?= htmlspecialchars($info_rt['no_rt']) ?></li>
            <?php endif; ?>
        </ol>
    </nav>
    
    <?php switch ($view): case 'rw': ?>
        <div class="card shadow-sm mb-4">
            <div class="card-header"><h5 class="mb-0">Detail RW <?= htmlspecialchars($info_rw['no_rw']) ?></h5></div>
            <div class="card-body"><strong>Ketua RW:</strong> <?= htmlspecialchars($info_rw['nama_lengkap']) ?></div>
        </div>
        <h5>Daftar RT di Bawah RW <?= htmlspecialchars($info_rw['no_rw']) ?></h5>
        <div class="table-responsive">
            <table class="table table-bordered table-hover">
                <thead class="table-dark"><tr><th>No. RT</th><th>Ketua RT</th><th>Aksi</th></tr></thead>
                <tbody>
                    <?php if (!empty($data_rt)): foreach ($data_rt as $rt): ?>
                        <tr>
                            <td><?= htmlspecialchars($rt['no_rt']) ?></td>
                            <td><?= htmlspecialchars($rt['nama_lengkap']) ?></td>
                            <td><a href="manajemen_wilayah.php?view=rt&id=<?= $rt['id_rt'] ?>" class="btn btn-primary btn-sm"><i class="fas fa-eye me-2"></i>Lihat Warga</a></td>
                        </tr>
                    <?php endforeach; else: ?>
                        <tr><td colspan="3" class="text-center">Belum ada data RT di wilayah ini.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    <?php break; case 'rt': ?>
        <div class="card shadow-sm mb-4">
            <div class="card-header"><h5 class="mb-0">Detail RT <?= htmlspecialchars($info_rt['no_rt']) ?> / RW <?= htmlspecialchars($info_rt['no_rw']) ?></h5></div>
            <div class="card-body"><strong>Ketua RT:</strong> <?= htmlspecialchars($info_rt['nama_lengkap']) ?></div>
        </div>
        <h5>Daftar Warga di RT <?= htmlspecialchars($info_rt['no_rt']) ?></h5>
         <div class="table-responsive">
            <table class="table table-bordered table-hover">
                <thead class="table-dark"><tr><th>No. KK</th><th>Nama Kepala Keluarga</th><th>Alamat</th></tr></thead>
                <tbody>
                     <?php if (!empty($data_warga)): foreach ($data_warga as $warga): ?>
                        <tr>
                            <td><?= htmlspecialchars($warga['no_kk']) ?></td>
                            <td><?= htmlspecialchars($warga['nama_lengkap']) ?></td>
                            <td><?= htmlspecialchars($warga['alamat_lengkap']) ?></td>
                        </tr>
                    <?php endforeach; else: ?>
                        <tr><td colspan="3" class="text-center">Belum ada data warga di wilayah ini.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    <?php break; default: ?>
        <div class="row">
            <?php if (!empty($data_rw)): foreach ($data_rw as $rw): ?>
                <div class="col-md-4 mb-4">
                    <div class="card shadow-sm h-100">
                        <div class="card-body">
                            <h5 class="card-title">Wilayah RW <?= htmlspecialchars($rw['no_rw']) ?></h5>
                            <h6 class="card-subtitle mb-2 text-muted">Ketua: <?= htmlspecialchars($rw['nama_lengkap']) ?></h6>
                            <p class="card-text">Terdapat <strong><?= $rw['jumlah_rt'] ?></strong> RT di dalam wilayah ini.</p>
                            <a href="manajemen_wilayah.php?view=rw&id=<?= $rw['id_rw'] ?>" class="btn btn-primary stretched-link"><i class="fas fa-search-location me-2"></i>Lihat Detail</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; else: ?>
                <div class="col-12"><div class="alert alert-warning">Belum ada data RW. Silakan tambahkan melalui Manajemen Pengguna.</div></div>
            <?php endif; ?>
        </div>
    <?php endswitch; ?>

</div>

<?php 
require_once 'layout/footer.php'; 
?>