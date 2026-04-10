<?php
session_start();
include 'config/koneksi.php';

if (!isset($_SESSION['user'])) {
    echo "<script>alert('Login dulu'); window.history.back();</script>";
    exit;
}

$id_user = $_SESSION['user']['id'];
$id_buku = isset($_POST['id_buku']) ? intval($_POST['id_buku']) : 0;
$rating  = isset($_POST['rating']) ? intval($_POST['rating']) : 0;

if ($id_buku <= 0 || $rating < 1 || $rating > 5) {
    echo "<script>alert('Rating tidak valid'); window.history.back();</script>";
    exit;
}

$cekBeli = mysqli_query($koneksi, "
    SELECT td.id
    FROM transaksi_detail td
    JOIN transaksi t ON td.transaksi_id = t.id
    WHERE t.user_id = '$id_user'
    AND td.buku_id = '$id_buku'
    AND t.status IN ('selesai','dibayar')
");

if (mysqli_num_rows($cekBeli) == 0) {
    echo "<script>alert('Kamu hanya bisa memberi rating pada buku yang sudah dibeli'); window.history.back();</script>";
    exit;
}

/* ============ SIMPAN / UPDATE RATING ================= */
$cek = mysqli_query($koneksi, "SELECT * FROM rating WHERE id_user='$id_user' AND id_buku='$id_buku'");

if (mysqli_num_rows($cek) > 0) {
    mysqli_query($koneksi, "UPDATE rating SET rating='$rating', created_at=NOW() WHERE id_user='$id_user' AND id_buku='$id_buku'");
} else {
    mysqli_query($koneksi, "INSERT INTO rating(id_user, id_buku, rating) VALUES('$id_user','$id_buku','$rating')");
}
/* ===================================================== */

header("Location: detail.php?id=".$id_buku);
exit;
?>
