<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/config/koneksi.php';

/* =====================
   AUTH GUARD
===================== */
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$user_id   = (int) $_SESSION['user']['id'];
$user      = $_SESSION['user'];
$success   = '';
$error     = '';

/* =====================
   AMBIL DATA TERBARU
===================== */
$q    = mysqli_query($koneksi, "SELECT * FROM users WHERE id=$user_id");
$user = mysqli_fetch_assoc($q);

/* =====================
   UPDATE PROFIL
===================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi'])) {

    if ($_POST['aksi'] === 'update_profil') {
        $nama  = mysqli_real_escape_string($koneksi, trim($_POST['nama']));
        $email = mysqli_real_escape_string($koneksi, trim($_POST['email']));
        $telp  = mysqli_real_escape_string($koneksi, trim($_POST['telp'] ?? ''));

        // Cek email duplikat
        $cek = mysqli_query($koneksi, "SELECT id FROM users WHERE email='$email' AND id!=$user_id");
        if (mysqli_num_rows($cek) > 0) {
            $error = "Email sudah digunakan akun lain.";
        } else {
            mysqli_query($koneksi, "UPDATE users SET nama='$nama', email='$email' WHERE id=$user_id");
            $_SESSION['user']['nama']  = $nama;
            $_SESSION['user']['email'] = $email;
            $success = "Profil berhasil diperbarui!";
            // Refresh data
            $q    = mysqli_query($koneksi, "SELECT * FROM users WHERE id=$user_id");
            $user = mysqli_fetch_assoc($q);
        }
    }

    if ($_POST['aksi'] === 'ganti_password') {
        $lama  = $_POST['password_lama'];
        $baru  = $_POST['password_baru'];
        $ulang = $_POST['password_ulang'];

        if (!password_verify($lama, $user['password'])) {
            $error = "Password lama tidak sesuai.";
        } elseif (strlen($baru) < 6) {
            $error = "Password baru minimal 6 karakter.";
        } elseif ($baru !== $ulang) {
            $error = "Konfirmasi password tidak cocok.";
        } else {
            $hash = password_hash($baru, PASSWORD_DEFAULT);
            mysqli_query($koneksi, "UPDATE users SET password='$hash' WHERE id=$user_id");
            $success = "Password berhasil diubah!";
        }
    }
}

/* =====================
   STATISTIK USER
===================== */
$total_order   = 0;
$total_belanja = 0;
$total_buku    = 0;

$chk_orders = mysqli_query($koneksi, "SHOW TABLES LIKE 'transaksi'");
if ($chk_orders && mysqli_num_rows($chk_orders) > 0) {
    $qo = mysqli_query($koneksi, "SELECT COUNT(*) as c, COALESCE(SUM(total),0) as t FROM transaksi WHERE user_id=$user_id");
    if ($qo) {
        $ro = mysqli_fetch_assoc($qo);
        $total_order   = (int)$ro['c'];
        $total_belanja = (float)$ro['t'];
    }
}

