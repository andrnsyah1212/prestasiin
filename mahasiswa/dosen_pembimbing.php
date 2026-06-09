<?php
include "../config/auth_mahasiswa.php"; // session_start + guard role='student'
include "../config/koneksi.php"; // $conn (MySQLi)
include "../components/icons.php";

$user = $_SESSION["user"];
$user_id = (int) $user["id"];

// ── Inisial avatar ───────────────────────────────────────────────
$rawName = $user["name"] ?? "Mahasiswa";
$name = htmlspecialchars($rawName, ENT_QUOTES, "UTF-8");
$nim = htmlspecialchars($user["nim"] ?? "-", ENT_QUOTES, "UTF-8");
$major = htmlspecialchars($user["major"] ?? "Informatika", ENT_QUOTES, "UTF-8");
$nameParts = preg_split("/\s+/", trim($rawName));
$initials = "";
foreach ($nameParts as $part) {
    $initials .= strtoupper(substr($part, 0, 1));
    if (strlen($initials) >= 2) {
        break;
    }
}
$initials = $initials ?: "M";

// ── Filter & search dari GET ──────────────────────────────────────
$search = trim($_GET["q"] ?? "");
$filterProdi = trim($_GET["prodi"] ?? "");
// (keahlian & ketersediaan filter dipertahankan tapi tidak dipakai di query sederhana)

// ── Ambil daftar dosen dari tabel users (role=lecturer) ──────────
$lecturers = [];
$where = ["role = 'lecturer'"];
$params = [];
$types = "";

if ($search !== "") {
    $where[] = "(name LIKE ? OR major LIKE ?)";
    $like = "%{$search}%";
    $params[] = $like;
    $params[] = $like;
    $types .= "ss";
}
if ($filterProdi !== "") {
    $where[] = "major = ?";
    $params[] = $filterProdi;
    $types .= "s";
}

$whereSQL = implode(" AND ", $where);
$sql = "
    SELECT
        id   AS lecturer_id,
        id   AS user_id,
        name AS full_name,
        ''   AS title,
        major AS department,
        ''   AS faculty,
        major AS specialization,
        NULL AS photo_url,
        1    AS is_available,
        0    AS total_students,
        0    AS total_competitions,
        0.0  AS rating
    FROM users
    WHERE {$whereSQL}
    ORDER BY name ASC
    LIMIT 50
";

$stmt = $conn->prepare($sql);
if ($types && $params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $row["expertise"] = []; // tidak ada tabel expertise, array kosong
    $lecturers[] = $row;
}
$stmt->close();

