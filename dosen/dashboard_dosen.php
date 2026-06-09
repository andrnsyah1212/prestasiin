<?php
include "../config/auth_dosen.php";
include "../components/icons.php";
include "../config/koneksi.php";
include "../components/get_fresh_avatar.php";

$dosen = $_SESSION["user"];
$dosenId = (int) ($dosen["id"] ?? 0);
$dosenName = htmlspecialchars($dosen["name"] ?? "Dosen", ENT_QUOTES, "UTF-8");
$dosenMajor = htmlspecialchars(
    $dosen["major"] ?? "Jurusan",
    ENT_QUOTES,
    "UTF-8",
);
$nameParts = preg_split("/\s+/", trim($dosen["name"] ?? ""));
$initials = "";
foreach ($nameParts as $part) {
    if ($part !== "") {
        $initials .= strtoupper(substr($part, 0, 1));
    }
    if (strlen($initials) >= 2) {
        break;
    }
}
$initials = $initials ?: "D";

// Get fresh avatar from database
$dosenAvatar = get_fresh_avatar($conn, $dosenId);

// ─── Query Statistics ───────────────────────────────────────────

// 1. Tim Aktif Dibimbing (active teams supervised by this lecturer)
$activeTeamsQuery = "
    SELECT COUNT(DISTINCT ts.team_id) as total
    FROM team_supervisors ts
    WHERE ts.lecturer_id = $dosenId AND ts.status = 'active'
";
$activeTeamsResult = mysqli_query($conn, $activeTeamsQuery);
$activeTeamsCount = $activeTeamsResult
    ? (int) (mysqli_fetch_assoc($activeTeamsResult)["total"] ?? 0)
    : 0;

// 2. Menunggu Persetujuan (pending approvals - team supervisors not yet approved)
$pendingApprovalsQuery = "
    SELECT COUNT(DISTINCT ts.id) as total
    FROM team_supervisors ts
    WHERE ts.lecturer_id = $dosenId AND ts.approved_at IS NULL
";
$pendingApprovalsResult = mysqli_query($conn, $pendingApprovalsQuery);
$pendingApprovalsCount = $pendingApprovalsResult
    ? (int) (mysqli_fetch_assoc($pendingApprovalsResult)["total"] ?? 0)
    : 0;

// 3. Prestasi Terverifikasi (achievements verified by this lecturer)
$verifiedAchievementsQuery = "
    SELECT COUNT(DISTINCT a.id) as total
    FROM achievements a
    WHERE a.verified_by = $dosenId AND a.verification_status = 'approved'
";
$verifiedAchievementsResult = mysqli_query($conn, $verifiedAchievementsQuery);
$verifiedAchievementsCount = $verifiedAchievementsResult
    ? (int) (mysqli_fetch_assoc($verifiedAchievementsResult)["total"] ?? 0)
    : 0;

// 4. Notifikasi belum dibaca
$notifCountQuery = "SELECT COUNT(*) as total FROM notifications WHERE user_id = $dosenId AND is_read = 0";
$notifCountResult = mysqli_query($conn, $notifCountQuery);
$notifCount = $notifCountResult
    ? (int) (mysqli_fetch_assoc($notifCountResult)["total"] ?? 0)
    : 0;

// 5. Data Chart Batang - Tim per bulan (6 bulan terakhir)
$chartLabels = [];
$chartTimData = [];
$chartPrestasiData = [];
for ($i = 5; $i >= 0; $i--) {
    $monthDate = new DateTime("-$i months");
    $monthKey = $monthDate->format("Y-m");
    $monthLabel = $monthDate->format("M");
    $chartLabels[] = $monthLabel;

    // Tim aktif bulan tersebut
    $timQ = mysqli_query(
        $conn,
        "SELECT COUNT(*) as c FROM team_supervisors WHERE lecturer_id=$dosenId AND DATE_FORMAT(IFNULL(approved_at, created_at),'%Y-%m')='$monthKey'",
    );
    $chartTimData[] = $timQ ? (int) (mysqli_fetch_assoc($timQ)["c"] ?? 0) : 0;

    // Prestasi diverifikasi bulan tersebut
    $presQ = mysqli_query(
        $conn,
        "SELECT COUNT(*) as c FROM achievements WHERE verified_by=$dosenId AND verification_status='approved' AND DATE_FORMAT(IFNULL(verified_at,created_at),'%Y-%m')='$monthKey'",
    );
    $chartPrestasiData[] = $presQ
        ? (int) (mysqli_fetch_assoc($presQ)["c"] ?? 0)
        : 0;
}

