<?php
// ══════════════════════════════════════════════════════════════════
//  mahasiswa/teams.php  –  PrestasiIn  ·  Agra-Tech
//  Halaman Tim Lomba mahasiswa
// ══════════════════════════════════════════════════════════════════
include "../config/auth_mahasiswa.php";
require_once "../config/koneksi.php";
include "../components/icons.php";

$user = $_SESSION["user"];
$user_id = (int) $user["id"];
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

/* ── Tab aktif ── */
$activeTab = $_GET["tab"] ?? "aktif";
if (!in_array($activeTab, ["aktif", "riwayat"], true)) {
    $activeTab = "aktif";
}

$flashStatus = $_GET["status"] ?? "";
$flashMessage = trim($_GET["msg"] ?? "");
if (!in_array($flashStatus, ["success", "error"], true)) {
    $flashStatus = "";
}

/* ── Notif unread untuk badge topbar ── */
$notif_unread = 0;
$nq = $conn->prepare(
    "SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0",
);
$nq->bind_param("i", $user_id);
$nq->execute();
$nq->bind_result($notif_unread);
$nq->fetch();
$nq->close();

/* ══════════════════════════════════════════════════════════════════
   1. Ambil tim yang diikuti user (via team_members)
      JOIN teams → competitions → users (leader)
══════════════════════════════════════════════════════════════════ */
$teams = [];