// ── Riwayat pengajuan bimbingan milik mahasiswa ini ─────────────
$riwayatPengajuan = [];
$rq = $conn->prepare("
    SELECT
        mr.id,
        mr.message,
        mr.status,
        mr.created_at,
        u.name  AS lecturer_name,
        u.major AS lecturer_dept
    FROM mentoring_requests mr
    JOIN users u ON u.id = mr.lecturer_id
    WHERE mr.student_id = ?
    ORDER BY mr.created_at DESC
    LIMIT 50
");
$rq->bind_param("i", $user_id);
$rq->execute();
$rqRes = $rq->get_result();
while ($row = $rqRes->fetch_assoc()) {
    // Ekstrak nama lomba dari prefix "[Lomba: ...]"
    $msgRaw = $row["message"];
    $competition_name_extracted = "";
    $messageBody = $msgRaw;
    if (preg_match('/^\[Lomba:\s*(.+?)\]\n?/s', $msgRaw, $m)) {
        $competition_name_extracted = trim($m[1]);
        $messageBody = trim(substr($msgRaw, strlen($m[0])));
    }
    $row["competition_name_display"] = $competition_name_extracted;
    $row["message_body"] = $messageBody;
    $riwayatPengajuan[] = $row;
}
$rq->close();

// ── Dosen yang SUDAH pernah dihubungi (skip jika tabel tidak ada) ─
$contacted = [];

// ── Notif unread ─────────────────────────────────────────────────
$notif_unread = 0;
$nq = $conn->prepare(
    "SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0",
);
$nq->bind_param("i", $user_id);
$nq->execute();
$nq->bind_result($notif_unread);
$nq->fetch();
$nq->close();

// ── Daftar Program Studi (statis) ────────────────────────────────
$prodiList = [
    "Teknik Elektronika",
    "Teknik Informatika",
    "Teknik Elektro Industri",
    "Teknik Telekomunikasi",
    "Teknologi Rekayasa Internet",
    "Teknologi Rekayasa Multimedia",
    "Sains Data Terapan",
    "Sistem Pembangkit Energi",
    "Teknik Mekatronika",
    "Teknologi Multimedia Broadcasting",
    "Teknologi Game",
    "Teknik Komputer",
];

// (skillList tidak digunakan)
$skillList = [];

// ── Toast dari redirect ───────────────────────────────────────────
$toast_status = "";
$toast_msg = "";
if (!empty($_GET["status"]) && !empty($_GET["msg"])) {
    $toast_status = in_array($_GET["status"], ["success", "error"], true)
        ? $_GET["status"]
        : "";
    $toast_msg = htmlspecialchars(strip_tags($_GET["msg"]));
}

// ── Helper: status badge ──────────────────────────────────────────
function statusBadge(string $s): string
{
    return match ($s) {
        "pending" => '<span class="status-badge pending">DIAJUKAN</span>',
        "accepted" => '<span class="status-badge accepted">AKTIF</span>',
        "rejected" => '<span class="status-badge rejected">DITOLAK</span>',
        "cancelled" => '<span class="status-badge cancelled">DIBATALKAN</span>',
        default => "",
    };
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dosen Pembimbing – PrestasiIn</title>
    <link rel="stylesheet" href="../assets/css/dashboard_mahasiswa.css">
    <link rel="stylesheet" href="../assets/css/dosen_pembimbing.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        /* ── Request Step Timeline ── */
        .req-steps {
            display: flex;
            align-items: center;
            margin-top: 14px;
            padding-top: 12px;
            border-top: 1px solid #f1f5f9;
            gap: 0;
        }
        .req-step {
            display: flex;
            flex-direction: column;
            align-items: center;
            flex: 1;
            position: relative;
        }
        .req-step:not(:last-child)::after {
            content: '';
            position: absolute;
            top: 10px;
            left: calc(50% + 10px);
            right: calc(-50% + 10px);
            height: 2px;
            background: #e5e7eb;
            z-index: 0;
        }
        .req-step.done:not(:last-child)::after,
        .req-step.active:not(:last-child)::after { background: #1f73c9; }
        .req-step.rejected:not(:last-child)::after { background: #ef4444; }
        .req-step-dot {
            width: 20px; height: 20px;
            border-radius: 50%;
            border: 2px solid #e5e7eb;
            background: #e5e7eb;
            display: grid; place-items: center;
            position: relative; z-index: 1;
            flex-shrink: 0;
        }
        .req-step.done    .req-step-dot { background: #1f73c9; border-color: #1f73c9; }
        .req-step.active  .req-step-dot { background: #fff; border-color: #1f73c9; box-shadow: 0 0 0 3px rgba(31,115,201,.15); }
        .req-step.rejected .req-step-dot { background: #ef4444; border-color: #ef4444; }
        .req-step-dot svg { width: 10px; height: 10px; color: #fff; stroke-width: 3; }
        .req-step.active .req-step-dot svg { color: #1f73c9; }
        .req-step-label {
            font-size: 10px; font-weight: 700;
            color: #9ca3af; margin-top: 4px;
            text-align: center; white-space: nowrap;
        }
        .req-step.done .req-step-label    { color: #1f73c9; }
        .req-step.active .req-step-label  { color: #1f73c9; }
        .req-step.rejected .req-step-label { color: #ef4444; }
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
                <a class="menu-item" href="teams.php">
                    <?= icon_svg("users", "menu-icon") ?> Teams
                </a>
                <a class="menu-item" href="achievements.php">
                    <?= icon_svg("medal", "menu-icon") ?> Achievements
                </a>
                <a class="menu-item active" href="dosen_pembimbing.php">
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
        <main class="content dp-content">

            <!-- Topbar -->
            <header class="topbar">
                <h1>
                    <a href="dashboard_mahasiswa.php" class="breadcrumb-link">Mahasiswa</a>
                    <span class="breadcrumb-sep">›</span>
                    Dosen Pembimbing
                </h1>
                <div class="top-actions">
                    <button class="icon-button" type="button" aria-label="Cari">
                        <?= icon_svg("search") ?>
                    </button>
                    <a class="icon-button has-badge" href="notifications.php" aria-label="Notifikasi">
                        <?= icon_svg("bell") ?>
                        <?php if ($notif_unread > 0): ?>
                            <span class="badge-dot"><?= $notif_unread ?></span>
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

            <!-- Page Header -->
            <div class="dp-page-header">
                <div>
                    <h2 class="dp-title">Cari Dosen Pembimbing</h2>
                    <p class="dp-subtitle">Temukan dosen yang sesuai dengan bidang lomba kamu</p>
                </div>
            </div>

            <!-- Search & Filter Bar -->
            <form class="dp-filter-bar" method="get" action="dosen_pembimbing.php">

                <!-- Cari Nama Dosen -->
                <div class="dp-filter-group">
                    <label class="dp-filter-label">Cari Dosen</label>
                    <div class="dp-search-wrap">
                        <svg class="dp-search-icon" xmlns="http://www.w3.org/2000/svg" width="15" height="15"
                            viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                            stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                        </svg>
                        <input class="dp-search-input" type="text" name="q"
                            placeholder="Nama dosen atau bidang keahlian..."
                            value="<?= htmlspecialchars($search) ?>">
                    </div>
                </div>

                <!-- Program Studi -->
                <div class="dp-filter-group">
                    <label class="dp-filter-label" for="filterProdi">Program Studi</label>
                    <div class="dp-select-wrap">
                        <select class="dp-select-styled" id="filterProdi" name="prodi">
                            <option value="">Pilih Program Studi</option>
                            <?php foreach ($prodiList as $p): ?>
                                <option value="<?= htmlspecialchars($p) ?>"
                                    <?= $filterProdi === $p
                                        ? "selected"
                                        : "" ?>>
                                    <?= htmlspecialchars($p) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <svg class="dp-select-chevron" viewBox="0 0 24 24" fill="none"
                             stroke="currentColor" stroke-width="2.5" stroke-linecap="round">
                            <polyline points="6 9 12 15 18 9"/>
                        </svg>
                    </div>
                </div>

                <!-- Tombol Filter + Reset -->
                <div class="dp-filter-group dp-filter-actions">
                    <label class="dp-filter-label">&nbsp;</label>
                    <div class="dp-action-row">
                        <button class="dp-filter-btn" type="submit">
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24"
                                fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round">
                                <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                            </svg>
                            Cari
                        </button>
                        <?php if ($search || $filterProdi): ?>
                        <a href="dosen_pembimbing.php" class="dp-reset-btn">
                            <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24"
                                fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round">
                                <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                            </svg>
                            Reset
                        </a>
                        <?php endif; ?>
                    </div>
                </div>

            </form>


            <!-- Dosen yang Sudah Dihubungi -->
            <?php if ($contacted): ?>
                <section class="dp-section">
                    <h3 class="dp-section-title">📌 Dosen yang Sudah Dihubungi</h3>
                    <div class="dp-contacted-list">
                        <?php foreach ($contacted as $c): ?>
                            <a class="dp-contacted-card" href="dosen_pembimbing.php?view=<?= $c[
                                "lecturer_id"
                            ] ?>">
                                <div class="dp-contacted-photo">
                                    <?php if ($c["photo_url"]): ?>
                                        <img src="<?= htmlspecialchars(
                                            $c["photo_url"],
                                        ) ?>" alt="">
                                    <?php else: ?>
                                        <span
                                            class="dp-photo-placeholder"><?= strtoupper(
                                                substr(
                                                    $c["display_name"],
                                                    0,
                                                    2,
                                                ),
                                            ) ?></span>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <p class="dp-contacted-name"><?= htmlspecialchars(
                                        $c["display_name"],
                                    ) ?></p>
                                    <?= statusBadge($c["status"]) ?>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>

            <!-- Daftar Semua Dosen -->
            <section class="dp-section">
                <h3 class="dp-section-title">Daftar Semua Dosen</h3>

                <?php if (empty($lecturers)): ?>
                    <div class="dp-empty">
                        <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none"
                            stroke="#cbd5e1" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="11" cy="11" r="8" />
                            <line x1="21" y1="21" x2="16.65" y2="16.65" />
                        </svg>
                        <p>Tidak ada dosen yang sesuai dengan filter.</p>
                        <a href="dosen_pembimbing.php" class="btn-reset">Reset filter</a>
                    </div>
                <?php
                    // Cek apakah mahasiswa sudah pernah mengajukan ke dosen ini
                    // Cek apakah mahasiswa sudah pernah mengajukan ke dosen ini
                    // Cek apakah mahasiswa sudah pernah mengajukan ke dosen ini
                    // Cek apakah mahasiswa sudah pernah mengajukan ke dosen ini
                    // Cek apakah mahasiswa sudah pernah mengajukan ke dosen ini
                    // Cek apakah mahasiswa sudah pernah mengajukan ke dosen ini
                    // Cek apakah mahasiswa sudah pernah mengajukan ke dosen ini
                    // Cek apakah mahasiswa sudah pernah mengajukan ke dosen ini
                    else: ?>
                    <div class="dp-grid">
                        <?php foreach ($lecturers as $lec):

                            $displayName = trim(
                                $lec["title"] . " " . $lec["full_name"],
                            );
                            $initLec = strtoupper(
                                substr(
                                    preg_replace(
                                        "/^(Dr\.|Prof\.) /i",
                                        "",
                                        $displayName,
                                    ),
                                    0,
                                    2,
                                ),
                            );
                            $isAvail = (bool) $lec["is_available"];
                            $alreadySent = isset(
                                $contacted[$lec["lecturer_id"]],
                            );
                            $reqStatus = $alreadySent
                                ? $contacted[$lec["lecturer_id"]]["status"]
                                : null;
                            ?>
                            <article class="dp-card">
                                <!-- Status badge kanan atas -->
                                <span class="dp-avail-badge <?= $isAvail
                                    ? "available"
                                    : "full" ?>">
                                    <?= $isAvail ? "TERSEDIA" : "PENUH" ?>
                                </span>

                                <!-- Foto / Avatar -->
                                <div class="dp-card-photo">
                                    <?php if (!empty($lec["photo_url"])): ?>
                                        <img src="<?= htmlspecialchars(
                                            $lec["photo_url"],
                                        ) ?>"
                                            alt="Foto <?= htmlspecialchars(
                                                $displayName,
                                            ) ?>">
                                        <?php if ($isAvail): ?>
                                            <span class="dp-online-dot"></span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="dp-photo-placeholder lg"><?= $initLec ?></span>
                                        <?php if ($isAvail): ?>
                                            <span class="dp-online-dot"></span>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>

                                <!-- Info dosen -->
                                <h4 class="dp-card-name"><?= htmlspecialchars(
                                    $displayName,
                                ) ?></h4>
                                <p class="dp-card-role"><?= htmlspecialchars(
                                    $lec["specialization"],
                                ) ?></p>

                                <!-- Tag keahlian -->
                                <?php if (!empty($lec["expertise"])): ?>
                                    <div class="dp-tags">
                                        <?php foreach (
                                            array_slice($lec["expertise"], 0, 3)
                                            as $tag
                                        ): ?>
                                            <span class="dp-tag"><?= htmlspecialchars(
                                                $tag,
                                            ) ?></span>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>

                                <!-- Statistik -->
                                <div class="dp-stats">
                                    <div class="dp-stat">
                                        <span class="dp-stat-label">Mahasiswa</span>
                                        <strong><?= $lec[
                                            "total_students"
                                        ] ?></strong>
                                    </div>
                                    <div class="dp-stat-divider"></div>
                                    <div class="dp-stat">
                                        <span class="dp-stat-label">Lomba</span>
                                        <strong><?= $lec[
                                            "total_competitions"
                                        ] ?></strong>
                                    </div>
                                    <div class="dp-stat-divider"></div>
                                    <div class="dp-stat">
                                        <span class="dp-stat-label">Rating</span>
                                        <strong><?= number_format(
                                            $lec["rating"],
                                            1,
                                        ) ?></strong>
                                    </div>
                                </div>

                                <!-- Aksi -->
                                <div class="dp-card-actions">
                                    <button class="dp-btn-outline" onclick="openProfileModal(<?= $lec[
                                        "lecturer_id"
                                    ] ?>)"
                                        type="button">
                                        Lihat Profil
                                    </button>

                                    <?php if (
                                        $alreadySent &&
                                        $reqStatus === "accepted"
                                    ): ?>
                                        <span class="dp-btn-primary disabled">Aktif ✓</span>
                                    <?php elseif (
                                        $alreadySent &&
                                        $reqStatus === "pending"
                                    ): ?>
                                        <button class="dp-btn-primary pending" type="button" disabled>
                                            Menunggu...
                                        </button>
                                    <?php elseif (!$isAvail): ?>
                                        <button class="dp-btn-primary" type="button" disabled>Penuh</button>
                                    <?php else: ?>
                                        <button class="dp-btn-primary"
                                            onclick="openAjukanModal(<?= $lec[
                                                "lecturer_id"
                                            ] ?>, '<?= htmlspecialchars(
    addslashes($displayName),
) ?>')"
                                            type="button">
                                            Ajukan Bimbingan
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php
                        endforeach; ?>
                    </div>
                <?php endif; ?>

                <!-- Load More -->
                <?php if (count($lecturers) >= 50): ?>
                    <div class="dp-load-more">
                        <a href="dosen_pembimbing.php?<?= http_build_query(
                            array_merge($_GET, ["offset" => 50]),
                        ) ?>"
                            class="dp-btn-outline load-more-btn">
                            Lihat Semua Dosen
                        </a>
                    </div>
                <?php endif; ?>
            </section>

            <!-- ═══════════════════════════════════════════════════
                 SECTION: Riwayat Pengajuan Saya
            ════════════════════════════════════════════════════ -->
            <section class="dp-section dp-riwayat-section" id="riwayatPengajuan">
                <div class="dp-riwayat-header">
                    <div>
                        <h3 class="dp-section-title">📋 Riwayat Pengajuan Saya</h3>
                        <p class="dp-riwayat-subtitle">Semua pengajuan bimbingan yang pernah kamu kirim</p>
                    </div>
                    <?php if (!empty($riwayatPengajuan)): ?>
                        <span class="dp-riwayat-count"><?= count(
                            $riwayatPengajuan,
                        ) ?> pengajuan</span>
                    <?php endif; ?>
                </div>

                <?php if (empty($riwayatPengajuan)): ?>

                    <div class="dp-empty">
                        <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24"
                             fill="none" stroke="#cbd5e1" stroke-width="1.5"
                             stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 19.5V6a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v13.5"/>
                            <path d="M8 8h8"/><path d="M8 12h5"/><path d="M3 20h18"/>
                        </svg>
                        <p>Kamu belum pernah mengajukan bimbingan.</p>
                        <p style="font-size:12px;color:#94a3b8;margin-top:4px;">
                            Gunakan tombol <strong>Ajukan Bimbingan</strong> pada kartu dosen di atas.
                        </p>
                    </div>

                <?php else: ?>

                    <div class="dp-riwayat-list">
                        <?php foreach ($riwayatPengajuan as $req):

                            $lecInit = strtoupper(
                                substr($req["lecturer_name"] ?? "D", 0, 2),
                            );
                            $tglAjuan = date(
                                "d M Y, H:i",
                                strtotime($req["created_at"]),
                            );
                            $compName = $req["competition_name_display"];
                            $msgBody = $req["message_body"];
                            $status = $req["status"];
                            ?>
                            <div class="dp-riwayat-card riwayat-<?= htmlspecialchars(
                                $status,
                            ) ?>"
                                 id="req-<?= $req["id"] ?>">

                                <!-- Kiri: avatar dosen -->
                                <div class="dp-riwayat-avatar">
                                    <?= strtoupper(
                                        substr(
                                            $req["lecturer_name"] ?? "D",
                                            0,
                                            2,
                                        ),
                                    ) ?>
                                </div>

                                <!-- Tengah: info -->
                                <div class="dp-riwayat-body">

                                    <div class="dp-riwayat-row-top">
                                        <div>
                                            <h4 class="dp-riwayat-lecturer">
                                                <?= htmlspecialchars(
                                                    $req["lecturer_name"],
                                                    ENT_QUOTES,
                                                    "UTF-8",
                                                ) ?>
                                            </h4>
                                            <?php if ($req["lecturer_dept"]): ?>
                                                <p class="dp-riwayat-dept">
                                                    <?= htmlspecialchars(
                                                        $req["lecturer_dept"],
                                                        ENT_QUOTES,
                                                        "UTF-8",
                                                    ) ?>
                                                </p>
                                            <?php endif; ?>
                                        </div>
                                        <?= statusBadge($status) ?>
                                    </div>

                                    <!-- Nama lomba -->
                                    <?php if ($compName): ?>
                                        <p class="dp-riwayat-comp">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13"
                                                 viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                                 stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                                                 aria-hidden="true">
                                                <path d="M8 21h8"/><path d="M12 17v4"/>
                                                <path d="M7 4h10v5a5 5 0 0 1-10 0V4Z"/>
                                                <path d="M5 5H3v2a4 4 0 0 0 4 4"/>
                                                <path d="M19 5h2v2a4 4 0 0 1-4 4"/>
                                            </svg>
                                            <?= htmlspecialchars(
                                                $compName,
                                                ENT_QUOTES,
                                                "UTF-8",
                                            ) ?>
                                        </p>
                                    <?php endif; ?>

                                    <!-- Pesan (collapsible) -->
                                    <?php if ($msgBody): ?>
                                        <p class="dp-riwayat-msg" id="msg-<?= $req[
                                            "id"
                                        ] ?>">
                                            <?= htmlspecialchars(
                                                $msgBody,
                                                ENT_QUOTES,
                                                "UTF-8",
                                            ) ?>
                                        </p>
                                        <?php if (mb_strlen($msgBody) > 120): ?>
                                            <button class="dp-riwayat-toggle"
                                                    type="button"
                                                    onclick="toggleMsg(<?= $req[
                                                        "id"
                                                    ] ?>, this)"
                                                    aria-expanded="false">
                                                Lihat selengkapnya
                                            </button>
                                        <?php endif; ?>
                                    <?php endif; ?>

                                    <!-- Tanggal + aksi + step tracker -->
                                    <div class="dp-riwayat-footer">
                                        <time class="dp-riwayat-date"
                                              datetime="<?= htmlspecialchars(
                                                  $req["created_at"],
                                              ) ?>"
                                              title="<?= htmlspecialchars(
                                                  $tglAjuan,
                                              ) ?>">
                                            <?= $tglAjuan ?>
                                        </time>

                                        <!-- Tombol Batalkan (hanya saat pending) -->
                                        <?php if ($status === "pending"): ?>
                                            <form method="post"
                                                  action="../process/bimbingan_process.php"
                                                  class="dp-cancel-form"
                                                  onsubmit="return confirm('Yakin ingin membatalkan pengajuan ini?')">
                                                <input type="hidden" name="action" value="cancel">
                                                <input type="hidden" name="request_id" value="<?= $req[
                                                    "id"
                                                ] ?>">
                                                <button type="submit" class="dp-riwayat-cancel">
                                                    Batalkan
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>

                                    <!-- ── Request Step Timeline ── -->
                                    <?php
                                        // Step states: done, active, rejected, ''
                                        $s1 = 'done'; // Diajukan selalu done
                                        $s2 = match($status) {
                                            'pending'   => 'active',
                                            'accepted'  => 'done',
                                            'rejected'  => 'done',
                                            'cancelled' => 'done',
                                            default     => ''
                                        };
                                        $s3 = match($status) {
                                            'accepted'  => 'done',
                                            'rejected'  => 'rejected',
                                            'cancelled' => 'rejected',
                                            default     => ''
                                        };
                                        $l3 = match($status) {
                                            'accepted'  => 'Disetujui',
                                            'rejected'  => 'Ditolak',
                                            'cancelled' => 'Dibatalkan',
                                            default     => 'Diputuskan'
                                        };
                                    ?>
                                    <div class="req-steps">
                                        <div class="req-step done">
                                            <div class="req-step-dot">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                                            </div>
                                            <span class="req-step-label">Diajukan</span>
                                        </div>
                                        <div class="req-step <?= $s2 ?>">
                                            <div class="req-step-dot">
                                                <?php if ($s2 === 'done'): ?>
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                                                <?php elseif ($s2 === 'active'): ?>
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3" fill="#1f73c9" stroke="none"/></svg>
                                                <?php endif; ?>
                                            </div>
                                            <span class="req-step-label">Ditinjau</span>
                                        </div>
                                        <div class="req-step <?= $s3 ?>">
                                            <div class="req-step-dot">
                                                <?php if ($s3 === 'done'): ?>
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                                                <?php elseif ($s3 === 'rejected'): ?>
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                                                <?php endif; ?>
                                            </div>
                                            <span class="req-step-label"><?= htmlspecialchars($l3) ?></span>
                                        </div>
                                    </div>

                                </div><!-- /dp-riwayat-body -->

                            </div><!-- /dp-riwayat-card -->
                        <?php
                        endforeach; ?>
                    </div><!-- /dp-riwayat-list -->

                <?php endif; ?>
            </section><!-- /riwayat -->

        </main>

        <!-- ═══════════════════════════════════
     MODAL: Ajukan Bimbingan
