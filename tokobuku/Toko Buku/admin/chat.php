<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

require_once __DIR__ . '/../config/koneksi.php';

if (!isset($_SESSION['admin'])) {
    header("Location: ../login.php");
    exit;
}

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
   BALAS PESAN
========================= */
if (isset($_POST['balas'])) {
    $user_id = (int) $_POST['user_id'];
    $isi     = trim(mysqli_real_escape_string($koneksi, $_POST['pesan']));
    if ($isi !== '' && $user_id > 0) {
        mysqli_query($koneksi, "
            INSERT INTO chat (user_id, pengirim, pesan)
            VALUES ($user_id, 'admin', '$isi')
        ");
        // Tandai pesan user sebagai dibaca
        mysqli_query($koneksi, "
            UPDATE chat SET dibaca=1
            WHERE user_id=$user_id AND pengirim='user'
        ");
    }
    header("Location: chat.php?user=$user_id");
    exit;
}

/* =========================
   AMBIL USER AKTIF YG PUNYA CHAT
========================= */
$qUsers = mysqli_query($koneksi, "
    SELECT
        u.id,
        u.nama,
        u.email,
        (SELECT pesan FROM chat WHERE user_id=u.id ORDER BY created_at DESC LIMIT 1) as pesan_terakhir,
        (SELECT created_at FROM chat WHERE user_id=u.id ORDER BY created_at DESC LIMIT 1) as waktu_terakhir,
        (SELECT COUNT(*) FROM chat WHERE user_id=u.id AND pengirim='user' AND dibaca=0) as belum_dibaca
    FROM users u
    WHERE u.id IN (SELECT DISTINCT user_id FROM chat)
    ORDER BY waktu_terakhir DESC
");

// User yang sedang dibuka
$active_user_id = isset($_GET['user']) ? (int)$_GET['user'] : 0;
$active_user    = null;

if ($active_user_id > 0) {
    $qu = mysqli_query($koneksi, "SELECT * FROM users WHERE id=$active_user_id");
    $active_user = mysqli_fetch_assoc($qu);

    // Tandai semua pesan user ini sebagai dibaca
    mysqli_query($koneksi, "
        UPDATE chat SET dibaca=1
        WHERE user_id=$active_user_id AND pengirim='user'
    ");

    // Ambil riwayat chat
    $qChat = mysqli_query($koneksi, "
        SELECT * FROM chat WHERE user_id=$active_user_id ORDER BY created_at ASC
    ");
}

// Hitung total belum dibaca
$qUnread  = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM chat WHERE pengirim='user' AND dibaca=0");
$unread   = mysqli_fetch_assoc($qUnread);
$totalUnread = $unread['total'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat User – Admin TokoBuku</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .admin-chat-wrap {
            max-width: 1280px;
            margin: 0 auto;
            padding: 28px 28px 56px;
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 24px;
            align-items: start;
        }

        /* Sidebar user list */
        .user-list-card {
            background: var(--surface);
            border: 1.5px solid var(--border);
            border-radius: var(--r-xl);
            overflow: hidden;
            position: sticky;
            top: calc(var(--nav-h) + 20px);
            max-height: calc(100vh - var(--nav-h) - 60px);
            display: flex;
            flex-direction: column;
        }

        .user-list-header {
            padding: 14px 18px;
            border-bottom: 1px solid var(--border);
            font-size: 14px;
            font-weight: 700;
            color: var(--text);
            display: flex;
            align-items: center;
            gap: 8px;
            flex-shrink: 0;
        }

        .user-list-scroll {
            overflow-y: auto;
            flex: 1;
        }

        .user-list-scroll::-webkit-scrollbar { width: 4px; }
        .user-list-scroll::-webkit-scrollbar-thumb { background: var(--border); border-radius: 10px; }

        .user-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            border-bottom: 1px solid var(--border);
            text-decoration: none;
            transition: background 0.15s;
            cursor: pointer;
        }

        .user-item:last-child { border-bottom: none; }
        .user-item:hover { background: var(--blue-light); }
        .user-item.active { background: var(--blue-light); border-left: 3px solid var(--blue); }

        .user-item-avatar {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: linear-gradient(135deg, #8b5cf6, #6d28d9);
            color: #fff;
            font-size: 15px;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            position: relative;
        }

        .unread-dot {
            position: absolute;
            top: -2px;
            right: -2px;
            width: 14px;
            height: 14px;
            background: var(--red);
            border-radius: 50%;
            border: 2px solid var(--surface);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 8px;
            color: #fff;
            font-weight: 700;
        }

        .user-item-info { flex: 1; min-width: 0; }

        .user-item-name {
            font-size: 13px;
            font-weight: 700;
            color: var(--text);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .user-item-preview {
            font-size: 12px;
            color: var(--text-muted);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            margin-top: 2px;
        }

        .user-item-time {
            font-size: 10px;
            color: var(--text-muted);
            flex-shrink: 0;
        }

        /* Chat panel */
        .chat-panel {
            background: var(--surface);
            border: 1.5px solid var(--border);
            border-radius: var(--r-xl);
            overflow: hidden;
            display: flex;
            flex-direction: column;
            height: calc(100vh - var(--nav-h) - 80px);
            min-height: 500px;
        }

        .chat-panel-header {
            padding: 14px 20px;
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            gap: 12px;
            flex-shrink: 0;
        }

        .chat-panel-avatar {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: linear-gradient(135deg, #8b5cf6, #6d28d9);
            color: #fff;
            font-size: 15px;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .chat-panel-name  { font-size: 15px; font-weight: 700; color: var(--text); }
        .chat-panel-email { font-size: 12px; color: var(--text-muted); }

        /* Messages */
        .chat-messages {
            flex: 1;
            overflow-y: auto;
            padding: 20px;
            display: flex;
            flex-direction: column;
            gap: 12px;
            background: #f8fafc;
        }

        .chat-messages::-webkit-scrollbar { width: 5px; }
        .chat-messages::-webkit-scrollbar-thumb { background: var(--border); border-radius: 10px; }

        .bubble-wrap { display: flex; align-items: flex-end; gap: 8px; }
        .bubble-wrap.from-admin { flex-direction: row-reverse; }

        .bubble-avatar {
            width: 28px; height: 28px;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 12px; font-weight: 700;
            flex-shrink: 0; color: #fff;
        }
        .bubble-avatar.admin { background: linear-gradient(135deg, var(--blue), var(--blue-dark)); }
        .bubble-avatar.user  { background: linear-gradient(135deg, #8b5cf6, #6d28d9); }

        .bubble {
            max-width: 65%;
            padding: 9px 13px;
            border-radius: 14px;
            font-size: 13.5px;
            line-height: 1.55;
            word-break: break-word;
        }

        .bubble.from-user {
            background: var(--surface);
            border: 1.5px solid var(--border);
            color: var(--text);
            border-bottom-left-radius: 4px;
        }

        .bubble.from-admin {
            background: var(--blue);
            color: #fff;
            border-bottom-right-radius: 4px;
        }

        .bubble-time { font-size: 10px; margin-top: 3px; display: block; opacity: 0.55; }
        .from-admin .bubble-time { text-align: right; color: rgba(255,255,255,0.8); }
        .from-user .bubble-time  { color: var(--text-muted); }

        /* Input area */
        .chat-input-area {
            padding: 14px 18px;
            border-top: 1px solid var(--border);
            background: var(--surface);
            flex-shrink: 0;
        }

        .chat-form { display: flex; align-items: flex-end; gap: 10px; }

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
            max-height: 100px;
            overflow-y: auto;
            background: #f8fafc;
            transition: border-color 0.2s;
        }

        .chat-textarea:focus { border-color: var(--blue); background: var(--surface); }

        .chat-send-btn {
            width: 40px; height: 40px;
            border-radius: 50%;
            background: var(--blue);
            border: none; cursor: pointer;
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0;
            transition: all 0.2s;
            color: #fff; font-size: 16px;
        }
        .chat-send-btn:hover { background: var(--blue-dark); transform: scale(1.08); }

        /* Empty panel */
        .chat-empty-panel {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            color: var(--text-muted);
            text-align: center;
            padding: 32px;
        }

        /* No user */
        .no-user-list {
            padding: 40px 20px;
            text-align: center;
            color: var(--text-muted);
        }

        @media (max-width: 860px) {
            .admin-chat-wrap { grid-template-columns: 1fr; }
            .user-list-card { position: static; max-height: 240px; }
        }
    </style>
</head>
<body class="admin-page">

<!-- NAVBAR -->
<nav class="navbar">
    <div class="nav-inner">
        <a href="index.php" class="nav-brand">
            <span class="brand-icon"><img src="../images/logo (2).png" alt="Logo"></span>
            <span>TokoBuku <span style="font-size:11px;font-weight:600;opacity:0.6;margin-left:2px;">Admin</span></span>
        </a>
        <a href="index.php"     class="nav-link"><span class="nl-icon">📊</span> Dashboard</a>
        <a href="buku.php"      class="nav-link"><span class="nl-icon">📚</span> Kelola Buku</a>
        <a href="kategori.php"  class="nav-link"><span class="nl-icon">🏷️</span> Kategori</a>
        <a href="users.php" class="nav-link">
    👤 User
</a>
        <a href="transaksi.php" class="nav-link"><span class="nl-icon">🧾</span> Transaksi</a>
        
        <a href="chat.php"      class="nav-link active" style="position:relative;">
            <span class="nl-icon">💬</span> Chat
            <?php if ($totalUnread > 0): ?>
                <span class="cart-badge"><?= $totalUnread ?></span>
            <?php endif; ?>
        </a>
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
            <div class="catalog-hero-label">💬 Pusat Bantuan</div>
            <h1 class="catalog-hero-title">Chat <em>User</em></h1>
            <p class="catalog-hero-sub">Balas pesan dan keluhan dari pembeli</p>
        </div>
        <div class="catalog-hero-badge">
            <?php if ($totalUnread > 0): ?>
                🔴 <?= $totalUnread ?> Pesan Belum Dibaca
            <?php else: ?>
                ✅ Semua Pesan Terbaca
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- MAIN -->
<div class="admin-chat-wrap">

    <!-- KIRI: Daftar User -->
    <div>
        <div class="user-list-card">
            <div class="user-list-header">
                💬 Percakapan
                <?php if ($totalUnread > 0): ?>
                    <span style="padding:2px 8px;background:var(--red);color:#fff;border-radius:999px;font-size:11px;"><?= $totalUnread ?> baru</span>
                <?php endif; ?>
            </div>
            <div class="user-list-scroll">
                <?php
                $userRows = [];
                while ($u = mysqli_fetch_assoc($qUsers)) $userRows[] = $u;
                ?>
                <?php if (empty($userRows)): ?>
                    <div class="no-user-list">
                        <div style="font-size:36px;margin-bottom:8px;">💬</div>
                        <div style="font-size:13px;font-weight:600;color:var(--text);">Belum ada pesan masuk</div>
                    </div>
                <?php else: ?>
                    <?php foreach ($userRows as $u): ?>
                    <a href="chat.php?user=<?= $u['id'] ?>" class="user-item <?= $active_user_id == $u['id'] ? 'active' : '' ?>">
                        <div class="user-item-avatar">
                            <?= strtoupper(mb_substr($u['nama'], 0, 1)) ?>
                            <?php if ($u['belum_dibaca'] > 0): ?>
                                <span class="unread-dot"><?= $u['belum_dibaca'] ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="user-item-info">
                            <div class="user-item-name"><?= htmlspecialchars($u['nama']) ?></div>
                            <div class="user-item-preview"><?= htmlspecialchars(mb_substr($u['pesan_terakhir'], 0, 35)) ?>...</div>
                        </div>
                        <div class="user-item-time"><?= date('H:i', strtotime($u['waktu_terakhir'])) ?></div>
                    </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- KANAN: Panel Chat -->
    <div>
        <div class="chat-panel">
            <?php if ($active_user && $active_user_id > 0): ?>

                <!-- Header -->
                <div class="chat-panel-header">
                    <div class="chat-panel-avatar"><?= strtoupper(mb_substr($active_user['nama'], 0, 1)) ?></div>
                    <div>
                        <div class="chat-panel-name"><?= htmlspecialchars($active_user['nama']) ?></div>
                        <div class="chat-panel-email"><?= htmlspecialchars($active_user['email']) ?></div>
                    </div>
                </div>

                <!-- Messages -->
                <div class="chat-messages" id="chatMessages">
                    <div style="text-align:center;margin-bottom:8px;">
                        <span style="font-size:11px;color:var(--text-muted);background:var(--border);padding:4px 12px;border-radius:999px;">Percakapan</span>
                    </div>
                    <?php while ($chat = mysqli_fetch_assoc($qChat)): ?>
                        <?php $dari_admin = $chat['pengirim'] === 'admin'; ?>
                        <div class="bubble-wrap <?= $dari_admin ? 'from-admin' : '' ?>">
                            <div class="bubble-avatar <?= $dari_admin ? 'admin' : 'user' ?>">
                                <?= $dari_admin ? 'A' : strtoupper(mb_substr($active_user['nama'], 0, 1)) ?>
                            </div>
                            <div>
                                <div class="bubble <?= $dari_admin ? 'from-admin' : 'from-user' ?>">
                                    <?= nl2br(htmlspecialchars($chat['pesan'])) ?>
                                    <span class="bubble-time"><?= date('d/m H:i', strtotime($chat['created_at'])) ?></span>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>

                <!-- Input balas -->
                <div class="chat-input-area">
                    <form method="POST" action="chat.php?user=<?= $active_user_id ?>" class="chat-form">
                        <input type="hidden" name="user_id" value="<?= $active_user_id ?>">
                        <textarea
                            name="pesan"
                            id="chatInput"
                            class="chat-textarea"
                            placeholder="Tulis balasan..."
                            rows="1"
                            required
                        ></textarea>
                        <button type="submit" name="balas" class="chat-send-btn" title="Kirim Balasan">➤</button>
                    </form>
                </div>

            <?php else: ?>
                <div class="chat-empty-panel">
                    <div style="font-size:56px;margin-bottom:16px;">💬</div>
                    <div style="font-size:16px;font-weight:700;color:var(--text);margin-bottom:8px;">Pilih percakapan</div>
                    <div style="font-size:13px;">Klik nama user di sebelah kiri untuk melihat dan membalas pesan.</div>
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

// Scroll ke bawah
const msgBox = document.getElementById('chatMessages');
if (msgBox) msgBox.scrollTop = msgBox.scrollHeight;

// Auto-resize textarea
const ta = document.getElementById('chatInput');
if (ta) {
    ta.addEventListener('input', function() {
        this.style.height = 'auto';
        this.style.height = Math.min(this.scrollHeight, 100) + 'px';
    });
}

// Auto-refresh setiap 8 detik
setTimeout(() => location.reload(), 8000);
</script>

</body>
</html>