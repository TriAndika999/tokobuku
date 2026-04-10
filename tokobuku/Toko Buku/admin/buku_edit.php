<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../config/koneksi.php';

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$q    = mysqli_query($koneksi, "SELECT * FROM buku WHERE id=$id");
$buku = mysqli_fetch_assoc($q);

if (!$buku) die("Buku tidak ditemukan");

$kategoriList = mysqli_query($koneksi, "SELECT DISTINCT kategori FROM buku ORDER BY kategori ASC");

if (isset($_POST['update'])) {
    $judul    = mysqli_real_escape_string($koneksi, $_POST['judul']);
    $penulis  = mysqli_real_escape_string($koneksi, $_POST['penulis']);
    $kategori = mysqli_real_escape_string($koneksi, $_POST['kategori']);
    $harga    = (int) $_POST['harga'];
    $gambar   = mysqli_real_escape_string($koneksi, $_POST['gambar']);
    $stok     = (int) $_POST['stok'];

    mysqli_query($koneksi,
        "UPDATE buku SET
            judul='$judul',
            penulis='$penulis',
            kategori='$kategori',
            harga=$harga,
            gambar='$gambar',
            stok=$stok
         WHERE id=$id"
    );

    header("Location: buku.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Buku – Admin TokoBuku</title>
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

        <a href="transaksi.php" class="nav-link">
            <span class="nl-icon">🧾</span>
            <span>Transaksi</span>
        </a>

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

<!-- ═══════════════ CONTENT ═══════════════ -->
<div style="max-width:600px; margin:0 auto; padding:36px 28px 56px;">

    <a href="buku.php" class="btn-back" style="margin-bottom:24px;">← Kembali ke Kelola Buku</a>

    <div class="sidebar-card" style="margin-top:20px;">

        <div style="font-size:18px; font-weight:800; color:var(--text); margin-bottom:22px; padding-bottom:14px; border-bottom:1px solid var(--border);">
            ✏️ Edit Buku — <span style="color:var(--blue);"><?= htmlspecialchars($buku['judul']); ?></span>
        </div>

        <form method="POST">

            <label style="font-size:12px; font-weight:700; color:var(--text-muted); display:block; margin-bottom:5px;">Judul Buku</label>
            <input type="text" name="judul"
                   value="<?= htmlspecialchars($buku['judul']); ?>"
                   placeholder="Judul buku" required
                   style="width:100%; padding:11px 14px; border-radius:var(--r-md); border:1.5px solid var(--border); font-family:var(--font); font-size:14px; margin-bottom:14px; color:var(--text); outline:none; transition:border-color 0.2s;"
                   onfocus="this.style.borderColor='var(--blue)'" onblur="this.style.borderColor='var(--border)'">

            <label style="font-size:12px; font-weight:700; color:var(--text-muted); display:block; margin-bottom:5px;">Penulis</label>
            <input type="text" name="penulis"
                   value="<?= htmlspecialchars($buku['penulis']); ?>"
                   placeholder="Nama penulis" required
                   style="width:100%; padding:11px 14px; border-radius:var(--r-md); border:1.5px solid var(--border); font-family:var(--font); font-size:14px; margin-bottom:14px; color:var(--text); outline:none; transition:border-color 0.2s;"
                   onfocus="this.style.borderColor='var(--blue)'" onblur="this.style.borderColor='var(--border)'">

            <label style="font-size:12px; font-weight:700; color:var(--text-muted); display:block; margin-bottom:5px;">Kategori</label>
            <select name="kategori" required
                    style="width:100%; padding:11px 14px; border-radius:var(--r-md); border:1.5px solid var(--border); font-family:var(--font); font-size:14px; margin-bottom:14px; color:var(--text); outline:none; background:var(--surface); appearance:none; cursor:pointer; transition:border-color 0.2s;"
                    onfocus="this.style.borderColor='var(--blue)'" onblur="this.style.borderColor='var(--border)'">
                <?php while ($k = mysqli_fetch_assoc($kategoriList)): ?>
                    <option value="<?= $k['kategori']; ?>" <?= ($buku['kategori'] == $k['kategori']) ? 'selected' : ''; ?>>
                        <?= $k['kategori']; ?>
                    </option>
                <?php endwhile; ?>
            </select>

            <div style="display:flex; gap:12px;">
                <div style="flex:1;">
                    <label style="font-size:12px; font-weight:700; color:var(--text-muted); display:block; margin-bottom:5px;">Harga (Rp)</label>
                    <input type="number" name="harga"
                           value="<?= $buku['harga']; ?>"
                           placeholder="Harga" required
                           style="width:100%; padding:11px 14px; border-radius:var(--r-md); border:1.5px solid var(--border); font-family:var(--font); font-size:14px; margin-bottom:14px; color:var(--text); outline:none; transition:border-color 0.2s;"
                           onfocus="this.style.borderColor='var(--blue)'" onblur="this.style.borderColor='var(--border)'">
                </div>
                <div style="flex:1;">
                    <label style="font-size:12px; font-weight:700; color:var(--text-muted); display:block; margin-bottom:5px;">Stok</label>
                    <input type="number" name="stok"
                           value="<?= $buku['stok'] ?? 0; ?>"
                           placeholder="Stok" required min="0"
                           style="width:100%; padding:11px 14px; border-radius:var(--r-md); border:1.5px solid var(--border); font-family:var(--font); font-size:14px; margin-bottom:14px; color:var(--text); outline:none; transition:border-color 0.2s;"
                           onfocus="this.style.borderColor='var(--blue)'" onblur="this.style.borderColor='var(--border)'">
                </div>
            </div>

            <label style="font-size:12px; font-weight:700; color:var(--text-muted); display:block; margin-bottom:5px;">Path Gambar</label>
            <input type="text" name="gambar"
                   value="<?= htmlspecialchars($buku['gambar']); ?>"
                   placeholder="images/nama-file.jpg" required
                   style="width:100%; padding:11px 14px; border-radius:var(--r-md); border:1.5px solid var(--border); font-family:var(--font); font-size:14px; margin-bottom:22px; color:var(--text); outline:none; transition:border-color 0.2s;"
                   onfocus="this.style.borderColor='var(--blue)'" onblur="this.style.borderColor='var(--border)'">

            <button type="submit" name="update" class="card-btn"
                    style="width:100%; justify-content:center; padding:13px; font-size:15px; border-radius:var(--r-full);">
                💾 Simpan Perubahan
            </button>

        </form>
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