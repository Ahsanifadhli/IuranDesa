<?php
// 1. WAJIB: Memulai session agar kita bisa mengakses dan menghancurkannya
session_start();

// 2. Kosongkan semua variabel di dalam array $_SESSION
$_SESSION = array();

// 3. Hancurkan session itu sendiri
session_destroy();

// 4. Arahkan pengguna kembali ke halaman login
header("Location: login.php");
exit(); // Pastikan tidak ada kode lain yang dieksekusi setelah ini
?>