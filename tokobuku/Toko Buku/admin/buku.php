<?php
session_start();
require_once __DIR__ . '/../config/koneksi.php';

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

$q = mysqli_query($koneksi, "SELECT * FROM buku ORDER BY id DESC");
$totalBuku = mysqli_num_rows($q);
?>

<?php if (isset($_GET['error']) && $_GET['error'] == 'stok_masih_ada'): ?>
    <div style="
        background: #fdecea;
        color: #c0392b;
        padding: 12px 16px;
        border-radius: 8px;
        margin-bottom: 15px;
        font-weight: 500;
    ">
        ❌ Buku tidak dapat dihapus karena stok belum habis
    </div>
<?php endif; ?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Buku – Admin TokoBuku</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body class="admin-page">

<!-- ═══════════════ NAVBAR ADMIN ═══════════════ -->
<nav class="navbar" id="mainNav">
    <div class="nav-inner">

        <a href="index.php" class="nav-brand">
            <span class="brand-icon"><img src="../images/logo (2).png" alt="Logo"></span>
            <span>TokoBuku <span style="font-size:11px; font-weight:600; opacity:0.6; margin-left:2px;">Admin</span></span>
        </a>

        <a href="index.php" class="nav-link">
            <span class="nl-icon">📊</span>
            <span>Dashboard</span>
        </a>

        <a href="buku.php" class="nav-link active">
            <span class="nl-icon">📚</span>
            <span>Kelola Buku</span>
        </a>

<a href="kategori.php" class="nav-link">
    <span class="nl-icon">🏷️</span> Kategori
</a>

<a href="users.php" class="nav-link">
    👤 User
</a>

        <a href="transaksi.php" class="nav-link">
            <span class="nl-icon">🧾</span>
            <span>Transaksi</span>
        </a>

                <a href="chat.php"      class="nav-link"><span class="nl-icon">💬</span> Chat</a>


        <div class="nav-actions">
            <div class="user-chip">
                <span class="user-avatar"><?= strtoupper(substr($_SESSION['admin']['nama'], 0, 1)); ?></span>
                <?= htmlspecialchars($_SESSION['admin']['nama']); ?>
            </div>
            <a href="logout.php" class="nav-link nav-logout">
                <span class="nl-icon">🚪</span>
                <span>Logout</span>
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
            <div class="catalog-hero-label">📚 Manajemen Buku</div>
            <h1 class="catalog-hero-title">Kelola <em>Buku</em></h1>
            <p class="catalog-hero-sub">Tambah, edit, dan hapus koleksi buku toko</p>
        </div>
        <a href="buku_tambah.php" class="catalog-hero-badge" style="text-decoration:none; cursor:pointer; transition:all 0.2s;"
           onmouseover="this.style.background='rgba(255,255,255,0.25)'" onmouseout="this.style.background='rgba(255,255,255,0.15)'">
            ➕ Tambah Buku Baru
        </a>
    </div>
</section>

<!-- ═══════════════ CONTENT ═══════════════ -->
<div style="max-width:1280px; margin:0 auto; padding:32px 28px 56px;">

    <!-- Header bar -->
    <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:20px; flex-wrap:wrap; gap:12px;">
        <div style="font-size:15px; font-weight:700; color:var(--text);">
            Total <span style="color:var(--blue);"><?= $totalBuku; ?></span> buku terdaftar
        </div>
        <a href="buku_tambah.php" class="card-btn" style="padding:9px 20px; font-size:13px;">
            ➕ Tambah Buku
        </a>
    </div>

    <!-- Table -->
    <div style="overflow-x:auto;">
        <table class="cart-table" style="table-layout:auto; min-width:600px;">
            <thead>
                <tr>
                    <th style="width:40px;">#</th>
                    <th>Judul</th>
                    <th>Penulis</th>
                    <th style="text-align:right;">Harga</th>
                    <th style="text-align:center; width:140px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php $no = 1; while ($b = mysqli_fetch_assoc($q)): ?>
                <tr>
                    <td style="color:var(--text-muted); font-size:13px;"><?= $no++; ?></td>
                    <td><strong><?= htmlspecialchars($b['judul']); ?></strong></td>
                    <td style="color:var(--text-muted);"><?= htmlspecialchars($b['penulis']); ?></td>
                    <td style="text-align:right; font-weight:700; color:var(--blue);">
                        Rp <?= number_format($b['harga'], 0, ',', '.'); ?>
                    </td>
                    <td style="text-align:center;">
                        <div style="display:flex; gap:6px; justify-content:center;">
                            <a href="buku_edit.php?id=<?= $b['id']; ?>" class="btn-kirim">✏️ Edit</a>
                            <a href="buku_hapus.php?id=<?= $b['id']; ?>"
                               class="btn-hapus"
                               onclick="return confirm('Hapus buku ini?')">🗑️ Hapus</a>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

</div>

<!-- ═══════════════ FOOTER ═══════════════ -->
<footer class="site-footer">
    <div class="footer-inner">
        <div class="footer-bottom" style="border-top:none; padding-top:0;">
            <span>© 2026 TokoBuku Admin Panel</span>
            <a href="../index.php" class="footer-link" style="margin:0;">← Lihat Toko</a>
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