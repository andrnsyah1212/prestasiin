<?php
include "../config/auth_dosen.php";
include "../components/icons.php";
include "../config/koneksi.php";
include "../components/get_fresh_avatar.php";

// ─── Get Dosen Data ────────────────────────────────────────────

$dosen = $_SESSION["user"];
$dosenId = (int) ($dosen["id"] ?? 0);
$dosenAvatar = get_fresh_avatar($conn, $dosenId);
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

// ─── Notifikasi Data ─────────────────────────────────────
$_notifCountQ = mysqli_query(
    $conn,
    "SELECT COUNT(*) as c FROM notifications WHERE user_id = $dosenId AND is_read = 0",
);
$_notifCount = $_notifCountQ
    ? (int) (mysqli_fetch_assoc($_notifCountQ)["c"] ?? 0)
    : 0;

$_notifListQ = mysqli_query(
    $conn,
    "SELECT id, title, message, is_read, created_at FROM notifications WHERE user_id = $dosenId ORDER BY created_at DESC LIMIT 5",
);
$_notifList = [];
if ($_notifListQ) {
    while ($n = mysqli_fetch_assoc($_notifListQ)) {
        $_notifList[] = $n;
    }
}

// ─── Get Filter Parameters ────────────────────────────────────

$filterCategory = $_GET["category"] ?? "Semua Kategori";
$filterStatus = $_GET["status"] ?? "Aktif";

// ─── Get Available Categories ─────────────────────────────────

$categoriesQuery = "
    SELECT DISTINCT c.category
    FROM competitions c
    JOIN teams t ON t.competition_id = c.id
    JOIN team_supervisors ts ON ts.team_id = t.id
    WHERE ts.lecturer_id = $dosenId AND ts.status = 'active'
    ORDER BY c.category ASC
";
$categoriesResult = mysqli_query($conn, $categoriesQuery);
$categories = [];
if ($categoriesResult) {
    while ($row = mysqli_fetch_assoc($categoriesResult)) {
        if ($row["category"]) {
            $categories[] = $row["category"];
        }
    }
}

// ─── Build Teams Query with Filters ───────────────────────────

$whereConditions = ["ts.lecturer_id = $dosenId"];

// Add category filter
if ($filterCategory !== "Semua Kategori" && !empty($filterCategory)) {
    $filterCategory = mysqli_real_escape_string($conn, $filterCategory);
    $whereConditions[] = "c.category = '$filterCategory'";
}

// Add status filter
if ($filterCategory !== "Semua Kategori" || $filterStatus === "Aktif") {
    $whereConditions[] = "ts.status = 'active'";
} elseif ($filterStatus === "Tidak Aktif") {
    $whereConditions[] = "ts.status = 'inactive'";
}

$whereClause = implode(" AND ", $whereConditions);

$teamsQuery = "
    SELECT
        t.id,
        t.team_name,
        t.progress,
        ts.status,
        ts.approved_at,
        c.title as competition_name,
        c.category as competition_category,
        c.poster,
        COUNT(DISTINCT tm.user_id) as member_count,
        GROUP_CONCAT(DISTINCT c.category SEPARATOR ',') as categories
    FROM team_supervisors ts
    JOIN teams t ON t.id = ts.team_id
    LEFT JOIN competitions c ON c.id = t.competition_id
    LEFT JOIN team_members tm ON tm.team_id = t.id
    WHERE $whereClause
    GROUP BY t.id, t.team_name, t.progress, ts.status, ts.approved_at, c.title, c.category, c.poster
    ORDER BY ts.approved_at DESC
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
        SELECT u.id, u.name, u.identity_document, tm.role
        FROM team_members tm
        JOIN users u ON u.id = tm.user_id
        WHERE tm.team_id = {$team["id"]}
        ORDER BY tm.role DESC, u.name ASC
        LIMIT 6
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

function getProgressLabel($progress)
{
    if ($progress < 25) {
        return "PROPOSAL";
    }
    if ($progress < 50) {
        return "DEVELOPMENT";
    }
    if ($progress < 75) {
        return "TESTING";
    }
    return "SELESAI";
}

