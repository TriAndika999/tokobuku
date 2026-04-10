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

$user_id = (int) $_SESSION['user']['id'];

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
   AMBIL DATA TRANSAKSI
====================== */
$query = mysqli_query(
    $koneksi,
    "SELECT id, total, status, created_at
     FROM transaksi
     WHERE user_id = $user_id
     ORDER BY created_at DESC"
);

if (!$query) {
    die("Query transaksi error: " . mysqli_error($koneksi));
}

$totalPesanan = mysqli_num_rows($query);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Pesanan – TokoBuku</title>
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

            <a href="riwayat.php" class="nav-link active">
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
            <div class="catalog-hero-label">📦 Pesanan Saya</div>
            <h1 class="catalog-hero-title">Riwayat <em>Pesanan</em></h1>
            <p class="catalog-hero-sub">Lacak semua transaksi dan status pengirimanmu</p>
        </div>
        <div class="catalog-hero-badge">
            🧾 <?= $totalPesanan; ?> Transaksi
        </div>
    </div>
</section>

<!-- ═══════════════ CONTENT ═══════════════ -->
<div style="max-width:1100px; margin:0 auto; padding:32px 28px 56px;">

    <?php if ($totalPesanan === 0): ?>

        <div class="empty-state" style="grid-column:unset;">
            <div class="empty-icon">📭</div>
            <h3>Belum ada pesanan</h3>
            <p>Yuk mulai belanja buku favoritmu!</p>
            <a href="buku.php" class="btn-empty">Jelajahi Buku</a>
        </div>

    <?php else: ?>

        <table class="cart-table" style="table-layout:auto;">
            <thead>
                <tr>
                    <th style="width:120px;">ID Transaksi</th>
                    <th style="width:180px;">Tanggal</th>
                    <th style="width:160px; text-align:right;">Total</th>
                    <th style="width:180px; text-align:center;">Status</th>
                    <th style="width:120px; text-align:center;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = mysqli_fetch_assoc($query)): ?>
                <tr>
                    <td><strong style="color:var(--blue);">#<?= $row['id']; ?></strong></td>
                    <td style="color:var(--text-muted); font-size:13px;">
                        <?= date('d-m-Y H:i', strtotime($row['created_at'])); ?>
                    </td>
                    <td style="text-align:right; font-weight:800; color:var(--blue);">
                        Rp <?= number_format($row['total'], 0, ',', '.'); ?>
                    </td>
                    <td style="text-align:center;">
                        <span class="status-badge status-<?= strtolower(str_replace([' ', '/'], '-', $row['status'])); ?>">
                            <?= htmlspecialchars($row['status']); ?>
                        </span>
                    </td>
                    <td style="text-align:center;">
                        <a href="detail_pesanan.php?id=<?= $row['id']; ?>" class="card-btn">
                            Detail
                        </a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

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
                <p class="footer-desc">Platform toko buku online modern untuk semua kalangan.<br>Temukan buku impianmu di sini.</p>
            </div>

            <div>
                <div class="footer-heading">Menu</div>
                <a href="index.php"  class="footer-link">Home</a>
                <a href="buku.php"   class="footer-link">Katalog Buku</a>
                <a href="cart.php"   class="footer-link">Keranjang</a>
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