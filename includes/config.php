<?php


define('DB_SERVER', '127.0.0.1');
define('DB_USERNAME', 'u985354573_Ahsani');
define('DB_PASSWORD', 'DesakuSigma1234');
define('DB_NAME', 'u985354573_iurandesa');

// 2. Buat koneksi ke database
// Saya ganti nama variabelnya menjadi $koneksi agar konsisten dengan kode proses_login.php Anda
$koneksi = mysqli_connect(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

// 3. Cek koneksi
if($koneksi === false){
    // Jika koneksi gagal, hentikan semua eksekusi dan tampilkan error.
    // Pesan ini akan tercatat di Error Log jika display_errors mati.
    die("FATAL ERROR: Tidak bisa terhubung ke database. " . mysqli_connect_error());
}

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

?>