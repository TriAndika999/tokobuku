<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/config/koneksi.php';

if (!isset($koneksi)) {
    die("Koneksi database tidak ditemukan");
}

session_start();

/* ================= HITUNG KERANJANG ================= */
$cartCount = 0;
if (!empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $qty) {
        $cartCount += (int)$qty;
    }
}

/* ================= AMBIL FILTER ================= */
$q        = isset($_GET['q'])        ? mysqli_real_escape_string($koneksi, $_GET['q'])        : '';
$kategori = isset($_GET['kategori']) ? mysqli_real_escape_string($koneksi, $_GET['kategori']) : '';

/* ================= QUERY BUKU ================= */
$sql = "SELECT * FROM buku WHERE 1";
if ($q != '')        $sql .= " AND (judul LIKE '%$q%' OR penulis LIKE '%$q%')";
if ($kategori != '') $sql .= " AND kategori = '$kategori'";
$sql .= " ORDER BY judul ASC";

$query = mysqli_query($koneksi, $sql);
if (!$query) die("Query error: " . mysqli_error($koneksi));

/* ================= LIST KATEGORI ================= */
$kategoriList = mysqli_query($koneksi, "SELECT DISTINCT kategori FROM buku ORDER BY kategori ASC");
$totalBuku    = mysqli_num_rows($query);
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
    <title>Katalog Buku – TokoBuku</title>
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

        <a href="buku.php" class="nav-link active">
            <span class="nl-icon">📚</span>
            <span>Buku</span>
        </a>

        <div class="nav-search-wrap">
            <form action="buku.php" method="get" class="nav-search-form">
                <span class="search-icon-inner">
                    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/>
                    </svg>
                </span>
                <input type="text" name="q" placeholder="Cari judul buku atau penulis..."
                       value="<?= htmlspecialchars($q); ?>">
            </form>
        </div>

        <div class="nav-actions">
            <a href="cart.php" class="nav-link nav-cart-btn">
                <span class="nl-icon">🛒</span>
                <span>Keranjang</span>
                <?php if ($cartCount > 0): ?>
                    <span class="cart-badge"><?= $cartCount; ?></span>
                <?php endif; ?>
            </a>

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

<!-- ═══════════════ CATALOG HERO ═══════════════ -->
<section class="catalog-hero">
    <div class="catalog-hero-shapes">
        <span class="cs1"></span>
        <span class="cs2"></span>
    </div>
    <div class="catalog-hero-inner">
        <div class="catalog-hero-text">
            <div class="catalog-hero-label">📚 Katalog Lengkap</div>
            <h1 class="catalog-hero-title">Semua <em>Koleksi Buku</em></h1>
            <p class="catalog-hero-sub">Temukan buku impianmu dari berbagai kategori pilihan</p>
        </div>
        <div class="catalog-hero-badge">
            📖 <?= $totalBuku; ?> Judul Tersedia
        </div>
    </div>
</section>

<!-- ═══════════════ FILTER TOOLBAR ═══════════════ -->
<div class="filter-toolbar">
    <div class="filter-toolbar-inner">
        <span class="filter-label">Filter:</span>
        <div class="filter-chip-row">

            <?php if ($q || $kategori): ?>
                <?php if ($q): ?>
                    <span class="active-filter-tag">
                        🔍 "<?= htmlspecialchars($q); ?>"
                        <a href="buku.php?<?= $kategori ? 'kategori='.urlencode($kategori) : ''; ?>">×</a>
                    </span>
                <?php endif; ?>
                <?php if ($kategori): ?>
                    <span class="active-filter-tag">
                        📂 <?= htmlspecialchars($kategori); ?>
                        <a href="buku.php?<?= $q ? 'q='.urlencode($q) : ''; ?>">×</a>
                    </span>
                <?php endif; ?>
                <a href="buku.php" class="btn-reset">✕ Reset</a>
            <?php else: ?>
                <span class="filter-label">Menampilkan semua buku</span>
            <?php endif; ?>

            <div class="filter-sep"></div>

            <div class="sort-select-wrap">
                <select id="sortSelect">
                    <option value="">Urutkan</option>
                    <option value="harga-asc">💰 Harga Termurah</option>
                    <option value="harga-desc">💎 Harga Termahal</option>
                    <option value="nama-asc">🔤 Nama A–Z</option>
                    <option value="nama-desc">🔤 Nama Z–A</option>
                </select>
            </div>

            <span class="count-badge"><?= $totalBuku; ?> buku ditemukan</span>
        </div>
    </div>
