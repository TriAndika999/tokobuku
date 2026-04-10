<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

require_once __DIR__ . '/../config/koneksi.php';

if (!isset($_SESSION['admin'])) {
    header("Location: ../login.php");
    exit;
}

/* =========================
   UPDATE STATUS PESANAN
========================= */
if (isset($_GET['aksi'], $_GET['id'])) {
    $id = (int) $_GET['id'];

    if ($_GET['aksi'] == 'proses') {
        // COD: Menunggu Pembayaran → Diproses
        mysqli_query($koneksi, "UPDATE transaksi SET status='Diproses' WHERE id=$id");
    }

    if ($_GET['aksi'] == 'kirim') {
        // QRIS: Diproses → Dikirim
        mysqli_query($koneksi, "UPDATE transaksi SET status='Dikirim' WHERE id=$id");
    }

    if ($_GET['aksi'] == 'selesai') {
        mysqli_query($koneksi, "UPDATE transaksi SET status='Selesai' WHERE id=$id");
    }

    header("Location: transaksi.php");
    exit;
}

/* =========================
   AMBIL DATA TRANSAKSI
========================= */
$q = mysqli_query(
    $koneksi,
    "SELECT 
        t.id,
        u.nama AS nama_user,
        t.total,
        t.status,
        t.created_at,
        GROUP_CONCAT(
            CONCAT(b.judul, ' (', d.qty, ')')
            SEPARATOR ', '
        ) AS buku_dibeli
     FROM transaksi t
     JOIN users u ON t.user_id = u.id
     LEFT JOIN transaksi_detail d ON d.transaksi_id = t.id
     LEFT JOIN buku b ON d.buku_id = b.id
     GROUP BY t.id
     ORDER BY t.created_at DESC"
);

if (!$q) die('Query error: ' . mysqli_error($koneksi));

$totalTransaksi = mysqli_num_rows($q);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Transaksi – Admin TokoBuku</title>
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

        <a href="buku.php" class="nav-link">
            <span class="nl-icon">📚</span>
            <span>Kelola Buku</span>
        </a>

<a href="kategori.php" class="nav-link">
    <span class="nl-icon">🏷️</span> Kategori
</a>

<a href="users.php" class="nav-link">
    👤 User
</a>

        <a href="transaksi.php" class="nav-link active">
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
            <div class="catalog-hero-label">🧾 Manajemen Pesanan</div>
            <h1 class="catalog-hero-title">Data <em>Transaksi</em></h1>
            <p class="catalog-hero-sub">Kelola status pengiriman semua pesanan masuk</p>
        </div>
        <div class="catalog-hero-badge">
            📦 <?= $totalTransaksi; ?> Total Transaksi
        </div>
    </div>
</section>

<!-- ═══════════════ CONTENT ═══════════════ -->
<div style="max-width:1280px; margin:0 auto; padding:32px 28px 56px; overflow-x:auto;">

    <table class="cart-table" style="table-layout:auto; min-width:900px;">
        <thead>
            <tr>
                <th style="width:60px;">ID</th>
                <th style="width:120px;">Nama User</th>
                <th>Buku Dibeli</th>
                <th style="width:130px; text-align:right;">Total</th>
                <th style="width:160px; text-align:center;">Status</th>
                <th style="width:150px;">Tanggal</th>
                <th style="width:140px; text-align:center;">Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($totalTransaksi > 0): ?>
                <?php while ($t = mysqli_fetch_assoc($q)): ?>
                <tr>
                    <td><strong style="color:var(--blue);">#<?= $t['id']; ?></strong></td>
                    <td style="font-weight:600;"><?= htmlspecialchars($t['nama_user']); ?></td>
                    <td style="font-size:13px; color:var(--text-muted);">
                        <?= $t['buku_dibeli'] ? htmlspecialchars($t['buku_dibeli']) : '—'; ?>
                    </td>
                    <td style="text-align:right; font-weight:800; color:var(--blue);">
                        Rp <?= number_format($t['total'], 0, ',', '.'); ?>
                    </td>
                    <td style="text-align:center;">
                        <span class="status-badge status-<?= strtolower(str_replace([' ', '/'], '-', $t['status'])); ?>">
                            <?= htmlspecialchars($t['status']); ?>
                        </span>
                    </td>
                    <td style="font-size:13px; color:var(--text-muted);">
                        <?= date('d-m-Y H:i', strtotime($t['created_at'])); ?>
                    </td>
                    <td style="text-align:center;">
                        <?php if ($t['status'] == 'Menunggu Pembayaran'): ?>
                            <a href="?aksi=proses&id=<?= $t['id']; ?>" class="btn-approve">
                                💵 Konfirmasi
                            </a>
                        <?php elseif ($t['status'] == 'Diproses'): ?>
                            <a href="?aksi=kirim&id=<?= $t['id']; ?>" class="btn-kirim">
                                🚚 Kirim
                            </a>
                        <?php elseif ($t['status'] == 'Dikirim'): ?>
                            <a href="?aksi=selesai&id=<?= $t['id']; ?>" class="btn-approve">
                                ✅ Selesai
                            </a>
                        <?php else: ?>
                            <span style="color:var(--text-muted); font-size:13px;">—</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="7" style="text-align:center; padding:48px; color:var(--text-muted);">
                        Belum ada transaksi
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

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