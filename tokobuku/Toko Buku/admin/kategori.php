<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

require_once __DIR__ . '/../config/koneksi.php';

if (!isset($_SESSION['admin'])) {
    header("Location: ../login.php");
    exit;
}

$pesan_sukses = '';
$pesan_error  = '';

/* =========================
   TAMBAH KATEGORI
========================= */
if (isset($_POST['aksi']) && $_POST['aksi'] == 'tambah') {
    $nama = trim(mysqli_real_escape_string($koneksi, $_POST['nama']));
    if ($nama === '') {
        $pesan_error = 'Nama kategori tidak boleh kosong.';
    } else {
        $cek = mysqli_query($koneksi, "SELECT id FROM kategori WHERE nama='$nama'");
        if (mysqli_num_rows($cek) > 0) {
            $pesan_error = 'Kategori "' . htmlspecialchars($nama) . '" sudah ada.';
        } else {
            mysqli_query($koneksi, "INSERT INTO kategori (nama) VALUES ('$nama')");
            $pesan_sukses = 'Kategori berhasil ditambahkan!';
        }
    }
}

/* =========================
   EDIT KATEGORI
========================= */
if (isset($_POST['aksi']) && $_POST['aksi'] == 'edit') {
    $id        = (int) $_POST['id'];
    $nama      = trim(mysqli_real_escape_string($koneksi, $_POST['nama']));
    $nama_lama = trim(mysqli_real_escape_string($koneksi, $_POST['nama_lama']));

    if ($nama === '') {
        $pesan_error = 'Nama kategori tidak boleh kosong.';
    } else {
        $cek = mysqli_query($koneksi, "SELECT id FROM kategori WHERE nama='$nama' AND id != $id");
        if (mysqli_num_rows($cek) > 0) {
            $pesan_error = 'Nama kategori "' . htmlspecialchars($nama) . '" sudah digunakan.';
        } else {
            mysqli_query($koneksi, "UPDATE kategori SET nama='$nama' WHERE id=$id");
            // Sinkron kolom teks di tabel buku
            mysqli_query($koneksi, "UPDATE buku SET kategori='$nama' WHERE kategori='$nama_lama'");
            $pesan_sukses = 'Kategori berhasil diperbarui!';
        }
    }
}

/* =========================
   HAPUS KATEGORI
========================= */
if (isset($_GET['hapus'])) {
    $id      = (int) $_GET['hapus'];
    $qNama   = mysqli_query($koneksi, "SELECT nama FROM kategori WHERE id=$id");
    $rowNama = mysqli_fetch_assoc($qNama);
    if (!$rowNama) {
        $pesan_error = 'Kategori tidak ditemukan.';
    } else {
        $nama_kat = mysqli_real_escape_string($koneksi, $rowNama['nama']);
        $cekBuku  = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM buku WHERE kategori='$nama_kat'");
        $rowCek   = mysqli_fetch_assoc($cekBuku);
        if ($rowCek['total'] > 0) {
            $pesan_error = 'Kategori tidak bisa dihapus, masih digunakan oleh ' . $rowCek['total'] . ' buku.';
        } else {
            mysqli_query($koneksi, "DELETE FROM kategori WHERE id=$id");
            $pesan_sukses = 'Kategori berhasil dihapus.';
        }
    }
}

/* =========================
   AMBIL DATA EDIT
========================= */
$edit_data = null;
if (isset($_GET['edit'])) {
    $edit_id   = (int) $_GET['edit'];
    $qEdit     = mysqli_query($koneksi, "SELECT * FROM kategori WHERE id=$edit_id");
    $edit_data = mysqli_fetch_assoc($qEdit);
}

/* =========================
   AMBIL SEMUA KATEGORI
   (JOIN via kolom teks buku.kategori)
========================= */
$qKat = mysqli_query($koneksi,
    "SELECT k.id, k.nama, COUNT(b.id) as jumlah_buku
     FROM kategori k
     LEFT JOIN buku b ON b.kategori = k.nama
     GROUP BY k.id, k.nama
     ORDER BY k.nama ASC"
);
if (!$qKat) die('Query error: ' . mysqli_error($koneksi));
$totalKategori = mysqli_num_rows($qKat);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Kategori – Admin TokoBuku</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body class="admin-page">

<!-- NAVBAR -->
<nav class="navbar">
    <div class="nav-inner">
        <a href="index.php" class="nav-brand">
            <span class="brand-icon"><img src="../images/logo (2).png" alt="Logo"></span>
            <span>TokoBuku <span style="font-size:11px;font-weight:600;opacity:0.6;margin-left:2px;">Admin</span></span>
        </a>
        <a href="index.php"    class="nav-link"><span class="nl-icon">📊</span> Dashboard</a>
        <a href="buku.php"     class="nav-link"><span class="nl-icon">📚</span> Kelola Buku</a>
        <a href="kategori.php" class="nav-link active"><span class="nl-icon">🏷️</span> Kategori</a>
        <a href="users.php" class="nav-link">
    👤 User
