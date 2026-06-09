<?php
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

// ════════════════════════════════════════════════════════════════
//  QUERIES DASHBOARD – semua pakai prepared statement
// ════════════════════════════════════════════════════════════════

// ── 1. Jumlah lomba yang diikuti (competition_participants) ──────
$stat_lomba = 0;
$q = $conn->prepare(
    "SELECT COUNT(*) FROM competition_participants WHERE user_id = ?",
);
$q->bind_param("i", $user_id);
$q->execute();
$q->bind_result($stat_lomba);
$q->fetch();
$q->close();

// Lomba baru bulan ini (untuk label "+N bulan ini")
$lomba_bulan_ini = 0;
$q = $conn->prepare(
    'SELECT COUNT(*) FROM competition_participants
     WHERE user_id = ? AND MONTH(created_at) = MONTH(NOW()) AND YEAR(created_at) = YEAR(NOW())',
);
$q->bind_param("i", $user_id);
$q->execute();
$q->bind_result($lomba_bulan_ini);
$q->fetch();
$q->close();

// ── 2. Prestasi terverifikasi + pending (achievements) ───────────
$stat_approved = 0;
$stat_pending = 0;
$q = $conn->prepare(
    "SELECT
        SUM(verification_status = 'approved') AS approved,
        SUM(verification_status = 'pending')  AS pending
     FROM achievements WHERE user_id = ?",
);
$q->bind_param("i", $user_id);
$q->execute();
$q->bind_result($stat_approved, $stat_pending);
$q->fetch();
$q->close();
$stat_approved = (int) $stat_approved;
$stat_pending = (int) $stat_pending;

// ── 3. Tim aktif + total anggota di tim pertama ──────────────────
$stat_tim = 0;
$stat_anggota = 0; // anggota di tim pertama yang diikuti user
$first_team_id = null;
$q = $conn->prepare(
    'SELECT t.id, t.team_name
     FROM team_members tm
     JOIN teams t ON t.id = tm.team_id
     WHERE tm.user_id = ?
     ORDER BY t.created_at DESC',
);
$q->bind_param("i", $user_id);
$q->execute();
$res = $q->get_result();
$my_teams = [];
while ($row = $res->fetch_assoc()) {
    $my_teams[] = $row;
}
$q->close();
$stat_tim = count($my_teams);
if (!empty($my_teams)) {
    $first_team_id = (int) $my_teams[0]["id"];
    $q = $conn->prepare("SELECT COUNT(*) FROM team_members WHERE team_id = ?");
    $q->bind_param("i", $first_team_id);
    $q->execute();
    $q->bind_result($stat_anggota);
    $q->fetch();
    $q->close();
}

// ── 4. Poin reputasi (reputation_points) ─────────────────────────
$stat_poin = 0;
$poin_minggu_ini = 0;
$q = $conn->prepare(
    "SELECT COALESCE(SUM(points), 0) FROM reputation_points WHERE user_id = ?",
);
$q->bind_param("i", $user_id);
$q->execute();
$q->bind_result($stat_poin);
$q->fetch();
$q->close();
$stat_poin = (int) $stat_poin;

// Poin ditambahkan minggu ini (via point_histories)
$q = $conn->prepare(
    "SELECT COALESCE(SUM(points), 0)
     FROM point_histories
     WHERE user_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) AND points > 0",
);
$q->bind_param("i", $user_id);
$q->execute();
$q->bind_result($poin_minggu_ini);
$q->fetch();
$q->close();
$poin_minggu_ini = (int) $poin_minggu_ini;

// ── 5. Notifikasi belum dibaca ────────────────────────────────────
$notif_unread = 0;
$q = $conn->prepare(
    "SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0",
);
$q->bind_param("i", $user_id);
$q->execute();
$q->bind_result($notif_unread);
$q->fetch();
$q->close();