</div>

<!-- ═══════════════ CATALOG BODY ═══════════════ -->
<div class="catalog-wrap">

    <!-- Sidebar -->
    <aside class="catalog-sidebar">

        <div class="sidebar-card">
            <div class="sidebar-title">Kategori</div>
            <div class="sidebar-cat-list">
                <a href="buku.php<?= $q ? '?q='.urlencode($q) : ''; ?>"
                   class="sidebar-cat-item <?= $kategori == '' ? 'active' : ''; ?>">
                    <span>Semua Kategori</span>
                    <span class="cat-dot"></span>
                </a>
                <?php
                mysqli_data_seek($kategoriList, 0);
                while ($k = mysqli_fetch_assoc($kategoriList)):
                    $isActive = ($kategori == $k['kategori']);
                    $href = 'buku.php?kategori='.urlencode($k['kategori']).($q ? '&q='.urlencode($q) : '');
                ?>
                <a href="<?= $href; ?>" class="sidebar-cat-item <?= $isActive ? 'active' : ''; ?>">
                    <span><?= htmlspecialchars($k['kategori']); ?></span>
                    <span class="cat-dot"></span>
                </a>
                <?php endwhile; ?>
            </div>
        </div>

        <div class="sidebar-card">
            <div class="sidebar-title">Urutkan</div>
            <div class="sort-select-wrap">
                <select id="sortSelectSidebar">
                    <option value="">Default</option>
                    <option value="harga-asc">Harga Termurah</option>
                    <option value="harga-desc">Harga Termahal</option>
                    <option value="nama-asc">Nama A–Z</option>
                    <option value="nama-desc">Nama Z–A</option>
                </select>
            </div>
        </div>

    </aside>

    <!-- Main Grid -->
    <main class="catalog-main">
        <div class="buku-grid" id="bukuGrid">

            <?php if (mysqli_num_rows($query) > 0): ?>
                <?php while ($buku = mysqli_fetch_assoc($query)): ?>
                    <div class="buku-card"
                         data-harga="<?= $buku['harga']; ?>"
                         data-nama="<?= strtolower(htmlspecialchars($buku['judul'])); ?>">

                        <?php if (isset($_SESSION['user'])):
                            $uid     = $_SESSION['user']['id'];
                            $cekWish = mysqli_query($koneksi, "SELECT id FROM wishlist WHERE user_id='$uid' AND buku_id='".$buku['id']."'");
                            $liked   = mysqli_num_rows($cekWish) > 0;
                        ?>
                        <a href="wishlist_toggle.php?id=<?= $buku['id']; ?>"
                           class="wishlist-btn <?= $liked ? 'liked' : ''; ?>"
                           onclick="showToast('<?= $liked ? 'Dihapus dari favorit' : 'Ditambahkan ke favorit ❤️'; ?>')">
                            <?= $liked ? '❤️' : '🤍'; ?>
                        </a>
                        <?php endif; ?>

                        <a href="<?= $buku['stok'] > 0 ? 'detail.php?id='.$buku['id'] : '#'; ?>" class="card-cover-link">
                            <div class="card-cover">
                                <img src="<?= htmlspecialchars($buku['gambar']); ?>"
                                     alt="<?= htmlspecialchars($buku['judul']); ?>"
                                     loading="lazy">
                                <?php if ($buku['stok'] == 0): ?>
                                    <div class="stok-ribbon habis">Stok Habis</div>
                                <?php elseif ($buku['stok'] <= 5): ?>
                                    <div class="stok-ribbon tipis">Hampir Habis (<?= $buku['stok']; ?>)</div>
                                <?php endif; ?>
                            </div>
                        </a>

                        <div class="card-body">
                            <span class="card-cat-tag">📂 <?= htmlspecialchars($buku['kategori']); ?></span>
                            <div class="card-title"><?= htmlspecialchars($buku['judul']); ?></div>
                            <div class="card-author"><?= htmlspecialchars($buku['penulis']); ?></div>
                            <div class="card-bottom">
                                <span class="card-price">Rp <?= number_format($buku['harga'], 0, ',', '.'); ?></span>
                                <?php if ($buku['stok'] > 0): ?>
                                    <a href="detail.php?id=<?= $buku['id']; ?>" class="card-btn">Detail</a>
                                <?php else: ?>
                                    <button class="card-btn" disabled>Habis</button>
                                <?php endif; ?>
                            </div>
                        </div>

                    </div>
                <?php endwhile; ?>

            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon">🔍</div>
                    <h3>Buku tidak ditemukan</h3>
                    <p>Coba kata kunci lain atau ubah filter kategori</p>
                    <a href="buku.php" class="btn-empty">Lihat Semua Buku</a>
                </div>
            <?php endif; ?>

        </div>
    </main>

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
                <?php if (isset($_SESSION['user'])): ?>
                    <a href="riwayat.php" class="footer-link">Riwayat Pesanan</a>
                <?php endif; ?>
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

