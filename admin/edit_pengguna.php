<?php 
require_once 'layout/header.php'; 
require_once 'layout/sidebar.php'; 

// Logika untuk mengambil data user yang akan diedit
$id_user_edit = $_GET['id'];
$query_edit = "SELECT * FROM users WHERE id_user = ?";
$stmt_edit = $koneksi->prepare($query_edit);
$stmt_edit->bind_param("i", $id_user_edit);
$stmt_edit->execute();
$result_edit = $stmt_edit->get_result();
$user_edit = $result_edit->fetch_assoc();

// Logika untuk memproses update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_lengkap = $_POST['nama_lengkap'];
    $username = $_POST['username'];
    $role = $_POST['role'];
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    // Query update dasar
    $sql_update = "UPDATE users SET nama_lengkap = ?, username = ?, role = ?, is_active = ? WHERE id_user = ?";
    $stmt_update = $koneksi->prepare($sql_update);
    $stmt_update->bind_param("sssii", $nama_lengkap, $username, $role, $is_active, $id_user_edit);
    $stmt_update->execute();
    
    // Cek jika password baru diisi
    if (!empty($_POST['password'])) {
        $hashed_password = password_hash($_POST['password'], PASSWORD_BCRYPT);
        $sql_update_pass = "UPDATE users SET password = ? WHERE id_user = ?";
        $stmt_pass = $koneksi->prepare($sql_update_pass);
        $stmt_pass->bind_param("si", $hashed_password, $id_user_edit);
        $stmt_pass->execute();
    }
    
    header("Location: manajemen_pengguna.php?status=edit_sukses");
    exit();
}
?>

<div class="container-fluid px-4">
    <h1 class="mt-4">Edit Pengguna</h1>
    
    <div class="card shadow-sm">
        <div class="card-body">
            <form action="edit_pengguna.php?id=<?= $id_user_edit ?>" method="POST">
                <div class="mb-3">
                    <label for="nama_lengkap" class="form-label">Nama Lengkap</label>
                    <input type="text" class="form-control" id="nama_lengkap" name="nama_lengkap" value="<?= htmlspecialchars($user_edit['nama_lengkap']) ?>" required>
                </div>
                <div class="mb-3">
                    <label for="username" class="form-label">Username</label>
                    <input type="text" class="form-control" id="username" name="username" value="<?= htmlspecialchars($user_edit['username']) ?>" required>
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">Password Baru (Kosongkan jika tidak diubah)</label>
                    <input type="password" class="form-control" id="password" name="password">
                </div>
                 <div class="mb-3">
                    <label for="role" class="form-label">Role</label>
                    <select class="form-select" id="role" name="role" required>
                        <option value="Admin" <?= $user_edit['role'] == 'Admin' ? 'selected' : '' ?>>Admin</option>
                        <option value="RW" <?= $user_edit['role'] == 'RW' ? 'selected' : '' ?>>RW</option>
                        <option value="RT" <?= $user_edit['role'] == 'RT' ? 'selected' : '' ?>>RT</option>
                        <option value="Warga" <?= $user_edit['role'] == 'Warga' ? 'selected' : '' ?>>Warga</option>
                    </select>
                </div>
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="is_active" id="is_active" <?= $user_edit['is_active'] ? 'checked' : '' ?>>
                    <label class="form-check-label" for="is_active">
                        Akun Aktif
                    </label>
                </div>
                <button type="submit" class="btn btn-success">Update Pengguna</button>
                <a href="manajemen_pengguna.php" class="btn btn-secondary">Batal</a>
            </form>
        </div>
    </div>
</div>

<?php 
require_once 'layout/footer.php'; 
?>