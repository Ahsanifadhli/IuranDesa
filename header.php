<?php
/* ================================================================== */
/* File: header.php (di folder utama)                               */
/* ================================================================== */
session_start();
require_once 'includes/config.php';

// Proteksi Halaman: Cek apakah pengguna sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?= htmlspecialchars($_SESSION['role']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Hubungkan ke CSS baru kita -->
    <link rel="stylesheet" href="assets/css/dashboard_style.css"> 
</head>
<body>
    <div class="d-flex" id="wrapper">