// 6. Notifikasi terbaru untuk dropdown
$notifListQuery = "SELECT id, title, message, is_read, created_at FROM notifications WHERE user_id = $dosenId ORDER BY created_at DESC LIMIT 5";
$notifListResult = mysqli_query($conn, $notifListQuery);
$notifList = [];
if ($notifListResult) {
    while ($n = mysqli_fetch_assoc($notifListResult)) {
        $notifList[] = $n;
    }
}

// ─── Get Teams Being Supervised ────────────────────────────────

$teamsQuery = "
    SELECT
        t.id,
        t.team_name,
        t.progress,
        ts.status,
        ts.approved_at,
        u.major,
        COUNT(DISTINCT tm.user_id) as member_count
    FROM team_supervisors ts
    JOIN teams t ON t.id = ts.team_id
    JOIN team_members tm ON tm.team_id = t.id
    LEFT JOIN users u ON u.id = t.leader_id
    WHERE ts.lecturer_id = $dosenId AND ts.status = 'active'
    GROUP BY t.id, t.team_name, t.progress, ts.status, ts.approved_at, u.major
    ORDER BY ts.approved_at DESC
    LIMIT 10
";
$teamsResult = mysqli_query($conn, $teamsQuery);
$teams = [];
if ($teamsResult) {
    while ($row = mysqli_fetch_assoc($teamsResult)) {
        $teams[] = $row;
    }
}

// ─── Get Team Members for each Team ────────────────────────────

$teamMembersData = [];
foreach ($teams as $team) {
    $membersQuery = "
        SELECT u.id, u.name, u.nim
        FROM team_members tm
        JOIN users u ON u.id = tm.user_id
        WHERE tm.team_id = {$team["id"]}
        ORDER BY tm.role DESC
        LIMIT 3
    ";
    $membersResult = mysqli_query($conn, $membersQuery);
    $members = [];
    if ($membersResult) {
        while ($member = mysqli_fetch_assoc($membersResult)) {
            $members[] = $member;
        }
    }
    $teamMembersData[$team["id"]] = $members;
}

// ─── Get Pending Documents/Achievements ────────────────────────

$pendingDocsQuery = "
    SELECT
        a.id,
        a.achievement_title,
        a.competition_name,
        a.created_at,
        u.id as student_id,
        u.name as student_name,
        u.major,
        a.certificate_file
    FROM achievements a
    JOIN users u ON u.id = a.user_id
    JOIN team_supervisors ts ON ts.team_id IS NOT NULL
    JOIN team_members tm ON tm.user_id = u.id
    WHERE a.verification_status = 'pending' AND ts.lecturer_id = $dosenId
    GROUP BY a.id, a.achievement_title, a.competition_name, a.created_at, u.id, u.name, u.major, a.certificate_file
    ORDER BY a.created_at DESC
    LIMIT 6
";
$pendingDocsResult = mysqli_query($conn, $pendingDocsQuery);
$pendingDocs = [];
if ($pendingDocsResult) {
    while ($doc = mysqli_fetch_assoc($pendingDocsResult)) {
        $pendingDocs[] = $doc;
    }
}

// Fallback jika query tidak menghasilkan data
if (empty($pendingDocs)) {
    $fallbackDocsQuery = "
        SELECT
            a.id,
            a.achievement_title,
            a.competition_name,
            a.created_at,
            u.id as student_id,
            u.name as student_name,
            u.major,
            a.certificate_file
        FROM achievements a
        JOIN users u ON u.id = a.user_id
        WHERE a.verification_status = 'pending'
        ORDER BY a.created_at DESC
        LIMIT 6
    ";
    $fallbackResult = mysqli_query($conn, $fallbackDocsQuery);
    if ($fallbackResult) {
        while ($doc = mysqli_fetch_assoc($fallbackResult)) {
            $pendingDocs[] = $doc;
        }
    }
}

// ─── Helper Functions ──────────────────────────────────────────

function getInitials($name)
{
    $parts = preg_split("/\s+/", trim($name));
    $initials = "";
    foreach ($parts as $part) {
        if ($part !== "") {
            $initials .= strtoupper(substr($part, 0, 1));
        }
        if (strlen($initials) >= 2) {
            break;
        }
    }
    return $initials ?: "?";
}

function timeAgo($datetime)
{
    $now = new DateTime();
    $date = new DateTime($datetime);
    $interval = $now->diff($date);

    if ($interval->y > 0) {
        return $interval->y . " tahun lalu";
    }
    if ($interval->m > 0) {
        return $interval->m . " bulan lalu";
    }
    if ($interval->d > 0) {
        return $interval->d . " hari lalu";
    }
    if ($interval->h > 0) {
        return $interval->h . " jam lalu";
    }
    if ($interval->i > 0) {
        return $interval->i . " menit lalu";
    }
    return "baru saja";
}

