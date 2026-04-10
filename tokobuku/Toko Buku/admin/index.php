<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

require_once __DIR__ . '/../config/koneksi.php';

if (!isset($_SESSION['admin'])) {
    header("Location: ../login.php");
    exit;
}

/* ================= STATISTIK DASHBOARD ================= */
$totalBuku      = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM buku"))['total'];
$totalUser      = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM users"))['total'];
$totalTransaksi = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM transaksi"))['total'];
$totalPendapatan = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT SUM(subtotal) as total FROM transaksi_detail"))['total'];
$totalPendapatan = $totalPendapatan ?: 0;

/* ================= GRAFIK PENJUALAN BULANAN ================= */
$dataGrafik = [];
$labelBulan = [];

$qGrafik = mysqli_query($koneksi, "
    SELECT DATE_FORMAT(t.created_at, '%Y-%m') as bulan, SUM(td.subtotal) as total
    FROM transaksi_detail td
    JOIN transaksi t ON td.transaksi_id = t.id
    GROUP BY bulan
    ORDER BY bulan ASC
");

while ($row = mysqli_fetch_assoc($qGrafik)) {
    $labelBulan[] = $row['bulan'];
    $dataGrafik[] = (int)$row['total'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin – TokoBuku</title>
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

        <a href="index.php" class="nav-link active">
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
            <div class="catalog-hero-label">⚙️ Panel Admin</div>
            <h1 class="catalog-hero-title">Dashboard <em>Admin</em></h1>
            <p class="catalog-hero-sub">Selamat datang, <strong style="color:#93c5fd;"><?= htmlspecialchars($_SESSION['admin']['nama']); ?></strong></p>
        </div>
        <div class="catalog-hero-badge">
            🗓️ <?= date('d M Y'); ?>
        </div>
    </div>
</section>

<!-- ═══════════════ CONTENT ═══════════════ -->
<div style="max-width:1280px; margin:0 auto; padding:32px 28px 56px;">

    <!-- Stat Cards -->
    <div class="dashboard-stats">

        <div class="stat-card">
            <div class="stat-icon">📚</div>
            <div class="stat-info">
                <h3><?= $totalBuku; ?></h3>
                <p>Total Buku</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">👥</div>
            <div class="stat-info">
                <h3><?= $totalUser; ?></h3>
                <p>Total User</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">🧾</div>
            <div class="stat-info">
                <h3><?= $totalTransaksi; ?></h3>
                <p>Total Transaksi</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">💰</div>
            <div class="stat-info">
                <h3>Rp <?= number_format($totalPendapatan, 0, ',', '.'); ?></h3>
                <p>Total Pendapatan</p>
            </div>
        </div>

    </div>

    <!-- Quick Actions -->
    <div style="display:flex; gap:12px; margin-top:24px; flex-wrap:wrap;">
        <a href="buku.php" class="card-btn" style="padding:10px 20px; font-size:13px;">
            ➕ Tambah Buku
        </a>
        
        <a href="transaksi.php" class="card-btn" style="padding:10px 20px; font-size:13px; background:var(--blue-light); color:var(--blue);">
            📋 Lihat Semua Transaksi
        </a>
    </div>

    <!-- Chart -->
    <div class="chart-card" style="margin-top:28px;">
        <h3>📈 Grafik Penjualan Bulanan</h3>
        <canvas id="grafikPenjualan" style="max-height:360px;"></canvas>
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

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
window.addEventListener('scroll', function () {
    document.querySelector('.navbar').classList.toggle('scrolled', window.scrollY > 60);
});

const ctx = document.getElementById('grafikPenjualan');
new Chart(ctx, {
    type: 'line',
    data: {
        labels: <?= json_encode($labelBulan); ?>,
        datasets: [{
            label: 'Pendapatan (Rp)',
            data: <?= json_encode($dataGrafik); ?>,
            borderColor: '#1e88e5',
            backgroundColor: 'rgba(30,136,229,0.08)',
            borderWidth: 3,
            tension: 0.4,
            fill: true,
            pointBackgroundColor: '#1e88e5',
            pointRadius: 5,
            pointHoverRadius: 7
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { display: false },
            tooltip: {
                callbacks: {
                    label: ctx => 'Rp ' + ctx.parsed.y.toLocaleString('id-ID')
                }
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: val => 'Rp ' + val.toLocaleString('id-ID')
                },
                grid: { color: 'rgba(0,0,0,0.05)' }
            },
            x: { grid: { display: false } }
        }
    }
});
</script>

</body>
</html>