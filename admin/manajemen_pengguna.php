<?php 
// Memanggil file layout
require_once 'layout/header.php'; 
require_once 'layout/sidebar.php'; 

// --- BAGIAN LOGIKA UNTUK FILTER DAN PENCARIAN ---

// 1. Ambil nilai filter dan pencarian dari URL, beri nilai default string kosong
$filter_role = $_GET['role'] ?? '';
$search_keyword = $_GET['keyword'] ?? '';

// 2. Siapkan query SQL yang sudah diperbaiki untuk bisa mengambil data wilayah semua role
$sql = "SELECT 
            u.id_user, u.nama_lengkap, u.username, u.role, u.is_active,
            rt.no_rt,
            rw_for_rt.no_rw AS no_rw_dari_rt, -- Nomor RW untuk Warga/RT
            rw_user.no_rw AS no_rw_langsung   -- Nomor RW untuk Ketua RW
        FROM users u
        LEFT JOIN warga w ON u.id_user = w.id_user
        LEFT JOIN rt ON w.id_rt = rt.id_rt
        LEFT JOIN rw rw_for_rt ON rt.id_rw = rw_for_rt.id_rw
        LEFT JOIN rw rw_user ON u.id_user = rw_user.id_user";

// 3. Buat kondisi WHERE secara dinamis untuk filter dan pencarian
$where_conditions = [];
$params = [];
$types = '';

if (!empty($filter_role)) {
    $where_conditions[] = "u.role = ?";
    $params[] = $filter_role;
    $types .= 's';
}

if (!empty($search_keyword)) {
    // Cari berdasarkan nama atau username
    $where_conditions[] = "(u.nama_lengkap LIKE ? OR u.username LIKE ?)";
    $keyword_param = "%" . $search_keyword . "%";
    $params[] = $keyword_param;
    $params[] = $keyword_param;
    $types .= 'ss';
}

// Gabungkan semua kondisi WHERE jika ada
if (!empty($where_conditions)) {
    $sql .= " WHERE " . implode(" AND ", $where_conditions);
}

$sql .= " ORDER BY u.nama_lengkap ASC";

// 4. Siapkan dan jalankan statement dengan aman untuk mencegah SQL Injection
$stmt = $koneksi->prepare($sql);

if (!empty($params)) {
    // Bind parameter ke statement
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();
?>

<!-- ======================================================================= -->
<!-- KONTEN UTAMA HALAMAN (HTML)                                             -->
<!-- ======================================================================= -->
<div class="container-fluid px-4">
    <h1 class="mt-4">Manajemen Pengguna</h1>
    <p class="text-muted">Kelola semua data pengguna sistem.</p>

    <!-- FORM UNTUK FILTER DAN PENCARIAN -->
    <div class="card shadow-sm mb-4">
        <div class="card-header">
            <i class="fas fa-filter me-1"></i>
            Filter & Pencarian
        </div>
        <div class="card-body">
            <form action="manajemen_pengguna.php" method="GET" class="row g-3 align-items-center">
                <div class="col-md-4">
                    <input type="text" class="form-control" name="keyword" placeholder="Cari nama atau username..." value="<?= htmlspecialchars($search_keyword) ?>">
                </div>
                <div class="col-md-3">
                    <select class="form-select" name="role">
                        <option value="">Semua Role</option>
                        <option value="Admin" <?= $filter_role == 'Admin' ? 'selected' : '' ?>>Admin</option>
                        <option value="RW" <?= $filter_role == 'RW' ? 'selected' : '' ?>>RW</option>
                        <option value="RT" <?= $filter_role == 'RT' ? 'selected' : '' ?>>RT</option>
                        <option value="Warga" <?= $filter_role == 'Warga' ? 'selected' : '' ?>>Warga</option>
                    </select>
                </div>
                <div class="col-md-5 d-flex justify-content-between">
                    <div>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-search me-2"></i>Terapkan</button>
                        <a href="manajemen_pengguna.php" class="btn btn-secondary"><i class="fas fa-redo me-2"></i>Reset</a>
                    </div>
                    <a href="tambah_pengguna.php" class="btn btn-success"><i class="fas fa-plus-circle me-2"></i>Tambah Pengguna</a>
                </div>
            </form>
        </div>
    </div>

    <!-- TABEL DATA PENGGUNA -->
    <div class="card shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-bordered table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>No.</th>
                            <th>Nama Lengkap</th>
                            <th>Username</th>
                            <th>Role</th>
                            <th>Wilayah</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result->num_rows > 0): $nomor = 1; ?>
                            <?php while($row = $result->fetch_assoc()): ?>
                                <tr>
                                    <td><?= $nomor++; ?></td>
                                    <td><?= htmlspecialchars($row['nama_lengkap']); ?></td>
                                    <td><?= htmlspecialchars($row['username']); ?></td>
                                    <td><span class="badge bg-info text-dark"><?= htmlspecialchars($row['role']); ?></span></td>
                                    <td>
                                        <?php 
                                            // Logika baru yang sudah diperbaiki untuk menampilkan wilayah
                                            if ($row['role'] == 'Warga' || $row['role'] == 'RT') {
                                                echo "RT " . htmlspecialchars($row['no_rt'] ?? '') . " / RW " . htmlspecialchars($row['no_rw_dari_rt'] ?? '');
                                            } elseif ($row['role'] == 'RW') {
                                                echo "RW " . htmlspecialchars($row['no_rw_langsung'] ?? '');
                                            } else {
                                                echo "-";
                                            }
                                        ?>
                                    </td>
                                    <td><?= $row['is_active'] ? '<span class="badge bg-success">Aktif</span>' : '<span class="badge bg-danger">Tidak Aktif</span>'; ?></td>
                                    <td>
                                        <a href="edit_pengguna.php?id=<?= $row['id_user']; ?>" class="btn btn-warning btn-sm" title="Edit"><i class="fas fa-edit"></i></a>
                                        <a href="hapus_pengguna.php?id=<?= $row['id_user']; ?>" class="btn btn-danger btn-sm" title="Hapus" onclick="return confirm('Anda yakin ingin menonaktifkan pengguna ini?')"><i class="fas fa-trash"></i></a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="7" class="text-center">Data tidak ditemukan.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php 
require_once 'layout/footer.php'; 
?>