</a>
        <a href="transaksi.php" class="nav-link"><span class="nl-icon">🧾</span> Transaksi</a>
                <a href="chat.php"      class="nav-link"><span class="nl-icon">💬</span> Chat</a>

        <div class="nav-actions">
            <div class="user-chip">
                <span class="user-avatar"><?= strtoupper(substr($_SESSION['admin']['nama'], 0, 1)); ?></span>
                <?= htmlspecialchars($_SESSION['admin']['nama']); ?>
            </div>
            <a href="logout.php" class="nav-link nav-logout"><span class="nl-icon">🚪</span> Logout</a>
        </div>
    </div>
</nav>

<!-- HERO -->
<section class="catalog-hero">
    <div class="catalog-hero-shapes"><span class="cs1"></span><span class="cs2"></span></div>
    <div class="catalog-hero-inner">
        <div class="catalog-hero-text">
            <div class="catalog-hero-label">🏷️ Manajemen Konten</div>
            <h1 class="catalog-hero-title">Kelola <em>Kategori</em></h1>
            <p class="catalog-hero-sub">Tambah, edit, dan hapus kategori buku</p>
        </div>
        <div class="catalog-hero-badge">🏷️ <?= $totalKategori ?> Kategori</div>
    </div>
</section>

<!-- PESAN -->
<?php if ($pesan_sukses || $pesan_error): ?>
<div style="max-width:1280px;margin:20px auto 0;padding:0 28px;">
    <?php if ($pesan_sukses): ?>
        <div class="auth-success">✅ <?= htmlspecialchars($pesan_sukses) ?></div>
    <?php endif; ?>
    <?php if ($pesan_error): ?>
        <div class="auth-error">❌ <?= htmlspecialchars($pesan_error) ?></div>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- MAIN -->
