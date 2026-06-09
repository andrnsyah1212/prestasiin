<?php
// ══════════════════════════════════════════════════════════════════
//  mahasiswa/notifications.php  –  PrestasiIn  ·  Agra-Tech
//  Notification Center mahasiswa
//  Tabel: notifications (id, user_id, title, message, is_read, created_at)
// ══════════════════════════════════════════════════════════════════
include "../config/auth_mahasiswa.php"; // session_start + guard role='student'
require_once "../config/koneksi.php"; // $conn (MySQLi)
include "../components/icons.php";

$user = $_SESSION["user"];
$user_id = (int) $user["id"];

// ── Inisial avatar ────────────────────────────────────────────────
$rawName = $user["name"] ?? "Mahasiswa";
$name = htmlspecialchars($rawName, ENT_QUOTES, "UTF-8");
$nim = htmlspecialchars($user["nim"] ?? "-", ENT_QUOTES, "UTF-8");
$major = htmlspecialchars($user["major"] ?? "Informatika", ENT_QUOTES, "UTF-8");
$nameParts = preg_split("/\s+/", trim($rawName));
$initials = "";
foreach ($nameParts as $part) {
    if ($part !== "") {
        $initials .= strtoupper(substr($part, 0, 1));
    }
    if (strlen($initials) >= 2) {
        break;
    }
}
$initials = $initials ?: "M";

// ══════════════════════════════════════════════════════════════════
//  PAGINATION
// ══════════════════════════════════════════════════════════════════
$per_page = 10;
$page = max(1, (int) ($_GET["page"] ?? 1));

// ── Filter tab: all | unread | read ──────────────────────────────
$filter = $_GET["filter"] ?? "all";
$allowed_filters = ["all", "unread", "read"];
if (!in_array($filter, $allowed_filters, true)) {
    $filter = "all";
}

// ══════════════════════════════════════════════════════════════════
//  HITUNG TOTAL (untuk pagination + badge)
// ══════════════════════════════════════════════════════════════════
// Total unread (selalu, untuk badge topbar)
$uq = $conn->prepare(
    "SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0",
);
$uq->bind_param("i", $user_id);
$uq->execute();
$uq->bind_result($notif_unread);
$uq->fetch();
$uq->close();

// Total sesuai filter (untuk pagination)
if ($filter === "unread") {
    $cq = $conn->prepare(
        "SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0",
    );
    $cq->bind_param("i", $user_id);
} elseif ($filter === "read") {
    $cq = $conn->prepare(
        "SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 1",
    );
    $cq->bind_param("i", $user_id);
} else {
    $cq = $conn->prepare(
        "SELECT COUNT(*) FROM notifications WHERE user_id = ?",
    );
    $cq->bind_param("i", $user_id);
}
$cq->execute();
$cq->bind_result($total_count);
$cq->fetch();
$cq->close();

$total_pages = max(1, (int) ceil($total_count / $per_page));
if ($page > $total_pages) {
    $page = $total_pages;
}
$offset = ($page - 1) * $per_page;

// ══════════════════════════════════════════════════════════════════
//  AMBIL NOTIFIKASI
// ══════════════════════════════════════════════════════════════════
$notifications = [];