$chk_items = mysqli_query($koneksi, "SHOW TABLES LIKE 'transaksi_detail'");
if ($chk_items && mysqli_num_rows($chk_items) > 0) {
    $qi = mysqli_query($koneksi, "
        SELECT COALESCE(SUM(td.qty),0) as total_buku
        FROM transaksi_detail td
        JOIN transaksi t ON td.transaksi_id = t.id
        WHERE t.user_id = $user_id
    ");
    if ($qi) {
        $ri = mysqli_fetch_assoc($qi);
        $total_buku = (int)$ri['total_buku'];
    }
}

/* =====================
   RIWAYAT PESANAN (5 terakhir)
===================== */
$orders = [];
$chk_ord = mysqli_query($koneksi, "SHOW TABLES LIKE 'transaksi'");
if ($chk_ord && mysqli_num_rows($chk_ord) > 0) {
    $qord = mysqli_query($koneksi, "SELECT * FROM transaksi WHERE user_id=$user_id ORDER BY created_at DESC LIMIT 5");
    if ($qord) {
        while ($row = mysqli_fetch_assoc($qord)) {
            $orders[] = $row;
        }
    }
}

/* =====================
   INISIAL AVATAR
===================== */
$inisial = strtoupper(mb_substr($user['nama'], 0, 2));
$nama_parts = explode(' ', trim($user['nama']));
if (count($nama_parts) >= 2) {
    $inisial = strtoupper($nama_parts[0][0] . $nama_parts[1][0]);
}

/* =====================
   TAB AKTIF
===================== */
$tab = $_GET['tab'] ?? 'profil';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya – TokoBuku</title>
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
            <a href="cart.php" class="nav-link nav-cart-btn">
                <span class="nl-icon">🛒</span> Keranjang
            </a>
            <a href="riwayat.php" class="nav-link">
                <span class="nl-icon">📦</span> Riwayat
            </a>
            <a href="profil.php" class="user-chip active">
                <div class="user-avatar"><?= strtoupper(mb_substr($user['nama'], 0, 1)) ?></div>
                <?= htmlspecialchars($user['nama']) ?>
            </a>
            <a href="logout.php" class="nav-link nav-logout">
                <span class="nl-icon">🚪</span> Logout
            </a>
        </div>
    </div>
</nav>

<!-- ===== HERO ===== -->
<div class="profil-hero">
    <div class="profil-hero-inner">
        <!-- Avatar -->
        <div class="profil-avatar-wrap">
            <div class="profil-avatar-ring">
                <div class="profil-avatar-circle">
                    <?= $inisial ?>
                </div>
            </div>
            <div class="profil-avatar-badge">✓</div>
        </div>

        <!-- Info -->
        <div class="profil-hero-info">
            <div class="profil-hero-label">👤 Akun Saya</div>
            <h1 class="profil-hero-name"><?= htmlspecialchars($user['nama']) ?></h1>
            <div class="profil-hero-meta">
                <span>📧 <?= htmlspecialchars($user['email']) ?></span>
                <?php if (!empty($user['telp'])): ?>
                    <span>📱 <?= htmlspecialchars($user['telp']) ?></span>
                <?php endif; ?>
                <span class="profil-member-since">🗓 Member sejak <?= date('M Y', strtotime($user['created_at'] ?? 'now')) ?></span>
            </div>
        </div>

        <!-- Stats hero -->
        <div class="profil-hero-stats">
            <div class="profil-hero-stat">
                <span class="phs-num"><?= $total_order ?></span>
                <span class="phs-label">Pesanan</span>
            </div>
            <div class="profil-hero-stat-div"></div>
            <div class="profil-hero-stat">
                <span class="phs-num"><?= $total_buku ?></span>
                <span class="phs-label">Buku Dibeli</span>
            </div>
            <div class="profil-hero-stat-div"></div>
            <div class="profil-hero-stat">
                <span class="phs-num">Rp <?= number_format($total_belanja/1000,0,',','.') ?>K</span>
                <span class="phs-label">Total Belanja</span>
            </div>
        </div>
    </div>
</div>

<!-- ===== MAIN ===== -->
<div class="profil-wrap">

    <!-- SIDEBAR TAB -->
    <aside class="profil-sidebar">
        <div class="profil-nav-card">
            <div class="profil-nav-header">Menu Akun</div>
            <nav class="profil-nav-list">
                <a href="profil.php?tab=profil"   class="profil-nav-item <?= $tab==='profil'   ? 'active':'' ?>">
                    <span class="pni-icon">👤</span>
                    <span class="pni-label">Data Diri</span>
                    <span class="pni-arrow">›</span>
                </a>
                <a href="profil.php?tab=password" class="profil-nav-item <?= $tab==='password' ? 'active':'' ?>">
                    <span class="pni-icon">🔒</span>
                    <span class="pni-label">Ganti Password</span>
                    <span class="pni-arrow">›</span>
                </a>
                <a href="profil.php?tab=pesanan"  class="profil-nav-item <?= $tab==='pesanan'  ? 'active':'' ?>">
                    <span class="pni-icon">📦</span>
                    <span class="pni-label">Riwayat Pesanan</span>
                    <span class="pni-arrow">›</span>
                </a>
               
                <div class="profil-nav-divider"></div>
                <a href="logout.php" class="profil-nav-item profil-nav-logout">
                    <span class="pni-icon">🚪</span>
                    <span class="pni-label">Logout</span>
                </a>
            </nav>
        </div>

        <!-- Quick stats card -->
        <div class="profil-quick-stats">
            <div class="pqs-item">
                <div class="pqs-icon">🛒</div>
                <div class="pqs-info">
                    <div class="pqs-num"><?= $total_order ?></div>
                    <div class="pqs-label">Total Pesanan</div>
                </div>
            </div>
            <div class="pqs-item">
                <div class="pqs-icon">📚</div>
                <div class="pqs-info">
                    <div class="pqs-num"><?= $total_buku ?></div>
                    <div class="pqs-label">Buku Dibeli</div>
                </div>
            </div>
            <div class="pqs-item">
                <div class="pqs-icon">💰</div>
                <div class="pqs-info">
                    <div class="pqs-num">Rp <?= number_format($total_belanja,0,',','.') ?></div>
                    <div class="pqs-label">Total Belanja</div>
                </div>
            </div>
        </div>
    </aside>

    <!-- CONTENT AREA -->
    <main class="profil-content">

        <!-- Alert -->
        <?php if ($success): ?>
            <div class="profil-alert profil-alert-success">
                <span>✅</span> <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="profil-alert profil-alert-error">
                <span>❌</span> <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <!-- ======== TAB: DATA DIRI ======== -->
        <?php if ($tab === 'profil'): ?>
        <div class="profil-card">
            <div class="profil-card-header">
                <div class="profil-card-title">
                    <span>👤</span> Data Diri
                </div>
                <div class="profil-card-sub">Perbarui informasi akun Anda</div>
            </div>
            <div class="profil-card-body">
                <form method="POST" class="profil-form">
                    <input type="hidden" name="aksi" value="update_profil">

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Nama Lengkap</label>
                            <div class="form-input-wrap">
                                <span class="form-input-icon">👤</span>
                                <input type="text" name="nama" class="form-input"
                                       value="<?= htmlspecialchars($user['nama']) ?>"
                                       placeholder="Nama lengkap Anda" required>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Email</label>
                            <div class="form-input-wrap">
                                <span class="form-input-icon">📧</span>
                                <input type="email" name="email" class="form-input"
                                       value="<?= htmlspecialchars($user['email']) ?>"
                                       placeholder="email@contoh.com" required>
                            </div>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Nomor Telepon</label>
                            <div class="form-input-wrap">
                                <span class="form-input-icon">📱</span>
                                <input type="text" name="telp" class="form-input"
                                       value="<?= htmlspecialchars($user['telp'] ?? '') ?>"
                                       placeholder="08xxxxxxxxxx">
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Username</label>
                            <div class="form-input-wrap">
                                <span class="form-input-icon">🏷</span>
                                <input type="text" class="form-input"
                                       value="<?= htmlspecialchars($user['username'] ?? $user['email']) ?>"
                                       disabled>
                            </div>
                            <div class="form-hint">Username tidak dapat diubah</div>
                        </div>
                    </div>

                    <!-- Info readonly -->
                    <div class="profil-info-box">
                        <div class="pib-item">
                            <span class="pib-label">ID Akun</span>
                            <span class="pib-val">#<?= str_pad($user_id, 4, '0', STR_PAD_LEFT) ?></span>
                        </div>
                        <div class="pib-item">
                            <span class="pib-label">Status Akun</span>
                            <span class="pib-val pib-badge">✓ Aktif</span>
                        </div>
                        <div class="pib-item">
                            <span class="pib-label">Bergabung</span>
                            <span class="pib-val"><?= date('d F Y', strtotime($user['created_at'] ?? 'now')) ?></span>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn-profil-save">
                            💾 Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ======== TAB: PASSWORD ======== -->
        <?php elseif ($tab === 'password'): ?>
        <div class="profil-card">
            <div class="profil-card-header">
                <div class="profil-card-title">
                    <span>🔒</span> Ganti Password
                </div>
                <div class="profil-card-sub">Pastikan password baru Anda kuat dan mudah diingat</div>
            </div>
            <div class="profil-card-body">
                <form method="POST" class="profil-form" id="formPassword">
                    <input type="hidden" name="aksi" value="ganti_password">

                    <div class="form-group">
                        <label class="form-label">Password Lama</label>
                        <div class="form-input-wrap">
                            <span class="form-input-icon">🔑</span>
                            <input type="password" name="password_lama" id="pass_lama" class="form-input"
                                   placeholder="Masukkan password saat ini" required>
                            <button type="button" class="toggle-pass" onclick="togglePass('pass_lama', this)">👁</button>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Password Baru</label>
                            <div class="form-input-wrap">
                                <span class="form-input-icon">🔒</span>
                                <input type="password" name="password_baru" id="pass_baru" class="form-input"
                                       placeholder="Min. 6 karakter" required>
                                <button type="button" class="toggle-pass" onclick="togglePass('pass_baru', this)">👁</button>
                            </div>
                            <!-- Strength bar -->
                            <div class="pass-strength-wrap">
                                <div class="pass-strength-bar" id="strengthBar"></div>
                            </div>
                            <div class="pass-strength-label" id="strengthLabel"></div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Konfirmasi Password Baru</label>
                            <div class="form-input-wrap">
                                <span class="form-input-icon">🔒</span>
                                <input type="password" name="password_ulang" id="pass_ulang" class="form-input"
                                       placeholder="Ulangi password baru" required>
                                <button type="button" class="toggle-pass" onclick="togglePass('pass_ulang', this)">👁</button>
                            </div>
                            <div class="pass-match-label" id="matchLabel"></div>
                        </div>
                    </div>

                    <!-- Tips -->
                    <div class="pass-tips">
                        <div class="pass-tips-title">💡 Tips Password Kuat</div>
                        <ul class="pass-tips-list">
                            <li>Gunakan minimal 8 karakter</li>
                            <li>Kombinasikan huruf besar, kecil, angka & simbol</li>
                            <li>Jangan gunakan informasi pribadi</li>
                            <li>Berbeda dengan password sebelumnya</li>
                        </ul>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn-profil-save">
                            🔒 Ubah Password
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ======== TAB: PESANAN ======== -->
        <?php elseif ($tab === 'pesanan'): ?>
        <div class="profil-card">
            <div class="profil-card-header">
                <div class="profil-card-title">
                    <span>📦</span> Riwayat Pesanan
                </div>
                <div class="profil-card-sub">5 pesanan terbaru Anda</div>
            </div>
            <div class="profil-card-body" style="padding: 0;">
                <?php if (empty($orders)): ?>
                    <div class="profil-empty-state">
                        <div class="pes-icon">📦</div>
                        <div class="pes-title">Belum Ada Pesanan</div>
                        <div class="pes-sub">Yuk mulai belanja buku favoritmu!</div>
                        <a href="buku.php" class="btn-profil-save" style="display:inline-flex; width:auto; margin-top:16px;">
                            📚 Belanja Sekarang
                        </a>
                    </div>
                <?php else: ?>
                    <?php foreach ($orders as $order): ?>
                    <div class="profil-order-row">
                        <div class="por-left">
                            <div class="por-id">#<?= str_pad($order['id'],5,'0',STR_PAD_LEFT) ?></div>
                            <div class="por-date"><?= date('d M Y, H:i', strtotime($order['created_at'])) ?></div>
                        </div>
                        <div class="por-mid">
                            <?php
                            $st = strtolower(str_replace(' ','-',$order['status']));
                            $status_label = $order['status'];
                            ?>
                            <span class="status-badge status-<?= $st ?>"><?= $status_label ?></span>
                        </div>
                        <div class="por-right">
                            <div class="por-total">Rp <?= number_format($order['total'],0,',','.') ?></div>
                            <a href="riwayat.php?id=<?= $order['id'] ?>" class="por-detail-btn">Detail →</a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <div class="profil-order-footer">
                        <a href="riwayat.php" class="btn-continue" style="width:auto; padding:10px 22px;">
                            Lihat Semua Pesanan →
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- ======== TAB: ALAMAT ======== -->
        <?php elseif ($tab === 'alamat'): ?>
        <?php
        $alamat_list = [];
        $qa = mysqli_query($koneksi, "SHOW TABLES LIKE 'alamat'");
        if ($qa && mysqli_num_rows($qa) > 0) {
            $qa2 = mysqli_query($koneksi, "SELECT * FROM alamat WHERE user_id=$user_id ORDER BY is_utama DESC, id DESC");
            if ($qa2) {
                while ($row = mysqli_fetch_assoc($qa2)) {
                    $alamat_list[] = $row;
                }
            }
        }
        ?>
        <div class="profil-card">
            <div class="profil-card-header">
                <div class="profil-card-title"><span>📍</span> Alamat Pengiriman</div>
                <div class="profil-card-sub">Kelola alamat pengiriman Anda</div>
            </div>
            <div class="profil-card-body">
                <?php if (empty($alamat_list)): ?>
                    <div class="profil-empty-state">
                        <div class="pes-icon">📍</div>
                        <div class="pes-title">Belum Ada Alamat</div>
                        <div class="pes-sub">Tambahkan alamat pengiriman default Anda.</div>
                        <a href="datadiri.php" class="btn-profil-save" style="display:inline-flex; width:auto; margin-top:16px;">
                            ➕ Tambah Alamat
                        </a>
                    </div>
                <?php else: ?>
                    <div class="profil-alamat-list">
                        <?php foreach ($alamat_list as $al): ?>
                        <div class="profil-alamat-card <?= $al['is_utama'] ? 'utama':'' ?>">
                            <div class="pac-top">
                                <div class="pac-label">
                                    <?php if ($al['is_utama']): ?>
                                        <span class="badge-utama">⭐ Utama</span>
                                    <?php endif; ?>
                                    <span class="pac-name"><?= htmlspecialchars($al['nama_penerima'] ?? $user['nama']) ?></span>
                                </div>
                                <div class="pac-actions">
                                    <?php if (!$al['is_utama']): ?>
                                        <a href="?tab=alamat&set_utama=<?= $al['id'] ?>" class="btn-jadikan">Jadikan Utama</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="pac-telp"><?= htmlspecialchars($al['telp'] ?? '-') ?></div>
                            <div class="pac-addr"><?= htmlspecialchars($al['alamat_lengkap'] ?? '') ?>, <?= htmlspecialchars($al['kota'] ?? '') ?>, <?= htmlspecialchars($al['provinsi'] ?? '') ?> <?= htmlspecialchars($al['kode_pos'] ?? '') ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div style="margin-top:20px;">
                        <a href="datadiri.php" class="btn-profil-save" style="display:inline-flex; width:auto;">
                            ➕ Tambah Alamat Baru
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

    </main>
</div><!-- /profil-wrap -->

<!-- ===== TOAST ===== -->
<div id="toast" class="toast"></div>

<script>
/* Navbar scroll */
window.addEventListener("scroll", function () {
    document.querySelector(".navbar").classList.toggle("scrolled", window.scrollY > 60);
});

/* Toggle password visibility */
function togglePass(id, btn) {
    const inp = document.getElementById(id);
    inp.type = inp.type === 'password' ? 'text' : 'password';
    btn.textContent = inp.type === 'password' ? '👁' : '🙈';
}

/* Password strength */
const passBaru = document.getElementById('pass_baru');
const passUlang = document.getElementById('pass_ulang');
if (passBaru) {
    passBaru.addEventListener('input', function () {
        const v = this.value;
        const bar = document.getElementById('strengthBar');
        const lbl = document.getElementById('strengthLabel');
        let score = 0;
        if (v.length >= 6)  score++;
        if (v.length >= 10) score++;
        if (/[A-Z]/.test(v)) score++;
        if (/[0-9]/.test(v)) score++;
        if (/[^A-Za-z0-9]/.test(v)) score++;

        const levels = ['', 'Sangat Lemah', 'Lemah', 'Cukup', 'Kuat', 'Sangat Kuat'];
        const colors = ['', '#ef4444', '#f97316', '#f59e0b', '#22c55e', '#16a34a'];

        bar.style.width  = (score * 20) + '%';
        bar.style.background = colors[score] || '#e2e8f0';
        lbl.textContent  = levels[score] || '';
        lbl.style.color  = colors[score] || '';
    });
}

if (passUlang) {
    passUlang.addEventListener('input', function () {
        const lbl = document.getElementById('matchLabel');
        if (this.value === '') { lbl.textContent = ''; return; }
        if (this.value === passBaru.value) {
            lbl.textContent = '✅ Password cocok';
            lbl.style.color = '#22c55e';
        } else {
            lbl.textContent = '❌ Password tidak cocok';
            lbl.style.color = '#ef4444';
        }
    });
}

/* Auto-dismiss alert */
const alert = document.querySelector('.profil-alert');
if (alert) {
    setTimeout(() => {
        alert.style.opacity = '0';
        alert.style.transform = 'translateY(-8px)';
        setTimeout(() => alert.remove(), 400);
    }, 4000);
}
</script>

</body>
</html>