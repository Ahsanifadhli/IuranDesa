<?php 
require_once 'layout/header.php'; 
require_once 'layout/sidebar.php'; 

// --- BAGIAN LOGIKA UNTUK FILTER DAN PENGAMBILAN DATA ---

// 1. Ambil nilai filter dari URL (metode GET). Beri nilai default.
$start_date = $_GET['start_date'] ?? date('Y-m-01'); // Default: Awal bulan ini
$end_date = $_GET['end_date'] ?? date('Y-m-t'); // Default: Akhir bulan ini
$filter_rw = $_GET['rw'] ?? '';
$filter_rt = $_GET['rt'] ?? '';
$filter_iuran = $_GET['iuran'] ?? '';

// 2. Siapkan query dasar dengan JOIN ke semua tabel yang relevan
$sql_base = "FROM pembayaran p
             JOIN warga w ON p.id_warga = w.id_warga
             JOIN users u_warga ON w.id_user = u_warga.id_user
             JOIN rt ON w.id_rt = rt.id_rt
             JOIN rw ON rt.id_rw = rw.id_rw
             JOIN jenis_iuran ji ON p.id_iuran = ji.id_iuran
             JOIN users u_pencatat ON p.dicatat_oleh = u_pencatat.id_user";

// 3. Buat kondisi WHERE secara dinamis berdasarkan filter
$where_conditions = ["p.tanggal_bayar BETWEEN ? AND ?"];
$params = [$start_date, $end_date];
$types = 'ss';

if (!empty($filter_rw)) {
    $where_conditions[] = "rw.id_rw = ?";
    $params[] = $filter_rw;
    $types .= 'i';
}
if (!empty($filter_rt)) {
    $where_conditions[] = "rt.id_rt = ?";
    $params[] = $filter_rt;
    $types .= 'i';
}
if (!empty($filter_iuran)) {
    $where_conditions[] = "ji.id_iuran = ?";
    $params[] = $filter_iuran;
    $types .= 'i';
}

$where_clause = " WHERE " . implode(" AND ", $where_conditions);

// 4. Query untuk data ringkasan (Total Pemasukan & Jumlah Transaksi)
$sql_summary = "SELECT COUNT(p.id_pembayaran) AS jumlah_transaksi, SUM(p.jumlah_bayar) AS total_pemasukan " . $sql_base . $where_clause;
$stmt_summary = $koneksi->prepare($sql_summary);
if (!empty($params)) {
    $stmt_summary->bind_param($types, ...$params);
}
$stmt_summary->execute();
$summary = $stmt_summary->get_result()->fetch_assoc();
$total_pemasukan = $summary['total_pemasukan'] ?? 0;
$jumlah_transaksi = $summary['jumlah_transaksi'] ?? 0;

// 5. Query untuk data detail di tabel
$sql_detail = "SELECT p.tanggal_bayar, u_warga.nama_lengkap AS nama_warga, rt.no_rt, rw.no_rw, ji.nama_iuran, p.periode_bulan, p.periode_tahun, p.jumlah_bayar, u_pencatat.nama_lengkap AS nama_pencatat " . $sql_base . $where_clause . " ORDER BY p.tanggal_bayar DESC";
$stmt_detail = $koneksi->prepare($sql_detail);
if (!empty($params)) {
    $stmt_detail->bind_param($types, ...$params);
}
$stmt_detail->execute();
$result_detail = $stmt_detail->get_result();

// Ambil data untuk dropdown filter
$data_rw_filter = $koneksi->query("SELECT id_rw, no_rw FROM rw ORDER BY no_rw ASC");
$data_rt_filter = $koneksi->query("SELECT id_rt, no_rt FROM rt ORDER BY no_rt ASC");
$data_iuran_filter = $koneksi->query("SELECT id_iuran, nama_iuran FROM jenis_iuran ORDER BY nama_iuran ASC");

?>

<div class="container-fluid px-4">
    <h1 class="mt-4">Laporan Keuangan</h1>
    <p class="text-muted">Analisis dan lihat rincian pemasukan iuran warga.</p>

    <div class="card shadow-sm mb-4">
        <div class="card-header"><i class="fas fa-filter me-1"></i>Filter Laporan</div>
        <div class="card-body">
            <form action="laporan_keuangan.php" method="GET">
                <div class="row g-3">
                    <div class="col-md-3"><input type="date" name="start_date" class="form-control" value="<?= htmlspecialchars($start_date) ?>"></div>
                    <div class="col-md-3"><input type="date" name="end_date" class="form-control" value="<?= htmlspecialchars($end_date) ?>"></div>
                    <div class="col-md-2">
                        <select name="rw" class="form-select">
                            <option value="">Semua RW</option>
                            <?php while($rw = $data_rw_filter->fetch_assoc()): ?>
                                <option value="<?= $rw['id_rw'] ?>" <?= $filter_rw == $rw['id_rw'] ? 'selected' : '' ?>>RW <?= htmlspecialchars($rw['no_rw']) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <select name="rt" class="form-select">
                            <option value="">Semua RT</option>
                            <?php while($rt = $data_rt_filter->fetch_assoc()): ?>
                                <option value="<?= $rt['id_rt'] ?>" <?= $filter_rt == $rt['id_rt'] ? 'selected' : '' ?>>RT <?= htmlspecialchars($rt['no_rt']) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-2"><button type="submit" class="btn btn-primary w-100">Terapkan</button></div>
                </div>
            </form>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-md-6">
            <div class="card bg-success text-white shadow">
                <div class="card-body">
                    <h6>Total Pemasukan</h6>
                    <h3 class="mb-0">Rp <?= number_format($total_pemasukan, 0, ',', '.') ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card bg-info text-white shadow">
                <div class="card-body">
                    <h6>Jumlah Transaksi</h6>
                    <h3 class="mb-0"><?= number_format($jumlah_transaksi) ?></h3>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header"><i class="fas fa-table me-1"></i>Detail Transaksi</div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>Tanggal Bayar</th>
                            <th>Nama Warga</th>
                            <th>Wilayah</th>
                            <th>Jenis Iuran</th>
                            <th>Periode</th>
                            <th>Jumlah</th>
                            <th>Dicatat Oleh</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result_detail->num_rows > 0): ?>
                            <?php while($row = $result_detail->fetch_assoc()): ?>
                                <tr>
                                    <td><?= date('d M Y, H:i', strtotime($row['tanggal_bayar'])) ?></td>
                                    <td><?= htmlspecialchars($row['nama_warga']) ?></td>
                                    <td>RT <?= htmlspecialchars($row['no_rt']) ?> / RW <?= htmlspecialchars($row['no_rw']) ?></td>
                                    <td><?= htmlspecialchars($row['nama_iuran']) ?></td>
                                    <td><?= date('F Y', mktime(0, 0, 0, $row['periode_bulan'], 1, $row['periode_tahun'])) ?></td>
                                    <td class="text-end">Rp <?= number_format($row['jumlah_bayar'], 0, ',', '.') ?></td>
                                    <td><?= htmlspecialchars($row['nama_pencatat']) ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="7" class="text-center">Tidak ada data transaksi untuk filter yang dipilih.</td></tr>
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