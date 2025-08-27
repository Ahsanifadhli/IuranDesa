<?php 
require_once 'layout/header.php'; 
require_once 'layout/sidebar.php'; 

$id_user_login = $_SESSION['user_id'];
$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Ambil data dari form
    $nama_lengkap = $_POST['nama_lengkap'];
    $email = $_POST['email'];
    $no_hp = $_POST['no_hp'];

    // --- PERBAIKAN LOGIKA FOTO ---
    // Siapkan query update dasar tanpa foto
    $sql_update_user = "UPDATE users SET nama_lengkap = ?, email = ?, no_hp = ? WHERE id_user = ?";
    $params = [$nama_lengkap, $email, $no_hp, $id_user_login];
    $types = "sssi";

    // Cek apakah ada file baru yang di-upload
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {
        $target_dir = "../assets/img/profil/";
        $nama_file_baru = uniqid() . '-' . basename($_FILES["foto"]["name"]);
        $target_file = $target_dir . $nama_file_baru;

        if (move_uploaded_file($_FILES["foto"]["tmp_name"], $target_file)) {
            // Jika upload berhasil, hapus foto lama
            $foto_lama = $_POST['foto_lama'];
            if (!empty($foto_lama) && file_exists($target_dir . $foto_lama)) {
                unlink($target_dir . $foto_lama);
            }
            
            // Tambahkan update kolom foto ke query
            $sql_update_user = "UPDATE users SET nama_lengkap = ?, email = ?, no_hp = ?, foto = ? WHERE id_user = ?";
            $params = [$nama_lengkap, $email, $no_hp, $nama_file_baru, $id_user_login];
            $types = "ssssi";
        } else {
            $error_message = "Maaf, terjadi error saat mengupload file.";
        }
    }

    // Jalankan query update user jika tidak ada error upload
    if (empty($error_message)) {
        $stmt_update_user = $koneksi->prepare($sql_update_user);
        $stmt_update_user->bind_param($types, ...$params);
        
        if ($stmt_update_user->execute()) {
            $_SESSION['nama_lengkap'] = $nama_lengkap; // Update nama di session juga
            $success_message = "Profil berhasil diupdate.";
        } else {
            $error_message = "Gagal mengupdate profil.";
        }
    }

    // --- PERBAIKAN 2: Penanganan input password yang aman ---
    $password_lama = $_POST['password_lama'] ?? '';
    $password_baru = $_POST['password_baru'] ?? '';
    $konfirmasi_password = $_POST['konfirmasi_password'] ?? '';

    // Logika hanya berjalan jika field password baru diisi (dan juga password lama untuk verifikasi)
    if (!empty($password_lama) && !empty($password_baru) && !empty($konfirmasi_password)) {
        $query_pass = $koneksi->query("SELECT password FROM users WHERE id_user = $id_user_login");
        $user_pass = $query_pass->fetch_assoc();

        if (password_verify($password_lama, $user_pass['password'])) {
            if ($password_baru === $konfirmasi_password) {
                $hashed_password_baru = password_hash($password_baru, PASSWORD_BCRYPT);
                $stmt_update_pass = $koneksi->prepare("UPDATE users SET password = ? WHERE id_user = ?");
                $stmt_update_pass->bind_param("si", $hashed_password_baru, $id_user_login);
                if ($stmt_update_pass->execute()) {
                    $success_message .= " Password juga berhasil diganti.";
                } else {
                    $error_message .= " Gagal mengganti password.";
                }
            } else {
                $error_message .= " Konfirmasi password baru tidak cocok.";
            }
        } else {
            $error_message .= " Password lama salah.";
        }
    }
}

// Ambil data terbaru untuk ditampilkan di form
$query_user = $koneksi->prepare("SELECT * FROM users WHERE id_user = ?");
$query_user->bind_param("i", $id_user_login);
$query_user->execute();
$user = $query_user->get_result()->fetch_assoc();
?>

<div class="container-fluid px-4">
    <h1 class="mt-4">Edit Profil</h1>
    <p class="text-muted">Perbarui informasi profil dan data login Anda.</p>

    <?php if ($success_message): ?><div class="alert alert-success"><?= $success_message ?></div><?php endif; ?>
    <?php if ($error_message): ?><div class="alert alert-danger"><?= $error_message ?></div><?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-body">
            <form action="edit_profil.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="foto_lama" value="<?= htmlspecialchars($user['foto']) ?>">
                <div class="row">
                    <div class="col-md-4 text-center">
                        <h5>Foto Profil</h5>
                        <?php 
                            // DIUBAH: Cek dan ambil dari kolom 'foto'
                            $path_foto = "../../assets/img/profil/" . $user['foto'];
                            if (empty($user['foto']) || !file_exists($path_foto)) {
                                $path_foto = "https://ui-avatars.com/api/?name=" . urlencode($user['nama_lengkap']) . "&background=random";
                            }
                        ?>
                        <img src="<?= $path_foto ?>" 
                            alt="Foto Profil" 
                            class="img-thumbnail rounded-circle mb-3" 
                            style="width: 150px; height: 150px; object-fit: cover;">
                        <div class="mb-3">
                            <label for="foto" class="form-label">Ganti Foto (Opsional)</label>
                            <input class="form-control form-control-sm" type="file" id="foto" name="foto">
                        </div>
                    </div>
                    <div class="col-md-8">
                        <h5>Data Diri</h5>
                        <div class="mb-3">
                            <label for="nama_lengkap" class="form-label">Nama Lengkap</label>
                            <input type="text" class="form-control" id="nama_lengkap" name="nama_lengkap" value="<?= htmlspecialchars($user['nama_lengkap']) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="email" name="email" value="<?= htmlspecialchars($user['email']) ?>">
                        </div>
                        <div class="mb-3">
                            <label for="no_hp" class="form-label">No. Handphone</label>
                            <input type="tel" class="form-control" id="no_hp" name="no_hp" value="<?= htmlspecialchars($user['no_hp']) ?>">
                        </div>
                    </div>
                </div>
                
                <hr>
                
                <h5 class="mb-3">Ubah Password</h5>
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label for="password_lama" class="form-label">Password Lama</label>
                        <input type="password" class="form-control" id="password_lama" name="password_lama">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="password_baru" class="form-label">Password Baru</label>
                        <input type="password" class="form-control" id="password_baru" name="password_baru">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="konfirmasi_password" class="form-label">Konfirmasi Password</label>
                        <input type="password" class="form-control" id="konfirmasi_password" name="konfirmasi_password">
                    </div>
                </div>
                <div class="alert alert-info">
                    <small>Biarkan kosong jika tidak ingin mengubah password</small>
                </div>
                
                <button type="submit" class="btn btn-success"><i class="fas fa-save me-2"></i>Simpan Perubahan</button>
            </form>
        </div>
    </div>
</div>

<?php 
require_once 'layout/footer.php'; 
?>