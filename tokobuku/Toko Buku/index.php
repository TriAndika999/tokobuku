<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/config/koneksi.php';

/* ======================
   SEARCH
====================== */
$keyword = '';
$where   = '';

if (isset($_GET['q']) && $_GET['q'] !== '') {
    $keyword = mysqli_real_escape_string($koneksi, $_GET['q']);
    $where = "WHERE judul LIKE '%$keyword%' OR penulis LIKE '%$keyword%'";
}

/* ======================
   QUERY BUKU
====================== */
$sql = "SELECT * FROM buku $where ORDER BY id DESC LIMIT 8";
$query = mysqli_query($koneksi, $sql);

/* ======================
   CART SUMMARY
====================== */
$cartCount = 0;
$cartTotal = 0;

if (!empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $id => $qty) {
        $id  = (int)$id;
        $qty = (int)$qty;
        $q = mysqli_query($koneksi, "SELECT harga FROM buku WHERE id=$id");
        if ($row = mysqli_fetch_assoc($q)) {
            $cartCount += $qty;
            $cartTotal += $row['harga'] * $qty;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TokoBuku Online</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="home-page">

<!-- ===================== NAVBAR ===================== -->
<nav class="navbar" id="navbar">
    <div class="nav-inner">

        <!-- KIRI: LOGO -->
        <a href="index.php" class="nav-brand">
            <div class="brand-icon">
                <img src="images/logo (2).png" alt="Logo">
            </div>
            <span class="brand-name">TokoBuku</span>
        </a>

        <!-- MENU BUKU -->
        <a href="buku.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'buku.php' ? 'active' : '' ?>">
            <span class="nl-icon">📚</span>
            <span>Buku</span>
        </a>

        <!-- SEARCH -->
        <div class="nav-search-wrap">
            <form action="index.php" method="get" class="nav-search-form">
                <span class="search-icon-inner">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                </span>
                <input
                    type="text"
                    name="q"
                    placeholder="Cari judul, penulis..."
                    value="<?= htmlspecialchars($keyword); ?>"
                    autocomplete="off"
                >
            </form>
        </div>

        <!-- KANAN -->
        <div class="nav-actions">

            <!-- CART -->
            <a href="cart.php" class="nav-link nav-cart-btn <?= basename($_SERVER['PHP_SELF']) == 'cart.php' ? 'active' : '' ?>">
                <span class="nl-icon">🛒</span>
                <span>Keranjang</span>
                <?php if ($cartCount > 0): ?>
                    <span class="cart-badge"><?= $cartCount; ?></span>
                <?php endif; ?>
            </a>

            <?php if (isset($_SESSION['user'])): ?>

                <a href="riwayat.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'riwayat.php' ? 'active' : '' ?>">
                    <span class="nl-icon">📦</span>
                    <span>Riwayat</span>
                </a>
<a href="about.php" class="nav-link">About</a>
<a href="chat.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'chat.php' ? 'active' : '' ?>">
    <span class="nl-icon">💬</span> Bantuan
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

<!-- ===================== HERO ===================== -->
<?php if ($keyword === ''): ?>
<section class="hero-section">
    <div class="hero-bg-shapes">
        <div class="hero-shape s1"></div>
        <div class="hero-shape s2"></div>
        <div class="hero-shape s3"></div>
    </div>
    <div class="hero-inner">
        <div class="hero-text">
            <div class="hero-label">✦ Koleksi Terbaru 2026</div>
            <h1 class="hero-title">Temukan Buku<br>yang <em>Mengubahmu</em></h1>
            <p class="hero-sub">Ribuan judul pilihan dari penulis lokal & mancanegara, dikirim ke pintu rumahmu.</p>
            <div class="hero-cta-row">
                <a href="buku.php" class="hero-btn-primary">Jelajahi Katalog →</a>
                <?php if (!isset($_SESSION['user'])): ?>
                    <a href="register.php" class="hero-btn-ghost">Daftar Gratis</a>
                <?php endif; ?>
            </div>
        </div>
        <div class="hero-books-visual">
            <div class="hb hb1"></div>
            <div class="hb hb2"></div>
            <div class="hb hb3"></div>
            <div class="hb hb4"></div>
            <div class="hb hb5"></div>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- ===================== MAIN CONTENT ===================== -->
<main class="main-wrap">

    <!-- MINI CART BAR -->
    <div class="mini-cart-bar">
        <div class="mcb-icon">🛒</div>
        <div class="mcb-info">
            <div class="mcb-title">Keranjang Belanja</div>
            <?php if ($cartCount === 0): ?>
                <div class="mcb-sub">Keranjang masih kosong</div>
            <?php else: ?>
                <div class="mcb-sub"><?= $cartCount; ?> item &mdash; <strong>Rp <?= number_format($cartTotal, 0, ',', '.'); ?></strong></div>
            <?php endif; ?>
        </div>
        <?php if ($cartCount > 0): ?>
            <a href="cart.php" class="mcb-btn">Lihat Keranjang →</a>
        <?php endif; ?>
    </div>

    <!-- SECTION HEADER -->
    <div class="section-head">
        <div class="sh-left">
            <h2 class="section-title">
                <?php if ($keyword !== ''): ?>
                    Hasil untuk &ldquo;<span><?= htmlspecialchars($keyword); ?></span>&rdquo;
                <?php else: ?>
                    Rekomendasi <span>Untukmu</span>
                <?php endif; ?>
            </h2>
            <?php if ($keyword !== ''): ?>
                <a href="index.php" class="btn-reset">✕ Reset</a>
            <?php endif; ?>
        </div>
        <?php if ($keyword === ''): ?>
            <a href="buku.php" class="btn-see-all">Lihat Semua Buku →</a>
        <?php endif; ?>
    </div>

    <!-- BOOK GRID -->
    <div class="buku-grid">
        <?php if (mysqli_num_rows($query) === 0): ?>
            <div class="empty-state">
                <div class="empty-icon">🔍</div>
                <p>Buku tidak ditemukan untuk "<strong><?= htmlspecialchars($keyword); ?></strong>"</p>
                <a href="index.php" class="btn-reset">Kembali ke Home</a>
            </div>
        <?php else: ?>
            <?php while ($buku = mysqli_fetch_assoc($query)): ?>
            <div class="buku-card">

                <?php if (isset($_SESSION['user'])):
                    $uid = $_SESSION['user']['id'];
                    $cekWish = mysqli_query($koneksi, "SELECT id FROM wishlist WHERE user_id='$uid' AND buku_id='" . $buku['id'] . "'");
                    $liked = mysqli_num_rows($cekWish) > 0;
                ?>
                <a href="wishlist_toggle.php?id=<?= $buku['id']; ?>" class="wishlist-btn <?= $liked ? 'liked' : ''; ?>">
                    <?= $liked ? '❤️' : '🤍'; ?>
                </a>
                <?php endif; ?>

                <a href="detail.php?id=<?= $buku['id']; ?>" class="card-cover-link">
                    <div class="card-cover">
                        <img src="<?= $buku['gambar']; ?>" alt="<?= htmlspecialchars($buku['judul']); ?>" loading="lazy">
                    </div>
                </a>

                <div class="card-body">
                    <h3 class="card-title">
                        <a href="detail.php?id=<?= $buku['id']; ?>"><?= htmlspecialchars($buku['judul']); ?></a>
                    </h3>
                    <p class="card-author"><?= htmlspecialchars($buku['penulis']); ?></p>
                    <div class="card-bottom">
                        <span class="card-price">Rp <?= number_format($buku['harga'], 0, ',', '.'); ?></span>
                        <a href="detail.php?id=<?= $buku['id']; ?>" class="card-btn">Detail</a>
                    </div>
                </div>

            </div>
            <?php endwhile; ?>
        <?php endif; ?>
    </div>

</main>

<!-- ===================== FOOTER ===================== -->
<footer class="site-footer">
    <div class="footer-inner">
        <div class="footer-grid">

            <div class="footer-col">
                <div class="footer-brand">
                    <img src="images/logo (2).png" alt="Logo">
                    <span>TokoBuku</span>
                </div>
                <p class="footer-desc">Platform toko buku online modern untuk semua kalangan. Temukan buku impianmu di sini.</p>
            </div>

            <div class="footer-col">
                <div class="footer-heading">Menu</div>
                <a href="index.php" class="footer-link">Home</a>
                <a href="buku.php" class="footer-link">Katalog Buku</a>
                <a href="cart.php" class="footer-link">Keranjang</a>
                <?php if (isset($_SESSION['user'])): ?>
                    <a href="riwayat.php" class="footer-link">Riwayat Pesanan</a>
                <?php endif; ?>
                <!-- Floating Chat Button -->
<?php if (isset($_SESSION['user'])): ?>
<a href="chat.php" style="
    position:fixed; bottom:28px; right:28px; z-index:999;
    width:56px; height:56px; border-radius:50%;
    background:var(--blue);
    display:flex; align-items:center; justify-content:center;
    font-size:24px; text-decoration:none;
    box-shadow:0 8px 24px rgba(30,136,229,0.4);
    transition:all 0.25s;
" onmouseover="this.style.transform='scale(1.12)'" onmouseout="this.style.transform='scale(1)'">
    💬
</a>
<?php endif; ?>
            </div>

            <div class="footer-col">
                <div class="footer-heading">Kontak</div>
                <a href="tel:081234567890" class="footer-link">📞 0812-3456-7890</a>
                <a href="mailto:dikajoy94@gmail.com" class="footer-link">✉️ dikajoy94@gmail.com</a>
            </div>

        </div>
        <div class="footer-bottom">
            <span>© 2026 Toko Buku Online</span>
            <span>All rights reserved</span>
        </div>
    </div>
</footer>



<script>
/* Navbar scroll effect */
const navbar = document.getElementById('navbar');
window.addEventListener('scroll', () => {
    navbar.classList.toggle('scrolled', window.scrollY > 50);
});

/* Card entrance animation */
const cards = document.querySelectorAll('.buku-card');
const observer = new IntersectionObserver((entries) => {
    entries.forEach((entry, i) => {
        if (entry.isIntersecting) {
            setTimeout(() => entry.target.classList.add('visible'), i * 60);
            observer.unobserve(entry.target);
        }
    });
}, { threshold: 0.1 });
cards.forEach(c => observer.observe(c));
</script>



</body>
</html>