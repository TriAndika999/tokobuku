<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/config/koneksi.php';

/* ======================
   INIT CART
====================== */
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

/* ======================
   TAMBAH DARI DETAIL
====================== */
if (isset($_GET['id'])) {
    $id = (int) $_GET['id'];
    $_SESSION['cart'][$id] = ($_SESSION['cart'][$id] ?? 0) + 1;
    header("Location: cart.php");
    exit;
}

/* ======================
   TAMBAH QTY
====================== */
if (isset($_GET['add'])) {
    $id = (int) $_GET['add'];
    $_SESSION['cart'][$id] = ($_SESSION['cart'][$id] ?? 0) + 1;
    header("Location: cart.php");
    exit;
}

/* ======================
   KURANGI QTY
====================== */
if (isset($_GET['min'])) {
    $id = (int) $_GET['min'];
    if (isset($_SESSION['cart'][$id])) {
        $_SESSION['cart'][$id]--;
        if ($_SESSION['cart'][$id] <= 0) {
            unset($_SESSION['cart'][$id]);
        }
    }
    header("Location: cart.php");
    exit;
}

/* ======================
   HAPUS ITEM
====================== */
if (isset($_GET['hapus'])) {
    $id = (int) $_GET['hapus'];
    unset($_SESSION['cart'][$id]);
    header("Location: cart.php");
    exit;
}

/* ======================
   KOSONGKAN CART
====================== */
if (isset($_GET['clear'])) {
    $_SESSION['cart'] = [];
    header("Location: cart.php");
    exit;
}

/* ======================
   HITUNG TOTAL & ITEMS
====================== */
$total = 0;
$total_items = 0;
$cart_items = [];

