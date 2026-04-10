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
$id      = isset($_GET['id']) ? (int) $_GET['id'] : 0;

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
   AMBIL TRANSAKSI
====================== */
$qTransaksi = mysqli_query(
    $koneksi,
    "SELECT * FROM transaksi WHERE id = $id AND user_id = $user_id"
);

$transaksi = mysqli_fetch_assoc($qTransaksi);

if (!$transaksi) {
    die("Pesanan tidak ditemukan");
}

/* ======================
   AMBIL DETAIL ITEM
====================== */
$qDetail = mysqli_query(
    $koneksi,
    "SELECT td.*, b.judul
     FROM transaksi_detail td
     JOIN buku b ON td.buku_id = b.id
     WHERE td.transaksi_id = $id"
);

/* ======================
   STATUS PROGRESS
====================== */
$status = strtolower($transaksi['status'] ?? 'menunggu konfirmasi');

$step1 = $step2 = $step3 = $step4 = '';

if ($status == 'menunggu konfirmasi')          { $step1 = 'active'; }
elseif ($status == 'dibayar - menunggu proses') { $step1 = 'done'; $step2 = 'active'; }
elseif ($status == 'dikirim')                   { $step1 = 'done'; $step2 = 'done'; $step3 = 'active'; }
elseif ($status == 'selesai')                   { $step1 = 'done'; $step2 = 'done'; $step3 = 'done'; $step4 = 'active'; }
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Pesanan #<?= $transaksi['id']; ?> – TokoBuku</title>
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
            <div class="catalog-hero-label">📦 Detail Transaksi</div>
            <h1 class="catalog-hero-title">Pesanan <em>#<?= $transaksi['id']; ?></em></h1>
            <p class="catalog-hero-sub">
                <?= date('d M Y, H:i', strtotime($transaksi['created_at'])); ?>
            </p>
        </div>
        <div class="catalog-hero-badge">
            <span class="status-badge status-<?= strtolower(str_replace([' ', '/'], '-', $transaksi['status'])); ?>"
                  style="background:rgba(255,255,255,0.2); border:1.5px solid rgba(255,255,255,0.4); color:#fff;">
                <?= htmlspecialchars($transaksi['status']); ?>
            </span>
        </div>
    </div>
</section>

<!-- ═══════════════ CONTENT ═══════════════ -->
<div style="max-width:900px; margin:0 auto; padding:32px 28px 56px;">

    <!-- Back button -->
    <a href="riwayat.php" class="btn-back">← Kembali ke Riwayat</a>

    <!-- Progress Steps -->
    <div class="order-progress" style="margin-top:28px;">
        <div class="step <?= $step1; ?>">📋 Menunggu Konfirmasi</div>
        <div class="step <?= $step2; ?>">⚙️ Diproses</div>
        <div class="step <?= $step3; ?>">🚚 Dikirim</div>
        <div class="step <?= $step4; ?>">✅ Selesai</div>
    </div>

    <!-- Estimasi -->
    <?php if ($status == 'dikirim'): ?>
    <div style="background:var(--blue-light); border:1.5px solid var(--blue-mid); border-radius:var(--r-lg); padding:14px 18px; margin-bottom:24px; font-size:14px; font-weight:600; color:var(--blue);">
        📦 Estimasi tiba: <strong>2–4 hari kerja</strong>
    </div>
    <?php endif; ?>

    <!-- Item Table -->
    <table class="cart-table" style="table-layout:auto; margin-top:8px;">
        <thead>
            <tr>
                <th>Buku</th>
                <th style="text-align:right;">Harga</th>
                <th style="text-align:center;">Qty</th>
                <th style="text-align:right;">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($row = mysqli_fetch_assoc($qDetail)): ?>
            <tr>
                <td><strong><?= htmlspecialchars($row['judul']); ?></strong></td>
                <td style="text-align:right; color:var(--text-muted);">
                    Rp <?= number_format($row['harga'], 0, ',', '.'); ?>
                </td>
                <td style="text-align:center; font-weight:700;">
                    <?= $row['qty']; ?>
                </td>
                <td style="text-align:right; font-weight:800; color:var(--blue);">
                    Rp <?= number_format($row['subtotal'], 0, ',', '.'); ?>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>

    <!-- Total -->
    <div class="cart-summary" style="margin-top:12px;">
        <span>Total Pembayaran</span>
        <strong style="color:var(--blue); font-size:20px;">
            Rp <?= number_format($transaksi['total'], 0, ',', '.'); ?>
        </strong>
    </div>

    <!-- Rating CTA -->
    <?php if ($status == 'selesai'): ?>
    <div class="rating-box" style="text-align:center; margin-top:28px; background:var(--surface); border:1.5px solid var(--border); border-radius:var(--r-lg); padding:24px;">
        <p style="font-size:15px; font-weight:600; margin-bottom:14px;">
            ⭐ Pesanan sudah selesai. Mau kasih rating bukunya?
        </p>
        <a href="rating.php?id=<?= $transaksi['id']; ?>" class="btn-detail">Beri Rating</a>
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