if ($filter === "unread") {
    $sq = $conn->prepare("
        SELECT id, title, message, is_read, created_at
        FROM notifications
        WHERE user_id = ? AND is_read = 0
        ORDER BY created_at DESC
        LIMIT ? OFFSET ?
    ");
} elseif ($filter === "read") {
    $sq = $conn->prepare("
        SELECT id, title, message, is_read, created_at
        FROM notifications
        WHERE user_id = ? AND is_read = 1
        ORDER BY created_at DESC
        LIMIT ? OFFSET ?
    ");
} else {
    $sq = $conn->prepare("
        SELECT id, title, message, is_read, created_at
        FROM notifications
        WHERE user_id = ?
        ORDER BY created_at DESC
        LIMIT ? OFFSET ?
    ");
}
$sq->bind_param("iii", $user_id, $per_page, $offset);
$sq->execute();
$res = $sq->get_result();
while ($row = $res->fetch_assoc()) {
    $notifications[] = $row;
}
$sq->close();

// ══════════════════════════════════════════════════════════════════
//  TOAST dari redirect
// ══════════════════════════════════════════════════════════════════
$toast_status = "";
$toast_msg = "";
if (!empty($_GET["status"]) && !empty($_GET["msg"])) {
    $toast_status = in_array($_GET["status"], ["success", "error"], true)
        ? $_GET["status"]
        : "";
    $toast_msg = htmlspecialchars(
        strip_tags($_GET["msg"]),
        ENT_QUOTES,
        "UTF-8",
    );
}

// ══════════════════════════════════════════════════════════════════
//  HELPERS
// ══════════════════════════════════════════════════════════════════
function timeAgo(string $datetime): string
{
    $now = time();
    $ts = strtotime($datetime);
    $diff = $now - $ts;

    if ($diff < 60) {
        return "Baru saja";
    }
    if ($diff < 3600) {
        return floor($diff / 60) . " menit lalu";
    }
    if ($diff < 86400) {
        return floor($diff / 3600) . " jam lalu";
    }
    if ($diff < 86400 * 2) {
        return "Kemarin";
    }
    if ($diff < 86400 * 7) {
        return floor($diff / 86400) . " hari lalu";
    }

    $bulan = [
        "",
        "Jan",
        "Feb",
        "Mar",
        "Apr",
        "Mei",
        "Jun",
        "Jul",
        "Ags",
        "Sep",
        "Okt",
        "Nov",
        "Des",
    ];
    return sprintf(
        "%d %s %d",
        (int) date("j", $ts),
        $bulan[(int) date("n", $ts)],
        (int) date("Y", $ts),
    );
}

// Ikon berdasarkan kata kunci di judul notifikasi
function notifIcon(string $title): string
{
    $t = strtolower($title);
    if (
        str_contains($t, "verif") ||
        str_contains($t, "disetujui") ||
        str_contains($t, "approve")
    ) {
        return "check";
    }
    if (
        str_contains($t, "tolak") ||
        str_contains($t, "ditolak") ||
        str_contains($t, "reject")
    ) {
        return "shield";
    }
    if (str_contains($t, "prestasi") || str_contains($t, "lomba")) {
        return "trophy";
    }
    if (str_contains($t, "tim") || str_contains($t, "team")) {
        return "users";
    }
    if (str_contains($t, "dosen") || str_contains($t, "bimbing")) {
        return "mentor";
    }
    if (str_contains($t, "jadwal") || str_contains($t, "agenda")) {
        return "calendar";
    }
    return "bell";
}

// Warna aksen border kiri kartu
function notifAccent(string $title): string
{
    $t = strtolower($title);
    if (
        str_contains($t, "verif") ||
        str_contains($t, "disetujui") ||
        str_contains($t, "approve")
    ) {
        return "accent-green";
    }
    if (
        str_contains($t, "tolak") ||
        str_contains($t, "ditolak") ||
        str_contains($t, "reject")
    ) {
        return "accent-red";
    }
    if (str_contains($t, "prestasi") || str_contains($t, "lomba")) {
        return "accent-blue";
    }
    if (str_contains($t, "tim") || str_contains($t, "team")) {
        return "accent-purple";
    }
    if (str_contains($t, "dosen") || str_contains($t, "bimbing")) {
        return "accent-teal";
    }
    return "accent-gray";
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifikasi – PrestasiIn</title>
    <link rel="stylesheet" href="../assets/css/dashboard_mahasiswa.css">
    <link rel="stylesheet" href="../assets/css/notifications.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>

<body>
<div class="dashboard-shell">

    <!-- ═══════════════════════════════════
         SIDEBAR
    ════════════════════════════════════ -->
    <aside class="sidebar">
        <a class="brand" href="dashboard_mahasiswa.php" aria-label="PrestasiIn dashboard">
            <?= icon_svg("trophy", "brand-icon") ?>
            <span>PrestasiIn</span>
        </a>

        <a class="profile-card" href="profile.php" style="text-decoration:none;cursor:pointer;" title="Lihat Profil">
            <div class="avatar avatar-sm"><?= $initials ?></div>
            <div class="profile-info">
                <h2><?= $name ?></h2>
                <p>NRP <?= $nim ?></p>
                <span><?= $major ?></span>
            </div>
        </a>

        <nav class="menu" aria-label="Menu mahasiswa">
            <a class="menu-item" href="dashboard_mahasiswa.php">
                <?= icon_svg("layout", "menu-icon") ?>
                Dashboard
            </a>
            <a class="menu-item" href="competitions.php">
                <?= icon_svg("trophy", "menu-icon") ?>
                Competitions
            </a>
            <a class="menu-item" href="teams.php">
                <?= icon_svg("users", "menu-icon") ?>
                Teams
            </a>
            <a class="menu-item" href="achievements.php">
                <?= icon_svg("medal", "menu-icon") ?>
                Achievements
            </a>
            <a class="menu-item" href="dosen_pembimbing.php">
                <?= icon_svg("mentor", "menu-icon") ?>
                Dosen Pembimbing
            </a>
        </nav>

        <div class="sidebar-footer">
            <a class="footer-link" href="help.php">
                <?= icon_svg("help", "footer-icon") ?>
                Help Center
            </a>
            <a class="footer-link logout" href="../process/logout.php">
                <?= icon_svg("logout", "footer-icon") ?>
                Logout
            </a>
            <small>© 2025 PrestasiIn – Agra-Tech</small>
        </div>
    </aside>

    <!-- ═══════════════════════════════════
         KONTEN UTAMA
    ════════════════════════════════════ -->
    <main class="content notif-content">

        <!-- Topbar -->
        <header class="topbar">
            <h1>
                <a class="breadcrumb-link" href="dashboard_mahasiswa.php">Beranda</a>
                <span class="breadcrumb-sep">›</span>
                Notifikasi
            </h1>
            <div class="top-actions" aria-label="Aksi cepat">
                <a class="icon-button has-badge" href="notifications.php" aria-label="Notifikasi">
                    <?= icon_svg("bell") ?>
                    <?php if ($notif_unread > 0): ?>
                        <span class="badge-dot"><?= $notif_unread > 9
                            ? "9+"
                            : $notif_unread ?></span>
                    <?php endif; ?>
                </a>
                <a class="icon-button" href="profile.php" aria-label="Pengaturan">
                    <?= icon_svg("settings") ?>
                </a>
                <a class="account-button" href="profile.php" aria-label="Akun">
                    <span class="avatar avatar-xs"><?= $initials ?></span>
                    <span class="chevron"></span>
                </a>
            </div>
        </header>

        <!-- ══ PAGE HEADER ══ -->
        <div class="notif-page-header">
            <div class="notif-page-title">
                <h1>
                    <?= icon_svg("bell", "notif-title-icon") ?>
                    Notifikasi
                    <?php if ($notif_unread > 0): ?>
                        <span class="notif-unread-badge"><?= $notif_unread ?> belum dibaca</span>
                    <?php endif; ?>
                </h1>
                <p>Seluruh pemberitahuan terkait aktivitasmu di PrestasiIn</p>
            </div>

            <?php if ($notif_unread > 0): ?>
                <form method="post" action="../process/notif_process.php" class="notif-mark-all-form">
                    <input type="hidden" name="action" value="mark_all_read">
                    <input type="hidden" name="redirect_filter" value="<?= htmlspecialchars(
                        $filter,
                    ) ?>">
                    <button type="submit" class="btn-mark-all">
                        <?= icon_svg("check", "btn-icon") ?>
                        Tandai Semua Dibaca
                    </button>
                </form>
            <?php endif; ?>
        </div>

        <!-- ══ TOOLBAR: tabs + total ══ -->
        <div class="notif-toolbar">
            <nav class="notif-tabs" aria-label="Filter notifikasi">
                <?php
                $tabMap = [
                    "all" => "Semua",
                    "unread" => "Belum Dibaca",
                    "read" => "Sudah Dibaca",
                ];
                foreach ($tabMap as $key => $label):
                    $cls =
                        $filter === $key ? "notif-tab active" : "notif-tab"; ?>
                    <a class="<?= $cls ?>"
                       href="notifications.php?filter=<?= $key ?>&page=1">
                        <?= htmlspecialchars($label) ?>
                        <?php if ($key === "unread" && $notif_unread > 0): ?>
                            <span class="tab-count"><?= $notif_unread ?></span>
                        <?php endif; ?>
                    </a>
                <?php
                endforeach;
                ?>
            </nav>

            <p class="notif-total-label">
                <?= $total_count ?> notifikasi
                <?php if ($total_pages > 1): ?>
                    · Halaman <?= $page ?> dari <?= $total_pages ?>
                <?php endif; ?>
            </p>
        </div>

        <!-- ══ DAFTAR NOTIFIKASI ══ -->
        <?php if (empty($notifications)): ?>

            <div class="notif-empty">
                <?= icon_svg("bell", "notif-empty-icon") ?>
                <h3>
                    <?php if ($filter === "unread"): ?>
                        Tidak ada notifikasi yang belum dibaca
                    <?php elseif ($filter === "read"): ?>
                        Belum ada notifikasi yang sudah dibaca
                    <?php else: ?>
                        Belum ada notifikasi
                    <?php endif; ?>
                </h3>
                <p>
                    <?php if ($filter !== "all"): ?>
                        <a href="notifications.php?filter=all" class="notif-reset-link">Lihat semua notifikasi</a>
                    <?php else: ?>
                        Notifikasi dari sistem dan aktivitas timmu akan muncul di sini.
                    <?php endif; ?>
                </p>
            </div>

        <?php else: ?>

            <div class="notif-list" id="notifList">
                <?php foreach ($notifications as $notif):

                    $isUnread = !(bool) $notif["is_read"];
                    $accent = notifAccent($notif["title"]);
                    $iconName = notifIcon($notif["title"]);
                    $timeStr = timeAgo($notif["created_at"]);
                    $fullDate = date(
                        "d M Y, H:i",
                        strtotime($notif["created_at"]),
                    );
                    ?>
                    <div class="notif-item <?= $isUnread
                        ? "unread"
                        : "read" ?> <?= $accent ?>"
                         id="notif-<?= $notif["id"] ?>"
                         data-id="<?= $notif["id"] ?>">

                        <!-- Ikon tipe notifikasi -->
                        <div class="notif-icon-wrap" aria-hidden="true">
                            <?= icon_svg($iconName, "notif-type-icon") ?>
                        </div>

                        <!-- Konten teks -->
                        <div class="notif-body">
                            <div class="notif-row-top">
                                <h3 class="notif-title">
                                    <?php if ($isUnread): ?>
                                        <span class="unread-dot" aria-label="Belum dibaca"></span>
                                    <?php endif; ?>
                                    <?= htmlspecialchars(
                                        $notif["title"],
                                        ENT_QUOTES,
                                        "UTF-8",
                                    ) ?>
                                </h3>
                                <time class="notif-time"
                                      datetime="<?= htmlspecialchars(
                                          $notif["created_at"],
                                      ) ?>"
                                      title="<?= htmlspecialchars(
                                          $fullDate,
                                      ) ?>">
                                    <?= $timeStr ?>
                                </time>
                            </div>
                            <p class="notif-message">
                                <?= htmlspecialchars(
                                    $notif["message"],
                                    ENT_QUOTES,
                                    "UTF-8",
                                ) ?>
                            </p>
                        </div>

                        <!-- Aksi kanan -->
                        <div class="notif-actions">
                            <?php if ($isUnread): ?>
                                <button class="btn-mark-read"
                                        type="button"
                                        title="Tandai sudah dibaca"
                                        aria-label="Tandai notifikasi ini sudah dibaca"
                                        onclick="markRead(<?= $notif[
                                            "id"
                                        ] ?>, this)">
                                    <?= icon_svg("check", "mark-icon") ?>
                                </button>
                            <?php else: ?>
                                <span class="read-indicator"
                                      title="Sudah dibaca"
                                      aria-label="Sudah dibaca">
                                    <?= icon_svg("check", "read-icon") ?>
                                </span>
                            <?php endif; ?>
                        </div>

                    </div><!-- /notif-item -->
                <?php
                endforeach; ?>
            </div><!-- /notif-list -->

            <!-- ══ PAGINATION ══ -->
            <?php if ($total_pages > 1):

                $range = 2;
                $pStart = max(1, $page - $range);
                $pEnd = min($total_pages, $page + $range);
                ?>
                <nav class="notif-pagination" aria-label="Navigasi halaman notifikasi">

                    <!-- Prev -->
                    <?php if ($page > 1): ?>
                        <a class="page-btn page-prev"
                           href="notifications.php?filter=<?= urlencode(
                               $filter,
                           ) ?>&page=<?= $page - 1 ?>"
                           aria-label="Halaman sebelumnya">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                 stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="m15 18-6-6 6-6"/>
                            </svg>
                            Sebelumnya
                        </a>
                    <?php else: ?>
                        <span class="page-btn page-prev disabled" aria-disabled="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                 stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="m15 18-6-6 6-6"/>
                            </svg>
                            Sebelumnya
                        </span>
                    <?php endif; ?>

                    <!-- Nomor halaman -->
                    <div class="page-numbers">
                        <?php if ($pStart > 1): ?>
                            <a class="page-num"
                               href="notifications.php?filter=<?= urlencode(
                                   $filter,
                               ) ?>&page=1">1</a>
                            <?php if ($pStart > 2): ?>
                                <span class="page-ellipsis">…</span>
                            <?php endif; ?>
                        <?php endif; ?>

                        <?php for ($i = $pStart; $i <= $pEnd; $i++): ?>
                            <?php if ($i === $page): ?>
                                <span class="page-num active" aria-current="page"><?= $i ?></span>
                            <?php else: ?>
                                <a class="page-num"
                                   href="notifications.php?filter=<?= urlencode(
                                       $filter,
                                   ) ?>&page=<?= $i ?>">
                                    <?= $i ?>
                                </a>
                            <?php endif; ?>
                        <?php endfor; ?>

                        <?php if ($pEnd < $total_pages): ?>
                            <?php if ($pEnd < $total_pages - 1): ?>
                                <span class="page-ellipsis">…</span>
                            <?php endif; ?>
                            <a class="page-num"
                               href="notifications.php?filter=<?= urlencode(
                                   $filter,
                               ) ?>&page=<?= $total_pages ?>">
                                <?= $total_pages ?>
                            </a>
                        <?php endif; ?>
                    </div>

                    <!-- Next -->
                    <?php if ($page < $total_pages): ?>
                        <a class="page-btn page-next"
                           href="notifications.php?filter=<?= urlencode(
                               $filter,
                           ) ?>&page=<?= $page + 1 ?>"
                           aria-label="Halaman berikutnya">
                            Berikutnya
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                 stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="m9 18 6-6-6-6"/>
                            </svg>
                        </a>
                    <?php else: ?>
                        <span class="page-btn page-next disabled" aria-disabled="true">
                            Berikutnya
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                 stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="m9 18 6-6-6-6"/>
                            </svg>
                        </span>
                    <?php endif; ?>

                </nav>
            <?php
            endif; ?>

        <?php endif; ?>

    </main><!-- /content -->