<div style="max-width:1280px;margin:0 auto;padding:28px 28px 56px;display:grid;grid-template-columns:320px 1fr;gap:28px;align-items:start;">

    <!-- KIRI: Form -->
    <div style="position:sticky;top:calc(var(--nav-h) + 20px);">
        <div class="stat-card" style="flex-direction:column;align-items:stretch;padding:0;overflow:hidden;gap:0;">

            <!-- Form header -->
            <div style="padding:16px 20px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;">
                <span style="font-size:15px;font-weight:700;color:var(--text);">
                    <?= $edit_data ? '✏️ Edit Kategori' : '➕ Tambah Kategori' ?>
                </span>
                <?php if ($edit_data): ?>
                    <span style="font-size:11px;background:#fffbeb;color:#92400e;padding:3px 10px;border-radius:999px;font-weight:700;border:1px solid #fde68a;">Mode Edit</span>
                <?php endif; ?>
            </div>

            <!-- Form body -->
            <div style="padding:20px;">
                <?php if ($edit_data): ?>
                    <div style="padding:10px 14px;background:#fffbeb;border:1.5px solid #fde68a;border-radius:var(--r-md);font-size:13px;color:#92400e;font-weight:600;margin-bottom:14px;">
                        ✏️ Sedang mengedit: <strong><?= htmlspecialchars($edit_data['nama']) ?></strong>
                    </div>
                <?php endif; ?>

                <form method="POST" action="kategori.php">
                    <input type="hidden" name="aksi" value="<?= $edit_data ? 'edit' : 'tambah' ?>">
                    <?php if ($edit_data): ?>
                        <input type="hidden" name="id" value="<?= $edit_data['id'] ?>">
                        <input type="hidden" name="nama_lama" value="<?= htmlspecialchars($edit_data['nama']) ?>">
                    <?php endif; ?>

                    <div style="margin-bottom:14px;">
                        <label style="display:block;font-size:13px;font-weight:600;color:var(--text-muted);margin-bottom:6px;">Nama Kategori</label>
                        <input
                            type="text" id="nama" name="nama"
                            placeholder="Contoh: Novel, Komik, Edukasi..."
                            value="<?= $edit_data ? htmlspecialchars($edit_data['nama']) : '' ?>"
                            autocomplete="off" required
                            style="width:100%;padding:10px 13px;border:1.5px solid var(--border);border-radius:var(--r-md);font-family:var(--font);font-size:14px;color:var(--text);outline:none;background:#f8fafc;box-sizing:border-box;"
                        >
                    </div>

                    <button type="submit" class="btn-beli" style="width:100%;<?= $edit_data ? 'background:var(--amber);' : '' ?>border-radius:var(--r-full);font-size:14px;">
                        <?= $edit_data ? '💾 Simpan Perubahan' : '➕ Tambah Kategori' ?>
                    </button>

                    <?php if ($edit_data): ?>
                        <a href="kategori.php" style="display:block;text-align:center;margin-top:10px;padding:10px;background:#f1f5f9;color:var(--text-muted);border-radius:var(--r-full);font-size:13px;font-weight:600;text-decoration:none;">
                            ✕ Batal Edit
                        </a>
                    <?php endif; ?>
                </form>

                <?php if (!$edit_data): ?>
                <p style="margin-top:16px;padding-top:14px;border-top:1px solid var(--border);font-size:12px;color:var(--text-muted);line-height:1.7;">
                    💡 Kategori yang masih digunakan buku tidak bisa dihapus.
                </p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- KANAN: Tabel -->
    <div>
        <div class="chart-card" style="padding:0;overflow:hidden;">

            <!-- Table header -->
            <div style="padding:16px 20px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;">
                <div style="display:flex;align-items:center;gap:10px;font-size:15px;font-weight:700;color:var(--text);">
                    Daftar Kategori
                    <span style="padding:2px 10px;background:var(--blue);color:#fff;border-radius:var(--r-full);font-size:12px;font-weight:700;"><?= $totalKategori ?></span>
                </div>
                <div style="position:relative;">
                    <span style="position:absolute;left:11px;top:50%;transform:translateY(-50%);color:var(--text-muted);font-size:13px;pointer-events:none;">🔍</span>
                    <input type="text" id="searchInput" placeholder="Cari kategori..." oninput="filterTable()"
                        style="padding:8px 13px 8px 33px;border:1.5px solid var(--border);border-radius:var(--r-full);font-family:var(--font);font-size:13px;outline:none;background:#f8fafc;width:190px;">
                </div>
            </div>

            <?php if ($totalKategori > 0): ?>
            <div style="overflow-x:auto;">
                <table class="admin-table" id="katTable" style="border-radius:0;">
                    <thead>
                        <tr>
                            <th style="width:50px;">No</th>
                            <th style="text-align:left;padding-left:18px;">Nama Kategori</th>
                            <th style="width:130px;">Jumlah Buku</th>
                            <th style="width:160px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 1; while ($kat = mysqli_fetch_assoc($qKat)): ?>
                        <tr class="kat-row" style="<?= ($edit_data && $edit_data['id'] == $kat['id']) ? 'background:#fffbeb;' : '' ?>">
                            <td style="font-size:12px;color:var(--text-muted);font-weight:600;"><?= $no++; ?></td>
                            <td style="text-align:left;padding-left:18px;">
                                <span class="kat-nama" style="font-weight:700;color:var(--text);"><?= htmlspecialchars($kat['nama']); ?></span>
                            </td>
                            <td>
                                <span class="status-badge <?= $kat['jumlah_buku'] > 0 ? 'status-selesai' : '' ?>"
                                    style="<?= $kat['jumlah_buku'] == 0 ? 'background:#f1f5f9;color:var(--text-muted);' : '' ?>">
                                    📚 <?= $kat['jumlah_buku']; ?> buku
                                </span>
                            </td>
                            <td>
                                <div style="display:flex;align-items:center;justify-content:center;gap:6px;">
                                    <a href="kategori.php?edit=<?= $kat['id']; ?>" class="btn-kirim">✏️ Edit</a>
                                    <?php if ($kat['jumlah_buku'] == 0): ?>
                                        <a href="kategori.php?hapus=<?= $kat['id']; ?>"
                                           class="btn-hapus"
                                           onclick="return confirm('Hapus kategori ini?')">🗑 Hapus</a>
                                    <?php else: ?>
                                        <span style="font-size:11px;color:var(--text-muted);font-style:italic;">Ada buku</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
                <div style="padding:56px 24px;text-align:center;color:var(--text-muted);">
                    <div style="font-size:48px;margin-bottom:12px;">🏷️</div>
                    <div style="font-size:15px;font-weight:700;color:var(--text);margin-bottom:6px;">Belum ada kategori</div>
                    <div style="font-size:13px;">Tambahkan kategori lewat form di sebelah kiri.</div>
                </div>
            <?php endif; ?>
        </div>
    </div>

</div>

<!-- FOOTER -->
<footer class="site-footer">
    <div class="footer-inner">
        <div class="footer-bottom" style="border-top:none;padding-top:0;">
            <span>© <?= date('Y') ?> TokoBuku Admin Panel</span>
            <a href="../index.php" class="footer-link" style="margin:0;">← Lihat Toko</a>
        </div>
    </div>
</footer>

<script>
window.addEventListener('scroll', () => {
    document.querySelector('.navbar').classList.toggle('scrolled', window.scrollY > 60);
});

function filterTable() {
    const keyword = document.getElementById('searchInput').value.toLowerCase();
    document.querySelectorAll('#katTable tbody .kat-row').forEach(row => {
        row.style.display = row.querySelector('.kat-nama').textContent.toLowerCase().includes(keyword) ? '' : 'none';
    });
}

// Auto-hide pesan setelah 3 detik
setTimeout(() => {
    document.querySelectorAll('.auth-success, .auth-error').forEach(el => {
        el.style.transition = 'opacity 0.5s';
        el.style.opacity = '0';
        setTimeout(() => el.remove(), 500);
    });
}, 3000);
</script>
</body>
</html>