function getProgressColor($progress)
{
    if ($progress < 25) {
        return "#f59e0b";
    } // amber
    if ($progress < 50) {
        return "#3b82f6";
    } // blue
    if ($progress < 75) {
        return "#8b5cf6";
    } // purple
    return "#10b981"; // green
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tim Bimbingan – PrestasiIn</title>
    <link rel="stylesheet" href="../assets/css/dashboard_mahasiswa.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        /* ── Layout ── */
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

        /* ── Topbar ── */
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

        .search-box {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 12px;
            background: #f3f4f6;
            border: 1px solid var(--line);
            border-radius: 8px;
            flex: 0 1 280px;
        }

        .search-box input {
            flex: 1;
            border: none;
            background: transparent;
            font-size: 13px;
            outline: none;
            color: var(--ink);
        }

        .search-box input::placeholder {
            color: var(--muted);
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

        /* ── Main Content ── */
        .main-content {
            flex: 1;
            overflow-y: auto;
            background: var(--page);
            padding: 12px 32px 32px;
        }

        .page-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            margin-bottom: 32px;
        }

        .page-header-text h2 {
            font-size: 28px;
            font-weight: 700;
            margin: 0 0 4px 0;
        }

        .page-header-text p {
            font-size: 14px;
            color: var(--muted);
            margin: 0;
        }

        /* ── Filters ── */
        .filters-section {
            display: flex;
            align-items: center;
            gap: 16px;
            margin-bottom: 24px;
            flex-wrap: wrap;
        }

        .filter-group {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .filter-group label {
            font-size: 13px;
            font-weight: 500;
            color: var(--muted);
        }

        .filter-select {
            padding: 8px 12px;
            border: 1px solid var(--line);
            border-radius: 6px;
            background: var(--surface);
            color: var(--ink);
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            transition: border-color .2s;
        }

        .filter-select:hover {
            border-color: var(--blue);
        }

        .status-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            background: #dbeafe;
            color: #1e40af;
        }

        /* ── Teams Grid ── */
        .teams-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 24px;
            margin-bottom: 40px;
        }

        .team-card {
            display: flex;
            flex-direction: column;
            border: 1px solid var(--line);
            border-radius: 12px;
            background: var(--surface);
            overflow: hidden;
            transition: box-shadow .3s, transform .3s;
            cursor: pointer;
            text-decoration: none;
            color: inherit;
        }

        .team-card:hover {
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.08);
            transform: translateY(-2px);
        }

        .team-image-wrapper {
            position: relative;
            width: 100%;
            height: 160px;
            background: linear-gradient(135deg, #dbeafe 0%, #ddd6fe 100%);
            overflow: hidden;
            display: grid;
            place-items: center;
        }

        .team-image-wrapper img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .team-image-fallback {
            width: 100%;
            height: 100%;
            display: grid;
            place-items: center;
            font-size: 48px;
        }

        .category-badges {
            position: absolute;
            top: 12px;
            left: 12px;
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
        }

        .category-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            background: rgba(255, 255, 255, 0.95);
            color: #1f2937;
            backdrop-filter: blur(4px);
        }

        .team-body {
            padding: 16px;
            display: flex;
            flex-direction: column;
            flex: 1;
        }

        .team-header {
            margin-bottom: 12px;
        }

        .team-name {
            font-size: 16px;
            font-weight: 700;
            margin: 0 0 4px 0;
            line-height: 1.3;
        }

        .team-competition {
            font-size: 13px;
            color: var(--muted);
            margin: 0;
        }

        .team-members-section {
            margin: 12px 0;
            padding: 12px 0;
            border-top: 1px solid var(--line);
            border-bottom: 1px solid var(--line);
        }

        .members-label {
            font-size: 11px;
            font-weight: 700;
            color: var(--muted);
            text-transform: uppercase;
            margin-bottom: 8px;
        }

        .members-avatars {
            display: flex;
            align-items: center;
            gap: -6px;
            flex-wrap: wrap;
        }

        .avatar {
            display: grid;
            place-items: center;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: linear-gradient(135deg, #1f73c9 0%, #4f98ff 100%);
            color: white;
            font-size: 12px;
            font-weight: 600;
            border: 2px solid var(--surface);
            margin-right: -6px;
            position: relative;
            overflow: hidden;
        }

        .avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .avatar-name {
            display: none;
            position: absolute;
            bottom: -24px;
            left: 50%;
            transform: translateX(-50%);
            background: #1f2937;
            color: white;
            padding: 4px 6px;
            border-radius: 4px;
            font-size: 11px;
            white-space: nowrap;
            z-index: 10;
        }

        .avatar:hover .avatar-name {
            display: block;
        }

        .members-more {
            display: grid;
            place-items: center;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: #f3f4f6;
            border: 2px solid var(--surface);
            color: var(--muted);
            font-size: 12px;
            font-weight: 600;
        }

        .progress-section {
            margin: 12px 0 0 0;
        }

        .progress-label {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 6px;
        }

        .progress-label-text {
            font-size: 12px;
            font-weight: 600;
            color: var(--ink);
            text-transform: uppercase;
        }

        .progress-percentage {
            font-size: 14px;
            font-weight: 700;
            color: var(--blue);
        }

        .progress-bar {
            width: 100%;
            height: 6px;
            background: var(--line);
            border-radius: 3px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            background: var(--blue);
            border-radius: 3px;
            transition: width .3s;
        }

        .team-action {
            margin-top: 12px;
            padding-top: 12px;
            border-top: 1px solid var(--line);
        }

        .btn-detail {
            display: block;
            width: 100%;
            padding: 10px;
            background: var(--blue);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            text-align: center;
            text-decoration: none;
            transition: background .2s;
        }

        .btn-detail:hover {
            background: #1e63b0;
        }

        /* ── Empty State ── */
        .empty-state {
            display: grid;
            place-items: center;
            padding: 60px 32px;
            text-align: center;
        }

        .empty-state-icon {
            font-size: 48px;
            margin-bottom: 16px;
        }

        .empty-state h3 {
            font-size: 18px;
            font-weight: 600;
            margin: 0 0 8px 0;
        }

        .empty-state p {
            font-size: 14px;
            color: var(--muted);
            margin: 0;
        }

        /* ── Responsive ── */
        @media (max-width: 1200px) {
            .main-content {
                padding: 24px;
            }

            .teams-grid {
                grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            }
        }

        @media (max-width: 768px) {
            .dosen-shell {
                grid-template-columns: 1fr;
            }

            .topbar {
                flex-direction: column;
                align-items: flex-start;
                gap: 12px;
                padding: 16px;
            }

            .top-actions {
                width: 100%;
                justify-content: space-between;
            }

            .search-box {
                flex: 1;
                max-width: 100%;
            }

            .page-header {
                flex-direction: column;
            }

            .main-content {
                padding: 16px;
            }

            .teams-grid {
                grid-template-columns: 1fr;
                gap: 16px;
            }

            .page-header-text h2 {
                font-size: 22px;
            }
        }

        /* ── Notifikasi Dropdown ── */
        .notif-wrapper { position: relative; }
        .notif-dropdown {
            display: none; position: absolute; top: calc(100% + 10px); right: 0;
            width: 340px; background: #fff; border: 1px solid var(--line);
            border-radius: 12px; box-shadow: 0 8px 24px rgba(0,0,0,0.12); z-index: 200; overflow: hidden;
        }
        .notif-dropdown.show { display: block; }
        .notif-header { display: flex; justify-content: space-between; align-items: center; padding: 14px 16px; border-bottom: 1px solid var(--line-soft); }
        .notif-header h4 { font-size: 14px; font-weight: 700; margin: 0; }
        .notif-mark-all { font-size: 12px; color: var(--blue); cursor: pointer; border: none; background: none; font-weight: 600; }
        .notif-item { display: flex; gap: 12px; padding: 12px 16px; border-bottom: 1px solid var(--line-soft); cursor: pointer; transition: background .15s; }
        .notif-item:hover { background: #f8fbff; }
        .notif-item.unread { background: #f0f7ff; }
        .notif-item:last-child { border-bottom: none; }
        .notif-dot { width: 8px; height: 8px; border-radius: 50%; background: var(--blue); flex-shrink: 0; margin-top: 5px; }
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
            display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.4);
            z-index: 300; align-items: flex-start; justify-content: center; padding-top: 80px;
        }
        .search-overlay.show { display: flex; }
        .search-box-modal { width: 100%; max-width: 600px; background: #fff; border-radius: 14px; overflow: hidden; box-shadow: 0 20px 60px rgba(0,0,0,0.25); }
        .search-input-wrapper { display: flex; align-items: center; gap: 12px; padding: 16px 20px; border-bottom: 1px solid var(--line-soft); }
        .search-input-wrapper svg { width: 20px; height: 20px; color: var(--muted); flex-shrink: 0; }
        .search-input-wrapper input { flex: 1; border: none; outline: none; font-size: 16px; font-family: inherit; color: var(--ink); }
        .search-results { max-height: 360px; overflow-y: auto; }
        .search-result-group { padding: 10px 20px 4px; font-size: 10px; font-weight: 800; color: var(--muted); text-transform: uppercase; letter-spacing: 0.6px; }
        .search-result-item { display: flex; align-items: center; gap: 12px; padding: 10px 20px; cursor: pointer; transition: background .15s; }
        .search-result-item:hover { background: #f8fbff; }
        .search-result-icon { width: 32px; height: 32px; border-radius: 8px; background: #e0e7ff; color: #4338ca; display: grid; place-items: center; flex-shrink: 0; }
        .search-result-info strong { font-size: 13px; font-weight: 600; display: block; }
        .search-result-info span { font-size: 11px; color: var(--muted); }
        .search-empty { padding: 24px; text-align: center; color: var(--muted); font-size: 13px; }
        .search-close-btn { background: none; border: none; cursor: pointer; color: var(--muted); padding: 4px; }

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
                <a class="menu-item" href="dashboard_dosen.php">
                    <?= icon_svg("layout", "menu-icon") ?>
                    Beranda
                </a>
                <a class="menu-item active" href="tim_bimbingan.php">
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
             CONTENT
        ════════════════════════════════════ -->
        <div class="dosen-content">

            <!-- Topbar -->
            <header class="topbar">
                <h1>Tim Bimbingan</h1>
                <?php include "../components/dosen_topbar_actions.php"; ?>
            </header>

            <!-- Main Content -->
            <main class="main-content">

                <!-- Page Header -->
                <div class="page-header">
                    <div class="page-header-text">
                        <h2>Daftar Tim Bimbingan</h2>
                        <p>Kelola dan pantau progress tim mahasiswa bimbingan Anda.</p>
                    </div>
                </div>

                <!-- Filters -->
                <div class="filters-section">
                    <div class="filter-group">
                        <label>Kategori:</label>
                        <select class="filter-select" id="categoryFilter">
                            <option value="Semua Kategori" <?= $filterCategory ===
                            "Semua Kategori"
                                ? "selected"
                                : "" ?>>Semua Kategori</option>
                            <?php foreach ($categories as $category): ?>
                            <option value="<?= htmlspecialchars(
                                $category,
                            ) ?>" <?= $filterCategory === $category
    ? "selected"
    : "" ?>>
                                <?= htmlspecialchars($category) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label>Status:</label>
                        <select class="filter-select" id="statusFilter">
                            <option value="Aktif" <?= $filterStatus === "Aktif"
                                ? "selected"
                                : "" ?>>Aktif</option>
                            <option value="Tidak Aktif" <?= $filterStatus ===
                            "Tidak Aktif"
                                ? "selected"
                                : "" ?>>Tidak Aktif</option>
                        </select>
                    </div>
                    <div style="margin-left: auto;">
                        <span class="status-badge">Menampilkan <?= count(
                            $teams,
                        ) ?> Tim bimbingan aktif</span>
                    </div>
                </div>

                <!-- Teams Grid -->
                <?php if (count($teams) > 0): ?>
                <div class="teams-grid">
                    <?php foreach ($teams as $team):

                        $progressLabel = getProgressLabel(
                            (int) $team["progress"],
                        );
                        $progressColor = getProgressColor(
                            (int) $team["progress"],
                        );
                        $teamMembers = $teamMembersData[$team["id"]] ?? [];
                        $memberCount = (int) $team["member_count"] ?? 0;
                        $categoryBadges = array_filter(
                            explode(",", $team["categories"] ?? ""),
                        );
                        ?>
                    <div class="team-card" onclick="window.location.href='team_detail.php?id=<?= $team[
                        "id"
                    ] ?>'">
                        <!-- Team Image -->
                        <div class="team-image-wrapper">
                            <?php if (
                                !empty($team["poster"]) &&
                                file_exists("../uploads/" . $team["poster"])
                            ): ?>
                                <img src="../uploads/<?= htmlspecialchars(
                                    $team["poster"],
                                ) ?>" alt="<?= htmlspecialchars(
    $team["team_name"],
) ?>">
                            <?php else: ?>
                                <div class="team-image-fallback">🏆</div>
                            <?php endif; ?>

                            <!-- Category Badges -->
                            <?php if (!empty($categoryBadges)): ?>
                            <div class="category-badges">
                                <?php foreach (
                                    array_slice($categoryBadges, 0, 2)
                                    as $badge
                                ): ?>
                                    <span class="category-badge"><?= htmlspecialchars(
                                        $badge,
                                    ) ?></span>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                        </div>

                        <!-- Team Body -->
                        <div class="team-body">
                            <!-- Team Header -->
                            <div class="team-header">
                                <h3 class="team-name"><?= htmlspecialchars(
                                    $team["team_name"],
                                ) ?></h3>
                                <p class="team-competition">
                                    <?= htmlspecialchars(
                                        $team["competition_name"] ??
                                            "Kompetisi TBA",
                                    ) ?>
                                </p>
                            </div>

                            <!-- Team Members -->
                            <div class="team-members-section">
                                <div class="members-label">Anggota Tim</div>
                                <div class="members-avatars">
                                    <?php foreach ($teamMembers as $member): ?>
                                        <div class="avatar" title="<?= htmlspecialchars(
                                            $member["name"],
                                        ) ?>">
                                            <?php if (
                                                !empty(
                                                    $member["identity_document"]
                                                ) &&
                                                file_exists(
                                                    "../uploads/identity/" .
                                                        $member[
                                                            "identity_document"
                                                        ],
                                                )
                                            ): ?>
                                                <img src="../uploads/identity/<?= htmlspecialchars(
                                                    $member[
                                                        "identity_document"
                                                    ],
                                                ) ?>" alt="<?= htmlspecialchars(
    $member["name"],
) ?>">
                                            <?php else: ?>
                                                <span><?= getInitials(
                                                    $member["name"],
                                                ) ?></span>
                                            <?php endif; ?>
                                            <div class="avatar-name">
                                                <?= htmlspecialchars(
                                                    $member["name"],
                                                ) ?>
                                                <?php if (
                                                    $member["role"] === "leader"
                                                ): ?>
                                                    <br><small>(Lead)</small>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>

                                    <?php if (
                                        $memberCount > count($teamMembers)
                                    ): ?>
                                        <div class="members-more">
                                            +<?= $memberCount -
                                                count($teamMembers) ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Progress -->
                            <div class="progress-section">
                                <div class="progress-label">
                                    <span class="progress-label-text">Progress: <?= $progressLabel ?></span>
                                    <span class="progress-percentage"><?= (int) $team[
                                        "progress"
                                    ] ?>%</span>
                                </div>
                                <div class="progress-bar">
                                    <div class="progress-fill" style="width: <?= (int) $team[
                                        "progress"
                                    ] ?>%; background-color: <?= $progressColor ?>;"></div>
                                </div>
                            </div>

                            <!-- Action -->
                            <div class="team-action">
                                <a href="team_detail.php?id=<?= $team[
                                    "id"
                                ] ?>" class="btn-detail" onclick="event.stopPropagation();">
                                    Lihat Detail →
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php
                    endforeach; ?>
                </div>
                <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon">📋</div>
                    <h3>Tidak Ada Tim Bimbingan</h3>
                    <p>Anda belum memiliki tim bimbingan dengan kriteria filter yang dipilih.</p>
                </div>
                <?php endif; ?>

            </main>

        </div>

    </div>

    <!-- ── Search Overlay ── -->
    <div class="search-overlay" id="searchOverlay" onclick="if(event.target===this)closeSearch()">
        <div class="search-box-modal">
            <div class="search-input-wrapper">
                <?= icon_svg("search") ?>
                <input type="text" id="globalSearchInput" placeholder="Cari mahasiswa, tim, kompetisi…" oninput="runSearch(this.value)" autocomplete="off">
                <button class="search-close-btn" onclick="closeSearch()" aria-label="Tutup">
                    <?= icon_svg("x") ?>
                </button>
            </div>
            <div class="search-results" id="searchResults">
                <div class="search-empty">Mulai ketik untuk mencari...</div>
            </div>
        </div>
    </div>

    <!-- ── Search & Filter Script ── -->
    <script src="../assets/js/dosen_notif_search.js"></script>
    <script>
        const categoryFilter = document.getElementById('categoryFilter');
        const statusFilter = document.getElementById('statusFilter');
        const searchInput = document.getElementById('searchInput');

        // Update URL when filters change
        categoryFilter.addEventListener('change', function() {
            const category = this.value;
            const status = statusFilter.value;
            window.location.href = `?category=${encodeURIComponent(category)}&status=${encodeURIComponent(status)}`;
        });

        statusFilter.addEventListener('change', function() {
            const category = categoryFilter.value;
            const status = this.value;
            window.location.href = `?category=${encodeURIComponent(category)}&status=${encodeURIComponent(status)}`;
        });

        // Client-side search (optional - searches visible cards)
        if (searchInput) searchInput.addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const cards = document.querySelectorAll('.team-card');

            cards.forEach(card => {
                const teamName = card.querySelector('.team-name')?.textContent || '';
                const teamInfo = card.textContent.toLowerCase();

                if (teamInfo.includes(searchTerm)) {
                    card.style.display = '';
                } else {
                    card.style.display = 'none';
                }
            });
        });
    </script>

</body>

</html>