</div><!-- /dashboard-shell -->

<!-- ═══════════════ TOAST (dari redirect) ═══════════════ -->
<?php if ($toast_status && $toast_msg): ?>
    <div id="notifToast" class="notif-toast notif-toast--<?= $toast_status ?>">
        <div class="notif-toast__icon">
            <?php if ($toast_status === "success"): ?>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                     stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"/>
                    <polyline points="9 12 11 14 15 10"/>
                </svg>
            <?php else: ?>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                     stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"/>
                    <line x1="12" y1="8" x2="12" y2="12"/>
                    <line x1="12" y1="16" x2="12.01" y2="16"/>
                </svg>
            <?php endif; ?>
        </div>
        <div class="notif-toast__body">
            <p class="notif-toast__title">
                <?= $toast_status === "success"
                    ? "Berhasil!"
                    : "Terjadi Kesalahan" ?>
            </p>
            <p class="notif-toast__msg"><?= $toast_msg ?></p>
        </div>
        <button class="notif-toast__close" onclick="dismissToast()" aria-label="Tutup">×</button>
    </div>
<?php endif; ?>

<script>
// ════════════════════════════════════════════════════════════════
//  Tandai SATU notifikasi sebagai dibaca (AJAX)
// ════════════════════════════════════════════════════════════════
function markRead(id, btn) {
    const item = document.getElementById('notif-' + id);
    if (!item) return;

    btn.disabled = true;
    btn.style.opacity = '0.5';

    const fd = new FormData();
    fd.append('action',   'mark_read');
    fd.append('notif_id', id);

    fetch('../process/notif_process.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                // Ubah visual kartu ke "read"
                item.classList.remove('unread');
                item.classList.add('read');

                // Hapus titik unread
                const dot = item.querySelector('.unread-dot');
                if (dot) dot.remove();

                // Ganti tombol dengan ikon centang pasif
                const wrap = item.querySelector('.notif-actions');
                if (wrap) {
                    wrap.innerHTML =
                        '<span class="read-indicator" title="Sudah dibaca" aria-label="Sudah dibaca">'
                        + '<span class="icon-svg read-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg></span>'
                        + '</span>';
                }

                updateBadge(data.unread_count);
            } else {
                btn.disabled = false;
                btn.style.opacity = '';
                showToastJS('error', data.message || 'Gagal menandai notifikasi.');
            }
        })
        .catch(() => {
            btn.disabled = false;
            btn.style.opacity = '';
            showToastJS('error', 'Terjadi kesalahan jaringan.');
        });
}

