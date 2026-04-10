<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

require_once __DIR__ . '/config/koneksi.php';

$error = '';

if (isset($_POST['login'])) {

    $nama     = trim($_POST['nama']);
    $password = trim($_POST['password']);

    if ($nama === '' || $password === '') {
        $error = "Nama dan password wajib diisi";
    } else {

        $nama = mysqli_real_escape_string($koneksi, $nama);

        // ================= ADMIN =================
        $qAdmin = mysqli_query(
            $koneksi,
            "SELECT * FROM admin WHERE nama='$nama' LIMIT 1"
        );

        if ($qAdmin && mysqli_num_rows($qAdmin) === 1) {
            $admin = mysqli_fetch_assoc($qAdmin);

            if ($password === $admin['password']) {
                $_SESSION['admin'] = [
                    'id'   => $admin['id'],
                    'nama' => $admin['nama']
                ];
                header("Location: admin/index.php");
                exit;
            }
        }

        // ================= USER =================
        $qUser = mysqli_query(
            $koneksi,
            "SELECT * FROM users WHERE nama='$nama' LIMIT 1"
        );

        if ($qUser && mysqli_num_rows($qUser) === 1) {
            $user = mysqli_fetch_assoc($qUser);

            if (password_verify($password, $user['password'])) {
                $_SESSION['user'] = [
                    'id'   => $user['id'],
                    'nama' => $user['nama']
                ];
                header("Location: index.php");
                exit;
            }
        }

        // ================= GAGAL =================
        $error = "Nama atau password salah";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk – TokoBuku</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="auth-page">

<div class="auth-container">

    <div style="text-align:center; margin-bottom:20px;">
        <a href="index.php" style="display:inline-flex;align-items:center;gap:8px;justify-content:center;text-decoration:none;">
            <img src="images/logo (2).png" alt="Logo" style="height:40px;">
            <span style="font-size:20px;font-weight:800;color:var(--blue);">TokoBuku</span>
        </a>
    </div>

    <h2>Masuk ke Akun</h2>

    <?php if ($error): ?>
        <div class="auth-error">⚠️ <?= htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <form method="POST">
        <input type="text"
               name="nama"
               placeholder="Nama pengguna"
               value="<?= isset($_POST['nama']) ? htmlspecialchars($_POST['nama']) : ''; ?>"
               required>

        <input type="password"
               name="password"
               placeholder="Password"
               required>

        <button type="submit" name="login">Masuk</button>
    </form>

    <p style="text-align:center; font-size:13px; color:var(--text-muted);">
        Belum punya akun?
        <a href="register.php" style="color:var(--blue); font-weight:700;">Daftar sekarang</a>
    </p>

</div>

</body>
</html>