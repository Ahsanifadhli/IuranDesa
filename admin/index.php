<?php 
// 1. Memanggil file layout
require_once 'layout/header.php'; 
require_once 'layout/sidebar.php'; 

// --- LOGIKA UNTUK MENGAMBIL DATA STATISTIK ---

// Query untuk Total RW
$query_rw = "SELECT COUNT(id_rw) AS total_rw FROM rw";
$result_rw = $koneksi->query($query_rw);
$total_rw = $result_rw->fetch_assoc()['total_rw'];

// Query untuk Total RT
$query_rt = "SELECT COUNT(id_rt) AS total_rt FROM rt";
$result_rt = $koneksi->query($query_rt);
$total_rt = $result_rt->fetch_assoc()['total_rt'];

// Query untuk Jumlah Warga Aktif
$query_warga = "SELECT COUNT(id_warga) AS total_warga FROM warga WHERE status_tinggal = 'Aktif'";
$result_warga = $koneksi->query($query_warga);
$total_warga = $result_warga->fetch_assoc()['total_warga'];

// Query untuk Pembayaran Bulan Ini
$bulan_ini = date('m');
$tahun_ini = date('Y');
$query_pembayaran = "SELECT SUM(jumlah_bayar) AS total_pembayaran FROM pembayaran WHERE periode_bulan = $bulan_ini AND periode_tahun = $tahun_ini";
$result_pembayaran = $koneksi->query($query_pembayaran);
$total_pembayaran = $result_pembayaran->fetch_assoc()['total_pembayaran'];
// Jika tidak ada pembayaran, hasilnya NULL. Kita ubah jadi 0.
$total_pembayaran = $total_pembayaran ?: 0;


// --- LOGIKA UNTUK DATA GRAFIK (IURAN PER RW) ---

// Query untuk mengambil total iuran yang terkumpul per RW untuk bulan ini
$sql_chart = "SELECT rw.no_rw, SUM(p.jumlah_bayar) AS total_iuran
              FROM pembayaran p
              JOIN warga w ON p.id_warga = w.id_warga
              JOIN rt ON w.id_rt = rt.id_rt
              JOIN rw ON rt.id_rw = rw.id_rw
              WHERE p.periode_bulan = $bulan_ini AND p.periode_tahun = $tahun_ini
              GROUP BY rw.no_rw
              ORDER BY rw.no_rw ASC";

$result_chart = $koneksi->query($sql_chart);

// Siapkan array kosong untuk label dan data grafik
$chart_labels = [];
$chart_data = [];

if ($result_chart->num_rows > 0) {
    while($row = $result_chart->fetch_assoc()) {
        $chart_labels[] = "RW " . $row['no_rw']; // Contoh: "RW 001"
        $chart_data[] = $row['total_iuran'];
    }
}

?>

<!-- KONTEN UTAMA HALAMAN DIMULAI DI SINI -->
<div class="container-fluid px-4">
    <h1 class="mt-4">Dashboard</h1>
    <p class="text-muted">Ringkasan data sistem iuran warga untuk bulan <?= date('F Y') ?>.</p>
    
    <div class="row g-4 mb-4">
    <!-- Total RW -->
    <div class="col-md-3">
        <div class="card border-start border-primary border-4 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <!-- Data dinamis dari database -->
                        <h4 class="text-primary"><?= $total_rw ?></h4>
                        <p class="mb-0 text-muted">Total RW</p>
                    </div>
                    <i class="fas fa-map-marked-alt fa-2x text-primary opacity-25"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Total RT -->
    <div class="col-md-3">
        <div class="card border-start border-success border-4 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <!-- Data dinamis dari database -->
                        <h4 class="text-success"><?= $total_rt ?></h4>
                        <p class="mb-0 text-muted">Total RT</p>
                    </div>
                    <i class="fas fa-building fa-2x text-success opacity-25"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Jumlah Warga -->
    <div class="col-md-3">
        <div class="card border-start border-info border-4 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <!-- Data dinamis dari database -->
                        <h4 class="text-info"><?= number_format($total_warga) ?></h4>
                        <p class="mb-0 text-muted">Jumlah Warga Aktif</p>
                    </div>
                    <i class="fas fa-users fa-2x text-info opacity-25"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Pembayaran Bulan Ini -->
</div>

    <!-- Baris untuk Grafik -->
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-header">
                    <h5 class="card-title mb-0"><i class="fas fa-chart-bar me-2"></i>Grafik Pemasukan Iuran per RW (Bulan Ini)</h5>
                </div>
                <div class="card-body">
                    <!-- Jika tidak ada data, tampilkan pesan -->
                    <?php if (empty($chart_data)): ?>
                        <div class="alert alert-warning text-center">Belum ada data pembayaran untuk bulan ini.</div>
                    <?php else: ?>
                        <!-- Canvas untuk menampung grafik -->
                        <canvas id="iuranChart"></canvas>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

</div>
<!-- AKHIR KONTEN UTAMA -->

<!-- SCRIPT JS UNTUK GRAFIK DILETAKKAN SEBELUM FOOTER -->
<!-- Pastikan Chart.js sudah dipanggil di footer.php -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    // Hanya jalankan script jika elemen canvas ada
    const iuranChartCanvas = document.getElementById('iuranChart');
    if (iuranChartCanvas) {
        const ctx = iuranChartCanvas.getContext('2d');

        // Mengambil data dari variabel PHP dan mengubahnya menjadi format JavaScript
        const chartLabels = <?php echo json_encode($chart_labels); ?>;
        const chartData = <?php echo json_encode($chart_data); ?>;

        new Chart(ctx, {
            type: 'bar', // Tipe grafik: bar, line, pie, dll.
            data: {
                labels: chartLabels,
                datasets: [{
                    label: 'Iuran Terkumpul (Rp)',
                    data: chartData,
                    backgroundColor: 'rgba(67, 97, 238, 0.8)', // Warna utama dengan sedikit transparansi
                    borderColor: 'rgba(67, 97, 238, 1)',
                    borderWidth: 1,
                    borderRadius: 5
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            // Format label sumbu Y sebagai Rupiah
                            callback: function(value, index, values) {
                                return 'Rp ' + new Intl.NumberFormat('id-ID').format(value);
                            }
                        }
                    }
                },
                plugins: {
                    tooltip: {
                        callbacks: {
                            // Format tooltip sebagai Rupiah
                            label: function(context) {
                                let label = context.dataset.label || '';
                                if (label) {
                                    label += ': ';
                                }
                                if (context.parsed.y !== null) {
                                    label += 'Rp ' + new Intl.NumberFormat('id-ID').format(context.parsed.y);
                                }
                                return label;
                            }
                        }
                    }
                }
            }
        });
    }
</script>

<?php 
require_once 'layout/footer.php'; 
?>