// ── 6. Deadline kompetisi terdekat (yang diikuti user) ────────────
$deadline_comp = null;
$q = $conn->prepare(
    "SELECT c.id, c.title, c.organizer, c.registration_deadline, c.created_at AS comp_start
     FROM competition_participants cp
     JOIN competitions c ON c.id = cp.competition_id
     WHERE cp.user_id = ?
       AND c.registration_deadline IS NOT NULL
       AND c.registration_deadline >= CURDATE()
     ORDER BY c.registration_deadline ASC
     LIMIT 1",
);
$q->bind_param("i", $user_id);
$q->execute();
$res = $q->get_result();
if ($row = $res->fetch_assoc()) {
    $deadline_comp = $row;
    // Hitung persentase waktu berlalu antara comp_start → deadline
    $ts_start = strtotime($deadline_comp["comp_start"]);
    $ts_deadline = strtotime($deadline_comp["registration_deadline"]);
    $ts_now = time();
    $total_span = $ts_deadline - $ts_start;
    $elapsed = $ts_now - $ts_start;
    $deadline_pct =
        $total_span > 0
            ? max(0, min(100, (int) round(($elapsed / $total_span) * 100)))
            : 0;
    // Hitung sisa hari
    $days_left = (int) ceil(($ts_deadline - $ts_now) / 86400);
    $deadline_comp["pct"] = $deadline_pct;
    $deadline_comp["days_left"] = $days_left;
}
$q->close();

// ── 7a. Anggota tim pertama (untuk right sidebar) ─────────────────
$team_members_sidebar = [];
$sidebar_team_name = "";
if ($first_team_id) {
    $sidebar_team_name = $my_teams[0]["team_name"] ?? "";
    $q = $conn->prepare(
        'SELECT u.name, u.nim, tm.role
         FROM team_members tm
         JOIN users u ON u.id = tm.user_id
         WHERE tm.team_id = ?
         ORDER BY FIELD(tm.role,\'leader\',\'member\'), u.name
         LIMIT 5',
    );
    $q->bind_param("i", $first_team_id);
    $q->execute();
    $res = $q->get_result();
    while ($row = $res->fetch_assoc()) {
        $team_members_sidebar[] = $row;
    }
    $q->close();
}

// ── 7b. Notifikasi terbaru untuk right sidebar ────────────────────
$notif_sidebar = [];
$q = $conn->prepare(
    'SELECT id, title, message, is_read, created_at
     FROM notifications
     WHERE user_id = ?
     ORDER BY created_at DESC
     LIMIT 3',
);
$q->bind_param("i", $user_id);
$q->execute();
$res = $q->get_result();
while ($row = $res->fetch_assoc()) {
    $notif_sidebar[] = $row;
}
$q->close();

// ── Helper: inisial dari nama ─────────────────────────────────────
function dashInitials(string $name): string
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
    return $ini ?: strtoupper(substr($name, 0, 2)) ?: "??";
}

// ── Helper: warna avatar konsisten dari nama ──────────────────────
function dashAvatarColor(string $name): string
{
    $colors = ["blue", "purple", "brown", "green"];
    return $colors[abs(crc32($name)) % count($colors)];
}

// ── Helper: notif style dari keyword ─────────────────────────────
function notifStyle(string $title): string
{
    $t = strtolower($title);
    if (
        str_contains($t, "verif") ||
        str_contains($t, "disetujui") ||
        str_contains($t, "berhasil")
    ) {
        return "success";
    }
    return "info";
}

