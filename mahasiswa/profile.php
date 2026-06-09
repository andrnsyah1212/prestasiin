<?php
// ══════════════════════════════════════════════════════════════════
//  profile_mahasiswa.php  –  PrestasiIn  ·  Agra-Tech
//  Bisa dipanggil dari semua halaman via href="profile_mahasiswa.php"
// ══════════════════════════════════════════════════════════════════
include "../config/auth_mahasiswa.php"; // cek sesi & role
require_once "../config/koneksi.php"; // $conn (MySQLi)
include "../components/icons.php";

$user = $_SESSION["user"];
$user_id = (int) ($user["id"] ?? 0);

// ── Inisial avatar ────────────────────────────────────────────────
$rawName = $user["name"] ?? "Mahasiswa";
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

// ── Ambil data profil dari DB (hanya kolom yang ada) ─────────────
$profile = [];
$stmt = $conn->prepare("
    SELECT id, name, email, nim, major, role
    FROM users
    WHERE id = ?
    LIMIT 1
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $profile = $row;
}
$stmt->close();

// Fallback ke session; kolom opsional (phone, angkatan, dll) belum di DB → '-'
$profileName = htmlspecialchars(
    $profile["name"] ?? $rawName,
    ENT_QUOTES,
    "UTF-8",
);
$profileNim = htmlspecialchars(
    $profile["nim"] ?? ($user["nim"] ?? "-"),
    ENT_QUOTES,
    "UTF-8",
);
$profileMajor = htmlspecialchars(
    $profile["major"] ?? ($user["major"] ?? "Informatika"),
    ENT_QUOTES,
    "UTF-8",
);
$profileEmail = htmlspecialchars($profile["email"] ?? "-", ENT_QUOTES, "UTF-8");
$profilePhone = "-"; // kolom phone belum ada di tabel users
$profileAngk = htmlspecialchars($user["angkatan"] ?? "-", ENT_QUOTES, "UTF-8");
$profileSem = htmlspecialchars($user["semester"] ?? "-", ENT_QUOTES, "UTF-8");
$profileIpk = "-"; // kolom ipk belum ada di tabel users
$profileBio = ""; // kolom bio belum ada di tabel users
$skillsList = []; // kolom skills belum ada di tabel users