$tStmt = $conn->prepare("
    SELECT
        t.id           AS team_id,
        t.team_name,
        t.leader_id,
        t.progress,
        t.created_at   AS team_created_at,
        tm.role        AS my_role,
        c.id           AS comp_id,
        c.title        AS comp_title,
        ul.name        AS leader_name
    FROM team_members tm
    JOIN teams       t  ON t.id          = tm.team_id
    LEFT JOIN competitions c  ON c.id    = t.competition_id
    LEFT JOIN users        ul ON ul.id   = t.leader_id
    WHERE tm.user_id = ?
    ORDER BY t.created_at DESC
");
$tStmt->bind_param("i", $user_id);
$tStmt->execute();
$tRes = $tStmt->get_result();
while ($row = $tRes->fetch_assoc()) {
    $teams[] = $row;
}
$tStmt->close();

/* ══════════════════════════════════════════════════════════════════
   2. Untuk setiap tim: ambil anggota + aktivitas terbaru
══════════════════════════════════════════════════════════════════ */
$teamMembers = []; // [team_id => [ {user_id, name, role, nim} ]]
$teamActivities = []; // [team_id => [ {id, user_name, activity, created_at} ]]

if (!empty($teams)) {
    // Kumpulkan semua team_id
    $teamIds = array_column($teams, "team_id");

    // Buat placeholder untuk IN clause
    $placeholders = implode(",", array_fill(0, count($teamIds), "?"));
    $types = str_repeat("i", count($teamIds));

    /* ── 2a. Anggota semua tim sekaligus ── */
    $mStmt = $conn->prepare("
        SELECT
            tm.team_id,
            tm.role,
            u.id   AS user_id,
            u.name AS user_name,
            u.nim  AS user_nim
        FROM team_members tm
        JOIN users u ON u.id = tm.user_id
        WHERE tm.team_id IN ({$placeholders})
        ORDER BY tm.team_id, FIELD(tm.role,'leader','member'), u.name
    ");
    $mStmt->bind_param($types, ...$teamIds);
    $mStmt->execute();
    $mRes = $mStmt->get_result();
    while ($row = $mRes->fetch_assoc()) {
        $teamMembers[(int) $row["team_id"]][] = $row;
    }
    $mStmt->close();

    /* ── 2b. Aktivitas semua tim sekaligus (terbaru ke terlama, maks 20 per tim) ── */
    $aStmt = $conn->prepare("
        SELECT
            ta.id,
            ta.team_id,
            ta.activity,
            ta.created_at,
            u.name AS user_name,
            u.nim  AS user_nim
        FROM team_activities ta
        JOIN users u ON u.id = ta.user_id
        WHERE ta.team_id IN ({$placeholders})
        ORDER BY ta.team_id, ta.created_at DESC
    ");
    $aStmt->bind_param($types, ...$teamIds);
    $aStmt->execute();
    $aRes = $aStmt->get_result();
    while ($row = $aRes->fetch_assoc()) {
        $tid = (int) $row["team_id"];
        // Batasi 20 entri per tim
        if (!isset($teamActivities[$tid])) {
            $teamActivities[$tid] = [];
        }
        if (count($teamActivities[$tid]) < 20) {
            $teamActivities[$tid][] = $row;
        }
    }
    $aStmt->close();
}

/* ══════════════════════════════════════════════════════════════════
   3. Undangan pending milik user (team_invitations)
══════════════════════════════════════════════════════════════════ */
$pendingInvites = [];
$iStmt = $conn->prepare("
    SELECT
        ti.id      AS invite_id,
        ti.team_id,
        t.team_name,
        c.title    AS comp_title,
        u.name     AS sender_name
    FROM team_invitations ti
    JOIN teams t  ON t.id  = ti.team_id
    LEFT JOIN competitions c ON c.id = t.competition_id
    JOIN users u  ON u.id  = ti.sender_id
    WHERE ti.receiver_id = ? AND ti.status = 'pending'
    ORDER BY ti.created_at DESC
    LIMIT 5
");
$iStmt->bind_param("i", $user_id);
$iStmt->execute();
$iRes = $iStmt->get_result();
while ($row = $iRes->fetch_assoc()) {
    $pendingInvites[] = $row;
}
$iStmt->close();

/* ══════════════════════════════════════════════════════════════════
   4. Riwayat undangan (accepted / rejected) untuk tab Riwayat
══════════════════════════════════════════════════════════════════ */
$inviteHistory = [];
$ihStmt = $conn->prepare("
    SELECT
        ti.id      AS invite_id,
        ti.status,
        ti.created_at,
        t.team_name,
        c.title    AS comp_title,
        u.name     AS sender_name
    FROM team_invitations ti
    JOIN teams t  ON t.id  = ti.team_id
    LEFT JOIN competitions c ON c.id = t.competition_id
    JOIN users u  ON u.id  = ti.sender_id
    WHERE ti.receiver_id = ? AND ti.status IN ('accepted', 'rejected')
    ORDER BY ti.created_at DESC
    LIMIT 30
");
$ihStmt->bind_param("i", $user_id);
$ihStmt->execute();
$ihRes = $ihStmt->get_result();
while ($row = $ihRes->fetch_assoc()) {
    $inviteHistory[] = $row;
}
$ihStmt->close();

/* ══════════════════════════════════════════════════════════════════
   HELPERS
══════════════════════════════════════════════════════════════════ */

/** Inisial 2 huruf dari nama */
function makeInitials(string $name): string
{
    $parts = preg_split("/\s+/", trim($name));
    $ini = "";
    foreach ($parts as $p) {
        if ($p !== "") {
            $ini .= strtoupper(substr($p, 0, 1));
        }
        if (strlen($ini) >= 2) {
            break;
        }
    }
    return $ini ?: strtoupper(substr($name, 0, 2));
}

/** Waktu relatif Indonesia */
function timeAgoId(string $datetime): string
{
    $now = time();
    $ts = strtotime($datetime);
    $diff = $now - $ts;

    if ($diff < 60) {
        return "Baru saja";
    }
    if ($diff < 3600) {
        return floor($diff / 60) . " mnt lalu";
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
    return (int) date("j", $ts) .
        " " .
        $bulan[(int) date("n", $ts)] .
        " " .
        date("Y", $ts);
}

/** Warna avatar konsisten dari inisial */
$avatarColors = ["blue", "purple", "brown", "green", "orange"];
function avatarColor(string $name): string
{
    global $avatarColors;
    return $avatarColors[abs(crc32($name)) % count($avatarColors)];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teams – PrestasiIn</title>
    <link rel="stylesheet" href="../assets/css/dashboard_mahasiswa.css">
    <link rel="stylesheet" href="../assets/css/teams.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        .team-flash {
            border-radius: 12px;
            padding: 13px 15px;
            margin-bottom: 18px;
            border: 1px solid;
            font-size: 13px;
            font-weight: 700;
        }

        .team-flash.success {
            background: #ecfdf5;
            color: #047857;
            border-color: #bbf7d0;
        }

        .team-flash.error {
            background: #fef2f2;
            color: #b91c1c;
            border-color: #fecaca;
        }

        .member-modal {
            position: fixed;
            inset: 0;
            z-index: 80;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 24px;
            background: rgba(15, 23, 42, .48);
        }

        .member-modal.open {
            display: flex;
        }

        .member-modal-box {
            width: min(720px, 100%);
            max-height: min(720px, calc(100vh - 48px));
            overflow: hidden;
            background: #fff;
            border: 1px solid #dbe3ef;
            border-radius: 16px;
            box-shadow: 0 28px 80px rgba(15, 23, 42, .24);
            display: flex;
            flex-direction: column;
        }

        .member-modal-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 16px;
            padding: 22px 24px 18px;
            border-bottom: 1px solid #eef2f7;
        }

        .member-modal-head h3 {
            margin: 0 0 4px;
            color: var(--ink);
            font-size: 18px;
            font-weight: 800;
        }

        .member-modal-head p {
            margin: 0;
            color: var(--muted);
            font-size: 13px;
            line-height: 1.5;
        }

        .member-modal-close {
            width: 34px;
            height: 34px;
            border: 1px solid var(--line);
            border-radius: 9px;
            background: #fff;
            color: var(--muted);
            cursor: pointer;
            font-size: 22px;
            line-height: 1;
        }

        .member-modal-body {
            padding: 20px 24px 24px;
            overflow-y: auto;
        }

        .member-search-box {
            display: flex;
            align-items: center;
            gap: 10px;
            height: 44px;
            padding: 0 14px;
            border: 1.5px solid var(--line);
            border-radius: 11px;
            background: #f8fafc;
            margin-bottom: 14px;
        }

        .member-search-box:focus-within {
            border-color: var(--blue);
            background: #fff;
            box-shadow: 0 0 0 4px rgba(31, 115, 201, .10);
        }

        .member-search-box .icon-svg {
            width: 16px;
            height: 16px;
            color: var(--muted);
        }

        .member-search-box input {
            flex: 1;
            border: 0;
            outline: 0;
            background: transparent;
            color: var(--ink);
            font: inherit;
            font-size: 14px;
            font-weight: 600;
        }

        .member-search-hint,
        .member-search-empty {
            color: var(--muted);
            font-size: 13px;
            line-height: 1.6;
            padding: 18px 4px;
            text-align: center;
        }

        .member-result-list {
            display: grid;
            gap: 10px;
        }

        .member-result-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            border: 1px solid var(--line);
            border-radius: 12px;
            padding: 14px;
            background: #fff;
        }

        .member-result-main {
            min-width: 0;
        }

        .member-result-main strong {
            display: block;
            color: var(--ink);
            font-size: 14px;
            font-weight: 800;
            margin-bottom: 3px;
        }

        .member-result-main span {
            display: block;
            color: var(--muted);
            font-size: 12px;
            line-height: 1.45;
        }

        .member-invite-btn {
            height: 36px;
            min-width: 92px;
            border: 0;
            border-radius: 9px;
            background: var(--blue);
            color: #fff;
            font: inherit;
            font-size: 12px;
            font-weight: 800;
            cursor: pointer;
            padding: 0 14px;
        }

        .member-invite-btn:disabled {
            cursor: not-allowed;
            background: #e2e8f0;
            color: #64748b;
        }

        .member-modal-message {
            display: none;
            margin-bottom: 12px;
            border-radius: 10px;
            padding: 11px 13px;
            font-size: 12px;
            font-weight: 700;
            border: 1px solid;
        }

        .member-modal-message.show {
            display: block;
        }

        .member-modal-message.success {
            background: #ecfdf5;
            color: #047857;
            border-color: #bbf7d0;
        }

        .member-modal-message.error {
            background: #fef2f2;
            color: #b91c1c;
            border-color: #fecaca;
        }

        @media (max-width: 720px) {
            .member-result-item {
                align-items: stretch;
                flex-direction: column;
            }

            .member-invite-btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>
<div class="dashboard-shell">

    <!-- ═══════════════ SIDEBAR ═══════════════ -->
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
                <?= icon_svg("layout", "menu-icon") ?> Dashboard
            </a>
            <a class="menu-item" href="competitions.php">
                <?= icon_svg("trophy", "menu-icon") ?> Competitions
            </a>
            <a class="menu-item active" href="teams.php">
                <?= icon_svg("users", "menu-icon") ?> Teams
            </a>
            <a class="menu-item" href="achievements.php">
                <?= icon_svg("medal", "menu-icon") ?> Achievements
            </a>
            <a class="menu-item" href="dosen_pembimbing.php">
                <?= icon_svg("mentor", "menu-icon") ?> Dosen Pembimbing
            </a>
        </nav>

        <div class="sidebar-footer">
            <a class="footer-link" href="help.php">
                <?= icon_svg("help", "footer-icon") ?> Help Center
            </a>
            <a class="footer-link logout" href="../process/logout.php">
                <?= icon_svg("logout", "footer-icon") ?> Logout
            </a>
            <small>© 2025 PrestasiIn – Agra-Tech</small>
        </div>
    </aside>

    <!-- ═══════════════ KONTEN UTAMA ═══════════════ -->
    <main class="content">

        <!-- Topbar -->
        <header class="topbar">
            <h1>
                <a href="dashboard_mahasiswa.php" class="breadcrumb-link">Mahasiswa</a>
                <span class="breadcrumb-sep">›</span>
                Teams
            </h1>
            <div class="top-actions" aria-label="Aksi cepat">
                <button class="icon-button" type="button" aria-label="Cari">
                    <?= icon_svg("search") ?>
                </button>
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

        <!-- Page header -->
        <div class="page-header">
            <div class="page-header-copy">
                <h2 class="page-title">My Teams</h2>
                <p class="page-sub">Kelola keanggotaan dan progres kompetisi tim Anda.</p>
            </div>
            <a class="btn btn-primary" href="create_team.php">
                <?= icon_svg("plus", "btn-icon") ?>
                Buat Tim Baru
            </a>
        </div>

        <?php if ($flashStatus && $flashMessage): ?>
            <div class="team-flash <?= htmlspecialchars($flashStatus, ENT_QUOTES, "UTF-8") ?>">
                <?= htmlspecialchars($flashMessage, ENT_QUOTES, "UTF-8") ?>
            </div>
        <?php endif; ?>

        <!-- Toolbar: tabs + search -->
        <div class="teams-toolbar">
            <div class="team-tabs">
                <a class="team-tab <?= $activeTab === "aktif"
                    ? "active"
                    : "" ?>"
                   href="teams.php?tab=aktif">
                    Tim Aktif
                    <?php if (!empty($teams)): ?>
                        <span class="team-tab-count"><?= count($teams) ?></span>
                    <?php endif; ?>
                </a>
                <a class="team-tab <?= $activeTab === "riwayat"
                    ? "active"
                    : "" ?>"
                   href="teams.php?tab=riwayat">
                    Riwayat Tim
                    <?php if (!empty($inviteHistory)): ?>
                        <span class="team-tab-count"><?= count($inviteHistory) ?></span>
                    <?php endif; ?>
                </a>
            </div>
            <div class="team-search-wrap">
                <div class="team-search-box">
                    <?= icon_svg("search", "search-icon") ?>
                    <input type="text" id="teamSearch"
                           placeholder="Cari tim..."
                           oninput="searchTeam(this.value)">
                </div>
                <button class="btn-search" type="button" onclick="searchTeam()">Cari</button>
            </div>
        </div>

        <!-- ══ BANNER UNDANGAN (dari DB) ══ -->
        <?php foreach ($pendingInvites as $inv): ?>
            <div class="invite-banner" id="invite-<?= $inv["invite_id"] ?>">
                <div class="invite-avatar-wrap">
                    <?= icon_svg("user-plus", "invite-avatar-icon") ?>
                </div>
                <div class="invite-text">
                    <p>
                        <strong><?= htmlspecialchars(
                            $inv["sender_name"],
                            ENT_QUOTES,
                            "UTF-8",
                        ) ?></strong>
                        mengundang Anda
                    </p>
                    <small>
                        Bergabung dengan tim
                        <strong><?= htmlspecialchars(
                            $inv["team_name"],
                            ENT_QUOTES,
                            "UTF-8",
                        ) ?></strong>
                        <?php if ($inv["comp_title"]): ?>
                            untuk kompetisi "<?= htmlspecialchars(
                                $inv["comp_title"],
                                ENT_QUOTES,
                                "UTF-8",
                            ) ?>"
                        <?php endif; ?>
                    </small>
                </div>
                <div class="invite-actions">
                    <form method="post" action="../process/team_invite.php" style="display:inline;">
                        <input type="hidden" name="invite_id" value="<?= $inv[
                            "invite_id"
                        ] ?>">
                        <input type="hidden" name="action"    value="tolak">
                        <button class="btn-tolak" type="submit"
                                onclick="dismissBanner(event, this.form, <?= $inv[
                                    "invite_id"
                                ] ?>)">
                            Tolak
                        </button>
                    </form>
                    <form method="post" action="../process/team_invite.php" style="display:inline;">
                        <input type="hidden" name="invite_id" value="<?= $inv[
                            "invite_id"
                        ] ?>">
                        <input type="hidden" name="action"    value="terima">
                        <button class="btn-terima" type="submit">Terima Undangan</button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>

        <!-- ══ DAFTAR TIM ══ -->
        <?php if (empty($teams)): ?>

            <!-- Empty state: user belum bergabung tim apapun -->
            <div class="team-empty-state">
                <?= icon_svg("users", "team-empty-icon") ?>
                <h3>Kamu belum bergabung di tim manapun</h3>
                <p>Buat tim baru atau tunggu undangan dari anggota tim lain.</p>
                <a class="btn btn-primary" href="create_team.php" style="margin-top:16px;">
                    <?= icon_svg("plus", "btn-icon") ?>
                    Buat Tim Pertamamu
                </a>
            </div>

        <?php // user_id not in activity row, match by name fallback

            else: ?>
            <?php foreach ($teams as $team):

                $tid = (int) $team["team_id"];
                $members = $teamMembers[$tid] ?? [];
                $activities = $teamActivities[$tid] ?? [];
                $memberCount = count($members);
                $isLeader = $team["my_role"] === "leader";
                ?>

            <article class="team-card"
                     id="team<?= $tid ?>"
                     data-name="<?= htmlspecialchars(
                         $team["team_name"],
                         ENT_QUOTES,
                     ) ?>">

                <!-- ── Team Header ── -->
                <div class="team-card-header">
                    <div class="team-logo-wrap" aria-label="Logo tim">
                        <?= icon_svg("rocket", "team-logo-icon") ?>
                    </div>
                    <div class="team-header-info">
                        <h3 class="team-name">
                            <?= htmlspecialchars(
                                $team["team_name"],
                                ENT_QUOTES,
                                "UTF-8",
                            ) ?>
                        </h3>
                        <?php if ($isLeader): ?>
                            <span class="team-specialty-pill">TEAM LEADER</span>
                        <?php else: ?>
                            <span class="team-specialty-pill team-pill-member">ANGGOTA</span>
                        <?php endif; ?>
                    </div>
                    <div class="team-comp-info">
                        <span class="team-comp-label">KOMPETISI</span>
                        <?php if ($team["comp_title"]): ?>
                            <a class="team-comp-name"
                               href="competitions.php?action=detail&id=<?= (int) $team[
                                   "comp_id"
                               ] ?>">
                                <?= htmlspecialchars(
                                    $team["comp_title"],
                                    ENT_QUOTES,
                                    "UTF-8",
                                ) ?>
                            </a>
                        <?php else: ?>
                            <span class="team-comp-name" style="color:var(--muted);font-weight:500;">
                                Belum ada kompetisi
                            </span>
                        <?php endif; ?>
                    </div>
                </div><!-- /team-card-header -->

                <!-- ── Team Body: 2 kolom ── -->
                <div class="team-card-body">

                    <!-- ── KOLOM KIRI: Anggota ── -->
                    <div class="team-col team-col-left">
                        <p class="col-label">
                            <?= icon_svg("users", "col-label-icon") ?>
                            ANGGOTA TIM (<?= $memberCount ?>)
                        </p>

                        <?php if (empty($members)): ?>
                            <p class="team-col-empty">Belum ada anggota.</p>
                        <?php else: ?>
                            <?php foreach ($members as $m):

                                $mInit = makeInitials($m["user_name"]);
                                $mColor = avatarColor($m["user_name"]);
                                $mRole =
                                    $m["role"] === "leader"
                                        ? "Team Leader"
                                        : "Anggota";
                                $isSelf = (int) $m["user_id"] === $user_id;
                                ?>
                                <div class="member-item">
                                    <div class="member-item-left">
                                        <div class="avatar avatar-xs av-initials <?= $mColor ?>">
                                            <?= htmlspecialchars($mInit) ?>
                                        </div>
                                        <div>
                                            <h4>
                                                <?= htmlspecialchars(
                                                    $m["user_name"],
                                                    ENT_QUOTES,
                                                    "UTF-8",
                                                ) ?>
                                                <?php if ($isSelf): ?>
                                                    <span class="self-tag">Kamu</span>
                                                <?php endif; ?>
                                            </h4>
                                            <p><?= $mRole ?></p>
                                        </div>
                                    </div>
                                    <?php if ($isLeader && !$isSelf): ?>
                                        <a class="icon-button sm"
                                           href="teams.php?action=settings&member=<?= (int) $m[
                                               "user_id"
                                           ] ?>&team=<?= $tid ?>"
                                           aria-label="Pengaturan anggota">
                                            <?= icon_svg(
                                                "settings",
                                                "member-icon",
                                            ) ?>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            <?php
                            endforeach; ?>
                        <?php endif; ?>

                        <?php if ($isLeader): ?>
                            <button class="add-member"
                               type="button"
                               data-team-id="<?= $tid ?>"
                               data-team-name="<?= htmlspecialchars(
                                   $team["team_name"],
                                   ENT_QUOTES,
                                   "UTF-8",
                               ) ?>"
                               onclick="openMemberModalFromButton(this)"
                               id="tambah-<?= $tid ?>">
                                <?= icon_svg("user-plus", "add-member-icon") ?>
                                Tambah Anggota
                            </button>
                        <?php endif; ?>
                    </div><!-- /team-col-left -->

                    <!-- ── KOLOM KANAN: Activity Timeline ── -->
                    <div class="team-col team-col-right">
                        <p class="col-label">
                            <?= icon_svg("activity", "col-label-icon") ?>
                            AKTIVITAS TERKINI
                            <?php if (!empty($activities)): ?>
                                <span class="activity-count-badge"><?= count(
                                    $activities,
                                ) ?></span>
                            <?php endif; ?>
                        </p>

                        <?php if (empty($activities)): ?>

                            <!-- Empty state: belum ada aktivitas -->
                            <div class="activity-empty" aria-label="Belum ada aktivitas">
                                <div class="activity-empty-icon-wrap">
                                    <?= icon_svg("clock", "activity-empty-icon") ?>
                                </div>
                                <p>Belum ada aktivitas di tim ini.</p>
                                <p class="activity-empty-hint">
                                    Aktivitas tim akan muncul di sini saat anggota melakukan tindakan.
                                </p>
                            </div>

                        <?php else: ?>

                            <!-- ══ ACTIVITY TIMELINE ══ -->
                            <ol class="activity-timeline" aria-label="Aktivitas tim <?= htmlspecialchars(
                                $team["team_name"],
                            ) ?>">
                                <?php foreach ($activities as $idx => $act):

                                    $actInit = makeInitials($act["user_name"]);
                                    $actColor = avatarColor($act["user_name"]);
                                    $actTime = timeAgoId($act["created_at"]);
                                    $actFull = date(
                                        "d M Y, H:i",
                                        strtotime($act["created_at"]),
                                    );
                                    $isLast = $idx === count($activities) - 1;
                                    $isSelf = false;

                                    // user_id not in activity row, match by name fallback
                                    ?>
                                    <li class="atl-item<?= $isLast
                                        ? " atl-last"
                                        : "" ?>">

                                        <!-- Connector dot + line -->
                                        <div class="atl-dot-wrap">
                                            <div class="atl-avatar <?= $actColor ?>">
                                                <?= htmlspecialchars(
                                                    $actInit,
                                                ) ?>
                                            </div>
                                            <?php if (!$isLast): ?>
                                                <span class="atl-line"></span>
                                            <?php endif; ?>
                                        </div>

                                        <!-- Content -->
                                        <div class="atl-content">
                                            <div class="atl-row-top">
                                                <strong class="atl-actor">
                                                    <?= htmlspecialchars(
                                                        $act["user_name"],
                                                        ENT_QUOTES,
                                                        "UTF-8",
                                                    ) ?>
                                                </strong>
                                                <time class="atl-time"
                                                      datetime="<?= htmlspecialchars(
                                                          $act["created_at"],
                                                      ) ?>"
                                                      title="<?= htmlspecialchars(
                                                          $actFull,
                                                      ) ?>">
                                                    <?= $actTime ?>
                                                </time>
                                            </div>
                                            <p class="atl-activity">
                                                <?= htmlspecialchars(
                                                    $act["activity"],
                                                    ENT_QUOTES,
                                                    "UTF-8",
                                                ) ?>
                                            </p>
                                        </div>

                                    </li>
                                <?php
                                endforeach; ?>
                            </ol><!-- /activity-timeline -->

                        <?php endif; ?>

                    </div><!-- /team-col-right -->
                </div><!-- /team-card-body -->

            </article><!-- /team-card -->

            <?php endforeach; ?>
        <?php endif; ?>

        <?php if ($activeTab === 'riwayat'): ?>
            <!-- ══ TAB RIWAYAT: Invitation History ══ -->
            <div class="invite-history-section">
                <p class="invite-history-title">Riwayat Undangan Tim</p>

                <?php if (empty($inviteHistory)): ?>
                    <div class="invite-hist-empty">
                        <?= icon_svg('users', 'team-empty-icon') ?>
                        <p>Belum ada riwayat undangan tim.</p>
                    </div>
                <?php else: ?>
                    <div class="invite-history-list">
                        <?php foreach ($inviteHistory as $ih):
                            $ihDate = date('d M Y, H:i', strtotime($ih['created_at']));
                            $ihStatus = $ih['status']; // accepted / rejected
                        ?>
                        <div class="invite-hist-card">
                            <div class="invite-hist-icon <?= $ihStatus ?>">
                                <?php if ($ihStatus === 'accepted'): ?>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                                <?php else: ?>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                                <?php endif; ?>
                            </div>
                            <div class="invite-hist-body">
                                <strong><?= htmlspecialchars($ih['team_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                                <span>
                                    Dari <?= htmlspecialchars($ih['sender_name'], ENT_QUOTES, 'UTF-8') ?>
                                    <?php if ($ih['comp_title']): ?>
                                        &nbsp;·&nbsp; <?= htmlspecialchars($ih['comp_title'], ENT_QUOTES, 'UTF-8') ?>
                                    <?php endif; ?>
                                </span>
                            </div>
                            <span class="invite-hist-badge <?= $ihStatus ?>">
                                <?= $ihStatus === 'accepted' ? 'Diterima' : 'Ditolak' ?>
                            </span>
                            <span class="invite-hist-date"><?= $ihDate ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

    </main><!-- /content -->


</div><!-- /dashboard-shell -->

<?php if ($activeTab === 'riwayat'): ?>
<style>
.invite-history-section {
    padding: 0 32px 32px;
}
.invite-history-title {
    font-size: 13px;
    font-weight: 800;
    color: var(--muted);
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin: 0 0 16px;
}
.invite-history-list {
    display: grid;
    gap: 12px;
}
.invite-hist-card {
    display: flex;
    align-items: center;
    gap: 16px;
    background: #fff;
    border: 1px solid var(--line);
    border-radius: 12px;
    padding: 14px 18px;
    transition: box-shadow .15s;
}
.invite-hist-card:hover { box-shadow: 0 4px 16px rgba(0,0,0,.07); }
.invite-hist-icon {
    width: 40px; height: 40px;
    border-radius: 10px;
    display: grid; place-items: center;
    flex-shrink: 0;
}
.invite-hist-icon.accepted { background: #ecfdf5; color: #059669; }
.invite-hist-icon.rejected  { background: #fef2f2; color: #dc2626; }
.invite-hist-icon svg { width: 18px; height: 18px; }
.invite-hist-body { flex: 1; min-width: 0; }
.invite-hist-body strong { font-size: 14px; font-weight: 700; display: block; color: var(--ink); }
.invite-hist-body span   { font-size: 12px; color: var(--muted); }
.invite-hist-badge {
    font-size: 10px; font-weight: 800;
    padding: 4px 10px; border-radius: 20px;
    text-transform: uppercase; letter-spacing: 0.4px;
}
.invite-hist-badge.accepted { background: #ecfdf5; color: #059669; }
.invite-hist-badge.rejected  { background: #fef2f2; color: #dc2626; }
.invite-hist-date { font-size: 11px; color: var(--muted); white-space: nowrap; }
.invite-hist-empty { padding: 40px 0; text-align: center; color: var(--muted); }
.invite-hist-empty p { margin: 8px 0 0; font-size: 14px; }
</style>
<?php endif; ?>

<div class="member-modal" id="memberModal" role="dialog" aria-modal="true" aria-labelledby="memberModalTitle">
    <div class="member-modal-box">
        <div class="member-modal-head">
            <div>
                <h3 id="memberModalTitle">Tambah Anggota Tim</h3>
                <p id="memberModalSubtitle">Cari mahasiswa berdasarkan nama atau NIM.</p>
            </div>
            <button class="member-modal-close" type="button" onclick="closeMemberModal()" aria-label="Tutup">&times;</button>
        </div>
        <div class="member-modal-body">
            <div class="member-modal-message" id="memberModalMessage"></div>
            <div class="member-search-box">
                <?= icon_svg("search") ?>
                <input type="text" id="memberSearchInput" placeholder="Ketik minimal 2 karakter..." autocomplete="off">
            </div>
            <div id="memberResultList" class="member-result-list">
                <p class="member-search-hint">Masukkan nama atau NIM mahasiswa untuk mulai mencari.</p>
            </div>
        </div>
    </div>
</div>

<script>
let activeInviteTeamId = 0;
let memberSearchTimer = null;

/* ── Dismiss undangan banner tanpa reload ── */
function dismissBanner(e, form, inviteId) {
    e.preventDefault();
    const banner = document.getElementById('invite-' + inviteId);
    if (banner) banner.style.display = 'none';
    fetch(form.action, { method: 'POST', body: new FormData(form) });
}

/* ── Search tim client-side ── */
function searchTeam(val) {
    const q = (val || document.getElementById('teamSearch').value || '').toLowerCase();
    document.querySelectorAll('.team-card').forEach(card => {
        const name = (card.dataset.name || '').toLowerCase();
        card.style.display = (!q || name.includes(q)) ? '' : 'none';
    });
}

/* ── Anchor #tambah → scroll ke link tambah anggota ── */
if (location.hash === '#tambah') {
    const el = document.querySelector('[id^="tambah-"]');
    if (el) el.scrollIntoView({ behavior: 'smooth' });
}

function openMemberModalFromButton(button) {
    openMemberModal(button.dataset.teamId, button.dataset.teamName || 'tim ini');
}

function openMemberModal(teamId, teamName) {
    activeInviteTeamId = Number(teamId || 0);
    const modal = document.getElementById('memberModal');
    const subtitle = document.getElementById('memberModalSubtitle');
    const input = document.getElementById('memberSearchInput');
    const list = document.getElementById('memberResultList');

    subtitle.textContent = `Cari mahasiswa untuk tim ${teamName}.`;
    input.value = '';
    list.innerHTML = '<p class="member-search-hint">Masukkan nama atau NIM mahasiswa untuk mulai mencari.</p>';
    showMemberMessage('', '');
    modal.classList.add('open');
    setTimeout(() => input.focus(), 50);
}

function closeMemberModal() {
    document.getElementById('memberModal').classList.remove('open');
    activeInviteTeamId = 0;
}

document.getElementById('memberModal').addEventListener('click', function (event) {
    if (event.target === this) closeMemberModal();
});

document.getElementById('memberSearchInput').addEventListener('input', function () {
    clearTimeout(memberSearchTimer);
    const keyword = this.value.trim();

    memberSearchTimer = setTimeout(() => searchStudents(keyword), 280);
});

async function searchStudents(keyword) {
    const list = document.getElementById('memberResultList');
    showMemberMessage('', '');

    if (!activeInviteTeamId) return;

    if (keyword.length < 2) {
        list.innerHTML = '<p class="member-search-hint">Masukkan minimal 2 karakter nama atau NIM.</p>';
        return;
    }

    list.innerHTML = '<p class="member-search-hint">Mencari mahasiswa...</p>';

    try {
        const response = await fetch('../process/team_invite.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                action: 'search',
                team_id: activeInviteTeamId,
                q: keyword
            })
        });
        const data = await response.json();

        if (!response.ok || !data.success) {
            throw new Error(data.message || 'Pencarian gagal.');
        }

        renderStudentResults(data.students || []);
    } catch (error) {
        list.innerHTML = '<p class="member-search-empty">Gagal memuat hasil pencarian.</p>';
        showMemberMessage(error.message || 'Pencarian gagal.', 'error');
    }
}

function renderStudentResults(students) {
    const list = document.getElementById('memberResultList');

    if (!students.length) {
        list.innerHTML = '<p class="member-search-empty">Mahasiswa tidak ditemukan.</p>';
        return;
    }

    list.innerHTML = students.map(student => {
        const disabled = student.is_member || student.has_pending_invite;
        const buttonText = student.is_member
            ? 'Sudah Anggota'
            : (student.has_pending_invite ? 'Pending' : 'Undang');

        return `
            <div class="member-result-item" data-user-id="${student.id}">
                <div class="member-result-main">
                    <strong>${escapeHtml(student.name)}</strong>
                    <span>NIM ${escapeHtml(student.nim || '-')}</span>
                    <span>${escapeHtml(student.major || '-')}</span>
                </div>
                <button class="member-invite-btn" type="button"
                    ${disabled ? 'disabled' : ''}
                    onclick="inviteStudent(${student.id}, this)">
                    ${buttonText}
                </button>
            </div>
        `;
    }).join('');
}

async function inviteStudent(receiverId, button) {
    if (!activeInviteTeamId || !receiverId || button.disabled) return;

    button.disabled = true;
    button.textContent = 'Mengirim...';
    showMemberMessage('', '');

    try {
        const response = await fetch('../process/team_invite.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                action: 'invite',
                team_id: activeInviteTeamId,
                receiver_id: receiverId
            })
        });
        const data = await response.json();

        if (!response.ok || !data.success) {
            throw new Error(data.message || 'Undangan gagal dikirim.');
        }

        button.textContent = 'Pending';
        button.disabled = true;
        showMemberMessage(data.message || 'Undangan berhasil dikirim.', 'success');
    } catch (error) {
        button.disabled = false;
        button.textContent = 'Undang';
        showMemberMessage(error.message || 'Undangan gagal dikirim.', 'error');
    }
}

function showMemberMessage(message, type) {
    const box = document.getElementById('memberModalMessage');
    box.textContent = message;
    box.className = 'member-modal-message';
    if (message && type) {
        box.classList.add('show', type);
    }
}

function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, function (char) {
        return {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        }[char];
    });
}
</script>
</body>
</html>