if (!empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $id => $qty) {
        $id  = (int)$id;
        $qty = (int)$qty;
        $q   = mysqli_query($koneksi, "SELECT * FROM buku WHERE id=$id");
        $buku = mysqli_fetch_assoc($q);
        if (!$buku) continue;
        $subtotal      = $buku['harga'] * $qty;
        $total        += $subtotal;
        $total_items  += $qty;
        $cart_items[]  = compact('id','qty','buku','subtotal');
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Keranjang Belanja – TokoBuku</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="home-page">

<!-- ===== NAVBAR ===== -->
<nav class="navbar">
    <div class="nav-inner">
        <a href="index.php" class="nav-brand">
            <span class="brand-icon"><img src="images/logo (2).png" alt="Logo"></span>
            <span>TokoBuku</span>
        </a>

        <a href="buku.php" class="nav-link">
            <span class="nl-icon">📚</span> Buku
        </a>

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

        <div class="nav-actions">
            <a href="cart.php" class="nav-link active nav-cart-btn">
                <span class="nl-icon">🛒</span> Keranjang
                <?php if($total_items > 0): ?>
                    <span class="cart-badge"><?= $total_items ?></span>
                <?php endif; ?>
            </a>

            <?php if (isset($_SESSION['user'])): ?>
                <a href="riwayat.php" class="nav-link">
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
                <a href="login.php" class="nav-link">
                    <span class="nl-icon">🔐</span> Masuk
                </a>
                <a href="register.php" class="nav-btn-register">Daftar Gratis</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<!-- ===== HERO ===== -->
<div class="cart-hero">
    <div class="cart-hero-inner">
        <div class="cart-hero-left">
            <div class="cart-hero-label">🛒 Belanja</div>
            <h1 class="cart-hero-title">Keranjang <em>Belanja</em></h1>
        </div>
        <div class="cart-hero-badge">
            🛍️ <?= $total_items ?> item dipilih
        </div>
    </div>
</div>

<!-- ===== MAIN CONTENT ===== -->
<div class="cart-wrap">

    <!-- KIRI: Item List -->
    <div>
        <div class="cart-items-card">
            <div class="cart-items-header">
                <div class="cart-items-title">
                    Produk Dipilih
                    <?php if($total_items > 0): ?>
                        <span class="cart-count-pill"><?= count($cart_items) ?> buku</span>
                    <?php endif; ?>
                </div>
                <?php if(!empty($cart_items)): ?>
                    <a href="cart.php?clear=1" class="cart-clear-btn" onclick="return confirm('Kosongkan keranjang?')">🗑 Kosongkan</a>
                <?php endif; ?>
            </div>

            <?php if (empty($cart_items)): ?>
                <div class="cart-empty-state">
                    <div class="cart-empty-icon">🛒</div>
                    <div class="cart-empty-title">Keranjang Kosong</div>
                    <div class="cart-empty-sub">Belum ada buku yang ditambahkan ke keranjang.</div>
                    <a href="buku.php" class="btn-add-cart" style="display:inline-flex; width:auto;">
                        📚 Mulai Belanja
                    </a>
                </div>
            <?php else: ?>
                <?php foreach ($cart_items as $item): ?>
                <div class="cart-item-row">
                    <!-- Thumbnail -->
                    <div class="cart-item-thumb">
                        <img src="<?= $item['buku']['gambar']; ?>" alt="<?= htmlspecialchars($item['buku']['judul']); ?>">
                    </div>

                    <!-- Info -->
                    <div class="cart-item-info">
                        <div class="cart-item-title"><?= htmlspecialchars($item['buku']['judul']); ?></div>
                        <div class="cart-item-author">✍️ <?= htmlspecialchars($item['buku']['penulis']); ?></div>
                        <div class="cart-item-price-unit">Rp <?= number_format($item['buku']['harga'],0,',','.'); ?> / buku</div>
                    </div>

                    <!-- Qty Control -->
                    <div class="qty-control">
                        <a href="cart.php?min=<?= $item['id']; ?>" class="qty-btn">−</a>
                        <span class="qty-num"><?= $item['qty']; ?></span>
                        <a href="cart.php?add=<?= $item['id']; ?>" class="qty-btn">+</a>
                    </div>

                    <!-- Subtotal -->
                    <div class="cart-item-subtotal">
                        Rp <?= number_format($item['subtotal'],0,',','.'); ?>
                    </div>

                    <!-- Delete -->
                    <a href="cart.php?hapus=<?= $item['id']; ?>" class="cart-item-del" title="Hapus">🗑</a>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- KANAN: Summary -->
    <div>
        <div class="cart-summary-card">
            <div class="summary-header">
                <div class="summary-title">📋 Ringkasan Pesanan</div>
            </div>

            <div class="summary-body">
                <div class="summary-row">
                    <span class="summary-row-label">Jumlah Buku</span>
                    <span class="summary-row-val"><?= count($cart_items) ?> judul (<?= $total_items ?> item)</span>
                </div>
                <div class="summary-row">
                    <span class="summary-row-label">Subtotal</span>
                    <span class="summary-row-val">Rp <?= number_format($total,0,',','.'); ?></span>
                </div>
                <div class="summary-row">
                    <span class="summary-row-label">Ongkos Kirim</span>
                    <span class="summary-row-val" style="color:var(--green);">Ditentukan saat checkout</span>
                </div>
                <div class="summary-divider"></div>
            </div>

            <div class="summary-total-row">
                <span class="summary-total-label">Total Belanja</span>
                <span class="summary-total-val">Rp <?= number_format($total,0,',','.'); ?></span>
            </div>

            <?php if (!isset($_SESSION['user'])): ?>
                <div class="summary-login-notice">
                    ⚠️ <a href="login.php">Login</a> terlebih dahulu untuk melanjutkan checkout
                </div>
            <?php endif; ?>

            <div class="summary-actions">
                <?php if(!empty($cart_items)): ?>
                    <?php if(isset($_SESSION['user'])): ?>
                        <a href="datadiri.php" class="btn-checkout">
                            ✅ Lanjut Checkout
                        </a>
                    <?php else: ?>
                        <a href="login.php" class="btn-checkout">
                            🔐 Login untuk Checkout
                        </a>
                    <?php endif; ?>
                <?php else: ?>
                    <button class="btn-checkout" style="background:#cbd5e1; cursor:not-allowed;" disabled>
                        ✅ Lanjut Checkout
                    </button>
                <?php endif; ?>

                <a href="buku.php" class="btn-continue">
                    ← Lanjut Belanja
                </a>
            </div>
        </div>
    </div>

</div><!-- /cart-wrap -->

<!-- ===== TOAST ===== -->
<div id="toast" class="toast"></div>

<script>
window.addEventListener("scroll", function () {
    const navbar = document.querySelector(".navbar");
    navbar.classList.toggle("scrolled", window.scrollY > 60);
});
</script>

</body>
</html>