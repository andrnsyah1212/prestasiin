<?php
// ══════════════════════════════════════════════════════════════════
//  mahasiswa/competitions.php  –  PrestasiIn  ·  Agra-Tech
//  Halaman daftar kompetisi mahasiswa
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
$activeTab = $_GET["tab"] ?? "semua";
$allowedTabs = ["semua", "sedang_diikuti", "selesai", "disimpan", "deadline"];
if (!in_array($activeTab, $allowedTabs, true)) {
    $activeTab = "semua";
}

/* ── Toast dari redirect (competition_register.php) ── */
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
   Ambil semua kompetisi dari DB
══════════════════════════════════════════════════════════════════ */
$allCompetitions = [];
$cStmt = $conn->prepare('
    SELECT id, title, organizer, category, level,
           registration_deadline, competition_date
    FROM competitions
    ORDER BY registration_deadline ASC
');
$cStmt->execute();
$cRes = $cStmt->get_result();
while ($row = $cRes->fetch_assoc()) {
    $allCompetitions[] = $row;
}
$cStmt->close();

/* ── ID kompetisi yang sudah didaftarkan user ini ── */
$registeredIds = [];
if (!empty($allCompetitions)) {
    $rStmt = $conn->prepare(
        "SELECT competition_id, status FROM competition_participants WHERE user_id = ?",
    );
    $rStmt->bind_param("i", $user_id);
    $rStmt->execute();
    $rRes = $rStmt->get_result();
    while ($r = $rRes->fetch_assoc()) {
        $registeredIds[(int) $r["competition_id"]] = $r["status"];
    }
    $rStmt->close();
}

/* ── ID kompetisi yang sudah disimpan/bookmark user ini ── */
$bookmarkedIds = [];
$bStmt = $conn->prepare(
    "SELECT competition_id FROM bookmarks WHERE user_id = ?",
);
if ($bStmt) {
    $bStmt->bind_param("i", $user_id);
    $bStmt->execute();
    $bRes = $bStmt->get_result();
    while ($b = $bRes->fetch_assoc()) {
        $bookmarkedIds[(int) $b["competition_id"]] = true;
    }
    $bStmt->close();
}

/* ── Pisahkan kompetisi yang sedang diikuti ── */
$activeParticipation = [];
foreach ($allCompetitions as $c) {
    if (isset($registeredIds[$c['id']])) {
        $c['reg_status'] = $registeredIds[$c['id']];
        $activeParticipation[] = $c;
    }
}

/* ── Progress data per kompetisi aktif ── */
$progressData = []; // [comp_id => ['team' => bool, 'supervisor' => bool, 'done' => bool]]
if (!empty($activeParticipation)) {
    $activeCompIds = array_column($activeParticipation, 'id');
    $ph = implode(',', array_fill(0, count($activeCompIds), '?'));
    $typeStr = str_repeat('i', count($activeCompIds));

    // Tim yang dibentuk user untuk kompetisi ini
    $tpStmt = $conn->prepare("
        SELECT t.competition_id, t.id AS team_id, t.progress
        FROM teams t
        JOIN team_members tm ON tm.team_id = t.id
        WHERE tm.user_id = ? AND t.competition_id IN ({$ph})
        LIMIT 50
    ");
    $tpStmt->bind_param('i' . $typeStr, $user_id, ...$activeCompIds);
    $tpStmt->execute();
    $tpRes = $tpStmt->get_result();
    $userTeamsByComp = []; // [comp_id => team_id]
    while ($row = $tpRes->fetch_assoc()) {
        $userTeamsByComp[(int)$row['competition_id']] = [
            'team_id' => (int)$row['team_id'],
            'progress' => (int)$row['progress']
        ];
    }
    $tpStmt->close();

    // Supervisor yang sudah disetujui untuk tim user
    $teamIdsForSv = array_column($userTeamsByComp, 'team_id');
    $approvedTeams = [];
    if (!empty($teamIdsForSv)) {
        $svPh = implode(',', array_fill(0, count($teamIdsForSv), '?'));
        $svType = str_repeat('i', count($teamIdsForSv));
        $svStmt = $conn->prepare("
            SELECT team_id FROM team_supervisors
            WHERE team_id IN ({$svPh}) AND status = 'approved'
        ");
        $svStmt->bind_param($svType, ...$teamIdsForSv);
        $svStmt->execute();
        $svRes = $svStmt->get_result();
        while ($row = $svRes->fetch_assoc()) {
            $approvedTeams[(int)$row['team_id']] = true;
        }
        $svStmt->close();
    }

    // Gabungkan
    foreach ($activeParticipation as $ac) {
        $cid = (int)$ac['id'];
        $teamInfo = $userTeamsByComp[$cid] ?? null;
        $hasTeam  = $teamInfo !== null;
        $teamId   = $hasTeam ? $teamInfo['team_id'] : 0;
        $hasSv    = $hasTeam && isset($approvedTeams[$teamId]);
        $isDone   = isDeadlinePassed($ac['registration_deadline']) || ($teamInfo['progress'] ?? 0) >= 100;
        $progressData[$cid] = [
            'team'       => $hasTeam,
            'supervisor' => $hasSv,
            'done'       => $isDone,
            'pct'        => $teamInfo['progress'] ?? 0,
        ];
    }
}

/* ── Kompetisi yang ditampilkan di grid utama mengikuti tab aktif ── */
$displayCompetitions = [];
foreach ($allCompetitions as $competition) {
    $competitionId = (int) $competition["id"];

    if ($activeTab === "disimpan" && !isset($bookmarkedIds[$competitionId])) {
        continue;
    }

    if ($activeTab === "selesai" && !isDeadlinePassed($competition["registration_deadline"])) {
        continue;
    }

    if ($activeTab === "sedang_diikuti" && !isset($registeredIds[$competitionId])) {
        continue;
    }

    $displayCompetitions[] = $competition;
}

$sectionTitle = match ($activeTab) {
    "sedang_diikuti" => "Sedang Diikuti",
    "selesai" => "Kompetisi Selesai",
    "disimpan" => "Kompetisi Disimpan",
    default => "Semua Lomba",
};

/* ── Helpers ── */
function isDeadlinePassed(?string $deadline): bool
{
    if (!$deadline || $deadline === "0000-00-00") {
        return false;
    }
    return strtotime($deadline) < strtotime("today");
}

function fmtDate(?string $d): string
{
    if (!$d || $d === "0000-00-00") {
        return "-";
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
    $ts = strtotime($d);
    return (int) date("j", $ts) .
        " " .
        $bulan[(int) date("n", $ts)] .
        " " .
        date("Y", $ts);
}

function categoryPillClass(string $cat): string
{
    return match (strtolower($cat)) {
        "teknologi", "technology" => "", // blue (default)
        "sains", "science" => "green-pill",
        "bisnis", "business" => "orange-pill",
        "seni", "art" => "purple-pill",
        default => "",
    };
}

function stripeClass(string $cat): string
{
    return match (strtolower($cat)) {
        "teknologi", "technology" => "stripe-blue",
        "sains", "science" => "stripe-green",
        "bisnis", "business" => "stripe-orange",
        "seni", "art" => "stripe-purple",
        default => "stripe-blue",
    };
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Competitions – PrestasiIn</title>
    <link rel="stylesheet" href="../assets/css/dashboard_mahasiswa.css">
    <link rel="stylesheet" href="../assets/css/competitions.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        /* ── Competition Progress Steps ── */
        .comp-progress {
            margin-top: 14px;
            padding-top: 14px;
            border-top: 1px solid #eef2f7;
        }
        .comp-progress-label {
            font-size: 10px;
            font-weight: 800;
            color: #9ca3af;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 10px;
        }
        .comp-steps {
            display: flex;
            align-items: center;
            gap: 0;
        }
        .comp-step {
            display: flex;
            flex-direction: column;
            align-items: center;
            flex: 1;
            position: relative;
        }
        .comp-step:not(:last-child)::after {
            content: '';
            position: absolute;
            top: 11px;
            left: calc(50% + 11px);
            right: calc(-50% + 11px);
            height: 2px;
            background: #e5e7eb;
            z-index: 0;
            transition: background .3s;
        }
        .comp-step.done:not(:last-child)::after {
            background: #1f73c9;
        }
        .comp-step-dot {
            width: 22px;
            height: 22px;
            border-radius: 50%;
            background: #e5e7eb;
            border: 2px solid #e5e7eb;
            display: grid;
            place-items: center;
            position: relative;
            z-index: 1;
            transition: all .25s;
            flex-shrink: 0;
        }
        .comp-step.done .comp-step-dot {
            background: #1f73c9;
            border-color: #1f73c9;
        }
        .comp-step.active .comp-step-dot {
            background: #fff;
            border-color: #1f73c9;
            box-shadow: 0 0 0 3px rgba(31,115,201,.15);
        }
        .comp-step-dot svg {
            width: 11px; height: 11px; color: #fff; stroke-width: 3;
        }
        .comp-step.active .comp-step-dot svg { color: #1f73c9; }
        .comp-step-name {
            font-size: 10px;
            font-weight: 600;
            color: #9ca3af;
            margin-top: 5px;
            text-align: center;
            white-space: nowrap;
            transition: color .25s;
        }
        .comp-step.done .comp-step-name,
        .comp-step.active .comp-step-name { color: #1f73c9; }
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
            <a class="menu-item active" href="competitions.php">
                <?= icon_svg("trophy", "menu-icon") ?> Competitions
            </a>
            <a class="menu-item" href="teams.php">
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
                Competitions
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
                <h2 class="page-title">Kompetisi</h2>
                <p class="page-sub">Temukan dan kelola ajang kompetisi mahasiswa tingkat nasional dan internasional.</p>
            </div>
        </div>

        <!-- Tabs -->
        <nav class="comp-tabs" aria-label="Filter kompetisi">
            <?php
            $tabMap = [
                "semua" => "Semua Lomba",
                "sedang_diikuti" =>
                    "Sedang Diikuti" .
                    (count($activeParticipation) > 0
                        ? " (" . count($activeParticipation) . ")"
                        : ""),
                "selesai" => "Selesai",
                "disimpan" =>
                    "Disimpan" .
                    (count($bookmarkedIds) > 0
                        ? " (" . count($bookmarkedIds) . ")"
                        : ""),
            ];
            foreach ($tabMap as $key => $label):
                $cls = $activeTab === $key ? "comp-tab active" : "comp-tab"; ?>
            <a class="<?= $cls ?>" href="competitions.php?tab=<?= $key ?>">
                <?= htmlspecialchars($label) ?>
            </a>
            <?php
            endforeach;
            ?>
        </nav>

        <!-- Filter bar -->
        <div class="filter-bar">
            <div class="filter-search">
                <?= icon_svg("search", "filter-icon") ?>
                <input type="text" id="filterInput"
                       placeholder="Filter judul atau penyelenggara..."
                       oninput="filterCards(this.value)">
            </div>
            <div class="filter-select">
                <label for="selKategori" class="sr-only">Kategori</label>
                <select id="selKategori" onchange="filterCards()">
                    <option value="">Kategori</option>
                    <option value="teknologi">Teknologi</option>
                    <option value="sains">Sains</option>
                    <option value="bisnis">Bisnis</option>
                    <option value="seni">Seni</option>
                </select>
                <?= icon_svg("chevron-down", "select-arrow") ?>
            </div>
            <div class="filter-select">
                <label for="selTingkat" class="sr-only">Tingkat</label>
                <select id="selTingkat" onchange="filterCards()">
                    <option value="">Tingkat</option>
                    <option value="nasional">Nasional</option>
                    <option value="internasional">Internasional</option>
                    <option value="regional">Regional</option>
                </select>
                <?= icon_svg("chevron-down", "select-arrow") ?>
            </div>
            <div class="filter-select">
                <label for="selStatus" class="sr-only">Status</label>
                <select id="selStatus" onchange="filterCards()">
                    <option value="">Status</option>
                    <option value="terbuka">Terbuka</option>
                    <option value="ditutup">Ditutup</option>
                </select>
                <?= icon_svg("chevron-down", "select-arrow") ?>
            </div>
            <div class="view-toggle" role="group" aria-label="Tampilan">
                <button class="view-btn active" id="btnGrid" onclick="setView('grid')" aria-label="Grid">
                    <?= icon_svg("grid", "view-icon") ?>
                </button>
                <button class="view-btn" id="btnList" onclick="setView('list')" aria-label="List">
                    <?= icon_svg("list", "view-icon") ?>
                </button>
            </div>
        </div>

        <!-- ══ SECTION: Sedang Kamu Ikuti ══ -->
        <section class="comp-section" id="sectionActive">
            <div class="comp-section-title">
                <?= icon_svg("play-circle", "section-icon") ?>
                Sedang Kamu Ikuti
                <?php if (!empty($activeParticipation)): ?>
                    <span class="comp-count-badge"><?= count(
                        $activeParticipation,
                    ) ?></span>
                <?php endif; ?>
            </div>

            <?php if (empty($activeParticipation)): ?>
                <div class="comp-empty-state">
                    <p>Kamu belum terdaftar di kompetisi manapun.</p>
                    <p class="comp-empty-hint">Pilih kompetisi di bawah lalu klik <strong>Daftar Sekarang</strong>.</p>
                </div>
            <?php else: ?>
                <div class="active-comp-grid" id="activeGrid">
                    <?php foreach ($activeParticipation as $i => $ac):

                        $cid    = (int)$ac['id'];
                        $prog   = $progressData[$cid] ?? ['team' => false, 'supervisor' => false, 'done' => false];
                        $menuId = 'menuAc' . $cid;
                        $closed = isDeadlinePassed($ac['registration_deadline']);
                        $pillCls = $closed ? 'pill-deadline' : 'pill-active';
                        $pillTxt = $closed ? 'DEADLINE LEWAT' : 'TERDAFTAR';

                        // Hitung step aktif (0=daftar, 1=tim, 2=dosen, 3=selesai)
                        $stepDone = 1; // selalu minimal step 1 (terdaftar)
                        if ($prog['team'])       $stepDone = 2;
                        if ($prog['supervisor']) $stepDone = 3;
                        if ($prog['done'])       $stepDone = 4;

                        $steps = [
                            ['label' => 'Terdaftar',    'done' => $stepDone >= 1],
                            ['label' => 'Tim Dibentuk', 'done' => $stepDone >= 2],
                            ['label' => 'Dosen Aktif',  'done' => $stepDone >= 3],
                            ['label' => 'Selesai',      'done' => $stepDone >= 4],
                        ];
                        ?>
                        <article class="active-comp-card"
                                 data-id="<?= $cid ?>"
                                 data-title="<?= htmlspecialchars($ac['title'], ENT_QUOTES) ?>"
                                 data-org="<?= htmlspecialchars($ac['organizer'], ENT_QUOTES) ?>">
                            <div class="ac-top-row">
                                <span class="pill <?= $pillCls ?>"><?= $pillTxt ?></span>
                                <div class="ac-more-wrap">
                                    <button class="icon-button sm" type="button"
                                            onclick="toggleMenu(event,'<?= $menuId ?>')"
                                            aria-label="Opsi">
                                        <?= icon_svg('more-horizontal', 'more-icon') ?>
                                    </button>
                                    <div class="dropdown-menu" id="<?= $menuId ?>">
                                        <a href="competitions.php?action=detail&id=<?= $cid ?>">Lihat Detail</a>
                                        <a href="teams.php">Lihat Tim</a>
                                    </div>
                                </div>
                            </div>
                            <h3 class="ac-title"><?= htmlspecialchars($ac['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                            <p class="ac-cat">
                                <?= htmlspecialchars(ucfirst($ac['category']), ENT_QUOTES, 'UTF-8') ?>
                                · <?= htmlspecialchars(ucfirst($ac['level']), ENT_QUOTES, 'UTF-8') ?>
                            </p>
                            <div class="ac-dates">
                                <?= icon_svg('calendar', 'ac-date-icon') ?>
                                Deadline: <strong><?= fmtDate($ac['registration_deadline']) ?></strong>
                            </div>

                            <!-- ── Competition Progress Steps ── -->
                            <div class="comp-progress">
                                <p class="comp-progress-label">Progress Kompetisi</p>
                                <div class="comp-steps">
                                    <?php foreach ($steps as $si => $step):
                                        $isActive = !$step['done'] && ($si === 0 || $steps[$si - 1]['done']);
                                        $cls = $step['done'] ? 'done' : ($isActive ? 'active' : '');
                                    ?>
                                    <div class="comp-step <?= $cls ?>" title="<?= htmlspecialchars($step['label']) ?>">
                                        <div class="comp-step-dot">
                                            <?php if ($step['done']): ?>
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                                            <?php elseif ($isActive): ?>
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4" fill="#1f73c9" stroke="none"/></svg>
                                            <?php endif; ?>
                                        </div>
                                        <span class="comp-step-name"><?= htmlspecialchars($step['label']) ?></span>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <!-- ══ SECTION: Semua Lomba ══ -->
        <section class="comp-section" id="sectionAll">
            <div class="comp-section-title">
                <?= icon_svg("play-circle", "section-icon") ?>
                <?= htmlspecialchars($sectionTitle, ENT_QUOTES, "UTF-8") ?>
                <?php if (!empty($displayCompetitions)): ?>
                    <span class="comp-count-badge"><?= count(
                        $displayCompetitions,
                    ) ?></span>
                <?php endif; ?>
            </div>

            <?php if (empty($displayCompetitions)): ?>
                <div class="comp-empty-state">
                    <p><?= $activeTab === "disimpan"
                        ? "Belum ada kompetisi yang kamu simpan."
                        : "Belum ada kompetisi yang tersedia untuk filter ini." ?></p>
                </div>
            <?php else: ?>
                <div class="competition-grid comp-card-grid" id="allGrid">
                    <?php foreach ($displayCompetitions as $comp):

                        $cid = (int) $comp["id"];
                        $isReg = isset($registeredIds[$cid]);
                        $isBookmarked = isset($bookmarkedIds[$cid]);
                        $regStat = $isReg ? $registeredIds[$cid] : null;
                        $closed = isDeadlinePassed(
                            $comp["registration_deadline"],
                        );
                        $catLower = strtolower($comp["category"] ?? "");
                        $pillCss = categoryPillClass($catLower);
                        $stripeCss = stripeClass($catLower);
                        $catLabel = htmlspecialchars(
                            strtoupper($comp["category"] ?? "UMUM"),
                            ENT_QUOTES,
                            "UTF-8",
                        );
                        $statusData = $closed ? "ditutup" : "terbuka";
                        $levelData = strtolower($comp["level"] ?? "");
                        ?>
                        <article class="competition-card filterable"
                                 data-kategori="<?= $catLower ?>"
                                 data-tingkat="<?= htmlspecialchars(
                                     $levelData,
                                     ENT_QUOTES,
                                 ) ?>"
                                 data-status="<?= $statusData ?>"
                                 data-bookmarked="<?= $isBookmarked
                                     ? "1"
                                     : "0" ?>"
                                 data-title="<?= htmlspecialchars(
                                     $comp["title"],
                                     ENT_QUOTES,
                                 ) ?>"
                                 data-org="<?= htmlspecialchars(
                                     $comp["organizer"],
                                     ENT_QUOTES,
                                 ) ?>">
                            <div class="card-stripe <?= $stripeCss ?>"></div>
                            <div class="card-body-inner">
                                <div class="card-top-row">
                                    <span class="category-pill <?= $pillCss ?>"><?= $catLabel ?></span>
                                    <!-- Bookmark (client-side toggle, proses terpisah) -->
                                    <button class="icon-button sm bookmark-btn<?= $isBookmarked
                                        ? " saved"
                                        : "" ?>" type="button"
                                            data-id="<?= $cid ?>"
                                            data-bookmarked="<?= $isBookmarked
                                                ? "1"
                                                : "0" ?>"
                                            onclick="toggleBookmark(this)"
                                            aria-label="<?= $isBookmarked
                                                ? "Hapus bookmark"
                                                : "Simpan bookmark" ?>"
                                            title="<?= $isBookmarked
                                                ? "Hapus bookmark"
                                                : "Simpan bookmark" ?>">
                                        <?= icon_svg(
                                            "bookmark",
                                            "bookmark-icon",
                                        ) ?>
                                    </button>
                                </div>

                                <h3><?= htmlspecialchars(
                                    $comp["title"],
                                    ENT_QUOTES,
                                    "UTF-8",
                                ) ?></h3>
                                <p class="card-org">
                                    Penyelenggara: <?= htmlspecialchars(
                                        $comp["organizer"],
                                        ENT_QUOTES,
                                        "UTF-8",
                                    ) ?>
                                </p>
                                <div class="card-meta">
                                    <span>
                                        <?= icon_svg("calendar", "meta-icon") ?>
                                        <?= fmtDate(
                                            $comp["registration_deadline"],
                                        ) ?>
                                    </span>
                                    <?php if ($comp["level"]): ?>
                                        <span>
                                            <?= icon_svg(
                                                "trophy",
                                                "meta-icon",
                                            ) ?>
                                            <?= htmlspecialchars(
                                                ucfirst($comp["level"]),
                                                ENT_QUOTES,
                                                "UTF-8",
                                            ) ?>
                                        </span>
                                    <?php endif; ?>
                                </div>

                                <!-- ── TOMBOL DAFTAR ─────────────────────────────────── -->
                                <?php if ($isReg): ?>
                                    <!-- Sudah terdaftar → tampilkan status, tidak bisa klik lagi -->
                                    <span class="btn btn-registered block" aria-disabled="true">
                                        <?= icon_svg("check", "btn-reg-icon") ?>
                                        <?php echo match ($regStat) {
                                            "registered" => "Sudah Terdaftar",
                                            "confirmed" => "Dikonfirmasi ✓",
                                            "withdrawn" => "Mengundurkan Diri",
                                            default => "Terdaftar",
                                        }; ?>
                                    </span>
                                <?php elseif ($closed): ?>
                                    <!-- Deadline lewat → tombol nonaktif -->
                                    <span class="btn btn-outline block btn-closed" aria-disabled="true">
                                        Pendaftaran Ditutup
                                    </span>
                                <?php else: ?>
                                    <!-- Belum terdaftar + masih terbuka → form POST -->
                                    <form method="post"
                                          action="../process/competition_register.php"
                                          class="daftar-form">
                                        <input type="hidden" name="competition_id" value="<?= $cid ?>">
                                        <button type="submit"
                                                class="btn btn-outline block"
                                                onclick="return confirm('Daftarkan diri ke \'<?= htmlspecialchars(
                                                    addslashes($comp["title"]),
                                                ) ?>\'?')">
                                            Daftar Sekarang
                                        </button>
                                    </form>
                                <?php endif; ?>

                            </div><!-- /card-body-inner -->
                        </article>
                    <?php
                    endforeach; ?>
                </div><!-- /allGrid -->
            <?php endif; ?>
        </section>

    </main><!-- /content -->

</div><!-- /dashboard-shell -->

<!-- ═══════════════ TOAST ═══════════════ -->
<?php if ($toast_status && $toast_msg): ?>
    <div id="compToast" class="comp-toast comp-toast--<?= $toast_status ?>">
        <div class="comp-toast__icon">
            <?php if ($toast_status === "success"): ?>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
                     stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"/>
                    <polyline points="9 12 11 14 15 10"/>
                </svg>
            <?php else: ?>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
                     stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"/>
                    <line x1="12" y1="8" x2="12" y2="12"/>
                    <line x1="12" y1="16" x2="12.01" y2="16"/>
                </svg>
            <?php endif; ?>
        </div>
        <div class="comp-toast__body">
            <p class="comp-toast__title">
                <?= $toast_status === "success"
                    ? "Pendaftaran Berhasil!"
                    : "Gagal Mendaftar" ?>
            </p>
            <p class="comp-toast__msg"><?= $toast_msg ?></p>
        </div>
        <button class="comp-toast__close" onclick="dismissToast()" aria-label="Tutup">×</button>
    </div>
<?php endif; ?>

<script>
const currentCompetitionTab = <?= json_encode($activeTab) ?>;

/* ── Dropdown "more" ── */
function toggleMenu(e, id) {
    e.stopPropagation();
    document.querySelectorAll('.dropdown-menu.open').forEach(m => {
        if (m.id !== id) m.classList.remove('open');
    });
    document.getElementById(id).classList.toggle('open');
}
document.addEventListener('click', () => {
    document.querySelectorAll('.dropdown-menu.open').forEach(m => m.classList.remove('open'));
});

/* ── View toggle grid/list ── */
function setView(mode) {
    const grid = document.getElementById('allGrid');
    if (!grid) return;
    document.getElementById('btnGrid').classList.toggle('active', mode === 'grid');
    document.getElementById('btnList').classList.toggle('active', mode === 'list');
    grid.classList.toggle('list-view', mode === 'list');
}

/* ── Bookmark toggle via AJAX ── */
async function toggleBookmark(btn) {
    const competitionId = Number(btn.dataset.id || 0);
    if (!competitionId || btn.dataset.loading === '1') return;

    const wasBookmarked = btn.dataset.bookmarked === '1';
    btn.dataset.loading = '1';
    btn.disabled = true;

    try {
        const response = await fetch('../process/bookmark.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                competition_id: competitionId,
                action: 'toggle'
            })
        });

        const data = await response.json();
        if (!response.ok || !data.success) {
            throw new Error(data.message || 'Bookmark gagal diperbarui.');
        }

        setBookmarkState(btn, Boolean(data.bookmarked));

        if (currentCompetitionTab === 'disimpan' && !data.bookmarked) {
            const card = btn.closest('.competition-card');
            if (card) {
                card.remove();
                showEmptySavedStateIfNeeded();
            }
        }
    } catch (error) {
        setBookmarkState(btn, wasBookmarked);
        alert(error.message || 'Bookmark gagal diperbarui.');
    } finally {
        btn.dataset.loading = '0';
        btn.disabled = false;
    }
}

function setBookmarkState(btn, bookmarked) {
    btn.classList.toggle('saved', bookmarked);
    btn.dataset.bookmarked = bookmarked ? '1' : '0';
    btn.setAttribute('aria-label', bookmarked ? 'Hapus bookmark' : 'Simpan bookmark');
    btn.setAttribute('title', bookmarked ? 'Hapus bookmark' : 'Simpan bookmark');

    const card = btn.closest('.competition-card');
    if (card) {
        card.dataset.bookmarked = bookmarked ? '1' : '0';
    }
}

function showEmptySavedStateIfNeeded() {
    const grid = document.getElementById('allGrid');
    if (!grid || grid.querySelector('.competition-card')) return;

    const section = document.getElementById('sectionAll');
    grid.remove();

    const empty = document.createElement('div');
    empty.className = 'comp-empty-state';
    empty.innerHTML = '<p>Belum ada kompetisi yang kamu simpan.</p>';
    section.appendChild(empty);

    const badge = section.querySelector('.comp-count-badge');
    if (badge) badge.remove();
}

/* ── Client-side filter ── */
function filterCards(val) {
    const q   = (document.getElementById('filterInput').value || '').toLowerCase();
    const kat = document.getElementById('selKategori').value;
    const tkt = document.getElementById('selTingkat').value;
    const sts = document.getElementById('selStatus').value;

    document.querySelectorAll('.filterable').forEach(card => {
        const title  = (card.dataset.title || '').toLowerCase();
        const org    = (card.dataset.org   || '').toLowerCase();
        const matchQ = !q   || title.includes(q) || org.includes(q);
        const matchK = !kat || card.dataset.kategori === kat;
        const matchT = !tkt || card.dataset.tingkat  === tkt;
        const matchS = !sts || card.dataset.status   === sts;
        card.style.display = (matchQ && matchK && matchT && matchS) ? '' : 'none';
    });
}

/* ── Tab aktif dari URL ── */
(function () {
    const tab = new URLSearchParams(location.search).get('tab') || 'semua';
    document.querySelectorAll('.comp-tab').forEach(t => {
        t.classList.toggle('active', t.href.includes('tab=' + tab));
    });
})();

/* ── Toast auto-dismiss ── */
(function () {
    const toast = document.getElementById('compToast');
    if (!toast) return;
    requestAnimationFrame(() => toast.classList.add('show'));
    setTimeout(() => {
        toast.classList.remove('show');
        toast.addEventListener('transitionend', () => toast.remove(), { once: true });
    }, 5000);
})();

function dismissToast() {
    const t = document.getElementById('compToast');
    if (!t) return;
    t.classList.remove('show');
    t.addEventListener('transitionend', () => t.remove(), { once: true });
}
</script>
</body>
</html>
