<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

require_once __DIR__ . '/config/koneksi.php';

$error = '';

if (isset($_POST['register'])) {
    $nama     = trim($_POST['nama']);
    $email    = trim($_POST['email']);
    $pass     = $_POST['password'];
    $confirm  = $_POST['confirm_password'];

    if ($nama === '' || $email === '' || $pass === '' || $confirm === '') {
        $error = "Semua field wajib diisi";
    } elseif ($pass !== $confirm) {
        $error = "Password dan konfirmasi password tidak sama";
    } else {
        $email = mysqli_real_escape_string($koneksi, $email);

        // Cek email sudah terdaftar atau belum
        $cek = mysqli_query($koneksi, "SELECT id FROM users WHERE email='$email'");
        if (mysqli_num_rows($cek) > 0) {
            $error = "Email sudah terdaftar";
        } else {
            $hash = password_hash($pass, PASSWORD_DEFAULT);

            mysqli_query(
                $koneksi,
                "INSERT INTO users (nama, email, password)
                 VALUES ('$nama', '$email', '$hash')"
            );

            // Redirect ke halaman sukses
            header("Location: register_success.php");
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun | TokoBuku</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="auth-page">

    <nav class="navbar">
        <div class="nav-inner">
            <a href="index.php" class="nav-brand">
                📚 TokoBuku
            </a>
        </div>
    </nav>

    <div class="hero-section" style="min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 0 20px;">
        <div class="hero-bg-shapes">
            <div class="hero-shape s1"></div>
            <div class="hero-shape s2"></div>
            <div class="hero-shape s3"></div>
        </div>

        <section class="auth-container" style="margin: 0; position: relative; z-index: 10; width: 100%;">
            <h2>Daftar Akun</h2>
            <p style="text-align: center; color: var(--text-muted); font-size: 14px; margin-top: -16px; margin-bottom: 24px;">Bergabunglah dan temukan buku yang mengubahmu!</p>

            <?php if ($error): ?>
                <div class="auth-error"><?= htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="post">
                <input type="text" name="nama" placeholder="Nama Lengkap" required>
                <input type="email" name="email" placeholder="Email" required>
                <input type="password" name="password" placeholder="Password" required>
                <input type="password" name="confirm_password" placeholder="Konfirmasi Password" required>
                <button type="submit" name="register">Daftar</button>
            </form>

            <p style="text-align: center; margin-top: 24px; font-size: 14px; color: var(--text-muted);">
                Sudah punya akun? <a href="login.php" style="color: var(--blue); font-weight: 700; text-decoration: none;">Login</a>
            </p>
        </section>
    </div>

</body>
</html>