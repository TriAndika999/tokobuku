<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../config/koneksi.php';

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

if (isset($_POST['simpan'])) {
    $judul   = $_POST['judul'];
    $penulis = $_POST['penulis'];
    $harga   = (int) $_POST['harga'];
    $gambar  = $_POST['gambar'];

    mysqli_query(
        $koneksi,
        "INSERT INTO buku (judul, penulis, harga, gambar)
         VALUES ('$judul', '$penulis', $harga, '$gambar')"
    );

    header("Location: buku.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tambah Buku</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body class="auth-page">

<section class="auth-container">
    <h2>Tambah Buku</h2>

    <form method="post">
        <input type="text" name="judul" placeholder="Judul Buku" required>
        <input type="text" name="penulis" placeholder="Penulis" required>
        <input type="number" name="harga" placeholder="Harga" required>
        <input type="text" name="gambar" placeholder="Path gambar (contoh: images/buku.jpg)" required>

        <button type="submit" name="simpan">Simpan</button>
    </form>

    <p class="auth-link">
        <a href="buku.php">← Kembali</a>
    </p>
</section>

</body>
</html>
