<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/config/koneksi.php';

if (!isset($_SESSION['user'])) {
    header("Location: login.php?redirect=chat.php");
    exit;
}

$user_id = $_SESSION['user']['id'];

// Auto-create tabel jika belum ada
mysqli_query($koneksi, "
    CREATE TABLE IF NOT EXISTS `chat` (
        `id`         INT AUTO_INCREMENT PRIMARY KEY,
        `user_id`    INT NOT NULL,
        `pengirim`   ENUM('user','admin') NOT NULL,
        `pesan`      TEXT NOT NULL,
        `dibaca`     TINYINT DEFAULT 0,
        `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
    )
");

/* =========================
   KIRIM PESAN
========================= */
if (isset($_POST['kirim'])) {
    $isi = trim(mysqli_real_escape_string($koneksi, $_POST['pesan']));
    if ($isi !== '') {
        mysqli_query($koneksi, "
            INSERT INTO chat (user_id, pengirim, pesan)
            VALUES ($user_id, 'user', '$isi')
        ");
        // Tandai pesan admin sebagai dibaca jika user aktif
        mysqli_query($koneksi, "
            UPDATE chat SET dibaca=1
            WHERE user_id=$user_id AND pengirim='admin'
        ");
    }
    header("Location: chat.php");
    exit;
}

/* =========================
   TANDAI PESAN ADMIN SUDAH DIBACA
========================= */
mysqli_query($koneksi, "
    UPDATE chat SET dibaca=1
    WHERE user_id=$user_id AND pengirim='admin' AND dibaca=0
");

/* =========================
   AMBIL RIWAYAT CHAT
========================= */
$qChat = mysqli_query($koneksi, "
    SELECT * FROM chat
    WHERE user_id=$user_id
    ORDER BY created_at ASC
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hubungi Admin – TokoBuku</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .chat-wrap {
            max-width: 760px;
            margin: 32px auto 56px;
            padding: 0 20px;
        }

        .chat-card {
            background: var(--surface);
            border: 1.5px solid var(--border);
            border-radius: var(--r-xl);
            overflow: hidden;
            display: flex;
            flex-direction: column;
            height: 72vh;
            min-height: 460px;
        }

        /* Header */
        .chat-header {
            padding: 16px 22px;
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            gap: 12px;
            background: var(--surface);
            flex-shrink: 0;
        }

        .chat-avatar-admin {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--blue), var(--blue-dark));
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            flex-shrink: 0;
        }

        .chat-header-info {}
        .chat-header-name  { font-size: 15px; font-weight: 700; color: var(--text); }
        .chat-header-status {
            font-size: 12px;
            color: var(--green);
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        .chat-header-status::before {
            content: '';
            width: 7px; height: 7px;
            border-radius: 50%;
            background: var(--green);
            display: inline-block;
        }

        /* Messages area */
        .chat-messages {
            flex: 1;
            overflow-y: auto;
            padding: 20px 22px;
            display: flex;
            flex-direction: column;
            gap: 14px;
            background: #f8fafc;
        }

        .chat-messages::-webkit-scrollbar { width: 5px; }
        .chat-messages::-webkit-scrollbar-track { background: transparent; }
        .chat-messages::-webkit-scrollbar-thumb { background: var(--border); border-radius: 10px; }

        /* Bubble */
        .bubble-wrap {
            display: flex;
            align-items: flex-end;
            gap: 8px;
        }

        .bubble-wrap.from-user {
            flex-direction: row-reverse;
        }

        .bubble-avatar {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 13px;
            font-weight: 700;
            flex-shrink: 0;
            color: #fff;
        }

        .bubble-avatar.admin { background: linear-gradient(135deg, var(--blue), var(--blue-dark)); }
        .bubble-avatar.user  { background: linear-gradient(135deg, #8b5cf6, #6d28d9); }

        .bubble {
            max-width: 68%;
            padding: 10px 14px;
            border-radius: 16px;
            font-size: 14px;
            line-height: 1.55;
            word-break: break-word;
        }

        .bubble.from-admin {
            background: var(--surface);
            border: 1.5px solid var(--border);
            color: var(--text);
            border-bottom-left-radius: 4px;
        }

        .bubble.from-user {
            background: var(--blue);
            color: #fff;
            border-bottom-right-radius: 4px;
        }

        .bubble-time {
            font-size: 10px;
            margin-top: 4px;
            opacity: 0.55;
            display: block;
        }

        .from-user .bubble-time { text-align: right; color: rgba(255,255,255,0.8); }
        .from-admin .bubble-time { color: var(--text-muted); }

        /* Empty state */
        .chat-empty {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            color: var(--text-muted);
            text-align: center;
            padding: 24px;
        }
        .chat-empty-icon { font-size: 48px; margin-bottom: 12px; }
        .chat-empty-title { font-size: 15px; font-weight: 700; color: var(--text); margin-bottom: 6px; }
        .chat-empty-sub   { font-size: 13px; }

        /* Input area */
        .chat-input-area {
            padding: 14px 18px;
            border-top: 1px solid var(--border);
            background: var(--surface);
            flex-shrink: 0;
        }

        .chat-form {
            display: flex;
            align-items: flex-end;
            gap: 10px;
        }

        .chat-textarea {
            flex: 1;
            padding: 10px 14px;
            border: 1.5px solid var(--border);
            border-radius: var(--r-lg);
            font-family: var(--font);
            font-size: 14px;
            color: var(--text);
            resize: none;
            outline: none;
            line-height: 1.5;
            max-height: 120px;
            overflow-y: auto;
            background: #f8fafc;
            transition: border-color 0.2s;
        }

        .chat-textarea:focus {
            border-color: var(--blue);
            background: var(--surface);
        }

        .chat-send-btn {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            background: var(--blue);
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            transition: all 0.2s;
            color: #fff;
            font-size: 18px;
        }

        .chat-send-btn:hover {
            background: var(--blue-dark);
            transform: scale(1.08);
        }

        .chat-send-btn:active { transform: scale(0.95); }

        /* Info bar */
        .chat-info-bar {
            text-align: center;
            font-size: 12px;
            color: var(--text-muted);
            padding: 8px 0 0;
        }
    </style>
</head>
<body class="home-page">

<!-- NAVBAR -->
<nav class="navbar">
    <div class="nav-inner">
        <a href="index.php" class="nav-brand">
            <span class="brand-icon"><img src="images/logo (2).png" alt="Logo"></span>
            <span>TokoBuku</span>
        </a>
        <a href="buku.php" class="nav-link"><span class="nl-icon">📚</span> Buku</a>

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
            <a href="chat.php" class="nav-link active">
                <span class="nl-icon">💬</span> Bantuan
            </a>
            <a href="datadiri.php" class="user-chip">
                <div class="user-avatar"><?= strtoupper(mb_substr($_SESSION['user']['nama'], 0, 1)); ?></div>
                <?= htmlspecialchars($_SESSION['user']['nama']); ?>
            </a>
            <a href="logout.php" class="nav-link nav-logout">
                <span class="nl-icon">🚪</span> Logout
            </a>
        </div>
    </div>
</nav>

<!-- HERO -->
<div style="background:linear-gradient(135deg,#1a3a6b 0%,#1e5fa8 50%,#1e88e5 100%);padding:28px 28px 24px;position:relative;overflow:hidden;">
    <div style="position:absolute;width:260px;height:260px;border-radius:50%;background:rgba(255,255,255,0.06);top:-80px;right:-40px;pointer-events:none;"></div>
    <div style="max-width:1280px;margin:0 auto;position:relative;z-index:1;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:14px;">
        <div style="color:#fff;">
            <div style="font-size:11px;font-weight:700;letter-spacing:2px;text-transform:uppercase;opacity:0.7;margin-bottom:6px;">💬 Pusat Bantuan</div>
            <h1 style="font-size:clamp(20px,3vw,26px);font-weight:800;letter-spacing:-0.3px;margin:0;">Chat dengan <em style="font-style:normal;color:#93c5fd;">Admin</em></h1>
        </div>
        <div style="display:inline-flex;align-items:center;gap:8px;padding:10px 18px;background:rgba(255,255,255,0.15);border:1.5px solid rgba(255,255,255,0.3);border-radius:999px;color:#fff;font-size:13px;font-weight:700;backdrop-filter:blur(8px);">
            💬 Sampaikan pertanyaan atau keluhan kamu
        </div>
    </div>
</div>

<!-- CHAT -->
<div class="chat-wrap">
    <div class="chat-card">

        <!-- Header -->
        <div class="chat-header">
            <div class="chat-avatar-admin">🛒</div>
            <div class="chat-header-info">
                <div class="chat-header-name">Admin TokoBuku</div>
                <div class="chat-header-status">Online</div>
            </div>
        </div>

        <!-- Messages -->
        <div class="chat-messages" id="chatMessages">
            <?php
            $rows = [];
            while ($row = mysqli_fetch_assoc($qChat)) $rows[] = $row;
            ?>

            <?php if (empty($rows)): ?>
                <div class="chat-empty">
                    <div class="chat-empty-icon">💬</div>
                    <div class="chat-empty-title">Belum ada percakapan</div>
                    <div class="chat-empty-sub">Kirim pesan pertamamu di bawah. Admin akan segera membalas!</div>
                </div>
            <?php else: ?>
                <!-- Pesan pembuka dari sistem -->
                <div style="text-align:center;margin:4px 0 8px;">
                    <span style="font-size:11px;color:var(--text-muted);background:var(--border);padding:4px 12px;border-radius:999px;">
                        Percakapan dimulai
                    </span>
                </div>

                <?php foreach ($rows as $chat): ?>
                    <?php $dari_user = $chat['pengirim'] === 'user'; ?>
                    <div class="bubble-wrap <?= $dari_user ? 'from-user' : '' ?>">
                        <div class="bubble-avatar <?= $dari_user ? 'user' : 'admin' ?>">
                            <?= $dari_user ? strtoupper(mb_substr($_SESSION['user']['nama'], 0, 1)) : '🛒' ?>
                        </div>
                        <div>
                            <div class="bubble <?= $dari_user ? 'from-user' : 'from-admin' ?>">
                                <?= nl2br(htmlspecialchars($chat['pesan'])); ?>
                                <span class="bubble-time">
                                    <?= date('d/m H:i', strtotime($chat['created_at'])); ?>
                                    <?php if ($dari_user): ?>
                                        <?= $chat['dibaca'] ? ' ✓✓' : ' ✓' ?>
                                    <?php endif; ?>
                                </span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Input -->
        <div class="chat-input-area">
            <form method="POST" action="chat.php" class="chat-form" id="chatForm">
                <textarea
                    name="pesan"
                    id="chatInput"
                    class="chat-textarea"
                    placeholder="Tulis pesan..."
                    rows="1"
                    required
                ></textarea>
                <button type="submit" name="kirim" class="chat-send-btn" title="Kirim">
                    ➤
                </button>
            </form>
            <div class="chat-info-bar">Tekan Enter untuk baris baru • Klik ➤ untuk kirim</div>
        </div>

    </div>
</div>

<script>
// Scroll ke bawah
const msgBox = document.getElementById('chatMessages');
msgBox.scrollTop = msgBox.scrollHeight;

// Auto-resize textarea
const ta = document.getElementById('chatInput');
ta.addEventListener('input', function() {
    this.style.height = 'auto';
    this.style.height = Math.min(this.scrollHeight, 120) + 'px';
});

// Navbar scroll
window.addEventListener('scroll', () => {
    document.querySelector('.navbar').classList.toggle('scrolled', window.scrollY > 60);
});

// Auto-refresh setiap 10 detik untuk cek pesan baru dari admin
setTimeout(() => location.reload(), 10000);
</script>

</body>
</html>