════════════════════════════════════ -->
        <div id="ajukanModal" class="dp-modal-overlay" onclick="closeAjukanOnOverlay(event)" role="dialog"
            aria-modal="true" aria-labelledby="modalTitle">
            <div class="dp-modal-box">
                <div class="dp-modal-header">
                    <h2 id="modalTitle">Ajukan Bimbingan</h2>
                    <button class="dp-modal-close" onclick="closeAjukanModal()" type="button"
                        aria-label="Tutup modal">×</button>
                </div>

                <form class="dp-modal-form" method="post" action="../process/bimbingan_process.php">
                    <input type="hidden" name="action" value="ajukan">
                    <input type="hidden" name="lecturer_id" id="modalLecturerId" value="">

                    <div class="dp-form-group">
                        <label for="modalLecturerName">Dosen Pembimbing</label>
                        <input type="text" id="modalLecturerName" readonly class="dp-input readonly">
                    </div>

                    <div class="dp-form-group">
                        <label for="modalCompetition">Nama Lomba yang Akan Diikuti</label>
                        <input type="text" id="modalCompetition" name="competition_name" class="dp-input"
                            placeholder="Contoh: GEMASTIK XVII – Keamanan Siber" required maxlength="200">
                    </div>

                    <div class="dp-form-group">
                        <label for="modalMessage">Pesan / Motivasi</label>
                        <textarea id="modalMessage" name="message" class="dp-textarea"
                            placeholder="Ceritakan singkat mengapa kamu ingin dibimbing oleh dosen ini dan apa yang ingin kamu capai..."
                            rows="4" required minlength="20" maxlength="1000"></textarea>
                        <small class="dp-form-hint">Minimal 20 karakter · <span id="charCount">0</span>/1000</small>
                    </div>

                    <div class="dp-modal-footer">
                        <button type="button" class="dp-btn-outline" onclick="closeAjukanModal()">Batal</button>
                        <button type="submit" class="dp-btn-primary">Kirim Pengajuan</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ═══════════════════════════════════
     MODAL: Profil Dosen (AJAX)
