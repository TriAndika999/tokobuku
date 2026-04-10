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

$metode  = $_SESSION['metode_bayar'] ?? 'cod';
$user_id = (int) $_SESSION['user']['id'];
$total   = 0;
$items   = [];

/* ======================
   HITUNG KERANJANG
====================== */
$cartCount = 0;
if (!empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $qty) {
        $cartCount += (int)$qty;
    }
}

/* ======================
   AMBIL DATA CART
====================== */
foreach ($_SESSION['cart'] as $id => $qty) {
    $id  = (int) $id;
    $qty = (int) $qty;

    $q    = mysqli_query($koneksi, "SELECT * FROM buku WHERE id=$id");
    $buku = mysqli_fetch_assoc($q);
    if (!$buku) continue;

    $subtotal = $buku['harga'] * $qty;
    $total   += $subtotal;

    $items[] = [
        'id'       => $id,
        'judul'    => $buku['judul'],
        'harga'    => $buku['harga'],
        'qty'      => $qty,
        'subtotal' => $subtotal
    ];
}

/* ======================
   PROSES CHECKOUT COD
====================== */
if (isset($_POST['checkout'])) {

    foreach ($items as $item) {
        $cek  = mysqli_query($koneksi, "SELECT stok FROM buku WHERE id={$item['id']}");
        $data = mysqli_fetch_assoc($cek);
        if ($data['stok'] < $item['qty']) {
            die("Stok untuk {$item['judul']} tidak cukup!");
        }
    }

    $insert = mysqli_query(
        $koneksi,
        "INSERT INTO transaksi (user_id, total, status)
         VALUES ($user_id, $total, 'Menunggu Pembayaran')"
    );

    $transaksi_id = mysqli_insert_id($koneksi);

    foreach ($items as $item) {
        mysqli_query($koneksi,
            "INSERT INTO transaksi_detail (transaksi_id, buku_id, harga, qty, subtotal)
             VALUES ($transaksi_id, {$item['id']}, {$item['harga']}, {$item['qty']}, {$item['subtotal']})"
        );
        mysqli_query($koneksi,
            "UPDATE buku SET stok = stok - {$item['qty']} WHERE id = {$item['id']}"
        );
    }

    unset($_SESSION['cart']);
    header("Location: sukses.php?order=success");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout – TokoBuku</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<!-- ═══════════════ NAVBAR ═══════════════ -->
<nav class="navbar" id="mainNav">
    <div class="nav-inner">

        <a href="index.php" class="nav-brand">
            <span class="brand-icon"><img src="images/logo (2).png" alt="Logo"></span>
            <span>TokoBuku</span>
        </a>

        <a href="buku.php" class="nav-link">
            <span class="nl-icon">📚</span>
            <span>Buku</span>
        </a>

        <div class="nav-actions">
            <a href="cart.php" class="nav-link nav-cart-btn">
                <span class="nl-icon">🛒</span>
                <span>Keranjang</span>
                <?php if ($cartCount > 0): ?>
                    <span class="cart-badge"><?= $cartCount; ?></span>
                <?php endif; ?>
            </a>

            <a href="riwayat.php" class="nav-link">
                <span class="nl-icon">📦</span>
                <span>Riwayat</span>
            </a>

            <a href="profil.php" class="user-chip">
                <span class="user-avatar"><?= strtoupper(substr($_SESSION['user']['nama'], 0, 1)); ?></span>
                Halo, <?= htmlspecialchars(explode(' ', $_SESSION['user']['nama'])[0]); ?>
            </a>

            <a href="logout.php" class="nav-link nav-logout">
                <span class="nl-icon">🚪</span>
                <span>Keluar</span>
            </a>
        </div>

    </div>
</nav>

<!-- ═══════════════ PAGE HERO ═══════════════ -->
<section class="catalog-hero">
    <div class="catalog-hero-shapes">
        <span class="cs1"></span>
        <span class="cs2"></span>
    </div>
    <div class="catalog-hero-inner">
        <div class="catalog-hero-text">
            <div class="catalog-hero-label">🛍️ Proses Pembelian</div>
            <h1 class="catalog-hero-title">Konfirmasi <em>Checkout</em></h1>
            <p class="catalog-hero-sub">Periksa pesananmu sebelum melanjutkan pembayaran</p>
        </div>
        <div class="catalog-hero-badge">
            📍 Langkah 2 dari 2
        </div>
    </div>
</section>

<!-- ═══════════════ CONTENT ═══════════════ -->
<div style="max-width:900px; margin:0 auto; padding:32px 28px 56px;">

    <a href="datadiri.php" class="btn-back" style="margin-bottom:24px;">← Ubah Data Pengiriman</a>

    <!-- Order Summary Card -->
    <div class="sidebar-card" style="margin-top:20px;">

        <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:18px;">
            <div style="font-size:15px; font-weight:700; color:var(--text);">🧾 Ringkasan Pesanan</div>
            <span style="font-size:13px; color:var(--text-muted);">
                Login sebagai: <strong style="color:var(--blue);"><?= htmlspecialchars($_SESSION['user']['nama']); ?></strong>
            </span>
        </div>

        <table class="cart-table" style="table-layout:auto;">
            <thead>
                <tr>
                    <th>Buku</th>
                    <th style="text-align:right;">Harga</th>
                    <th style="text-align:center;">Qty</th>
                    <th style="text-align:right;">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($item['judul']); ?></strong></td>
                    <td style="text-align:right; color:var(--text-muted);">
                        Rp <?= number_format($item['harga'], 0, ',', '.'); ?>
                    </td>
                    <td style="text-align:center; font-weight:700;"><?= $item['qty']; ?></td>
                    <td style="text-align:right; font-weight:800; color:var(--blue);">
                        Rp <?= number_format($item['subtotal'], 0, ',', '.'); ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="cart-summary" style="margin-top:12px;">
            <span>Total Pembayaran</span>
            <strong style="color:var(--blue); font-size:20px;">
                Rp <?= number_format($total, 0, ',', '.'); ?>
            </strong>
        </div>
    </div>

    <!-- Payment Section -->
    <?php if ($metode == 'qris'): ?>

    <div class="qris-box" style="margin-top:20px;">
        <h3 style="font-size:18px; font-weight:800; margin-bottom:6px;">Scan QRIS untuk Membayar</h3>
        <p style="color:var(--text-muted); font-size:14px; margin-bottom:16px;">
            Gunakan aplikasi apapun: OVO, DANA, GoPay, ShopeePay, Mobile Banking, dll
        </p>
        <img src="images/qris.png" class="qris-img" alt="QRIS">
        <p style="font-size:13px; color:var(--text-muted); margin-top:14px; margin-bottom:18px;">
            Setelah melakukan pembayaran, klik tombol di bawah ini
        </p>
        <form action="konfirmasi_bayar.php" method="POST">
            <button type="submit" class="card-btn"
                    style="padding:12px 32px; font-size:14px; margin:0 auto; display:inline-flex;">
                ✅ Saya Sudah Bayar
            </button>
        </form>
    </div>

    <?php else: ?>

    <div class="cod-box" style="margin-top:20px;">
        <h3 style="font-size:18px; font-weight:800; margin-bottom:8px;">💵 Pembayaran COD</h3>
        <p style="color:#92400e; font-size:14px; margin-bottom:20px;">
            Siapkan uang tunai sebesar
            <strong>Rp <?= number_format($total, 0, ',', '.'); ?></strong>
            saat barang tiba di depan pintu.
        </p>
        <form method="POST">
            <button type="submit" name="checkout" class="card-btn"
                    style="padding:12px 32px; font-size:14px; margin:0 auto; display:inline-flex;">
                ✅ Konfirmasi Pesanan COD
            </button>
        </form>
    </div>

    <?php endif; ?>

</div>

<!-- ═══════════════ FOOTER ═══════════════ -->
<footer class="site-footer">
    <div class="footer-inner">
        <div class="footer-grid">
            <div>
                <div class="footer-brand">
                    <img src="images/logo (2).png" alt="Logo">
                    TokoBuku
                </div>
                <p class="footer-desc">Platform toko buku online modern untuk semua kalangan.</p>
            </div>
            <div>
                <div class="footer-heading">Menu</div>
                <a href="index.php"   class="footer-link">Home</a>
                <a href="buku.php"    class="footer-link">Katalog Buku</a>
                <a href="cart.php"    class="footer-link">Keranjang</a>
                <a href="riwayat.php" class="footer-link">Riwayat Pesanan</a>
            </div>
            <div>
                <div class="footer-heading">Kontak</div>
                <a href="tel:081234567890"           class="footer-link">📞 0812-3456-7890</a>
                <a href="mailto:dikajoy94@gmail.com" class="footer-link">✉️ dikajoy94@gmail.com</a>
            </div>
        </div>
        <div class="footer-bottom">
            <span>© 2026 Toko Buku Online • All rights reserved</span>
        </div>
    </div>
</footer>

<script>
window.addEventListener('scroll', function () {
    document.querySelector('.navbar').classList.toggle('scrolled', window.scrollY > 60);
});
</script>

</body>
</html>