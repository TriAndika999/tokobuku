<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

require_once __DIR__ . '/config/koneksi.php';

/* ======================
   WAJIB LOGIN
====================== */
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

/* ======================
   CART HARUS ADA
====================== */
if (empty($_SESSION['cart'])) {
    header("Location: cart.php");
    exit;
}

$user_id = (int) $_SESSION['user']['id'];
$total = 0;
$items = [];

/* ======================
   AMBIL DATA CART LAGI
====================== */
foreach ($_SESSION['cart'] as $id => $qty) {
    $id  = (int) $id;
    $qty = (int) $qty;

    $q = mysqli_query($koneksi, "SELECT * FROM buku WHERE id=$id");
    $buku = mysqli_fetch_assoc($q);
    if (!$buku) continue;

    $subtotal = $buku['harga'] * $qty;
    $total += $subtotal;

    $items[] = [
        'id' => $id,
        'harga' => $buku['harga'],
        'qty' => $qty,
        'subtotal' => $subtotal
    ];
}

/* ======================
   SIMPAN TRANSAKSI (STATUS AWAL)
====================== */
$insert = mysqli_query(
    $koneksi,
    "INSERT INTO transaksi (user_id, total, status)
     VALUES ($user_id, $total, 'Menunggu Pembayaran')"
);

if (!$insert) {
    die("Gagal simpan transaksi: " . mysqli_error($koneksi));
}

$transaksi_id = mysqli_insert_id($koneksi);

/* ======================
   SIMPAN DETAIL TRANSAKSI
====================== */
foreach ($items as $item) {
    mysqli_query(
        $koneksi,
        "INSERT INTO transaksi_detail
        (transaksi_id, buku_id, harga, qty, subtotal)
        VALUES
        ($transaksi_id, {$item['id']},
         {$item['harga']}, {$item['qty']},
         {$item['subtotal']})"
    );
}

/* ======================
   UPDATE STATUS → DIPROSES
   (Karena user sudah klik "Saya Sudah Bayar")
====================== */
mysqli_query(
    $koneksi,
    "UPDATE transaksi 
     SET status='Diproses'
     WHERE id='$transaksi_id'"
);

/* ======================
   KOSONGKAN CART
====================== */
unset($_SESSION['cart']);

/* ======================
   REDIRECT KE POPUP SUKSES
====================== */
header("Location: sukses.php?order=success");
exit;
?>