// ── Ambil statistik prestasi ──────────────────────────────────────
$stat = ["total" => 0, "approved" => 0, "pending" => 0, "rejected" => 0];
$sq = $conn->prepare("
    SELECT COUNT(*) AS total,
           SUM(verification_status='approved') AS approved,
           SUM(verification_status='pending')  AS pending,
           SUM(verification_status='rejected') AS rejected
    FROM achievements WHERE user_id = ?
");
$sq->bind_param("i", $user_id);
$sq->execute();
$sr = $sq->get_result();
if ($srow = $sr->fetch_assoc()) {
    $stat = $srow;
}
$sq->close();

// ── Poin reputasi (reputation_points) ─────────────────────────────────
$reputasi = 0;
$pq = $conn->prepare(
    "SELECT COALESCE(SUM(points), 0) FROM reputation_points WHERE user_id = ?",
);
$pq->bind_param("i", $user_id);
$pq->execute();
$pq->bind_result($reputasi);
$pq->fetch();
$pq->close();
$reputasi = (int) $reputasi;

// ── Jumlah tim yang diikuti (team_members) ─────────────────────────
$lombaAktif = 0;
$lq = $conn->prepare("SELECT COUNT(*) FROM team_members WHERE user_id = ?");
$lq->bind_param("i", $user_id);
$lq->execute();
$lq->bind_result($lombaAktif);
$lq->fetch();
$lq->close();
$lombaAktif = (int) $lombaAktif;

// ── Riwayat lomba terbaru ─────────────────────────────────────────────
$riwayatLomba = [];
$rq = $conn->prepare("
    SELECT competition_name, achievement_title, level, year,
           verification_status, created_at
    FROM achievements
    WHERE user_id = ?
    ORDER BY created_at DESC LIMIT 10
");
$rq->bind_param("i", $user_id);
$rq->execute();
$rr = $rq->get_result();
while ($row = $rr->fetch_assoc()) {
    $riwayatLomba[] = $row;
}
$rq->close();

// ── Statistik per bulan (bar chart) ───────────────────────────────
$year = (int) ($_GET["year"] ?? date("Y"));
$monthlyStats = array_fill(1, 12, 0);
$mq = $conn->prepare("
    SELECT MONTH(created_at) AS mon, COUNT(*) AS cnt
    FROM achievements
    WHERE user_id = ? AND YEAR(created_at) = ? AND verification_status = 'approved'
    GROUP BY mon
");
$mq->bind_param("ii", $user_id, $year);
$mq->execute();
$mr = $mq->get_result();
while ($row = $mr->fetch_assoc()) {
    $monthlyStats[(int) $row["mon"]] = (int) $row["cnt"];
}
$mq->close();

// ── Peringkat nasional ────────────────────────────────────────────────
$peringkat = 0;
$pkq = $conn->prepare("
    SELECT COUNT(*) + 1 AS ranking FROM (
        SELECT user_id FROM achievements
        WHERE verification_status = 'approved'
        GROUP BY user_id
        HAVING COUNT(*) > (
            SELECT COUNT(*) FROM achievements
            WHERE user_id = ? AND verification_status = 'approved'
        )
    ) AS subq
");
$pkq->bind_param("i", $user_id);
$pkq->execute();
$pkq->bind_result($peringkat);
$pkq->fetch();
$pkq->close();
$peringkat = (int) $peringkat;

// Level kompetensi berdasarkan total approved
$lvlApproved = (int) ($stat["approved"] ?? 0);
$levelComp = match (true) {
    $lvlApproved >= 10 => "Gold",
    $lvlApproved >= 5 => "Silver",
    $lvlApproved >= 1 => "Bronze",
    default => "Starter",
};

// ── Dokumen akademik (tabel user_documents belum tentu ada) ───────
// Tabel user_documents tidak ada di schema — $dokumen selalu kosong
$dokumen = [];

// ── Notif unread ──────────────────────────────────────────────────
$notif_unread = 0;

$nq = $conn->prepare(
    "SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0",
);
if ($nq) {
    $nq->bind_param("i", $user_id);
    $nq->execute();
    $nq->bind_result($notif_unread);
    $nq->fetch();
    $nq->close();
}

// ── Tab aktif ─────────────────────────────────────────────────────
$activeTab = $_GET["tab"] ?? "informasi";
if (!in_array($activeTab, ["informasi", "statistik", "riwayat"])) {
    $activeTab = "informasi";
}

// ── Status badge helper ───────────────────────────────────────────
function statusBadge(string $s): string
{
    return match ($s) {
        "approved"
            => '<span class="status-badge status-verified">TERVERIFIKASI</span>',
        "pending" => '<span class="status-badge status-pending">PENDING</span>',
        "rejected"
            => '<span class="status-badge status-rejected">DITOLAK</span>',
        default => '<span class="status-badge status-pending">' .
            strtoupper($s) .
            "</span>",
    };
}

// ── Tanggal Indonesia ─────────────────────────────────────────────
function tglId(string $d): string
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
    return sprintf(
        "%02d %s %d",
        date("j", $ts),
        $bulan[(int) date("n", $ts)],
        date("Y", $ts),
    );
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Mahasiswa – PrestasiIn</title>

    <!-- Shared dashboard CSS (sidebar, topbar, avatar, dll.) -->
    <link rel="stylesheet" href="../assets/css/dashboard_mahasiswa.css">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        /* ═══════════════════════════════════════════════════════
   PROFILE PAGE – scoped styles
   (Semua kelas diawali .pm- agar tidak bentrok dengan
   dashboard_mahasiswa.css yang sudah ada)
════════════════════════════════════════════════════════ */

        /* ── Grid: 2-col (sama dengan achievements/competitions) ── */
        .dashboard-shell {
            grid-template-columns: 224px minmax(0, 1fr);
        }

        /* ── Scrollable main ───────────────────────────────── */
        .content {
            overflow-y: auto;
            padding: 0;
        }

        .pm-main-inner {
            padding: 0 24px 40px;
        }

        /* ══════════════════════════════
   HERO BANNER
══════════════════════════════ */
        .pm-hero {
            position: relative;
            background: linear-gradient(135deg, #1a3a6b 0%, #0f2347 60%, #162d55 100%);
            border-radius: 18px;
            margin: 0 0 24px 0;
            padding: 40px 36px 80px;
            overflow: hidden;
        }

        .pm-hero::before {
            content: '';
            position: absolute;
            inset: 0;
            background:
                radial-gradient(ellipse 60% 80% at 80% 50%, rgba(59, 130, 246, .18) 0%, transparent 70%),
                radial-gradient(ellipse 40% 60% at 10% 80%, rgba(99, 102, 241, .15) 0%, transparent 70%);
            pointer-events: none;
        }

        .pm-hero-grid {
            display: flex;
            align-items: center;
            gap: 28px;
            position: relative;
            z-index: 1;
        }

        .pm-avatar-wrap {
            position: relative;
            flex-shrink: 0;
        }

        .pm-avatar {
            width: 96px;
            height: 96px;
            border-radius: 50%;
            background: linear-gradient(135deg, #3b82f6 0%, #6366f1 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 36px;
            font-weight: 800;
            color: #fff;
            letter-spacing: -1px;
            border: 3px solid rgba(255, 255, 255, .25);
            box-shadow: 0 8px 24px rgba(0, 0, 0, .3);
            overflow: hidden;
        }

        .pm-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .pm-avatar-edit {
            position: absolute;
            bottom: 4px;
            right: 4px;
            width: 26px;
            height: 26px;
            background: #fff;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: 0 2px 8px rgba(0, 0, 0, .25);
        }

        .pm-avatar-edit svg {
            width: 13px;
            height: 13px;
            color: #1e40af;
        }

        .pm-hero-info {
            flex: 1;
        }

        .pm-hero-info h1 {
            font-size: 24px;
            font-weight: 800;
            color: #fff;
            margin: 0 0 4px;
            letter-spacing: -.4px;
        }

        .pm-hero-sub {
            font-size: 13px;
            color: rgba(255, 255, 255, .65);
            margin: 0 0 12px;
        }

        .pm-hero-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .pm-tag {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            letter-spacing: .3px;
        }

        .pm-tag-blue {
            background: rgba(59, 130, 246, .25);
            color: #93c5fd;
            border: 1px solid rgba(59, 130, 246, .35);
        }

        .pm-tag-gray {
            background: rgba(255, 255, 255, .12);
            color: rgba(255, 255, 255, .85);
            border: 1px solid rgba(255, 255, 255, .2);
        }

        /* ── Stats strip ─────────────────────────────────── */
        .pm-stats-strip {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            display: flex;
            background: rgba(255, 255, 255, .08);
            backdrop-filter: blur(12px);
            border-top: 1px solid rgba(255, 255, 255, .12);
            z-index: 2;
        }

        .pm-stat-item {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 14px 8px;
            border-right: 1px solid rgba(255, 255, 255, .1);
            gap: 2px;
        }

        .pm-stat-item:last-child {
            border-right: none;
        }

        .pm-stat-item strong {
            font-size: 22px;
            font-weight: 800;
            color: #60a5fa;
        }

        .pm-stat-item span {
            font-size: 11px;
            color: rgba(255, 255, 255, .55);
            text-align: center;
        }

        /* ══════════════════════════════
   TABS
══════════════════════════════ */
        .pm-tabs {
            display: flex;
            gap: 4px;
            border-bottom: 2px solid #e8edf5;
            margin-bottom: 28px;
        }

        .pm-tab {
            padding: 10px 22px;
            font-size: 14px;
            font-weight: 600;
            color: #64748b;
            text-decoration: none;
            border-bottom: 2px solid transparent;
            margin-bottom: -2px;
            border-radius: 8px 8px 0 0;
            transition: color .2s, border-color .2s, background .2s;
            cursor: pointer;
        }

        .pm-tab:hover {
            color: #1e40af;
            background: #f0f5ff;
        }

        .pm-tab.active {
            color: #1e40af;
            border-bottom-color: #1e40af;
            background: transparent;
        }

        /* ══════════════════════════════
   GRID LAYOUT (INFO + DOKUMEN)
══════════════════════════════ */
        .pm-info-grid {
            display: grid;
            grid-template-columns: 1fr 300px;
            gap: 24px;
            align-items: start;
        }

        /* ── Section card ────────────────────────────────── */
        .pm-card {
            background: #fff;
            border: 1px solid #e8edf5;
            border-radius: 16px;
            padding: 28px;
        }

        .pm-card-title {
            font-size: 11px;
            font-weight: 700;
            color: #94a3b8;
            letter-spacing: 1px;
            text-transform: uppercase;
            margin: 0 0 20px;
        }

        /* ── Biodata form-like grid ──────────────────────── */
        .pm-bio-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px 24px;
        }

        .pm-field {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .pm-field label {
            font-size: 11px;
            font-weight: 600;
            color: #94a3b8;
            text-transform: uppercase;
            letter-spacing: .5px;
        }

        .pm-field-val {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 10px 14px;
            font-size: 14px;
            font-weight: 500;
            color: #1e293b;
            display: flex;
            align-items: center;
            gap: 8px;
            min-height: 42px;
        }

        .pm-field-val .eye-icon {
            margin-left: auto;
            color: #94a3b8;
            cursor: pointer;
            flex-shrink: 0;
        }

        .pm-field-val .eye-icon:hover {
            color: #1e40af;
        }

        .pm-field-full {
            grid-column: 1 / -1;
        }

        /* Bio textarea-like */
        .pm-bio-text {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 14px;
            font-size: 14px;
            color: #334155;
            line-height: 1.65;
            min-height: 90px;
            grid-column: 1 / -1;
        }

        /* ── Skills / Minat ─────────────────────────────── */
        .pm-skills-wrap {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 8px;
        }

        .pm-skill-chip {
            padding: 5px 14px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        /* warna chip bergantian */
        .pm-chip-blue {
            background: #dbeafe;
            color: #1d4ed8;
        }

        .pm-chip-cyan {
            background: #cffafe;
            color: #0e7490;
        }

        .pm-chip-orange {
            background: #ffedd5;
            color: #c2410c;
        }

        .pm-chip-violet {
            background: #ede9fe;
            color: #6d28d9;
        }

        .pm-chip-green {
            background: #dcfce7;
            color: #15803d;
        }

        /* ── Dokumen Akademik ────────────────────────────── */
        .pm-doc-list {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .pm-doc-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 14px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            text-decoration: none;
            transition: background .15s, border-color .15s;
        }

        .pm-doc-item:hover {
            background: #eff6ff;
            border-color: #bfdbfe;
        }

        .pm-doc-icon {
            width: 36px;
            height: 36px;
            border-radius: 8px;
            background: #fee2e2;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .pm-doc-icon svg {
            width: 18px;
            height: 18px;
            color: #dc2626;
        }

        .pm-doc-info {
            flex: 1;
            min-width: 0;
        }

        .pm-doc-info strong {
            display: block;
            font-size: 12.5px;
            font-weight: 600;
            color: #1e293b;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .pm-doc-info span {
            font-size: 11px;
            color: #94a3b8;
        }

        .pm-doc-dl {
            width: 30px;
            height: 30px;
            border-radius: 8px;
            background: #fff;
            border: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            transition: background .15s;
        }

        .pm-doc-dl:hover {
            background: #eff6ff;
        }

        .pm-doc-dl svg {
            width: 14px;
            height: 14px;
            color: #64748b;
        }

        /* ══════════════════════════════
   TAB: STATISTIK PRESTASI
══════════════════════════════ */
        .pm-stat-cards {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
            margin-bottom: 24px;
        }

        .pm-stat-mini {
            background: #fff;
            border: 1px solid #e8edf5;
            border-radius: 14px;
            padding: 20px;
            text-align: center;
        }

        .pm-stat-mini strong {
            display: block;
            font-size: 28px;
            font-weight: 800;
            color: #1e3a8a;
            margin-bottom: 4px;
        }

        .pm-stat-mini .mini-label {
            font-size: 12px;
            color: #64748b;
            font-weight: 500;
        }

        .pm-stat-mini .mini-sub {
            font-size: 11px;
            margin-top: 4px;
        }

        .mini-sub-blue {
            color: #2563eb;
            font-weight: 700;
        }

        .mini-sub-orange {
            color: #d97706;
            font-weight: 700;
        }

        /* Bar chart container */
        .pm-chart-wrap {
            background: #fff;
            border: 1px solid #e8edf5;
            border-radius: 16px;
            padding: 24px 28px 16px;
            margin-bottom: 24px;
        }

        .pm-chart-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
        }

        .pm-chart-header h3 {
            font-size: 13px;
            font-weight: 700;
            color: #94a3b8;
            letter-spacing: 1px;
            text-transform: uppercase;
            margin: 0;
        }

        .pm-year-sel {
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 6px 10px;
            font-size: 13px;
            font-weight: 500;
            color: #334155;
            background: #f8fafc;
            cursor: pointer;
            outline: none;
        }

        /* SVG bar chart */
        .pm-barchart {
            width: 100%;
            overflow-x: auto;
        }

        .pm-barchart svg {
            display: block;
            width: 100%;
        }

        /* Summary metrics row */
        .pm-metrics-row {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1px;
            background: #e8edf5;
            border: 1px solid #e8edf5;
            border-radius: 14px;
            overflow: hidden;
            margin-top: 16px;
        }

        .pm-metric {
            background: #fff;
            padding: 18px 20px;
            text-align: center;
        }

        .pm-metric .met-val {
            font-size: 22px;
            font-weight: 800;
            color: #1e3a8a;
            display: block;
        }

        .pm-metric .met-val-blue {
            color: #2563eb;
        }

        .pm-metric .met-label {
            font-size: 11px;
            color: #94a3b8;
            margin-top: 4px;
        }

        .pm-metric .met-sub {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-size: 11px;
            font-weight: 700;
            color: #f59e0b;
            margin-top: 4px;
        }

        /* ══════════════════════════════
   TAB: RIWAYAT LOMBA
══════════════════════════════ */
        .pm-riwayat-wrap {
            background: #fff;
            border: 1px solid #e8edf5;
            border-radius: 16px;
            overflow: hidden;
        }

        .pm-riwayat-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 20px 24px;
            border-bottom: 1px solid #f1f5f9;
        }

        .pm-riwayat-header h3 {
            font-size: 14px;
            font-weight: 700;
            color: #1e293b;
            margin: 0;
        }

        .pm-riwayat-header a {
            font-size: 13px;
            font-weight: 600;
            color: #2563eb;
            text-decoration: none;
        }

        .pm-riwayat-header a:hover {
            text-decoration: underline;
        }

        .pm-table {
            width: 100%;
            border-collapse: collapse;
        }

        .pm-table th {
            text-align: left;
            font-size: 11px;
            font-weight: 700;
            color: #94a3b8;
            letter-spacing: .8px;
            text-transform: uppercase;
            padding: 12px 24px;
            background: #f8fafc;
            border-bottom: 1px solid #e8edf5;
        }

        .pm-table td {
            padding: 14px 24px;
            font-size: 13.5px;
            color: #334155;
            border-bottom: 1px solid #f1f5f9;
        }

        .pm-table tr:last-child td {
            border-bottom: none;
        }

        .pm-table tr:hover td {
            background: #f8fafc;
        }

        .pm-comp-name {
            font-weight: 600;
            color: #1e293b;
        }

        .pm-comp-sub {
            font-size: 11.5px;
            color: #94a3b8;
            margin-top: 2px;
        }

        /* Status badges */
        .status-badge {
            display: inline-flex;
            align-items: center;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .5px;
        }

        .status-verified {
            background: #dcfce7;
            color: #15803d;
        }

        .status-pending {
            background: #fef3c7;
            color: #b45309;
        }

        .status-rejected {
            background: #fee2e2;
            color: #b91c1c;
        }

        /* ── Empty state ─────────────────────────────────── */
        .pm-empty {
            text-align: center;
            padding: 60px 20px;
            color: #94a3b8;
        }

        .pm-empty svg {
            width: 56px;
            height: 56px;
            margin-bottom: 12px;
            opacity: .4;
        }

        .pm-empty p {
            font-size: 14px;
        }

        /* ── Edit profile button ─────────────────────────── */
        .pm-edit-btn {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 8px 18px;
            background: rgba(255, 255, 255, .15);
            border: 1px solid rgba(255, 255, 255, .3);
            border-radius: 10px;
            color: #fff;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            transition: background .2s;
            backdrop-filter: blur(6px);
        }

        .pm-edit-btn:hover {
            background: rgba(255, 255, 255, .25);
        }

        .pm-edit-btn svg {
            width: 14px;
            height: 14px;
        }

        /* ── Sections (all visible, anchor-based nav) ───────── */
        .pm-section {
            scroll-margin-top: 70px;
            /* offset for sticky topbar */
            margin-bottom: 32px;
        }

        /* Responsive tweaks */
        @media (max-width: 1100px) {
            .pm-info-grid {
                grid-template-columns: 1fr;
            }

            .pm-stat-cards {
                grid-template-columns: repeat(2, 1fr);
            }

            .pm-metrics-row {
                grid-template-columns: repeat(2, 1fr);
            }
        }
    </style>
</head>

<body>
    <div class="dashboard-shell">

        <!-- ═══════════════════════════════════
     SIDEBAR  (identik dengan semua halaman lain)
════════════════════════════════════ -->
        <aside class="sidebar">
            <a class="brand" href="dashboard_mahasiswa.php" aria-label="PrestasiIn dashboard">
                <?= icon_svg("trophy", "brand-icon") ?>
                <span>PrestasiIn</span>
            </a>

            <!-- Profile card → klik ke profil (halaman ini sendiri) -->
            <a class="profile-card" href="profile.php" style="text-decoration:none;cursor:pointer;"
                title="Lihat Profil Saya">
                <div class="avatar avatar-sm"><?= $initials ?></div>
                <div class="profile-info">
                    <h2><?= $profileName ?></h2>
                    <p>NRP <?= $profileNim ?></p>
                    <span><?= $profileMajor ?></span>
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

        <!-- ═══════════════════════════════════
     KONTEN UTAMA
════════════════════════════════════ -->
        <main class="content">

            <!-- Topbar -->
            <header class="topbar">
                <h1>
                    <a href="dashboard_mahasiswa.php" class="breadcrumb-link">Mahasiswa</a>
                    <span class="breadcrumb-sep">›</span>
                    Profile Mahasiswa
                </h1>
                <div class="top-actions" aria-label="Aksi cepat">
                    <button class="icon-button" type="button" aria-label="Cari">
                        <?= icon_svg("search") ?>
                    </button>
                    <a class="icon-button<?= $notif_unread
                        ? " has-badge"
                        : "" ?>" href="notifications.php"
                        aria-label="Notifikasi">
                        <?= icon_svg("bell") ?>
                        <?php if ($notif_unread): ?>
                            <span class="badge-dot"><?= min(
                                $notif_unread,
                                9,
                            ) ?></span>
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

            <!-- ══ HERO BANNER ══ -->
            <div class="pm-hero">
                <div class="pm-hero-grid">
                    <div class="pm-avatar-wrap">
                        <div class="pm-avatar">
                            <?php if (!empty($profile["photo"])): ?>
                                <img src="../uploads/<?= htmlspecialchars(
                                    $profile["photo"],
                                ) ?>"
                                    alt="Foto <?= $profileName ?>">
                            <?php else: ?>
                                <?= $initials ?>
                            <?php endif; ?>
                        </div>
                        <label class="pm-avatar-edit" for="avatarInput" title="Ganti foto profil">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                                stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8
                                 a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z" />
                                <circle cx="12" cy="13" r="4" />
                            </svg>
                            <input type="file" id="avatarInput" accept="image/*" style="display:none;"
                                onchange="uploadAvatar(this)">
                        </label>
                    </div>

                    <div class="pm-hero-info">
                        <h1><?= $profileName ?></h1>
                        <p class="pm-hero-sub">NRP <?= $profileNim ?> · <?= $profileMajor ?></p>
                        <div class="pm-hero-tags">
                            <?php if ($profileAngk !== "-"): ?>
                                <span class="pm-tag pm-tag-blue">TRI</span>
                                <span class="pm-tag pm-tag-gray">Angkatan <?= $profileAngk ?></span>
                            <?php endif; ?>
                            <?php if ($profileSem !== "-"): ?>
                                <span class="pm-tag pm-tag-gray">Semester <?= $profileSem ?></span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div style="margin-left:auto; align-self:flex-start;">
                        <a class="pm-edit-btn" href="edit_profile.php">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                                stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7" />
                                <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z" />
                            </svg>
                            Edit Profil
                        </a>
                    </div>
                </div>

                <!-- Stats strip inside hero -->
                <div class="pm-stats-strip">
                    <div class="pm-stat-item">
                        <strong><?= (int) $stat["total"] ?></strong>
                        <span>Prestasi</span>
                    </div>
                    <div class="pm-stat-item">
                        <strong><?= $reputasi ?></strong>
                        <span>Poin Reputasi</span>
                    </div>
                    <div class="pm-stat-item">
                        <strong><?= $lombaAktif ?></strong>
                        <span>Tim Diikuti</span>
                    </div>
                </div>
            </div><!-- /pm-hero -->

            <!-- ══ TABS (anchor-based, semua section tampil sekaligus) ══ -->
            <div class="pm-tabs" id="pmTabs">
                <a class="pm-tab active" href="#sec-informasi" data-target="sec-informasi">Informasi Pribadi</a>
                <a class="pm-tab" href="#sec-statistik" data-target="sec-statistik">Statistik Prestasi</a>
                <a class="pm-tab" href="#sec-riwayat" data-target="sec-riwayat">Riwayat Lomba</a>
            </div>

            <!-- ════════════════════════════════════
         SECTION 1 – INFORMASI PRIBADI
    ════════════════════════════════════ -->
            <div id="sec-informasi" class="pm-section">
                <div class="pm-info-grid">

                    <!-- Biodata only (kiri, lebih lebar) -->
                    <div>
                        <div class="pm-card">
                            <p class="pm-card-title">BIODATA</p>
                            <div class="pm-bio-grid">
                                <div class="pm-field">
                                    <label>Nama Lengkap</label>
                                    <div class="pm-field-val"><?= $profileName ?></div>
                                </div>
                                <div class="pm-field">
                                    <label>NRP</label>
                                    <div class="pm-field-val"><?= $profileNim ?></div>
                                </div>
                                <div class="pm-field">
                                    <label>Email Institusi</label>
                                    <div class="pm-field-val"><?= $profileEmail ?></div>
                                </div>
                                <div class="pm-field">
                                    <label>Nomor Telepon</label>
                                    <div class="pm-field-val"><?= $profilePhone ?></div>
                                </div>
                                <div class="pm-field">
                                    <label>Program Studi</label>
                                    <div class="pm-field-val"><?= $profileMajor ?></div>
                                </div>
                                <div class="pm-field">
                                    <label>Angkatan</label>
                                    <div class="pm-field-val"><?= $profileAngk ?></div>
                                </div>
                                <div class="pm-field">
                                    <label>IPK Terakhir</label>
                                    <div class="pm-field-val">
                                        <?= $profileIpk ?>
                                        <span class="eye-icon" title="Tampilkan/sembunyikan IPK"
                                            onclick="toggleIpk(this)">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16"
                                                viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                                stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" />
                                                <circle cx="12" cy="12" r="3" />
                                            </svg>
                                        </span>
                                    </div>
                                </div>
                                <div class="pm-field">
                                    <label>Semester</label>
                                    <div class="pm-field-val"><?= $profileSem ?>
                                        <?= $profileSem !== "-"
                                            ? "(Ganjil)"
                                            : "" ?></div>
                                </div>
                                <?php if ($profileBio): ?>
                                    <div class="pm-field pm-field-full">
                                        <label>Bio</label>
                                        <div class="pm-bio-text"><?= $profileBio ?></div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div><!-- /kiri: Biodata -->

                    <!-- Kanan: Skills + Dokumen (stack vertikal) -->
                    <div style="display:flex;flex-direction:column;gap:20px;">

                        <!-- Skills & Minat -->
                        <div class="pm-card">
                            <p class="pm-card-title">KEAHLIAN &amp; MINAT</p>
                            <?php
                            $chipColors = [
                                "pm-chip-blue",
                                "pm-chip-cyan",
                                "pm-chip-orange",
                                "pm-chip-violet",
                                "pm-chip-green",
                            ];
                            // $skillsList kosong sampai kolom skills ditambah ke tabel users
                            $displaySkills = $skillsList;
                            ?>
                            <div class="pm-skills-wrap">
                                <?php foreach (
                                    $displaySkills
                                    as $i => $skill
                                ): ?>
                                    <span
                                        class="pm-skill-chip <?= $chipColors[
                                            $i % count($chipColors)
                                        ] ?>"><?= htmlspecialchars(
    $skill,
) ?></span>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- Dokumen Akademik -->
                        <div class="pm-card">
                            <p class="pm-card-title">DOKUMEN AKADEMIK</p>
                            <div class="pm-doc-list">
                                <?php foreach ($dokumen as $doc): ?>
                                    <a class="pm-doc-item" href="<?= htmlspecialchars(
                                        $doc["file_path"],
                                    ) ?>" target="_blank"
                                        rel="noopener">
                                        <div class="pm-doc-icon">
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                                                stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                                stroke-linejoin="round">
                                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                                                <polyline points="14 2 14 8 20 8" />
                                                <line x1="16" y1="13" x2="8" y2="13" />
                                                <line x1="16" y1="17" x2="8" y2="17" />
                                            </svg>
                                        </div>
                                        <div class="pm-doc-info">
                                            <strong><?= htmlspecialchars(
                                                $doc["file_name"],
                                            ) ?></strong>
                                            <span>PDF Document</span>
                                        </div>
                                        <div class="pm-doc-dl" title="Unduh">
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                                                stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                                stroke-linejoin="round">
                                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                                                <polyline points="7 10 12 15 17 10" />
                                                <line x1="12" y1="15" x2="12" y2="3" />
                                            </svg>
                                        </div>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>

                    </div><!-- /kanan: Skills + Dokumen -->

                </div><!-- /pm-info-grid -->
            </div><!-- /sec-informasi -->


            <!-- ════════════════════════════════════
         SECTION 2 – STATISTIK PRESTASI
    ════════════════════════════════════ -->
            <div id="sec-statistik" class="pm-section">

                <!-- Summary mini-cards -->
                <div class="pm-stat-cards">
                    <div class="pm-stat-mini">
                        <strong><?= (int) $stat["total"] ?></strong>
                        <div class="mini-label">Total Prestasi</div>
                    </div>
                    <div class="pm-stat-mini">
                        <strong class="mini-sub-blue"><?= (int) $stat[
                            "approved"
                        ] ?></strong>
                        <div class="mini-label">Terverifikasi</div>
                        <div class="mini-sub mini-sub-blue"><?= (int) $stat[
                            "approved"
                        ] ?></div>
                    </div>
                    <div class="pm-stat-mini">
                        <strong><?= $peringkat > 0
                            ? "#" . $peringkat
                            : "-" ?></strong>
                        <div class="mini-label">Peringkat Nasional</div>
                    </div>
                    <div class="pm-stat-mini">
                        <strong>★ <?= $levelComp ?></strong>
                        <div class="mini-label">Level Kompetensi</div>
                    </div>
                </div>

                <!-- Bar chart -->
                <div class="pm-chart-wrap">
                    <div class="pm-chart-header">
                        <h3>STATISTIK PRESTASI</h3>
                        <form method="get" style="margin:0;">
                            <input type="hidden" name="tab" value="statistik">
                            <select class="pm-year-sel" name="year" onchange="this.form.submit()">
                                <?php for (
                                    $y = date("Y");
                                    $y >= date("Y") - 4;
                                    $y--
                                ): ?>
                                    <option value="<?= $y ?>" <?= $y === $year
    ? "selected"
    : "" ?>>
                                        Tahun <?= $y ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </form>
                    </div>

                    <?php
                    $maxVal = max(array_values($monthlyStats)) ?: 1;
                    $months = [
                        "JAN",
                        "FEB",
                        "MAR",
                        "APR",
                        "MEI",
                        "JUN",
                        "JUL",
                        "AGS",
                        "SEP",
                        "OKT",
                        "NOV",
                        "DES",
                    ];
                    $svgW = 780;
                    $svgH = 200;
                    $barW = 44;
                    $gap = ($svgW - 12 * $barW) / 13;
                    $maxBarH = 150;
                    ?>
                    <div class="pm-barchart">
                        <svg viewBox="0 0 <?= $svgW ?> <?= $svgH +
     30 ?>" xmlns="http://www.w3.org/2000/svg"
                            aria-label="Statistik prestasi <?= $year ?>">
                            <!-- Grid lines -->
                            <?php for ($g = 0; $g <= 4; $g++): ?>
                                <?php $gy = 20 + ($maxBarH / 4) * $g; ?>
                                <line x1="0" y1="<?= $gy ?>" x2="<?= $svgW ?>" y2="<?= $gy ?>" stroke="#f1f5f9"
                                    stroke-width="1" />
                            <?php endfor; ?>

                            <!-- Bars -->
                            <?php foreach ($monthlyStats as $m => $val): ?>
                                <?php
                                $idx = $m - 1;
                                $x = $gap + $idx * ($barW + $gap);
                                $barH = ($val / $maxVal) * $maxBarH;
                                $y = 20 + $maxBarH - $barH;
                                $fill = $val > 0 ? "#1e40af" : "#e8edf5";
                                $textY = $svgH + 18;
                                ?>
                                <rect x="<?= round($x) ?>" y="<?= round(
    $y,
) ?>" width="<?= $barW ?>"
                                    height="<?= round(
                                        $barH ?: 6,
                                    ) ?>" rx="6" fill="<?= $fill ?>"
                                    opacity="<?= $val > 0 ? "1" : "0.5" ?>" />
                                <text x="<?= round(
                                    $x + $barW / 2,
                                ) ?>" y="<?= $textY ?>" text-anchor="middle" font-size="10"
                                    fill="#94a3b8" font-family="Inter,sans-serif" font-weight="600">
                                    <?= $months[$idx] ?>
                                </text>
                            <?php endforeach; ?>
                        </svg>
                    </div>

                    <!-- Metrics row -->
                    <div class="pm-metrics-row">
                        <div class="pm-metric">
                            <span class="met-val"><?= (int) $stat[
                                "total"
                            ] ?></span>
                            <div class="met-label">Total Prestasi</div>
                        </div>
                        <div class="pm-metric">
                            <span class="met-val met-val-blue"><?= (int) $stat[
                                "approved"
                            ] ?></span>
                            <div class="met-label">Terverifikasi</div>
                        </div>
                        <div class="pm-metric">
                            <span class="met-val"><?= $peringkat > 0
                                ? "#" . $peringkat
                                : "-" ?></span>
                            <div class="met-label">Peringkat Nasional</div>
                        </div>
                        <div class="pm-metric">
                            <span class="met-val">
                                <span class="met-sub">★ <?= $levelComp ?></span>
                            </span>
                            <div class="met-label">Level Kompetensi</div>
                        </div>
                    </div>
                </div><!-- /pm-chart-wrap -->

            </div><!-- /sec-statistik -->


            <!-- ════════════════════════════════════
         SECTION 3 – RIWAYAT LOMBA
    ════════════════════════════════════ -->
            <div id="sec-riwayat" class="pm-section">
                <div class="pm-riwayat-wrap">
                    <div class="pm-riwayat-header">
                        <h3>RIWAYAT LOMBA TERBARU</h3>
                        <a href="achievements.php">Lihat Semua Riwayat</a>
                    </div>

                    <?php if (empty($riwayatLomba)): ?>
                        <div class="pm-empty">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="8" r="6" />
                                <path d="M8 14l-4 8h16l-4-8" />
                            </svg>
                            <p>Belum ada riwayat lomba yang tercatat.</p>
                        </div>
                    <?php else: ?>
                        <table class="pm-table">
                            <thead>
                                <tr>
                                    <th>KOMPETISI</th>
                                    <th>KATEGORI</th>
                                    <th>TANGGAL</th>
                                    <th>STATUS</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($riwayatLomba as $r): ?>
                                    <tr>
                                        <td>
                                            <div class="pm-comp-name">
                                                <?= htmlspecialchars(
                                                    $r["competition_name"],
                                                ) ?>
                                            </div>
                                            <div class="pm-comp-sub">
                                                <?= htmlspecialchars(
                                                    $r["achievement_title"] ??
                                                        "",
                                                ) ?>
                                            </div>
                                        </td>
                                        <td><?= ucfirst(
                                            htmlspecialchars($r["level"]),
                                        ) ?></td>
                                        <td><?= tglId($r["created_at"]) ?></td>
                                        <td><?= statusBadge(
                                            $r["verification_status"],
                                        ) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div><!-- /pm-riwayat-wrap -->
            </div><!-- /sec-riwayat -->

        </main>

    </div><!-- /dashboard-shell -->

    <script>
        /* ── Anchor tab: smooth scroll + active highlight ────── */
        document.querySelectorAll('#pmTabs .pm-tab').forEach(tab => {
            tab.addEventListener('click', e => {
                e.preventDefault();
                const target = document.getElementById(tab.dataset.target);
                if (target) target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                document.querySelectorAll('#pmTabs .pm-tab').forEach(t => t.classList.remove('active'));
                tab.classList.add('active');
            });
        });

        /* IntersectionObserver: update active tab on scroll */
        const pmSections = document.querySelectorAll('.pm-section');
        const pmObs = new IntersectionObserver(entries => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const id = entry.target.id;
                    document.querySelectorAll('#pmTabs .pm-tab').forEach(t => {
                        t.classList.toggle('active', t.dataset.target === id);
                    });
                }
            });
        }, { threshold: 0.3 });
        pmSections.forEach(s => pmObs.observe(s));

        /* ── Toggle IPK visibility ────────────────────────────── */
        function toggleIpk(el) {
            const val = el.closest('.pm-field-val');
            const textNode = [...val.childNodes].find(n => n.nodeType === 3 && n.textContent.trim());
            if (!textNode) return;
            const real = el.dataset.real || textNode.textContent.trim();
            if (!el.dataset.real) {
                el.dataset.real = real;
                textNode.textContent = ' ●●●● ';
            } else {
                textNode.textContent = ' ' + real + ' ';
                delete el.dataset.real;
            }
        }

        /* ── Avatar upload (AJAX ke upload_avatar.php) ────────── */
        function uploadAvatar(input) {
            if (!input.files || !input.files[0]) return;
            const formData = new FormData();
            formData.append('avatar', input.files[0]);
            fetch('../process/upload_avatar.php', { method: 'POST', body: formData })
                .then(r => r.json())
                .then(data => {
                    if (data.success) { location.reload(); }
                    else { alert('Gagal mengunggah foto: ' + (data.message || '')); }
                })
                .catch(() => alert('Terjadi kesalahan saat mengunggah foto.'));
        }
    </script>

</body>

</html>
