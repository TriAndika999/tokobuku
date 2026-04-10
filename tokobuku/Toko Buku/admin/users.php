<?php
session_start();
require_once __DIR__ . '/../config/koneksi.php';

// 🔒 Cek login admin
if (!isset($_SESSION['admin'])) {
    header("Location: ../login.php");
    exit;
}

// 🔥 Ambil user
$q = mysqli_query($koneksi, "SELECT * FROM users ORDER BY id DESC");
$totalUser = mysqli_num_rows($q);
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Kelola User</title>
<link rel="stylesheet" href="../css/style.css">
</head>

<body class="admin-page">

<!-- ================= NAVBAR ================= -->
<nav class="navbar" id="mainNav">
    <div class="nav-inner">

        <a href="index.php" class="nav-brand">
            <span class="brand-icon">
                <img src="../images/logo (2).png" alt="Logo">
            </span>
            <span>
                TokoBuku 
                <span style="font-size:11px; font-weight:600; opacity:0.6;">
                    Admin
                </span>
            </span>
        </a>

        <a href="index.php" class="nav-link">
            <span class="nl-icon">📊</span>
            <span>Dashboard</span>
        </a>

        <a href="buku.php" class="nav-link">
            <span class="nl-icon">📚</span>
            <span>Kelola Buku</span>
        </a>

        <a href="kategori.php" class="nav-link">
            <span class="nl-icon">🏷️</span>
            <span>Kategori</span>
        </a>

        <a href="users.php" class="nav-link active">
            <span class="nl-icon">👤</span>
            <span>User</span>
        </a>

        <a href="transaksi.php" class="nav-link">
            <span class="nl-icon">🧾</span>
            <span>Transaksi</span>
        </a>

                <a href="chat.php"      class="nav-link"><span class="nl-icon">💬</span> Chat</a>


        <div class="nav-actions">
            <div class="user-chip">
                <span class="user-avatar">
                    <?= strtoupper(substr($_SESSION['admin']['nama'], 0, 1)); ?>
                </span>
                <?= htmlspecialchars($_SESSION['admin']['nama']); ?>
            </div>

            <a href="logout.php" class="nav-link nav-logout">
                <span class="nl-icon">🚪</span>
                <span>Logout</span>
            </a>
        </div>

    </div>
</nav>

<!-- ================= CONTENT ================= -->
<div class="admin-container">

    <div class="page-header">
        <h2>👤 Data User</h2>
        <span class="badge"><?= $totalUser ?> User</span>
    </div>

    <div class="card">

        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nama</th>
                    <th>Email</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>
            <?php if ($totalUser > 0): ?>
                <?php while ($u = mysqli_fetch_assoc($q)): ?>
                <?php
                    $nama = $u['name'] ?? '-';
                    $email = $u['email'] ?? '-';
                    $role = $u['role'] ?? 'user';
                ?>
                <tr>
                    <td>#<?= $u['id'] ?></td>

                    <td>
                        <strong><?= htmlspecialchars($nama) ?></strong>
                    </td>

                    <td><?= htmlspecialchars($email) ?></td>

                    <td>
                        <span class="badge-status <?= $role ?>">
                            <?= ucfirst($role) ?>
                        </span>
                    </td>

                    <td>
                        <?php if ($role !== 'admin'): ?>
                            <a href="hapus_user.php?id=<?= $u['id'] ?>"
                               class="btn-danger"
                               onclick="return confirm('Hapus user ini?')">
                               🗑 Hapus
                            </a>
                        <?php else: ?>
                            <span class="text-muted">Admin</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5" style="text-align:center;">Tidak ada user</td>
                </tr>
            <?php endif; ?>
            </tbody>

        </table>

    </div>

</div>

</body>
</html>