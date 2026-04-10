<?php
session_start();
require_once __DIR__ . '/../config/koneksi.php';

if (!isset($_SESSION['admin'])) {
    header("Location: ../login.php");
    exit;
}

$id = (int) $_GET['id'];

// Jangan hapus jika ada di tabel admin
$cek_admin = mysqli_query($koneksi, "SELECT id FROM admin WHERE id=$id");
if (!$cek_admin || mysqli_num_rows($cek_admin) == 0) {
    mysqli_query($koneksi, "DELETE FROM users WHERE id=$id");
}

header("Location: users.php");
exit;