// ── Helper: format tanggal Indonesia ─────────────────────────────
function fmtTgl(?string $d): string
{
    if (!$d) {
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
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Mahasiswa – PrestasiIn</title>
    <link rel="stylesheet" href="../assets/css/dashboard_mahasiswa.css">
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
                <a class="menu-item active" href="dashboard_mahasiswa.php">
                    <?= icon_svg("layout", "menu-icon") ?>
                    Dashboard
                </a>
                <!-- ▶ Menuju competitions.php -->
                <a class="menu-item" href="competitions.php">
                    <?= icon_svg("trophy", "menu-icon") ?>
                    Competitions
                </a>
                <!-- ▶ Menuju teams.php -->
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
        <main class="content">

            <!-- Topbar -->
            <header class="topbar">
                <h1>Beranda Mahasiswa</h1>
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

            <!-- Hero / Greeting -->
            <section class="hero-card">
                <div class="hero-copy">
                    <h2>Selamat datang, <?= $name ?>! 👋</h2>
                    <p><?= $stat_lomba ?> Lomba Diikuti · <?= $stat_approved ?> Prestasi Terverifikasi · <?= $stat_pending ?> Pending</p>
                    <div class="hero-actions">
                        <!-- Lihat Jadwal → competitions.php (tab deadline) -->
                        <a class="btn btn-primary" href="competitions.php?tab=deadline">Lihat Jadwal</a>
                        <!-- Lengkapi Profil → profile.php -->
                        <a class="btn btn-light" href="profile.php">Lengkapi Profil</a>
                    </div>
                </div>
                <div class="hero-avatar-wrap">
                    <div class="avatar avatar-lg"><?= $initials ?></div>
                    <span class="verified-dot"></span>
                </div>
            </section>

            <!-- Stat cards
             Setiap kartu bisa diklik untuk masuk ke halaman yang relevan -->
            <section class="stats-grid" aria-label="Ringkasan mahasiswa">

                <!-- Lomba Diikuti → competitions.php (tab sedang diikuti) -->
                <a class="stat-card" href="competitions.php?tab=sedang_diikuti" style="text-decoration:none;">
                    <?= icon_svg("trophy", "stat-icon") ?>
                    <strong><?= $stat_lomba ?></strong>
                    <p>Lomba Diikuti</p>
                    <?php if ($lomba_bulan_ini > 0): ?>
                        <span class="positive">+<?= $lomba_bulan_ini ?> bulan ini</span>
                    <?php else: ?>
                        <span>Total terdaftar</span>
                    <?php endif; ?>
                </a>

                <!-- Prestasi → achievements.php -->
                <a class="stat-card" href="achievements.php" style="text-decoration:none;">
                    <?= icon_svg("star", "stat-icon") ?>
                    <strong><?= $stat_approved ?></strong>
                    <p>Prestasi Terverifikasi</p>
                    <?php if ($stat_pending > 0): ?>
                        <span class="warning"><?= $stat_pending ?> pending</span>
                    <?php else: ?>
                        <span>Semua terverifikasi</span>
                    <?php endif; ?>
                </a>

                <!-- Tim Aktif → teams.php -->
                <a class="stat-card" href="teams.php" style="text-decoration:none;">
                    <?= icon_svg("users", "stat-icon") ?>
                    <strong><?= $stat_tim ?></strong>
                    <p>Tim Aktif</p>
                    <?php if ($stat_tim > 0 && $stat_anggota > 0): ?>
                        <span><?= $stat_anggota ?> anggota</span>
                    <?php else: ?>
                        <span>Belum ada tim</span>
                    <?php endif; ?>
                </a>

                <!-- Poin Reputasi → profile.php#reputasi -->
                <a class="stat-card" href="profile.php#reputasi" style="text-decoration:none;">
                    <?= icon_svg("points", "stat-icon") ?>
                    <strong><?= $stat_poin ?></strong>
                    <p>Poin Reputasi</p>
                    <?php if ($poin_minggu_ini > 0): ?>
                        <span class="positive">+<?= $poin_minggu_ini ?> minggu ini</span>
                    <?php else: ?>
                        <span>Total poin</span>
                    <?php endif; ?>
                </a>

            </section>

            <!-- Deadline Terdekat -->
            <section class="panel-section">
                <div class="section-heading">
                    <h2>🗓️ Deadline Terdekat</h2>
                    <a href="competitions.php?tab=semua&sort=deadline">Lihat Semua →</a>
                </div>

                <?php if ($deadline_comp): ?>
                    <a class="deadline-card"
                       href="competitions.php?id=<?= (int) $deadline_comp[
                           "id"
                       ] ?>"
                       style="text-decoration:none;">
                        <div class="deadline-body">
                            <h3><?= htmlspecialchars(
                                $deadline_comp["title"],
                                ENT_QUOTES,
                                "UTF-8",
                            ) ?></h3>
                            <p><?= htmlspecialchars(
                                $deadline_comp["organizer"],
                                ENT_QUOTES,
                                "UTF-8",
                            ) ?></p>
                            <div class="deadline-progress-row">
                                <div class="deadline-progress"
                                     aria-label="<?= $deadline_comp[
                                         "pct"
                                     ] ?> persen waktu telah berlalu">
                                    <span style="width:<?= $deadline_comp[
                                        "pct"
                                    ] ?>%"></span>
                                </div>
                                <span class="deadline-progress-label"><?= $deadline_comp[
                                    "pct"
                                ] ?>% waktu telah berlalu</span>
                            </div>
                        </div>
                        <div class="deadline-meta">
                            <span>
                                <?php
                                $dl = $deadline_comp["days_left"];
                                echo $dl <= 0
                                    ? "Hari ini!"
                                    : ($dl === 1
                                        ? "1 hari lagi"
                                        : $dl . " hari lagi");
                                ?>
                            </span>
                            <time datetime="<?= htmlspecialchars(
                                $deadline_comp["registration_deadline"],
                            ) ?>">
                                <?= fmtTgl(
                                    $deadline_comp["registration_deadline"],
                                ) ?>
                            </time>
                        </div>
                    </a>
                <?php else: ?>
                    <div class="deadline-card" style="cursor:default;">
                        <div class="deadline-body">
                            <h3 style="color:var(--muted);font-weight:500;">Tidak ada deadline terdekat</h3>
                            <p>Daftarkan diri ke kompetisi untuk memantau deadline.</p>
                        </div>
                        <div class="deadline-meta">
                            <a href="competitions.php" class="btn btn-outline" style="white-space:nowrap;height:34px;padding:0 16px;font-size:12px;">Lihat Kompetisi</a>
                        </div>
                    </div>
                <?php endif; ?>
            </section>

            <!-- Rekomendasi Lomba -->
            <section class="panel-section">
                <div class="section-heading">
                    <div>
                        <h2>🏅 Rekomendasi Lomba Untukmu</h2>
                        <p>Dipersonalisasi oleh AI berdasarkan profilmu</p>
                    </div>
                    <!-- Lihat Semua → competitions.php -->
                    <a href="competitions.php">Lihat Semua →</a>
                </div>
                <div class="competition-grid">

                    <article class="competition-card accent-blue">
                        <span class="category-pill">TECH</span>
                        <h3>National AI Challenge 2024</h3>
                        <p>👥 Maks. 3 Orang/Tim</p>
                        <!-- Daftar Sekarang → competitions.php dengan id kompetisi -->
                        <a class="btn btn-primary block" href="competitions.php?action=daftar&id=2">
                            Daftar Sekarang
                        </a>
                    </article>

                    <article class="competition-card accent-green">
                        <span class="category-pill green-pill">SAINS</span>
                        <h3>Olimpiade Fisika Nasional</h3>
                        <p>👤 Individu</p>
                        <!-- Lihat Detail → competitions.php detail -->
                        <a class="btn btn-outline block" href="competitions.php?action=detail&id=3">
                            Lihat Detail
                        </a>
                    </article>

                </div>
            </section>

        </main><!-- /content -->

        <!-- ═══════════════════════════════════
         SIDEBAR KANAN (Aktivitas)
    ════════════════════════════════════ -->
        <aside class="activity-sidebar">

            <!-- Aktivitas Tim -->
            <section class="activity-block">
                <h2>Aktivitas Tim Saya</h2>
                <?php if (!empty($team_members_sidebar)): ?>
                    <a href="teams.php" style="text-decoration:none;">
                        <p class="team-link"><?= htmlspecialchars(
                            $sidebar_team_name,
                            ENT_QUOTES,
                            "UTF-8",
                        ) ?></p>
                    </a>
                    <div class="member-list">
                        <?php foreach ($team_members_sidebar as $m):

                            $mIni = dashInitials($m["name"]);
                            $mColor = dashAvatarColor($m["name"]);
                            $mRole =
                                $m["role"] === "leader" ? "Leader" : "Anggota";
                            ?>
                            <div class="member">
                                <span class="avatar avatar-xs <?= $mColor ?>"><?= $mIni ?></span>
                                <div>
                                    <h3><?= htmlspecialchars(
                                        explode(" ", trim($m["name"]))[0],
                                        ENT_QUOTES,
                                        "UTF-8",
                                    ) ?></h3>
                                    <p><?= $mRole ?></p>
                                </div>
                            </div>
                        <?php
                        endforeach; ?>
                    </div>
                    <a class="add-member" href="teams.php#tambah">+ Tambah Anggota</a>
                <?php else: ?>
                    <p style="font-size:12px;color:var(--muted);margin-top:10px;">Kamu belum bergabung di tim manapun.</p>
                    <a class="add-member" href="teams.php" style="margin-top:12px;">+ Buat atau Bergabung Tim</a>
                <?php endif; ?>
            </section>

            <!-- Notifikasi -->
            <section class="activity-block">
                <div class="side-title">
                    <h2>Notifikasi</h2>
                    <a href="notifications.php">Lihat semua</a>
                </div>
                <?php if (!empty($notif_sidebar)): ?>
                    <?php foreach ($notif_sidebar as $notif):

                        $nStyle = notifStyle($notif["title"]);
                        $nUnread = !(bool) $notif["is_read"];
                        ?>
                        <a class="notification-item <?= $nStyle .
                            ($nUnread ? "" : " read") ?>"
                           href="notifications.php"
                           style="text-decoration:none;">
                            <strong><?= htmlspecialchars(
                                $notif["title"],
                                ENT_QUOTES,
                                "UTF-8",
                            ) ?></strong>
                            <p><?= htmlspecialchars(
                                mb_strlen($notif["message"]) > 70
                                    ? mb_substr($notif["message"], 0, 67) .
                                        "..."
                                    : $notif["message"],
                                ENT_QUOTES,
                                "UTF-8",
                            ) ?></p>
                        </a>
                    <?php
                    endforeach; ?>
                <?php else: ?>
                    <p style="font-size:12px;color:var(--muted);padding:10px 0;">Belum ada notifikasi.</p>
                <?php endif; ?>
            </section>

            <!-- AI Assistant -->
            <section class="ai-card">
                <h2>Tanya PrestasiIn AI</h2>
                <p>Cari rekomendasi lomba yang cocok dengan minatmu.</p>
                <form class="ai-form" action="ai_chat.php" method="post">
                    <input type="text" name="question" placeholder="Ketik pertanyaan..." aria-label="Pertanyaan AI">
                    <button type="submit" aria-label="Kirim pertanyaan">
                        <?= icon_svg("send", "send-icon") ?>
                    </button>
                </form>
                <div class="quick-tags">
                    <!-- Tag chip mengisi input dan submit -->
                    <button type="button" onclick="fillAI('Lomba Tech')">Lomba Tech</button>
                    <button type="button" onclick="fillAI('Cara Validasi')">Cara Validasi</button>
                </div>
            </section>

        </aside>

    </div><!-- /dashboard-shell -->

    <script>
        /* Isi input AI dari quick-tag chip */
        function fillAI(text) {
            const input = document.querySelector('.ai-form input[name="question"]');
            if (input) { input.value = text; input.focus(); }
        }
    </script>
</body>

</html>