════════════════════════════════════ -->
        <div id="profileModal" class="dp-modal-overlay" onclick="closeProfileOnOverlay(event)" role="dialog"
            aria-modal="true" aria-labelledby="profileModalTitle">
            <div class="dp-modal-box dp-modal-profile">
                <div class="dp-modal-header">
                    <h2 id="profileModalTitle">Profil Dosen</h2>
                    <button class="dp-modal-close" onclick="closeProfileModal()" type="button"
                        aria-label="Tutup modal">×</button>
                </div>
                <div id="profileModalBody" class="dp-profile-body">
                    <div class="dp-profile-loading">Memuat profil…</div>
                </div>
            </div>
        </div>

    </div><!-- /dashboard-shell -->

    <!-- ═══════════════ TOAST ═══════════════ -->
    <?php if ($toast_status && $toast_msg): ?>
        <div id="dpToast" class="dp-toast dp-toast--<?= $toast_status ?>">
            <div class="dp-toast__icon">
                <?php if ($toast_status === "success"): ?>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"
                        stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10" />
                        <polyline points="9 12 11 14 15 10" />
                    </svg>
                <?php else: ?>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"
                        stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10" />
                        <line x1="12" y1="8" x2="12" y2="12" />
                        <line x1="12" y1="16" x2="12.01" y2="16" />
                    </svg>
                <?php endif; ?>
            </div>
            <div class="dp-toast__body">
                <p class="dp-toast__title"><?= $toast_status === "success"
                    ? "Berhasil!"
                    : "Terjadi Kesalahan" ?></p>
                <p class="dp-toast__msg"><?= $toast_msg ?></p>
            </div>
            <button class="dp-toast__close" onclick="dismissToast()" aria-label="Tutup">×</button>
        </div>
    <?php endif; ?>

    <!-- ═══════════════ SCRIPT ═══════════════ -->
    <script>
        // ── Modal: Ajukan Bimbingan ─────────────────────────────────────
        function openAjukanModal(lecturerId, lecturerName) {
            document.getElementById('modalLecturerId').value = lecturerId;
            document.getElementById('modalLecturerName').value = lecturerName;
            document.getElementById('ajukanModal').classList.add('open');
            document.body.style.overflow = 'hidden';
            setTimeout(() => document.getElementById('modalCompetition').focus(), 100);
        }
        function closeAjukanModal() {
            document.getElementById('ajukanModal').classList.remove('open');
            document.body.style.overflow = '';
        }
        function closeAjukanOnOverlay(e) {
            if (e.target === document.getElementById('ajukanModal')) closeAjukanModal();
        }

        // ── Karakter counter textarea ──────────────────────────────────
        document.getElementById('modalMessage')?.addEventListener('input', function () {
            document.getElementById('charCount').textContent = this.value.length;
        });

        // ── Modal: Profil Dosen (AJAX fetch) ──────────────────────────
        function openProfileModal(lecturerId) {
            const modal = document.getElementById('profileModal');
            const body = document.getElementById('profileModalBody');
            body.innerHTML = '<div class="dp-profile-loading">Memuat profil…</div>';
            modal.classList.add('open');
            document.body.style.overflow = 'hidden';

            fetch(`../api/lecturer_profile.php?id=${lecturerId}`)
                .then(r => r.text())
                .then(html => { body.innerHTML = html; })
                .catch(() => { body.innerHTML = '<p class="dp-profile-error">Gagal memuat profil.</p>'; });
        }
        function closeProfileModal() {
            document.getElementById('profileModal').classList.remove('open');
            document.body.style.overflow = '';
        }
        function closeProfileOnOverlay(e) {
            if (e.target === document.getElementById('profileModal')) closeProfileModal();
        }

        // ── ESC tutup semua modal ────────────────────────────────────────────
        document.addEventListener('keydown', e => {
            if (e.key === 'Escape') { closeAjukanModal(); closeProfileModal(); }
        });

        // ── Riwayat: toggle pesan panjang ───────────────────────────────
        function toggleMsg(id, btn) {
            const p = document.getElementById('msg-' + id);
            if (!p) return;
            const expanded = btn.getAttribute('aria-expanded') === 'true';
            p.classList.toggle('dp-riwayat-msg--expanded', !expanded);
            btn.setAttribute('aria-expanded', String(!expanded));
            btn.textContent = expanded ? 'Lihat selengkapnya' : 'Sembunyikan';
        }

        // ── Toast auto-dismiss ─────────────────────────────────────────
        (function () {
            const toast = document.getElementById('dpToast');
            if (!toast) return;
            requestAnimationFrame(() => toast.classList.add('show'));
            setTimeout(() => {
                toast.classList.remove('show');
                toast.addEventListener('transitionend', () => toast.remove(), { once: true });
            }, 4500);
        })();

        function dismissToast() {
            const t = document.getElementById('dpToast');
            if (!t) return;
            t.classList.remove('show');
            t.addEventListener('transitionend', () => t.remove(), { once: true });
        }
    </script>
</body>

</html>