$semester = "Gasal 2024/2025";
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Dosen – PrestasiIn</title>
    <link rel="stylesheet" href="../assets/css/dashboard_mahasiswa.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        /* Additional Dosen Dashboard Styles */
        .dosen-shell {
            display: grid;
            grid-template-columns: 224px minmax(0, 1fr);
            min-height: 100vh;
        }

        .dosen-content {
            display: flex;
            flex-direction: column;
            min-width: 0;
        }

        .topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 16px 32px;
            background: var(--surface);
            border-bottom: 1px solid var(--line);
        }

        .topbar h1 {
            font-size: 18px;
            font-weight: 600;
            margin: 0;
        }

        .top-actions {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .icon-button {
            display: grid;
            place-items: center;
            width: 36px;
            height: 36px;
            border: 1px solid var(--line);
            border-radius: 8px;
            background: transparent;
            cursor: pointer;
            transition: background .2s, border-color .2s;
            position: relative;
        }

        .icon-button:hover {
            background: #f9f9f9;
            border-color: var(--blue);
        }

        .icon-button svg {
            width: 18px;
            height: 18px;
            color: var(--muted);
        }

        .badge-dot {
            position: absolute;
            top: -4px;
            right: -4px;
            display: grid;
            place-items: center;
            width: 18px;
            height: 18px;
            border-radius: 50%;
            background: #ef4444;
            color: #fff;
            font-size: 10px;
            font-weight: 700;
        }

        .account-button {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 4px 8px;
            border: 1px solid var(--line);
            border-radius: 8px;
            background: transparent;
            cursor: pointer;
            transition: background .2s;
        }

        .account-button:hover {
            background: #f9f9f9;
        }

        .hero-banner {
            padding: 32px;
            background: linear-gradient(135deg, #cfe0fb 0%, #dbeafe 100%);
            border-radius: 16px;
            margin: 24px 32px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .hero-copy h2 {
            font-size: 24px;
            font-weight: 700;
            margin: 0 0 8px 0;
        }

        .hero-copy p {
            font-size: 14px;
            color: #4b5563;
            margin: 0;
        }

        .stats-cards {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            padding: 24px 32px;
        }

        .stat-card-dosen {
            padding: 20px;
            border: 1px solid var(--line);
            border-radius: 12px;
            background: var(--surface);
            text-align: center;
        }

        .stat-card-dosen strong {
            display: block;
            font-size: 28px;
            font-weight: 700;
            margin: 8px 0;
            color: var(--blue);
        }

        .stat-card-dosen p {
            font-size: 13px;
            color: var(--muted);
            margin: 0;
        }

        .main-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 32px;
            padding: 24px 32px;
            min-height: 0;
        }

        .panel {
            display: flex;
            flex-direction: column;
            background: var(--surface);
            border: 1px solid var(--line);
            border-radius: 12px;
            overflow: hidden;
        }

        .panel-header {
            padding: 20px;
            border-bottom: 1px solid var(--line-soft);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .panel-header h2 {
            font-size: 16px;
            font-weight: 600;
            margin: 0;
        }

        .panel-header a {
            font-size: 12px;
            color: var(--blue);
            font-weight: 500;
        }

        .panel-body {
            padding: 20px;
            flex: 1;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .team-item {
            padding: 16px;
            border: 1px solid var(--line-soft);
            border-radius: 10px;
            background: #f8fbff;
        }

        .team-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 12px;
        }

        .team-info h3 {
            font-size: 14px;
            font-weight: 600;
            margin: 0;
            color: var(--ink);
        }

        .team-info p {
            font-size: 12px;
            color: var(--muted);
            margin: 4px 0 0 0;
        }

        .team-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            background: #e4efff;
            color: var(--blue);
        }

        .team-members {
            display: flex;
            align-items: center;
            gap: 6px;
            margin-bottom: 12px;
        }

        .member-avatar {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            background: var(--blue);
            color: #fff;
            display: grid;
            place-items: center;
            font-size: 9px;
            font-weight: 700;
            border: 2px solid var(--surface);
        }

        .progress-bar {
            width: 100%;
            height: 6px;
            background: var(--line-soft);
            border-radius: 3px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            background: var(--blue);
            border-radius: 3px;
        }

        .document-item {
            padding: 16px;
            border: 1px solid var(--line-soft);
            border-radius: 10px;
            background: #f8fbff;
            display: flex;
            gap: 12px;
        }

        .document-icon {
            width: 40px;
            height: 40px;
            background: #dbeafe;
            border-radius: 8px;
            display: grid;
            place-items: center;
            color: var(--blue);
            flex-shrink: 0;
        }

        .document-content {
            flex: 1;
            min-width: 0;
        }

        .document-title {
            font-size: 13px;
            font-weight: 600;
            color: var(--ink);
            margin: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .document-meta {
            font-size: 11px;
            color: var(--muted);
            margin: 4px 0 0 0;
        }

        .document-time {
            font-size: 11px;
            color: var(--muted);
        }

        .document-actions {
            display: flex;
            gap: 8px;
            margin-top: 12px;
        }

        .btn-approve,
        .btn-reject {
            padding: 6px 14px;
            border: none;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 500;
            cursor: pointer;
            transition: background .2s;
            flex: 1;
        }

        .btn-approve {
            background: var(--blue);
            color: #fff;
        }

        .btn-approve:hover {
            background: var(--blue-dark);
        }

        .btn-reject {
            background: #fee2e2;
            color: #ef4444;
        }

        .btn-reject:hover {
            background: #fecaca;
        }

        .empty-state {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
            text-align: center;
            color: var(--muted);
        }

        .empty-state-icon {
            font-size: 32px;
            margin-bottom: 12px;
        }

        .empty-state p {
            margin: 0;
            font-size: 13px;
        }

        @media (max-width: 1200px) {
            .main-grid {
                grid-template-columns: 1fr;
            }

            .stats-cards {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .dosen-shell {
                grid-template-columns: 1fr;
            }

            .stats-cards {
                grid-template-columns: 1fr;
            }

            .hero-banner {
                flex-direction: column;
                text-align: center;
                gap: 16px;
            }
        }

        /* ── Notifikasi Dropdown ── */
        .notif-wrapper {
            position: relative;
        }
        .notif-dropdown {
            display: none;
            position: absolute;
            top: calc(100% + 10px);
            right: 0;
            width: 340px;
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 12px;
            box-shadow: 0 8px 24px rgba(0,0,0,0.12);
            z-index: 200;
            overflow: hidden;
        }
        .notif-dropdown.show { display: block; }
        .notif-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 14px 16px;
            border-bottom: 1px solid var(--line-soft);
        }
        .notif-header h4 { font-size: 14px; font-weight: 700; margin: 0; }
        .notif-mark-all { font-size: 12px; color: var(--blue); cursor: pointer; border: none; background: none; font-weight: 600; }
        .notif-item {
            display: flex;
            gap: 12px;
            padding: 12px 16px;
            border-bottom: 1px solid var(--line-soft);
            cursor: pointer;
            transition: background .15s;
        }
        .notif-item:hover { background: #f8fbff; }
        .notif-item.unread { background: #f0f7ff; }
        .notif-item:last-child { border-bottom: none; }
        .notif-dot {
            width: 8px; height: 8px; border-radius: 50%;
            background: var(--blue); flex-shrink: 0; margin-top: 5px;
        }
        .notif-dot.read { background: transparent; border: 1.5px solid #d1d5db; }
        .notif-text { flex: 1; min-width: 0; }
        .notif-text strong { font-size: 13px; font-weight: 600; display: block; margin-bottom: 2px; }
        .notif-text p { font-size: 12px; color: var(--muted); margin: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .notif-time { font-size: 10px; color: #9ca3af; margin-top: 4px; }
        .notif-footer { padding: 10px 16px; text-align: center; }
        .notif-footer a { font-size: 12px; color: var(--blue); font-weight: 600; }
        .notif-empty { padding: 24px 16px; text-align: center; color: var(--muted); font-size: 13px; }

        /* ── Search Overlay ── */
        .search-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.4);
            z-index: 300;
            align-items: flex-start;
            justify-content: center;
            padding-top: 80px;
        }
        .search-overlay.show { display: flex; }
        .search-box-modal {
            width: 100%;
            max-width: 600px;
            background: #fff;
            border-radius: 14px;
            overflow: hidden;
            box-shadow: 0 20px 60px rgba(0,0,0,0.25);
        }
        .search-input-wrapper {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 16px 20px;
            border-bottom: 1px solid var(--line-soft);
        }
        .search-input-wrapper svg { width: 20px; height: 20px; color: var(--muted); flex-shrink: 0; }
        .search-input-wrapper input {
            flex: 1; border: none; outline: none; font-size: 16px;
            font-family: inherit; color: var(--ink);
        }
        .search-results { max-height: 360px; overflow-y: auto; }
        .search-result-group { padding: 10px 20px 4px; font-size: 10px; font-weight: 800; color: var(--muted); text-transform: uppercase; letter-spacing: 0.6px; }
        .search-result-item {
            display: flex; align-items: center; gap: 12px;
            padding: 10px 20px; cursor: pointer; transition: background .15s;
        }
        .search-result-item:hover { background: #f8fbff; }
        .search-result-icon {
            width: 32px; height: 32px; border-radius: 8px; background: #e0e7ff;
            color: #4338ca; display: grid; place-items: center; flex-shrink: 0;
        }
        .search-result-info strong { font-size: 13px; font-weight: 600; display: block; }
        .search-result-info span { font-size: 11px; color: var(--muted); }
        .search-empty { padding: 24px; text-align: center; color: var(--muted); font-size: 13px; }
        .search-close-btn { background: none; border: none; cursor: pointer; color: var(--muted); padding: 4px; }

        /* ── Chart ── */
        .chart-section {
            padding: 0 32px 24px;
        }
        .chart-card-db {
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 12px;
            padding: 20px;
        }
        .chart-card-db h3 { font-size: 15px; font-weight: 700; margin: 0 0 4px; }
        .chart-card-db p { font-size: 12px; color: var(--muted); margin: 0 0 16px; }
        .chart-canvas-wrapper { height: 200px; position: relative; }
    </style>
</head>

<body>
    <div class="dosen-shell">
        <!-- ═══════════════════════════════════
         SIDEBAR
    ════════════════════════════════════ -->
        <aside class="sidebar">
            <a class="brand" href="dashboard_dosen.php" aria-label="PrestasiIn dashboard">
                <?= icon_svg("trophy", "brand-icon") ?>
                <span>PrestasiIn</span>
            </a>

            <a class="profile-card" href="profile.php" style="text-decoration:none;cursor:pointer;" title="Lihat Profil">
                <div class="avatar avatar-sm" style="background: var(--blue-dark); color: white; overflow: hidden; display: flex; align-items: center; justify-content: center;">
                    <?php if (
                        !empty($dosenAvatar) &&
                        file_exists("../uploads/avatars/" . $dosenAvatar)
                    ): ?>
                        <img src="../uploads/avatars/<?= htmlspecialchars(
                            $dosenAvatar,
                            ENT_QUOTES,
                            "UTF-8",
                        ) ?>" style="width: 100%; height: 100%; object-fit: cover;">
                    <?php else: ?>
                        <?= $initials ?>
                    <?php endif; ?>
                </div>
                <div class="profile-info">
                    <h2><?= $dosenName ?></h2>
                    <p>Dosen Pembimbing</p>
                    <span><?= $dosenMajor ?></span>
                </div>
            </a>

            <nav class="menu" aria-label="Menu dosen">
                <a class="menu-item active" href="dashboard_dosen.php">
                    <?= icon_svg("layout", "menu-icon") ?>
                    Beranda
                </a>
                <a class="menu-item" href="tim_bimbingan.php">
                    <?= icon_svg("users", "menu-icon") ?>
                    Tim Bimbingan
                </a>
                <a class="menu-item" href="verifikasi_dosen.php">
                    <?= icon_svg("check", "menu-icon") ?>
                    Verifikasi Dosen
                </a>
                <a class="menu-item" href="jadwal.php">
                    <?= icon_svg("calendar", "menu-icon") ?>
                    Jadwal & Agenda
                </a>
            </nav>

            <div class="sidebar-footer">
                <a class="footer-link" href="#">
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
        <main class="dosen-content">
            <!-- Topbar -->
            <header class="topbar">
                <h1>Beranda Dosen</h1>
                <div class="top-actions" aria-label="Aksi cepat">
                    <button class="icon-button" type="button" aria-label="Cari" id="searchToggleBtn" onclick="toggleSearch()">
                        <?= icon_svg("search") ?>
                    </button>
                    <div class="notif-wrapper">
                        <button class="icon-button has-badge" type="button" aria-label="Notifikasi" id="notifBtn" onclick="toggleNotif()">
                            <?= icon_svg("bell") ?>
                            <?php if ($notifCount > 0): ?>
                            <span class="badge-dot"><?= $notifCount ?></span>
                            <?php endif; ?>
                        </button>
                        <div class="notif-dropdown" id="notifDropdown">
                            <div class="notif-header">
                                <h4>Notifikasi <?= $notifCount > 0
                                    ? "($notifCount baru)"
                                    : "" ?></h4>
                                <button class="notif-mark-all" onclick="markAllRead()">Tandai semua dibaca</button>
                            </div>
                            <?php if (empty($notifList)): ?>
                                <div class="notif-empty">Tidak ada notifikasi.</div>
                            <?php else: ?>
                                <?php foreach ($notifList as $notif): ?>
                                <div class="notif-item <?= !$notif["is_read"]
                                    ? "unread"
                                    : "" ?>" onclick="markRead(<?= $notif[
    "id"
] ?>)">
                                    <div class="notif-dot <?= $notif["is_read"]
                                        ? "read"
                                        : "" ?>"></div>
                                    <div class="notif-text">
                                        <strong><?= htmlspecialchars(
                                            $notif["title"] ?? "",
                                            ENT_QUOTES,
                                            "UTF-8",
                                        ) ?></strong>
                                        <p><?= htmlspecialchars(
                                            $notif["message"] ?? "",
                                            ENT_QUOTES,
                                            "UTF-8",
                                        ) ?></p>
                                        <div class="notif-time"><?= !empty(
                                            $notif["created_at"]
                                        )
                                            ? date(
                                                "d M Y H:i",
                                                strtotime($notif["created_at"]),
                                            )
                                            : "" ?></div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            <div class="notif-footer"><a href="#">Lihat semua notifikasi</a></div>
                        </div>
                    </div>
                    <a class="icon-button" href="profile.php" aria-label="Pengaturan">
                        <?= icon_svg("settings") ?>
                    </a>
                    <a class="account-button" href="profile.php" aria-label="Akun">
                        <span class="avatar avatar-xs" style="overflow: hidden; display: flex; align-items: center; justify-content: center;">
                            <?php if (
                                !empty($dosenAvatar) &&
                                file_exists(
                                    "../uploads/avatars/" . $dosenAvatar,
                                )
                            ): ?>
                                <img src="../uploads/avatars/<?= htmlspecialchars(
                                    $dosenAvatar,
                                    ENT_QUOTES,
                                    "UTF-8",
                                ) ?>" style="width: 100%; height: 100%; object-fit: cover;">
                            <?php else: ?>
                                <?= $initials ?>
                            <?php endif; ?>
                        </span>
                        <span class="chevron"></span>
                    </a>
                </div>
            </header>

            <!-- Hero Banner -->
            <section class="hero-banner">
                <div class="hero-copy">
                    <h2>Selamat datang, <?= $dosenName ?>! 👋</h2>
                    <p><?= htmlspecialchars(
                        $semester,
                        ENT_QUOTES,
                        "UTF-8",
                    ) ?></p>
                </div>
            </section>

            <!-- Stats Cards -->
            <section class="stats-cards" aria-label="Ringkasan statistik">
                <div class="stat-card-dosen">
                    <div><?= icon_svg("users", "stat-icon") ?></div>
                    <strong><?= $activeTeamsCount ?></strong>
                    <p>Tim Aktif Dibimbing</p>
                </div>
                <div class="stat-card-dosen">
                    <div><?= icon_svg("clock", "stat-icon") ?></div>
                    <strong><?= $pendingApprovalsCount ?></strong>
                    <p>Menunggu Persetujuan</p>
                </div>
                <div class="stat-card-dosen">
                    <div><?= icon_svg("check", "stat-icon") ?></div>
                    <strong><?= $verifiedAchievementsCount ?></strong>
                    <p>Prestasi Terverifikasi</p>
                </div>
            </section>

            <!-- Chart Batang -->
            <section class="chart-section">
                <div class="chart-card-db">
                    <h3>Statistik Aktivitas 6 Bulan Terakhir</h3>
                    <p>Jumlah tim bimbingan dan prestasi yang diverifikasi per bulan</p>
                    <div class="chart-canvas-wrapper">
                        <canvas id="activityChart"></canvas>
                    </div>
                </div>
            </section>

            <!-- Main Content Grid -->
            <section class="main-grid">
                <!-- Left: Tim Bimbingan Saya -->
                <div class="panel">
                    <div class="panel-header">
                        <h2>Tim Bimbingan Saya</h2>
                        <a href="tim_bimbingan.php">Lihat Semua</a>
                    </div>
                    <div class="panel-body">
                        <?php if (!empty($teams)): ?>
                            <?php foreach ($teams as $team): ?>
                                <div class="team-item">
                                    <div class="team-header">
                                        <div class="team-info">
                                            <h3><?= htmlspecialchars(
                                                $team["team_name"],
                                                ENT_QUOTES,
                                                "UTF-8",
                                            ) ?></h3>
                                            <p><?= htmlspecialchars(
                                                $team["major"] ??
                                                    "Tidak ada kategori",
                                                ENT_QUOTES,
                                                "UTF-8",
                                            ) ?></p>
                                        </div>
                                        <span class="team-badge"><?= htmlspecialchars(
                                            $team["status"],
                                            ENT_QUOTES,
                                            "UTF-8",
                                        ) ?></span>
                                    </div>

                                    <?php if (
                                        isset($teamMembersData[$team["id"]]) &&
                                        !empty($teamMembersData[$team["id"]])
                                    ): ?>
                                        <div class="team-members">
                                            <?php foreach (
                                                $teamMembersData[$team["id"]]
                                                as $member
                                            ): ?>
                                                <div class="member-avatar" title="<?= htmlspecialchars(
                                                    $member["name"],
                                                    ENT_QUOTES,
                                                    "UTF-8",
                                                ) ?>">
                                                    <?= getInitials(
                                                        $member["name"],
                                                    ) ?>
                                                </div>
                                            <?php endforeach; ?>
                                            <?php if (
                                                $team["member_count"] > 3
                                            ): ?>
                                                <div class="member-avatar" style="background:#cfe0fb;color:var(--blue);">
                                                    +<?= $team["member_count"] -
                                                        3 ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>

                                    <div class="progress-bar">
                                        <div class="progress-fill" style="width:<?= htmlspecialchars(
                                            $team["progress"],
                                            ENT_QUOTES,
                                            "UTF-8",
                                        ) ?>%"></div>
                                    </div>
                                    <small style="color:var(--muted);font-size:11px;margin-top:6px;display:block;"><?= (int) $team[
                                        "progress"
                                    ] ?>% progres</small>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="empty-state">
                                <div class="empty-state-icon">👥</div>
                                <p>Anda belum membimbing tim apapun</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Right: Dokumen Menunggu Persetujuan -->
                <div class="panel">
                    <div class="panel-header">
                        <h2>Dokumen Menunggu Persetujuan</h2>
                        <a href="verifikasi_dosen.php">Lihat Semua</a>
                    </div>
                    <div class="panel-body">
                        <?php if (!empty($pendingDocs)): ?>
                            <?php foreach ($pendingDocs as $doc): ?>
                                <div class="document-item">
                                    <div class="document-icon">
                                        <?= icon_svg("file") ?>
                                    </div>
                                    <div class="document-content" style="flex:1;">
                                        <p class="document-title"><?= htmlspecialchars(
                                            $doc["student_name"],
                                            ENT_QUOTES,
                                            "UTF-8",
                                        ) ?></p>
                                        <p class="document-meta"><?= htmlspecialchars(
                                            $doc["major"],
                                            ENT_QUOTES,
                                            "UTF-8",
                                        ) ?></p>
                                        <p class="document-meta">📄 <?= htmlspecialchars(
                                            $doc["achievement_title"],
                                            ENT_QUOTES,
                                            "UTF-8",
                                        ) ?></p>
                                        <p class="document-time"><?= timeAgo(
                                            $doc["created_at"],
                                        ) ?></p>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="empty-state">
                                <div class="empty-state-icon">✓</div>
                                <p>Semua dokumen sudah diverifikasi</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </section>
        </main>
    </div>

    <!-- ── Search Overlay Global ── -->
    <div class="search-overlay" id="searchOverlay" onclick="if(event.target===this)closeSearch()">
        <div class="search-box-modal">
            <div class="search-input-wrapper">
                <?= icon_svg("search") ?>
                <input type="text" id="globalSearchInput" placeholder="Cari mahasiswa, tim, kompetisi..." oninput="runSearch(this.value)" autocomplete="off">
                <button class="search-close-btn" onclick="closeSearch()"><?= icon_svg(
                    "x-mark",
                ) ?></button>
            </div>
            <div class="search-results" id="searchResults">
                <div class="search-empty">Mulai ketik untuk mencari...</div>
            </div>
        </div>
    </div>

    <!-- Chart.js CDN -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <script>
        // ── Chart Batang ──
        const chartLabels = <?= json_encode($chartLabels) ?>;
        const chartTimData = <?= json_encode($chartTimData) ?>;
        const chartPrestasiData = <?= json_encode($chartPrestasiData) ?>;

        const ctx = document.getElementById('activityChart').getContext('2d');
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: chartLabels,
                datasets: [
                    {
                        label: 'Tim Bimbingan',
                        data: chartTimData,
                        backgroundColor: 'rgba(59, 130, 246, 0.7)',
                        borderRadius: 6,
                        borderSkipped: false,
                    },
                    {
                        label: 'Prestasi Diverifikasi',
                        data: chartPrestasiData,
                        backgroundColor: 'rgba(139, 92, 246, 0.7)',
                        borderRadius: 6,
                        borderSkipped: false,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'top', labels: { font: { family: 'Inter', size: 12 }, boxWidth: 12 } }
                },
                scales: {
                    y: { beginAtZero: true, ticks: { stepSize: 1, font: { family: 'Inter', size: 11 } }, grid: { color: '#f3f4f6' } },
                    x: { ticks: { font: { family: 'Inter', size: 11 } }, grid: { display: false } }
                }
            }
        });

        // ── Notifikasi Dropdown ──
        function toggleNotif() {
            const dd = document.getElementById('notifDropdown');
            dd.classList.toggle('show');
        }
        document.addEventListener('click', function(e) {
            if (!e.target.closest('.notif-wrapper')) {
                document.getElementById('notifDropdown')?.classList.remove('show');
            }
        });
        function markRead(id) {
            fetch('../process/mark_notif_read.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'notif_id=' + id
            }).then(() => location.reload());
        }
        function markAllRead() {
            fetch('../process/mark_notif_read.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'all=1'
            }).then(() => location.reload());
        }

        // ── Search Global ──
        function toggleSearch() {
            document.getElementById('searchOverlay').classList.add('show');
            setTimeout(() => document.getElementById('globalSearchInput').focus(), 100);
        }
        function closeSearch() {
            document.getElementById('searchOverlay').classList.remove('show');
            document.getElementById('globalSearchInput').value = '';
            document.getElementById('searchResults').innerHTML = '<div class="search-empty">Mulai ketik untuk mencari...</div>';
        }
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') closeSearch();
            if ((e.ctrlKey || e.metaKey) && e.key === 'k') { e.preventDefault(); toggleSearch(); }
        });

        let searchTimeout;
        function runSearch(query) {
            clearTimeout(searchTimeout);
            if (query.trim().length < 2) {
                document.getElementById('searchResults').innerHTML = '<div class="search-empty">Minimal 2 karakter untuk mencari...</div>';
                return;
            }
            document.getElementById('searchResults').innerHTML = '<div class="search-empty">Mencari...</div>';
            searchTimeout = setTimeout(() => {
                fetch('../process/global_search.php?q=' + encodeURIComponent(query))
                    .then(r => r.json())
                    .then(data => renderSearchResults(data))
                    .catch(() => {
                        document.getElementById('searchResults').innerHTML = '<div class="search-empty">Gagal memuat hasil pencarian.</div>';
                    });
            }, 350);
        }

        function renderSearchResults(data) {
            const container = document.getElementById('searchResults');
            let html = '';
            const icons = { mahasiswa: '👤', tim: '👥', kompetisi: '🏆' };

            if (data.mahasiswa?.length) {
                html += '<div class="search-result-group">Mahasiswa</div>';
                data.mahasiswa.forEach(item => {
                    html += `<div class="search-result-item">
                        <div class="search-result-icon">${icons.mahasiswa}</div>
                        <div class="search-result-info">
                            <strong>${escHtml(item.name)}</strong>
                            <span>${escHtml(item.major || '-')} • ${escHtml(item.nim || '-')}</span>
                        </div>
                    </div>`;
                });
            }
            if (data.tim?.length) {
                html += '<div class="search-result-group">Tim</div>';
                data.tim.forEach(item => {
                    html += `<div class="search-result-item">
                        <div class="search-result-icon" style="background:#dcfce7;color:#16a34a;">${icons.tim}</div>
                        <div class="search-result-info">
                            <strong>${escHtml(item.team_name)}</strong>
                            <span>${escHtml(item.competition_name || 'Tanpa kompetisi')}</span>
                        </div>
                    </div>`;
                });
            }
            if (data.kompetisi?.length) {
                html += '<div class="search-result-group">Kompetisi</div>';
                data.kompetisi.forEach(item => {
                    html += `<div class="search-result-item">
                        <div class="search-result-icon" style="background:#fef3c7;color:#d97706;">${icons.kompetisi}</div>
                        <div class="search-result-info">
                            <strong>${escHtml(item.title)}</strong>
                            <span>${escHtml(item.category || '-')}</span>
                        </div>
                    </div>`;
                });
            }
            if (!html) html = '<div class="search-empty">Tidak ada hasil untuk "' + escHtml(document.getElementById('globalSearchInput').value) + '"</div>';
            container.innerHTML = html;
        }
        function escHtml(str) {
            const d = document.createElement('div'); d.textContent = str; return d.innerHTML;
        }
    </script>
</body>
</html>