<!-- ═══════════════ TOAST ═══════════════ -->
<div id="toast" class="toast"></div>

<!-- ═══════════════ SCRIPTS ═══════════════ -->
<script>
// Navbar scroll
window.addEventListener('scroll', function () {
    document.querySelector('.navbar').classList.toggle('scrolled', window.scrollY > 60);
});

// Toast
function showToast(message) {
    const toast = document.getElementById('toast');
    toast.innerText = message;
    toast.classList.add('show');
    setTimeout(() => toast.classList.remove('show'), 2000);
}

// Card entrance animation
const observer = new IntersectionObserver((entries) => {
    entries.forEach((entry, i) => {
        if (entry.isIntersecting) {
            setTimeout(() => entry.target.classList.add('visible'), i * 60);
            observer.unobserve(entry.target);
        }
    });
}, { threshold: 0.05 });

document.querySelectorAll('.buku-card').forEach(card => observer.observe(card));

// Sorting
function sortCards(value) {
    const container = document.getElementById('bukuGrid');
    const cards     = Array.from(container.querySelectorAll('.buku-card'));

    cards.sort((a, b) => {
        const hA = parseInt(a.dataset.harga), hB = parseInt(b.dataset.harga);
        const nA = a.dataset.nama,            nB = b.dataset.nama;
        if (value === 'harga-asc')  return hA - hB;
        if (value === 'harga-desc') return hB - hA;
        if (value === 'nama-asc')   return nA.localeCompare(nB);
        if (value === 'nama-desc')  return nB.localeCompare(nA);
        return 0;
    });

    container.innerHTML = '';
    cards.forEach((card, i) => {
        card.classList.remove('visible');
        container.appendChild(card);
        setTimeout(() => card.classList.add('visible'), i * 50);
    });
}

document.getElementById('sortSelect').addEventListener('change', function () {
    sortCards(this.value);
    const s = document.getElementById('sortSelectSidebar');
    if (s) s.value = this.value;
});

const sidebarSort = document.getElementById('sortSelectSidebar');
if (sidebarSort) {
    sidebarSort.addEventListener('change', function () {
        sortCards(this.value);
        document.getElementById('sortSelect').value = this.value;
    });
}
</script>

</body>
</html>