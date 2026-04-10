<?php 
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/config/koneksi.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$q = mysqli_query($koneksi, "SELECT * FROM buku WHERE id=$id");
$buku = mysqli_fetch_assoc($q);

if (!$buku) {
    die("Buku tidak ditemukan");
}

/* ================== DATA RATING ================== */
$qr = mysqli_query($koneksi, "SELECT AVG(rating) as rata, COUNT(*) as total FROM rating WHERE id_buku=".$buku['id']);
$dr = mysqli_fetch_assoc($qr);
$rata_rating  = $dr['rata'] ? round($dr['rata'],1) : 0;
$total_rating = $dr['total'];
/* ================================================ */

/* ====== CEK APAKAH USER SUDAH BELI BUKU ====== */
$boleh_rating = false;
if(isset($_SESSION['user'])){
    $uid = $_SESSION['user']['id'];
    $cekBeli = mysqli_query($koneksi, "
        SELECT td.id
        FROM transaksi_detail td
        JOIN transaksi t ON td.transaksi_id = t.id
        WHERE t.user_id = '$uid'
        AND td.buku_id = '".$buku['id']."'
        AND t.status IN ('selesai','dibayar')
    ");
    if(mysqli_num_rows($cekBeli) > 0){
        $boleh_rating = true;
    }
}
/* =============================================== */
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($buku['judul']); ?> – TokoBuku</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        /* ===== DETAIL PAGE SPECIFIC STYLES ===== */

        /* Catalog-style hero for detail page */
        .detail-hero {
            background: linear-gradient(135deg, #1a3a6b 0%, #1e5fa8 50%, #1e88e5 100%);
            padding: 32px 28px 28px;
            position: relative;
            overflow: hidden;
        }

        .detail-hero::before,
        .detail-hero::after {
            content: '';
            position: absolute;
            border-radius: 50%;
            background: rgba(255,255,255,0.06);
            pointer-events: none;
        }
        .detail-hero::before { width: 260px; height: 260px; top: -80px; right: -40px; }
        .detail-hero::after  { width: 120px; height: 120px; bottom: -30px; right: 200px; background: rgba(255,255,255,0.04); }

        .detail-hero-inner {
            max-width: 1280px;
            margin: 0 auto;
            position: relative;
            z-index: 1;
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .detail-breadcrumb {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            color: rgba(255,255,255,0.7);
        }

        .detail-breadcrumb a {
            color: rgba(255,255,255,0.85);
            text-decoration: none;
            font-weight: 600;
            transition: color 0.2s;
        }

        .detail-breadcrumb a:hover { color: #fff; }
        .detail-breadcrumb span { opacity: 0.5; }

        /* Main detail layout */
        .detail-wrap {
            max-width: 1280px;
            margin: 0 auto;
            padding: 36px 28px 56px;
            display: grid;
            grid-template-columns: 320px 1fr;
            gap: 36px;
            align-items: start;
        }

        /* Book cover column */
        .detail-cover-col {
            position: sticky;
            top: calc(var(--nav-h) + 24px);
        }

        .detail-cover-card {
            background: var(--surface);
            border: 1.5px solid var(--border);
            border-radius: var(--r-xl);
            overflow: hidden;
            box-shadow: 0 8px 32px rgba(30,136,229,0.1);
        }

        .detail-cover-img {
            width: 100%;
            aspect-ratio: 3/4;
            background: linear-gradient(135deg, #f1f5f9, #e2e8f0);
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            position: relative;
        }

        .detail-cover-img img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }

        .detail-cover-card:hover .detail-cover-img img {
            transform: scale(1.04);
        }

        /* Stock ribbon on cover */
        .cover-stok-badge {
            position: absolute;
            top: 14px;
            left: 14px;
            padding: 5px 14px;
            border-radius: var(--r-full);
            font-size: 12px;
            font-weight: 700;
            backdrop-filter: blur(8px);
        }
        .cover-stok-badge.ada    { background: rgba(34,197,94,0.9);  color: #fff; }
        .cover-stok-badge.tipis  { background: rgba(245,158,11,0.9); color: #fff; }
        .cover-stok-badge.habis  { background: rgba(239,68,68,0.9);  color: #fff; }

        /* Cover meta (below image) */
        .cover-meta {
            padding: 16px 18px;
            border-top: 1px solid var(--border);
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .cover-meta-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 13px;
        }

        .cover-meta-label { color: var(--text-muted); font-weight: 500; }
        .cover-meta-val   { font-weight: 700; color: var(--text); }

        .stok-num { color: var(--green); }
        .stok-num.low { color: var(--amber); }
        .stok-num.empty { color: var(--red); }

        /* Info column */
        .detail-info-col {}

        .detail-cat-tag {
            display: inline-flex;
            padding: 4px 14px;
            background: var(--blue-light);
            color: var(--blue);
            border-radius: var(--r-full);
            font-size: 12px;
            font-weight: 700;
            margin-bottom: 14px;
        }

        .detail-title {
            font-size: clamp(22px, 3vw, 32px);
            font-weight: 800;
            color: var(--text);
            line-height: 1.25;
            margin-bottom: 8px;
            letter-spacing: -0.5px;
        }

        .detail-author {
            font-size: 16px;
            color: var(--text-muted);
            font-weight: 500;
            margin-bottom: 20px;
        }

        /* Price block */
        .detail-price-block {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 18px 20px;
            background: var(--blue-light);
            border-radius: var(--r-lg);
            border: 1.5px solid rgba(30,136,229,0.2);
            margin-bottom: 24px;
        }

        .detail-price {
            font-size: 28px;
            font-weight: 800;
            color: var(--blue);
        }

        .detail-price-label {
            font-size: 12px;
            color: var(--text-muted);
            font-weight: 500;
        }

        /* Rating section */
        .detail-rating-section {
            background: var(--surface);
            border: 1.5px solid var(--border);
            border-radius: var(--r-lg);
            padding: 20px 22px;
            margin-bottom: 24px;
        }

        .drs-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 14px;
        }

        .drs-title {
            font-size: 14px;
            font-weight: 700;
            color: var(--text);
        }

        .drs-score {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .drs-big-num {
            font-size: 28px;
            font-weight: 800;
            color: var(--text);
            line-height: 1;
        }

        .drs-stars-display {
            display: flex;
            gap: 3px;
        }

        .drs-stars-display span {
            font-size: 16px;
            color: #d1d5db;
        }

        .drs-stars-display span.filled { color: var(--amber); }

        .drs-count {
            font-size: 12px;
            color: var(--text-muted);
            margin-top: 2px;
        }

        /* Rating form inside section */
        .drs-form-wrap {
            border-top: 1px solid var(--border);
            padding-top: 14px;
            margin-top: 4px;
        }

        .drs-form-label {
            font-size: 13px;
            font-weight: 600;
            color: var(--text-muted);
            margin-bottom: 10px;
        }

        /* Action buttons */
        .detail-actions {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .btn-add-cart {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 15px 28px;
            background: var(--blue);
            color: #fff;
            border-radius: var(--r-full);
            font-size: 15px;
            font-weight: 700;
            text-decoration: none;
            border: none;
            cursor: pointer;
            transition: all 0.25s;
            position: relative;
            overflow: hidden;
        }

        .btn-add-cart::before {
            content: '';
            position: absolute;
            top: 0; left: -75%;
            width: 50%; height: 100%;
            background: linear-gradient(120deg, rgba(255,255,255,0.3), rgba(255,255,255,0));
            transform: skewX(-20deg);
            transition: left 0.5s;
        }

        .btn-add-cart:hover::before { left: 130%; }
        .btn-add-cart:hover { background: var(--blue-dark); transform: translateY(-2px); box-shadow: 0 8px 24px rgba(30,136,229,0.35); }

        .btn-add-cart.disabled {
            background: #cbd5e1;
            cursor: not-allowed;
        }
        .btn-add-cart.disabled:hover { transform: none; box-shadow: none; }
        .btn-add-cart.disabled::before { display: none; }

        .btn-back-detail {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 13px 28px;
            background: var(--surface);
            color: var(--text-muted);
            border: 1.5px solid var(--border);
            border-radius: var(--r-full);
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            text-decoration: none;
        }

        .btn-back-detail:hover {
            background: var(--bg);
            border-color: var(--blue-mid);
            color: var(--blue);
        }

        /* Info notice */
        .detail-notice {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 16px;
            background: #fffbeb;
            border: 1.5px solid #fde68a;
            border-radius: var(--r-md);
            font-size: 13px;
            color: #92400e;
        }

        .detail-notice.info {
            background: var(--blue-light);
            border-color: rgba(30,136,229,0.3);
            color: var(--blue-dark);
        }

        /* Responsive */
        @media (max-width: 860px) {
            .detail-wrap {
                grid-template-columns: 1fr;
                padding: 24px 16px 48px;
            }
            .detail-cover-col {
                position: static;
                max-width: 300px;
                margin: 0 auto;
                width: 100%;
            }
        }

        @media (max-width: 640px) {
            .detail-hero { padding: 24px 16px 20px; }
            .detail-title { font-size: 22px; }
            .detail-price { font-size: 22px; }
        }
    </style>
</head>
<body class="home-page">

<!-- ===== NAVBAR ===== -->
<nav class="navbar">
    <div class="nav-inner">

        <!-- Brand -->
        <a href="index.php" class="nav-brand">
            <span class="brand-icon"><img src="images/logo (2).png" alt="Logo"></span>
            <span>TokoBuku</span>
        </a>

        <!-- Nav Links -->
        <a href="buku.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'buku.php' ? 'active' : '' ?>">
            <span class="nl-icon">📚</span> Buku
        </a>

        <!-- Search bar -->
        <div class="nav-search-wrap">
            <form action="buku.php" method="GET" class="nav-search-form">
                <span class="search-icon-inner">
                    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/>
                    </svg>
                </span>
                <input type="text" name="search" placeholder="Cari judul buku atau penulis..." autocomplete="off">
            </form>
        </div>

        <!-- Actions -->
        <div class="nav-actions">
            <a href="cart.php" class="nav-link nav-cart-btn <?= basename($_SERVER['PHP_SELF']) == 'cart.php' ? 'active' : '' ?>">
                <span class="nl-icon">🛒</span> Keranjang
            </a>

            <?php if (isset($_SESSION['user'])): ?>
                <a href="riwayat.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'riwayat.php' ? 'active' : '' ?>">
                    <span class="nl-icon">📦</span> Riwayat
                </a>

                <a href="datadiri.php" class="user-chip">
                    <div class="user-avatar"><?= strtoupper(mb_substr($_SESSION['user']['nama'], 0, 1)); ?></div>
                    <?= htmlspecialchars($_SESSION['user']['nama']); ?>
                </a>

                <a href="logout.php" class="nav-link nav-logout">
                    <span class="nl-icon">🚪</span> Logout
                </a>
            <?php else: ?>
                <a href="login.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'login.php' ? 'active' : '' ?>">
                    <span class="nl-icon">🔐</span> Masuk
                </a>
                <a href="register.php" class="nav-btn-register">
                    Daftar
                </a>
            <?php endif; ?>
        </div>

    </div>
</nav>

<!-- ===== HERO / BREADCRUMB ===== -->
<div class="detail-hero">
    <div class="detail-hero-inner">
        <div class="detail-breadcrumb">
            <a href="index.php">🏠 Beranda</a>
            <span>›</span>
            <a href="buku.php">Katalog Buku</a>
            <span>›</span>
            <span style="color:#fff; opacity:0.9;"><?= htmlspecialchars($buku['judul']); ?></span>
        </div>
    </div>
</div>

<!-- ===== MAIN DETAIL ===== -->
<div class="detail-wrap">

    <!-- KIRI: Cover Buku -->
    <div class="detail-cover-col">
        <div class="detail-cover-card">
            <div class="detail-cover-img">
                <img src="<?= $buku['gambar']; ?>" alt="<?= htmlspecialchars($buku['judul']); ?>">
                <?php if($buku['stok'] == 0): ?>
                    <div class="cover-stok-badge habis">Stok Habis</div>
                <?php elseif($buku['stok'] <= 5): ?>
                    <div class="cover-stok-badge tipis">Stok Terbatas</div>
                <?php else: ?>
                    <div class="cover-stok-badge ada">Tersedia</div>
                <?php endif; ?>
            </div>
            <div class="cover-meta">
                <div class="cover-meta-row">
                    <span class="cover-meta-label">Stok</span>
                    <span class="cover-meta-val <?= $buku['stok'] == 0 ? 'stok-num empty' : ($buku['stok'] <= 5 ? 'stok-num low' : 'stok-num') ?>">
                        <?= $buku['stok'] ?> unit
                    </span>
                </div>
                <div class="cover-meta-row">
                    <span class="cover-meta-label">Rating</span>
                    <span class="cover-meta-val">⭐ <?= $rata_rating ?>/5</span>
                </div>
                <div class="cover-meta-row">
                    <span class="cover-meta-label">Ulasan</span>
                    <span class="cover-meta-val"><?= $total_rating ?> penilaian</span>
                </div>
            </div>
        </div>
    </div>

    <!-- KANAN: Info Buku -->
    <div class="detail-info-col">

        <!-- Kategori tag -->
        <?php if(!empty($buku['kategori'])): ?>
            <div class="detail-cat-tag">📂 <?= htmlspecialchars($buku['kategori']); ?></div>
        <?php endif; ?>

        <!-- Judul & Penulis -->
        <h1 class="detail-title"><?= htmlspecialchars($buku['judul']); ?></h1>
        <p class="detail-author">✍️ <?= htmlspecialchars($buku['penulis']); ?></p>

        <!-- Harga -->
        <div class="detail-price-block">
            <div>
                <div class="detail-price-label">Harga</div>
                <div class="detail-price">Rp <?= number_format($buku['harga'],0,',','.'); ?></div>
            </div>
        </div>

        <!-- Rating Section -->
        <div class="detail-rating-section">
            <div class="drs-header">
                <div class="drs-title">⭐ Rating Pembaca</div>
                <div class="drs-score">
                    <div>
                        <div class="drs-big-num"><?= $rata_rating ?: '—'; ?></div>
                        <div class="drs-count"><?= $total_rating ?> ulasan</div>
                    </div>
                    <div>
                        <div class="drs-stars-display">
                            <?php for($i=1; $i<=5; $i++): ?>
                                <span class="<?= $i <= round($rata_rating) ? 'filled' : '' ?>">★</span>
                            <?php endfor; ?>
                        </div>
                        <div class="drs-count">dari 5 bintang</div>
                    </div>
                </div>
            </div>

            <?php if(isset($_SESSION['user']) && $boleh_rating): ?>
                <div class="drs-form-wrap">
                    <div class="drs-form-label">Berikan penilaianmu:</div>
                    <form action="rating.php" method="POST" class="rating-form">
                        <input type="hidden" name="id_buku" value="<?= $buku['id']; ?>">
                        <div class="rating">
                            <?php for($i=5;$i>=1;$i--): ?>
                                <input type="radio" name="rating" value="<?= $i; ?>" id="star<?= $i; ?>">
                                <label for="star<?= $i; ?>">★</label>
                            <?php endfor; ?>
                        </div>
                        <button type="submit" class="btn-rating">Kirim Rating</button>
                    </form>
                </div>

            <?php elseif(isset($_SESSION['user'])): ?>
                <div class="drs-form-wrap">
                    <div class="detail-notice">
                        🛒 Beli buku ini terlebih dahulu untuk memberi rating
                    </div>
                </div>

            <?php else: ?>
                <div class="drs-form-wrap">
                    <div class="detail-notice info">
                        🔐 <a href="login.php" style="color:var(--blue); font-weight:700;">Login</a> untuk memberi rating
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Action Buttons -->
        <div class="detail-actions">
            <?php if($buku['stok'] > 0): ?>
                <a href="cart.php?id=<?= $buku['id']; ?>"
                   class="btn-add-cart"
                   onclick="showToast('Ditambahkan ke keranjang 🛒')">
                    🛒 Tambah ke Keranjang
                </a>
            <?php else: ?>
                <button class="btn-add-cart disabled" disabled>
                    ❌ Stok Habis
                </button>
            <?php endif; ?>

            <a href="javascript:history.back()" class="btn-back-detail">
                ← Kembali ke Katalog
            </a>
        </div>

    </div><!-- /detail-info-col -->
</div><!-- /detail-wrap -->

<!-- ===== TOAST ===== -->
<div id="toast" class="toast"></div>

<script>
window.addEventListener("scroll", function () {
    const navbar = document.querySelector(".navbar");
    if (window.scrollY > 60) {
        navbar.classList.add("scrolled");
    } else {
        navbar.classList.remove("scrolled");
    }
});

function showToast(message = "Berhasil!") {
    const toast = document.getElementById("toast");
    toast.innerText = message;
    toast.classList.add("show");
    setTimeout(() => toast.classList.remove("show"), 2500);
}
</script>

</body>
</html>