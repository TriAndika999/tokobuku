<?php
session_start();
require_once "config/koneksi.php";

if (!isset($_SESSION['user']['id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user']['id'];

/* ======================
   HITUNG KERANJANG
====================== */
$cartCount = 0;
if (!empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $qty) {
        $cartCount += (int)$qty;
    }
}

/* =========================
   AMBIL ALAMAT UTAMA USER
========================= */
$alamatUtama = mysqli_query($koneksi,
    "SELECT * FROM user_alamat 
     WHERE user_id='$user_id' 
     ORDER BY id DESC 
     LIMIT 1");
$dataAlamat = mysqli_fetch_assoc($alamatUtama);

/* Ambil provinsi */
$provinsi = mysqli_query($koneksi, "SELECT * FROM provinces ORDER BY name ASC");

/* =========================
   SIMPAN DATA
========================= */
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $nama   = mysqli_real_escape_string($koneksi, $_POST['nama']);
    $hp     = mysqli_real_escape_string($koneksi, $_POST['hp']);
    $alamat = mysqli_real_escape_string($koneksi, $_POST['alamat']);
    $prov   = mysqli_real_escape_string($koneksi, $_POST['provinsi']);
    $kota   = mysqli_real_escape_string($koneksi, $_POST['kota']);
    $kec    = mysqli_real_escape_string($koneksi, $_POST['kecamatan']);
    $kode   = mysqli_real_escape_string($koneksi, $_POST['kodepos']);
    $metode = mysqli_real_escape_string($koneksi, $_POST['metode_bayar']);

    $_SESSION['metode_bayar'] = $metode;

    $kota_lengkap = $kota . " - " . $kec;

    $cek = mysqli_query($koneksi,
        "SELECT id FROM user_alamat WHERE user_id='$user_id' LIMIT 1"
    );

    if (mysqli_num_rows($cek) > 0) {
        $row = mysqli_fetch_assoc($cek);
        $alamat_id = $row['id'];
        mysqli_query($koneksi, "UPDATE user_alamat SET
            nama_penerima='$nama',
            no_hp='$hp',
            alamat='$alamat',
            kota='$kota_lengkap',
            provinsi='$prov',
            kode_pos='$kode'
            WHERE id='$alamat_id'
        ");
    } else {
        mysqli_query($koneksi, "INSERT INTO user_alamat
            (user_id, nama_penerima, no_hp, alamat, kota, provinsi, kode_pos, is_default)
            VALUES
            ('$user_id','$nama','$hp','$alamat','$kota_lengkap','$prov','$kode',1)
        ");
    }

    header("Location: checkout.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Pengiriman – TokoBuku</title>
    <link rel="stylesheet" href="css/style.css">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet"/>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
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
            <a href="cart.php" class="nav-link nav-cart-btn">
                <span class="nl-icon">🛒</span>
                <span>Keranjang</span>
                <?php if ($cartCount > 0): ?>
                    <span class="cart-badge"><?= $cartCount; ?></span>
                <?php endif; ?>
            </a>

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
            <div class="catalog-hero-label">🚚 Checkout</div>
            <h1 class="catalog-hero-title">Data <em>Pengiriman</em></h1>
            <p class="catalog-hero-sub">Isi alamat dan pilih metode pembayaran</p>
        </div>
        <div class="catalog-hero-badge">
            📍 Langkah 1 dari 2
        </div>
    </div>
</section>

<!-- ═══════════════ FORM ═══════════════ -->
<div style="max-width:700px; margin:0 auto; padding:32px 28px 56px;">

    <a href="cart.php" class="btn-back" style="margin-bottom:24px;">← Kembali ke Keranjang</a>

    <div class="sidebar-card" style="margin-top:20px;">

        <?php if ($dataAlamat): ?>
        <button type="button" id="isiAlamat" class="card-btn" style="margin-bottom:20px; width:100%; justify-content:center; padding:10px;">
            📋 Gunakan Alamat Sebelumnya
        </button>
        <?php endif; ?>

        <form method="POST">

            <!-- Nama & HP -->
            <div style="display:flex; gap:12px; margin-bottom:0;">
                <div style="flex:1;">
                    <label style="font-size:12px; font-weight:700; color:var(--text-muted); display:block; margin-bottom:5px;">Nama Penerima</label>
                    <input type="text" name="nama" placeholder="Nama lengkap penerima" required
                           style="width:100%; padding:11px 14px; border-radius:var(--r-md); border:1.5px solid var(--border); font-family:var(--font); font-size:14px; margin-bottom:14px; color:var(--text); outline:none; transition:border-color 0.2s;">
                </div>
                <div style="flex:1;">
                    <label style="font-size:12px; font-weight:700; color:var(--text-muted); display:block; margin-bottom:5px;">No HP / WhatsApp</label>
                    <input type="text" name="hp" placeholder="08xxxxxxxxxx" required
                           style="width:100%; padding:11px 14px; border-radius:var(--r-md); border:1.5px solid var(--border); font-family:var(--font); font-size:14px; margin-bottom:14px; color:var(--text); outline:none; transition:border-color 0.2s;">
                </div>
            </div>

            <!-- Alamat -->
            <label style="font-size:12px; font-weight:700; color:var(--text-muted); display:block; margin-bottom:5px;">Alamat Lengkap</label>
            <textarea name="alamat" rows="3" placeholder="Nama jalan, nomor rumah, patokan..." required></textarea>

            <!-- Provinsi & Kota -->
            <div style="display:flex; gap:12px; margin-bottom:14px;">
                <div style="flex:1;">
                    <label style="font-size:12px; font-weight:700; color:var(--text-muted); display:block; margin-bottom:5px;">Provinsi</label>
                    <select name="provinsi" id="provinsi" class="select2" required style="width:100%;">
                        <option value="">Pilih Provinsi</option>
                        <?php while ($p = mysqli_fetch_assoc($provinsi)): ?>
                            <option value="<?= $p['name']; ?>"><?= $p['name']; ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div style="flex:1;">
                    <label style="font-size:12px; font-weight:700; color:var(--text-muted); display:block; margin-bottom:5px;">Kota / Kabupaten</label>
                    <select name="kota" id="kota" class="select2" required style="width:100%;"></select>
                </div>
            </div>

            <!-- Kecamatan & Kode Pos -->
            <div style="display:flex; gap:12px; margin-bottom:20px;">
                <div style="flex:1;">
                    <label style="font-size:12px; font-weight:700; color:var(--text-muted); display:block; margin-bottom:5px;">Kecamatan</label>
                    <select name="kecamatan" id="kecamatan" class="select2" required style="width:100%;"></select>
                </div>
                <div style="flex:1;">
                    <label style="font-size:12px; font-weight:700; color:var(--text-muted); display:block; margin-bottom:5px;">Kode Pos</label>
                    <input type="text" name="kodepos" placeholder="Kode Pos" required
                           style="width:100%; padding:11px 14px; border-radius:var(--r-md); border:1.5px solid var(--border); font-family:var(--font); font-size:14px; color:var(--text); outline:none; transition:border-color 0.2s;">
                </div>
            </div>

            <!-- Metode Pembayaran -->
            <div style="font-size:14px; font-weight:700; color:var(--text); margin-bottom:14px; padding-top:4px; border-top:1px solid var(--border); padding-top:18px;">
                💳 Metode Pembayaran
            </div>

            <div class="metode-wrapper">
                <label class="metode-item">
                    <input type="radio" name="metode_bayar" value="qris" required>
                    <div class="metode-text">
                        <span class="metode-title">QRIS (All Payment)</span>
                        <span class="metode-desc">OVO, DANA, GoPay, ShopeePay, Mobile Banking, dll</span>
                    </div>
                </label>

                <label class="metode-item">
                    <input type="radio" name="metode_bayar" value="cod">
                    <div class="metode-text">
                        <span class="metode-title">Bayar di Tempat (COD)</span>
                        <span class="metode-desc">Bayar tunai saat barang diterima</span>
                    </div>
                </label>
            </div>

            <button type="submit" class="card-btn"
                    style="width:100%; justify-content:center; padding:13px; font-size:15px; margin-top:24px; border-radius:var(--r-full);">
                Simpan &amp; Lanjut Checkout →
            </button>

        </form>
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
                <a href="index.php"  class="footer-link">Home</a>
                <a href="buku.php"   class="footer-link">Katalog Buku</a>
                <a href="cart.php"   class="footer-link">Keranjang</a>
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

<!-- ═══════════════ SCRIPTS ═══════════════ -->
<script>
window.addEventListener('scroll', function () {
    document.querySelector('.navbar').classList.toggle('scrolled', window.scrollY > 60);
});

$(document).ready(function () {
    $('.select2').select2({ width: '100%' });
});

function loadSelect(url, target) {
    fetch(url)
        .then(res => res.json())
        .then(data => {
            $(target).empty().trigger('change');
            $(target).append(new Option('Pilih', '', false, false));
            data.forEach(item => {
                $(target).append(new Option(item.name, item.name, false, false));
            });
            $(target).trigger('change');
        });
}

$('#provinsi').on('change', function () {
    loadSelect('wilayah.php?type=kota&id=' + this.value, '#kota');
    $('#kecamatan').empty().trigger('change');
});

$('#kota').on('change', function () {
    loadSelect('wilayah.php?type=kecamatan&id=' + this.value, '#kecamatan');
});

<?php if ($dataAlamat): ?>
document.getElementById('isiAlamat').addEventListener('click', function () {
    document.querySelector('[name="nama"]').value    = "<?= addslashes($dataAlamat['nama_penerima']); ?>";
    document.querySelector('[name="hp"]').value      = "<?= addslashes($dataAlamat['no_hp']); ?>";
    document.querySelector('[name="alamat"]').value  = "<?= addslashes($dataAlamat['alamat']); ?>";
    document.querySelector('[name="kodepos"]').value = "<?= addslashes($dataAlamat['kode_pos']); ?>";

    let kotaLengkap = "<?= addslashes($dataAlamat['kota']); ?>";
    let provinsi    = "<?= addslashes($dataAlamat['provinsi']); ?>";
    let parts = kotaLengkap.split(" - ");
    let kota  = parts[0] ?? '';
    let kec   = parts[1] ?? '';

    $('#provinsi').val(provinsi).trigger('change');
    setTimeout(() => {
        $('#kota').val(kota).trigger('change');
        setTimeout(() => {
            $('#kecamatan').val(kec).trigger('change');
        }, 600);
    }, 600);
});
<?php endif; ?>
</script>

</body>
</html>