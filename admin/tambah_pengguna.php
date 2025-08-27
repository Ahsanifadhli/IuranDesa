<?php 
require_once 'layout/header.php'; 
require_once 'layout/sidebar.php'; 

$error_message = '';
// Logika untuk memproses form saat di-submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Ambil semua data dari form
    $nama_lengkap = $_POST['nama_lengkap'];
    $username = $_POST['username'];
    $password = $_POST['password'];
    $role = $_POST['role'];
    
    // Hash password untuk keamanan
    $hashed_password = password_hash($password, PASSWORD_BCRYPT);

    // Mulai transaksi database untuk memastikan semua query berhasil
    $koneksi->begin_transaction();
    try {
        // 1. Insert ke tabel 'users'
        $stmt_user = $koneksi->prepare("INSERT INTO users (nama_lengkap, username, password, role) VALUES (?, ?, ?, ?)");
        $stmt_user->bind_param("ssss", $nama_lengkap, $username, $hashed_password, $role);
        $stmt_user->execute();
        $id_user_baru = $koneksi->insert_id; // Ambil ID user yang baru saja dibuat

        // 2. Insert ke tabel spesifik berdasarkan role
        if ($role === 'RW') {
            $no_rw = $_POST['no_rw'];
            $stmt_role = $koneksi->prepare("INSERT INTO rw (id_user, no_rw) VALUES (?, ?)");
            $stmt_role->bind_param("is", $id_user_baru, $no_rw);
            $stmt_role->execute();
        } elseif ($role === 'RT') {
            $no_rt = $_POST['no_rt'];
            $id_rw = $_POST['id_rw'];
            $stmt_role = $koneksi->prepare("INSERT INTO rt (id_user, id_rw, no_rt) VALUES (?, ?, ?)");
            $stmt_role->bind_param("iis", $id_user_baru, $id_rw, $no_rt);
            $stmt_role->execute();
        } elseif ($role === 'Warga') {
            $id_rt = $_POST['id_rt'];
            $no_kk = $_POST['no_kk'];
            $alamat = $_POST['alamat_lengkap'];
            $stmt_role = $koneksi->prepare("INSERT INTO warga (id_user, id_rt, no_kk, alamat_lengkap) VALUES (?, ?, ?, ?)");
            $stmt_role->bind_param("iiss", $id_user_baru, $id_rt, $no_kk, $alamat);
            $stmt_role->execute();
        }

        // Jika semua berhasil, commit transaksi
        $koneksi->commit();
        header("Location: manajemen_pengguna.php?status=tambah_sukses");
        exit();

    } catch (Exception $e) {
        // Jika ada error, rollback semua perubahan
        $koneksi->rollback();
        $error_message = "Gagal menambahkan pengguna: " . $e->getMessage();
    }
}

// Ambil data RW dan RT untuk dropdown
$data_rw = $koneksi->query("SELECT * FROM rw ORDER BY no_rw ASC");
$data_rt = $koneksi->query("SELECT * FROM rt ORDER BY no_rt ASC");
?>

<div class="container-fluid px-4">
    <h1 class="mt-4">Tambah Pengguna Baru</h1>
    <p class="text-muted">Buat akun baru untuk Admin, RW, RT, atau Warga.</p>

    <div class="card shadow-sm">
        <div class="card-body">
            <?php if($error_message): ?>
                <div class="alert alert-danger"><?= $error_message ?></div>
            <?php endif; ?>

            <form action="tambah_pengguna.php" method="POST">
                <div class="row">
                    <div class="col-md-6">
                        <h5>Data Akun</h5>
                        <div class="mb-3">
                            <label for="nama_lengkap" class="form-label">Nama Lengkap</label>
                            <input type="text" class="form-control" id="nama_lengkap" name="nama_lengkap" required>
                        </div>
                        <div class="mb-3">
                            <label for="username" class="form-label">Username</label>
                            <input type="text" class="form-control" id="username" name="username" required>
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" class="form-control" id="password" name="password" required>
                        </div>
                        <div class="mb-3">
                            <label for="role" class="form-label">Role</label>
                            <select class="form-select" id="role" name="role" required>
                                <option value="">Pilih Role...</option>
                                <option value="Admin">Admin</option>
                                <option value="RW">RW</option>
                                <option value="RT">RT</option>
                                <option value="Warga">Warga</option>
                            </select>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <h5>Data Spesifik Role</h5>
                        
                        <div id="form-rw" class="role-form d-none">
                            <div class="mb-3">
                                <label for="no_rw" class="form-label">Nomor RW</label>
                                <input type="text" class="form-control" id="no_rw" name="no_rw" placeholder="Contoh: 001">
                            </div>
                        </div>

                        <div id="form-rt" class="role-form d-none">
                            <div class="mb-3">
                                <label for="no_rt" class="form-label">Nomor RT</label>
                                <input type="text" class="form-control" id="no_rt" name="no_rt" placeholder="Contoh: 001">
                            </div>
                            <div class="mb-3">
                                <label for="id_rw_for_rt" class="form-label">Di Bawah RW</label>
                                <select class="form-select" id="id_rw_for_rt" name="id_rw">
                                    <option value="">Pilih RW...</option>
                                    <?php while($rw = $data_rw->fetch_assoc()): ?>
                                        <option value="<?= $rw['id_rw'] ?>">RW <?= htmlspecialchars($rw['no_rw']) ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div id="form-warga" class="role-form d-none">
                            <div class="mb-3">
                                <label for="no_kk" class="form-label">Nomor KK</label>
                                <input type="text" class="form-control" id="no_kk" name="no_kk">
                            </div>
                            <div class="mb-3">
                                <label for="alamat_lengkap" class="form-label">Alamat Lengkap</label>
                                <textarea class="form-control" id="alamat_lengkap" name="alamat_lengkap" rows="2"></textarea>
                            </div>
                            <div class="mb-3">
                                <label for="id_rt_for_warga" class="form-label">Masuk ke RT</label>
                                <select class="form-select" id="id_rt_for_warga" name="id_rt">
                                    <option value="">Pilih RT...</option>
                                    <?php $data_rt->data_seek(0); // Reset pointer hasil query ?>
                                    <?php while($rt = $data_rt->fetch_assoc()): ?>
                                        <option value="<?= $rt['id_rt'] ?>">RT <?= htmlspecialchars($rt['no_rt']) ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <hr>
                <button type="submit" class="btn btn-success">Simpan Pengguna</button>
                <a href="manajemen_pengguna.php" class="btn btn-secondary">Batal</a>
            </form>
        </div>
    </div>
</div>

<script>
// JavaScript untuk menampilkan form dinamis berdasarkan role yang dipilih
document.getElementById('role').addEventListener('change', function() {
    // Sembunyikan semua form spesifik role terlebih dahulu
    document.querySelectorAll('.role-form').forEach(form => {
        form.classList.add('d-none');
    });

    // Ambil nilai role yang dipilih
    const selectedRole = this.value;

    // Tampilkan form yang sesuai
    if (selectedRole === 'RW') {
        document.getElementById('form-rw').classList.remove('d-none');
    } else if (selectedRole === 'RT') {
        document.getElementById('form-rt').classList.remove('d-none');
    } else if (selectedRole === 'Warga') {
        document.getElementById('form-warga').classList.remove('d-none');
    }
});
</script>

<?php 
require_once 'layout/footer.php'; 
?>