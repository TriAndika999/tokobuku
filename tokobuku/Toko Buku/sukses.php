<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

require_once __DIR__ . '/config/koneksi.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout Berhasil – TokoBuku</title>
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
            <?php if (isset($_SESSION['user'])): ?>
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
            <?php else: ?>
                <a href="login.php"    class="nav-link">Masuk</a>
                <a href="register.php" class="nav-btn-register">Daftar</a>
            <?php endif; ?>
        </div>

    </div>
</nav>

<!-- ═══════════════ SUCCESS CONTENT ═══════════════ -->
<div style="min-height:calc(100vh - var(--nav-h) - 120px); display:flex; align-items:center; justify-content:center; padding:40px 24px;">

    <div class="sidebar-card" style="max-width:480px; width:100%; text-align:center; padding:48px 40px;">

        <!-- Icon -->
        <div style="font-size:64px; margin-bottom:20px; line-height:1;">🎉</div>

        <!-- Title -->
        <h2 style="font-size:24px; font-weight:800; color:var(--text); margin-bottom:12px;">
            Checkout Berhasil!
        </h2>

        <!-- Desc -->
        <p style="font-size:15px; color:var(--text-muted); line-height:1.7; margin-bottom:32px;">
            Terima kasih sudah berbelanja di <strong style="color:var(--blue);">TokoBuku</strong>.<br>
            Pesanan kamu sedang diproses oleh tim kami.
        </p>

        <!-- Divider -->
        <div style="border-top:1px solid var(--border); margin-bottom:28px;"></div>

        <!-- Actions -->
        <div style="display:flex; flex-direction:column; gap:12px; align-items:center;">
            <a href="riwayat.php" class="card-btn"
               style="width:100%; justify-content:center; padding:12px; font-size:14px;">
                📦 Lihat Status Pesanan
            </a>
            <a href="index.php" class="card-btn"
               style="width:100%; justify-content:center; padding:12px; font-size:14px; background:var(--blue-light); color:var(--blue);">
                🏠 Kembali ke Beranda
            </a>
            <a href="buku.php"
               style="font-size:13px; color:var(--text-muted); font-weight:600; text-decoration:none; transition:color 0.2s;"
               onmouseover="this.style.color='var(--blue)'" onmouseout="this.style.color='var(--text-muted)'">
                Belanja Lagi →
            </a>
        </div>

    </div>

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