// ── Perbarui badge di topbar ──────────────────────────────────────
function updateBadge(count) {
    const badge   = document.querySelector('.topbar .badge-dot');
    const bellBtn = document.querySelector('.topbar .icon-button.has-badge');

    if (count <= 0) {
        if (badge) badge.remove();
        const hBadge   = document.querySelector('.notif-unread-badge');
        if (hBadge) hBadge.remove();
        const markForm = document.querySelector('.notif-mark-all-form');
        if (markForm) markForm.style.display = 'none';
        const tabCount = document.querySelector('.tab-count');
        if (tabCount) tabCount.remove();
    } else {
        const label = count > 9 ? '9+' : String(count);
        if (badge) {
            badge.textContent = label;
        } else if (bellBtn) {
            const b = document.createElement('span');
            b.className   = 'badge-dot';
            b.textContent = label;
            bellBtn.appendChild(b);
        }
        const hBadge = document.querySelector('.notif-unread-badge');
        if (hBadge) hBadge.textContent = count + ' belum dibaca';
        const tabCount = document.querySelector('.tab-count');
        if (tabCount) tabCount.textContent = count;
    }
}

// ── Toast JS (error AJAX) ─────────────────────────────────────────
function showToastJS(status, msg) {
    const old = document.getElementById('notifToast');
    if (old) old.remove();

    const el = document.createElement('div');
    el.id        = 'notifToast';
    el.className = 'notif-toast notif-toast--' + status;
    el.innerHTML = `
        <div class="notif-toast__icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                 stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"/>
                <line x1="12" y1="8" x2="12" y2="12"/>
                <line x1="12" y1="16" x2="12.01" y2="16"/>
            </svg>
        </div>
        <div class="notif-toast__body">
            <p class="notif-toast__title">Terjadi Kesalahan</p>
            <p class="notif-toast__msg">${msg}</p>
        </div>
        <button class="notif-toast__close" onclick="dismissToast()" aria-label="Tutup">×</button>`;
    document.body.appendChild(el);
    requestAnimationFrame(() => el.classList.add('show'));
    setTimeout(() => dismissToast(), 5000);
}

// ── Auto-dismiss toast dari redirect ─────────────────────────────
(function () {
    const toast = document.getElementById('notifToast');
    if (!toast) return;
    requestAnimationFrame(() => toast.classList.add('show'));
    setTimeout(() => {
        toast.classList.remove('show');
        toast.addEventListener('transitionend', () => toast.remove(), { once: true });
    }, 4500);
})();

function dismissToast() {
    const t = document.getElementById('notifToast');
    if (!t) return;
    t.classList.remove('show');
    t.addEventListener('transitionend', () => t.remove(), { once: true });
}
</script>

</body>
</html>
