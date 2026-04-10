<?php
session_start();
require_once __DIR__ . '/../config/koneksi.php';

// 🔒 Cek login admin
if (!isset($_SESSION['admin'])) {
    header("Location: ../login.php");
    exit;
}

// ❗ Ambil ID
if (!isset($_GET['id'])) {
    header("Location: buku.php");
    exit;
}

$id = (int) $_GET['id'];

// 🔍 Ambil data buku
$q = mysqli_query($koneksi, "SELECT * FROM buku WHERE id = $id");
$data = mysqli_fetch_assoc($q);

if (!$data) {
    header("Location: buku.php");
    exit;
}

// 🚫 CEK STOK
if ($data['stok'] > 0) {
    header("Location: buku.php?error=stok_masih_ada");
    exit;
}

// 🗑️ Hapus dari DB
mysqli_query($koneksi, "DELETE FROM buku WHERE id = $id");

// 🔥 Hapus gambar
if (!empty($data['gambar']) && file_exists("../images/" . $data['gambar'])) {
    unlink("../images/" . $data['gambar']);
}

// ✅ Redirect sukses
header("Location: buku.php?hapus=success");
exit;