<?php
session_start();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>About - TokoBuku</title>
<link rel="stylesheet" href="css/style.css">
</head>

<body>

<!-- NAVBAR -->
<nav class="navbar" id="navbar">
    <div class="nav-inner">

        <a href="index.php" class="nav-brand">
            <div class="brand-icon">
                <img src="images/logo (2).png" alt="Logo">
            </div>
            <span class="brand-name">TokoBuku</span>
        </a>

        <a href="buku.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'buku.php' ? 'active' : '' ?>">
            <span class="nl-icon">📚</span>
            <span>Buku</span>
        </a>

        <div class="nav-actions">

            <?php if (isset($_SESSION['user'])): ?>

                <a href="riwayat.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'riwayat.php' ? 'active' : '' ?>">
                    <span class="nl-icon">📦</span>
                    <span>Riwayat</span>
                </a>

                <div class="user-chip">
                    <div class="user-avatar"><?= strtoupper(substr($_SESSION['user']['nama'], 0, 1)); ?></div>
                    <span>Halo, <?= htmlspecialchars($_SESSION['user']['nama']); ?></span>
                </div>

                <a href="logout.php" class="nav-link nav-logout">
                    <span class="nl-icon">🚪</span>
                    <span>Keluar</span>
                </a>

            <?php else: ?>

                <a href="login.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'login.php' ? 'active' : '' ?>">
                    <span class="nl-icon">🔐</span>
                    <span>Masuk</span>
                </a>

                <a href="register.php" class="nav-btn-register <?= basename($_SERVER['PHP_SELF']) == 'register.php' ? 'active' : '' ?>">
                    Daftar Gratis
                </a>

            <?php endif; ?>

        </div>

    </div>
</nav>

<!-- HERO -->
<section class="hero">
    <div class="hero-content">
        <h1>Tentang <span>TokoBuku</span></h1>
        <p>Tempat terbaik untuk menemukan buku favoritmu dengan pengalaman belanja yang cepat, aman, dan menyenangkan</p>
    </div>
</section>

<!-- CONTENT -->
<div class="container">

    <!-- SIAPA KAMI -->
    <h2 class="section-title">Siapa Kami?</h2>

    <div class="card">
        <p>
            TokoBuku adalah platform toko buku online yang menghadirkan berbagai koleksi buku pilihan
            dari penulis lokal hingga internasional dalam satu tempat.
        </p>
        <p>
            Kami percaya bahwa setiap buku memiliki kekuatan untuk menginspirasi, mengubah pola pikir,
            dan membuka peluang baru dalam kehidupan.
        </p>
        <p>
            Dengan sistem modern dan tampilan yang sederhana, kami memastikan pengalaman belanja buku
            menjadi lebih mudah, cepat, dan nyaman untuk semua pengguna.
        </p>
    </div>

    <!-- KEUNGGULAN -->
    <h2 class="section-title">Keunggulan Kami</h2>

    <div class="book-grid">

        <div class="card">
            <h3>📚 Koleksi Lengkap</h3>
            <p>Kami menyediakan berbagai genre buku mulai dari edukasi, novel, bisnis, hingga pengembangan diri.</p>
        </div>

        <div class="card">
            <h3>⚡ Cepat & Praktis</h3>
            <p>Proses pencarian hingga checkout dirancang agar mudah dan tidak memakan waktu.</p>
        </div>

        <div class="card">
            <h3>💳 Pembayaran Fleksibel</h3>
            <p>Mendukung berbagai metode pembayaran modern seperti transfer, QRIS, dan COD.</p>
        </div>

    </div>

    <!-- VISI MISI -->
    <h2 class="section-title">Visi & Misi</h2>

    <div class="card">
        <p>
            Visi kami adalah menjadi platform toko buku digital terpercaya di Indonesia yang mampu
            menjangkau semua kalangan.
        </p>
        <p>
            Misi kami adalah menghadirkan akses mudah ke buku berkualitas serta menciptakan pengalaman
            membaca yang modern, relevan, dan menyenangkan.
        </p>
    </div>

    <!-- STATISTIK -->
    <h2 class="section-title">Statistik Kami</h2>

    <div class="book-grid">

        <div class="card">
            <h3>1000+</h3>
            <p>Judul Buku Tersedia</p>
        </div>

        <div class="card">
            <h3>500+</h3>
            <p>Pengguna Aktif</p>
        </div>

        <div class="card">
            <h3>1200+</h3>
            <p>Transaksi Berhasil</p>
        </div>

        <div class="card">
            <h3>4.9★</h3>
            <p>Kepuasan Pengguna</p>
        </div>

    </div>

    <!-- TIM -->
    <h2 class="section-title">Tim Kami</h2>

    <div class="book-grid">

        <div class="card" style="text-align:center;">
            <div class="user-chip">D</div>
            <h4>Dika Joy</h4>
            <p>Fullstack Developer</p>
            <small>Mengembangkan sistem dan memastikan semua fitur berjalan dengan optimal.</small>
        </div>

        <div class="card" style="text-align:center;">
            <div class="user-chip">S</div>
            <h4>Suci Ramadhani</h4>
            <p>UI/UX Designer</p>
            <small>Mendesain tampilan yang modern, nyaman, dan mudah digunakan.</small>
        </div>

        <div class="card" style="text-align:center;">
            <div class="user-chip">A</div>
            <h4>Admin Team</h4>
            <p>System Manager</p>
            <small>Mengelola data dan memastikan layanan tetap berjalan lancar.</small>
        </div>

    </div>

</div>

<!-- FOOTER -->
<footer class="footer">
    <div class="footer-container">

        <div class="footer-col">
            <h3>TokoBuku</h3>
            <p>Platform toko buku online modern untuk semua pecinta literasi di Indonesia.</p>
        </div>

        <div class="footer-col">
            <h4>Menu</h4>
            <p><a href="index.php">Home</a></p>
            <p><a href="buku.php">Katalog Buku</a></p>
        </div>

        <div class="footer-col">
            <h4>Kontak</h4>
            <p>📞 0812-3456-7890</p>
            <p>✉️ admin@gmail.com</p>
        </div>

    </div>
</footer>

</body>
</html>