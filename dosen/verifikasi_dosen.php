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

// ─── Get Active Tab ────────────────────────────────────────────

$activeTab = $_GET["tab"] ?? "tim_bimbingan";
if (!in_array($activeTab, ["tim_bimbingan", "prestasi", "berkas_dosen"])) {
    $activeTab = "tim_bimbingan";
}

// ─── Get Filter Status for Tim Bimbingan ───────────────────────

$filterStatus = $_GET["filter"] ?? "all";
if (!in_array($filterStatus, ["all", "pending", "accepted", "rejected"])) {
    $filterStatus = "all";
}

$filterStatusLabel = [
    "all" => "Semua Permintaan",
    "pending" => "Menunggu",
    "accepted" => "Disetujui",
    "rejected" => "Ditolak",
];

// ─── Count Mentoring Requests by Status ────────────────────────

$countQuery = "
    SELECT
        COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_count,
        COUNT(CASE WHEN status = 'accepted' THEN 1 END) as accepted_count,
        COUNT(CASE WHEN status = 'rejected' THEN 1 END) as rejected_count,
        COUNT(*) as total_count
    FROM mentoring_requests
    WHERE lecturer_id = $dosenId
";
$countResult = mysqli_query($conn, $countQuery);
$counts = mysqli_fetch_assoc($countResult);

$pendingCount = $counts["pending_count"] ?? 0;
$acceptedCount = $counts["accepted_count"] ?? 0;
$rejectedCount = $counts["rejected_count"] ?? 0;
$totalCount = $counts["total_count"] ?? 0;

// ─── Get Mentoring Requests for Tim Bimbingan Tab ───────────────

$whereConditions = ["mr.lecturer_id = $dosenId"];

// Apply status filter
switch ($filterStatus) {
    case "pending":
        $whereConditions[] = "mr.status = 'pending'";
        break;
    case "accepted":
        $whereConditions[] = "mr.status = 'accepted'";
        break;
    case "rejected":
        $whereConditions[] = "mr.status = 'rejected'";
        break;
}

$whereClause = implode(" AND ", $whereConditions);

$requestsQuery = "
    SELECT
        mr.id,
        mr.student_id,
        mr.competition_id,
        mr.message,
        mr.status,
        mr.created_at,
        u.name as student_name,
        u.major as student_major,
        u.identity_document,
        t.id as team_id,
        t.team_name,
        c.title as competition_title,
        c.category as competition_category,
        c.poster,
        c.level
    FROM mentoring_requests mr
    JOIN users u ON u.id = mr.student_id
    LEFT JOIN competitions c ON c.id = mr.competition_id
    LEFT JOIN teams t ON t.leader_id = mr.student_id AND (c.id IS NULL OR t.competition_id = c.id)
    WHERE $whereClause
    ORDER BY mr.created_at DESC
";

$requestsResult = mysqli_query($conn, $requestsQuery);
$requests = [];
if ($requestsResult) {
    while ($row = mysqli_fetch_assoc($requestsResult)) {
        $requests[] = $row;
    }
}

// ─── Get Achievements for Prestasi Tab ────────────────────────

// Get achievements from students under this lecturer's teams
$achievementsQuery = "
    SELECT DISTINCT
        a.id,
        a.user_id,
        a.achievement_title,
        a.competition_name,
        a.level,
        a.year,
        a.certificate_file,
        a.verification_status,
        a.created_at,
        a.verified_at,
        u.name as student_name,
        u.major as student_major,
        u.identity_document,
        ts.status as supervisor_status
    FROM achievements a
    JOIN users u ON u.id = a.user_id
    JOIN team_members tm ON tm.user_id = u.id
    JOIN team_supervisors ts ON ts.team_id = tm.team_id
    WHERE ts.lecturer_id = $dosenId
    ORDER BY a.created_at DESC
";

$achievementsResult = mysqli_query($conn, $achievementsQuery);
$achievements = [];
if ($achievementsResult) {
    while ($row = mysqli_fetch_assoc($achievementsResult)) {
        $achievements[] = $row;
    }
}

// Count achievements by verification status
$achievementsCountQuery = "
    SELECT DISTINCT
        COUNT(CASE WHEN a.verification_status = 'pending' THEN 1 END) as pending_achievements,
        COUNT(CASE WHEN a.verification_status = 'approved' THEN 1 END) as approved_achievements,
        COUNT(CASE WHEN a.verification_status = 'rejected' THEN 1 END) as rejected_achievements
    FROM achievements a
    JOIN team_members tm ON tm.user_id = a.user_id
    JOIN team_supervisors ts ON ts.team_id = tm.team_id
    WHERE ts.lecturer_id = $dosenId
";

$achievementsCountResult = mysqli_query($conn, $achievementsCountQuery);
$achievementsCounts = mysqli_fetch_assoc($achievementsCountResult) ?: [
    "pending_achievements" => 0,
    "approved_achievements" => 0,
    "rejected_achievements" => 0,
];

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

function getStatusBadgeColor($status)
{
    switch ($status) {
        case "pending":
            return "#fbbf24"; // amber
        case "accepted":
            return "#dbeafe"; // blue
        case "rejected":
            return "#fee2e2"; // red
        default:
            return "#f3f4f6"; // gray
    }
}

function getStatusBadgeTextColor($status)
{
    switch ($status) {
        case "pending":
            return "#92400e"; // amber text
        case "accepted":
            return "#1e40af"; // blue text
        case "rejected":
            return "#991b1b"; // red text
        default:
            return "#374151"; // gray text
    }
}

function getStatusLabel($status)
{
    switch ($status) {
        case "pending":
            return "Menunggu";
        case "accepted":
            return "Disetujui";
        case "rejected":
            return "Ditolak";
        default:
            return $status;
    }
}

function getAchievementLevelLabel($level)
{
    switch ($level) {
        case "internal":
            return "INTERNAL";
        case "regional":
            return "REGIONAL";
        case "nasional":
            return "NASIONAL";
        case "internasional":
            return "INTERNASIONAL";
        default:
            return strtoupper($level ?? "");
    }
}

function getAchievementVerificationStatus($status)
{
    switch ($status) {
        case "pending":
            return "Menunggu";
        case "approved":
            return "Disetujui";
        case "rejected":
            return "Ditolak";
        default:
            return $status;
    }
}

function getAchievementStatusColor($status)
{
    switch ($status) {
        case "pending":
            return "#fbbf24"; // amber
        case "approved":
            return "#dbeafe"; // blue
        case "rejected":
            return "#fee2e2"; // red
        default:
            return "#f3f4f6"; // gray
    }
}

function getAchievementStatusTextColor($status)
{
    switch ($status) {
        case "pending":
            return "#92400e"; // amber text
        case "approved":
            return "#1e40af"; // blue text
        case "rejected":
            return "#991b1b"; // red text
        default:
            return "#374151"; // gray text
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Dosen – PrestasiIn</title>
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
            padding: 32px;
        }

        /* ── Tabs Navigation ── */
        .tabs-nav {
            display: flex;
            gap: 32px;
            border-bottom: 2px solid var(--line);
            margin-bottom: 32px;
            padding-bottom: 0;
        }

        .tab-button {
            padding: 16px 0;
            border: none;
            background: transparent;
            color: var(--muted);
            font-size: 16px;
            font-weight: 500;
            cursor: pointer;
            position: relative;
            white-space: nowrap;
            transition: color .2s;
        }

        .tab-button:hover {
            color: var(--ink);
        }

        .tab-button.active {
            color: var(--blue);
        }

        .tab-button.active::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            right: 0;
            height: 2px;
            background: var(--blue);
        }

        /* ── Page Header ── */
        .page-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            margin-bottom: 24px;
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
            gap: 12px;
            margin-bottom: 24px;
            flex-wrap: wrap;
        }

        .filter-button {
            padding: 8px 16px;
            border: 1px solid var(--line);
            border-radius: 24px;
            background: var(--surface);
            color: var(--ink);
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: all .2s;
            white-space: nowrap;
        }

        .filter-button:hover {
            border-color: var(--blue);
            color: var(--blue);
        }

        .filter-button.active {
            background: var(--blue);
            color: white;
            border-color: var(--blue);
        }

        .filter-badge {
            display: inline-block;
            margin-left: 4px;
            padding: 2px 6px;
            background: rgba(0, 0, 0, 0.1);
            border-radius: 12px;
            font-size: 12px;
            font-weight: 700;
        }

        /* ── Requests Grid ── */
        .requests-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }

        .request-card {
            display: flex;
            flex-direction: column;
            border: 1px solid var(--line);
            border-radius: 12px;
            background: var(--surface);
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
            transition: box-shadow .2s, transform .2s;
        }

        .request-card:hover {
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            transform: translateY(-2px);
        }

        .request-header {
            padding: 16px;
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            border-bottom: 1px solid var(--line);
            gap: 12px;
        }

        .request-info {
            flex: 1;
            min-width: 0;
        }

        .request-competition {
            display: inline-block;
            margin-bottom: 8px;
            padding: 4px 10px;
            background: #fef3c7;
            color: #92400e;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .request-title {
            font-size: 16px;
            font-weight: 700;
            margin: 0 0 4px 0;
            word-break: break-word;
        }

        .request-status {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
            text-transform: capitalize;
        }

        /* ── Team Leader Section ── */
        .request-leader {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 16px;
            border-bottom: 1px solid var(--line);
        }

        .leader-avatar {
            display: grid;
            place-items: center;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, #1f73c9 0%, #4f98ff 100%);
            color: white;
            font-size: 14px;
            font-weight: 600;
            flex-shrink: 0;
            overflow: hidden;
        }

        .leader-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .leader-info {
            flex: 1;
            min-width: 0;
        }

        .leader-name {
            font-size: 14px;
            font-weight: 600;
            margin: 0;
            word-break: break-word;
        }

        .leader-role {
            font-size: 12px;
            color: var(--muted);
            margin: 2px 0 0 0;
        }

        .request-time {
            position: absolute;
            top: 16px;
            right: 16px;
            font-size: 12px;
            color: var(--muted);
            white-space: nowrap;
        }

        /* ── Message Section ── */
        .request-message {
            padding: 16px;
            border-bottom: 1px solid var(--line);
        }

        .message-label {
            font-size: 11px;
            font-weight: 700;
            color: var(--muted);
            text-transform: uppercase;
            margin-bottom: 8px;
        }

        .message-text {
            font-size: 13px;
            color: var(--ink);
            line-height: 1.5;
            max-height: 120px;
            overflow: hidden;
            display: -webkit-box;
            -webkit-line-clamp: 4;
            -webkit-box-orient: vertical;
            border-left: 3px solid var(--blue);
            padding-left: 12px;
            margin: 0;
        }

        /* ── Actions Section ── */
        .request-actions {
            padding: 12px 16px;
            display: flex;
            gap: 8px;
        }

        .btn-reject {
            flex: 1;
            padding: 10px;
            border: 1.5px solid #ef4444;
            border-radius: 8px;
            background: transparent;
            color: #ef4444;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: all .2s;
        }

        .btn-reject:hover {
            background: #fee2e2;
        }

        .btn-approve {
            flex: 1;
            padding: 10px;
            border: none;
            border-radius: 8px;
            background: var(--blue);
            color: white;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: background .2s;
        }

        .btn-approve:hover {
            background: #1e63b0;
        }

        .btn-approve:disabled,
        .btn-reject:disabled {
            opacity: 0.5;
            cursor: not-allowed;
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

            .requests-grid {
                grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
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

            .main-content {
                padding: 16px;
            }

            .requests-grid {
                grid-template-columns: 1fr;
                gap: 16px;
            }

            .page-header-text h2 {
                font-size: 22px;
            }

            .tabs-nav {
                gap: 16px;
            }

            .tab-button {
                font-size: 14px;
                padding: 12px 0;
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

        /* ── Berkas Dosen Styles ── */
        .breadcrumb {
            font-size: 13px;
            color: var(--muted);
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .breadcrumb span {
            color: var(--blue);
            font-weight: 600;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 24px;
            margin-bottom: 40px;
        }
        .stat-card {
            background: var(--surface);
            border: 1px solid var(--line);
            border-radius: 12px;
            padding: 24px;
            display: flex;
            flex-direction: column;
        }
        .stat-card-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 16px;
        }
        .stat-icon-wrapper {
            width: 40px;
            height: 40px;
            border-radius: 8px;
            display: grid;
            place-items: center;
        }
        .bg-blue-light { background: #eff6ff; color: #3b82f6; }
        .bg-orange-light { background: #fff7ed; color: #f97316; }
        .bg-gray-light { background: #f3f4f6; color: #6b7280; }
        .stat-label {
            font-size: 14px;
            font-weight: 600;
            color: var(--muted);
        }
        .stat-value {
            font-size: 36px;
            font-weight: 700;
            color: var(--ink);
            line-height: 1;
            margin-bottom: 8px;
        }
        .stat-desc {
            font-size: 13px;
            color: var(--muted);
            display: flex;
            align-items: center;
            gap: 4px;
        }
        .text-blue { color: #2563eb; font-weight: 500; }
        .progress-bar {
            width: 100%;
            height: 6px;
            background: #e5e7eb;
            border-radius: 3px;
            overflow: hidden;
            margin-top: 8px;
        }
        .progress-fill {
            height: 100%;
            background: var(--blue);
            border-radius: 3px;
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        .section-title {
            font-size: 18px;
            font-weight: 700;
            color: var(--ink);
            margin: 0;
        }
        .section-actions {
            display: flex;
            gap: 12px;
        }
        .btn-filter, .btn-sort {
            padding: 8px 16px;
            background: #f3f4f6;
            border: none;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            color: var(--ink);
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .btn-filter:hover, .btn-sort:hover {
            background: #e5e7eb;
        }

        .list-antrean {
            display: flex;
            flex-direction: column;
            gap: 16px;
            margin-bottom: 40px;
        }
        .antrean-card {
            background: var(--surface);
            border: 1px solid var(--line);
            border-radius: 12px;
            padding: 20px 24px;
            display: flex;
            align-items: center;
            gap: 20px;
        }
        .antrean-icon {
            width: 56px;
            height: 56px;
            border-radius: 12px;
            display: grid;
            place-items: center;
            flex-shrink: 0;
        }
        .antrean-content {
            flex: 1;
        }
        .antrean-title {
            font-size: 16px;
            font-weight: 700;
            color: var(--ink);
            margin: 0 0 8px 0;
        }
        .antrean-meta {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .antrean-badge {
            font-size: 11px;
            font-weight: 700;
            padding: 4px 8px;
            background: #f3f4f6;
            color: #4b5563;
            border-radius: 4px;
            letter-spacing: 0.5px;
        }
        .antrean-user {
            font-size: 13px;
            color: var(--muted);
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .antrean-actions {
            display: flex;
            gap: 12px;
        }
        .btn-outline-blue {
            padding: 8px 16px;
            border: 1px solid var(--blue);
            background: transparent;
            color: var(--blue);
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
        }
        .btn-outline-red {
            padding: 8px 16px;
            border: 1px solid #ef4444;
            background: transparent;
            color: #ef4444;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
        }
        .btn-solid-blue {
            padding: 8px 16px;
            border: none;
            background: var(--blue);
            color: white;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
        }

        .bottom-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 24px;
        }
        .chart-card {
            background: var(--surface);
            border: 1px solid var(--line);
            border-radius: 12px;
            padding: 24px;
        }
        .chart-title {
            font-size: 18px;
            font-weight: 700;
            margin: 0 0 24px 0;
        }
        .chart-container {
            height: 200px;
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 16px;
            padding-bottom: 24px;
            border-bottom: 1px solid var(--line);
            position: relative;
        }
        .chart-bar-wrapper {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
            align-items: center;
            height: 100%;
        }
        .chart-bar {
            width: 100%;
            max-width: 60px;
            background: #e5e7eb;
            border-radius: 4px 4px 0 0;
        }
        .chart-bar.active {
            background: #3b82f6;
        }
        .chart-labels {
            display: flex;
            justify-content: space-between;
            padding-top: 12px;
        }
        .chart-label {
            flex: 1;
            text-align: center;
            font-size: 12px;
            color: var(--muted);
            text-transform: uppercase;
        }
        .help-card {
            background: var(--blue);
            border-radius: 12px;
            padding: 32px 24px;
            color: white;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .help-title {
            font-size: 20px;
            font-weight: 700;
            margin: 0 0 12px 0;
        }
        .help-desc {
            font-size: 14px;
            line-height: 1.5;
            margin: 0 0 24px 0;
            opacity: 0.9;
        }
        .btn-white {
            padding: 12px 24px;
            background: white;
            color: var(--blue);
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            text-align: center;
        }

        @media (max-width: 1200px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .bottom-grid {
                grid-template-columns: 1fr;
            }
        }
        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            .antrean-card {
                flex-direction: column;
                align-items: flex-start;
            }
            .antrean-actions {
                width: 100%;
                justify-content: space-between;
                margin-top: 12px;
            }
        }

        /* ── CSS Variables ── */
        :root {
            --blue: #1f73c9;
            --ink: #111827;
            --muted: #6b7280;
            --line: #dbe3ef;
            --surface: #ffffff;
            --page: #f4f7fb;
            --shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }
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
                <a class="menu-item" href="tim_bimbingan.php">
                    <?= icon_svg("users", "menu-icon") ?>
                    Tim Bimbingan
                </a>
                <a class="menu-item active" href="verifikasi_dosen.php">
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
                <h1>Verifikasi Dosen</h1>
                <?php include "../components/dosen_topbar_actions.php"; ?>
            </header>

            <!-- Main Content -->
            <main class="main-content">

                <!-- Tabs Navigation -->
                <div class="tabs-nav">
                    <button class="tab-button <?= $activeTab === "tim_bimbingan"
                        ? "active"
                        : "" ?>"
                            onclick="window.location.href='?tab=tim_bimbingan&filter=<?= htmlspecialchars(
                                $filterStatus,
                            ) ?>'">
                        Tim Bimbingan
                    </button>
                    <button class="tab-button <?= $activeTab === "prestasi"
                        ? "active"
                        : "" ?>"
                            onclick="window.location.href='?tab=prestasi'">
                        Prestasi
                    </button>
                    <button class="tab-button <?= $activeTab === "berkas_dosen"
                        ? "active"
                        : "" ?>"
                            onclick="window.location.href='?tab=berkas_dosen'">
                        Berkas Dosen
                    </button>
                </div>

                <!-- ═── Tim Bimbingan Tab ───── -->
                <?php if ($activeTab === "tim_bimbingan"): ?>

                    <!-- Page Header -->
                    <div class="page-header">
                        <div class="page-header-text">
                            <h2>Verifikasi Tim Bimbingan</h2>
                            <p>Kelola permintaan bimbingan mahasiswa untuk kompetisi dan riset.</p>
                        </div>
                    </div>

                    <!-- Filters -->
                    <div class="filters-section">
                        <a href="?tab=tim_bimbingan&filter=all" class="filter-button <?= $filterStatus ===
                        "all"
                            ? "active"
                            : "" ?>">
                            Semua Permintaan
                            <span class="filter-badge"><?= $totalCount ?></span>
                        </a>
                        <a href="?tab=tim_bimbingan&filter=pending" class="filter-button <?= $filterStatus ===
                        "pending"
                            ? "active"
                            : "" ?>">
                            Menunggu
                            <span class="filter-badge"><?= $pendingCount ?></span>
                        </a>
                        <a href="?tab=tim_bimbingan&filter=accepted" class="filter-button <?= $filterStatus ===
                        "accepted"
                            ? "active"
                            : "" ?>">
                            Disetujui
                            <span class="filter-badge"><?= $acceptedCount ?></span>
                        </a>
                        <a href="?tab=tim_bimbingan&filter=rejected" class="filter-button <?= $filterStatus ===
                        "rejected"
                            ? "active"
                            : "" ?>">
                            Ditolak
                            <span class="filter-badge"><?= $rejectedCount ?></span>
                        </a>
                    </div>

                    <!-- Requests Grid -->
                    <?php if (count($requests) > 0): ?>
                    <div class="requests-grid">
                        <?php foreach ($requests as $request):

                            $statusBgColor = getStatusBadgeColor(
                                $request["status"],
                            );
                            $statusTextColor = getStatusBadgeTextColor(
                                $request["status"],
                            );
                            $statusLabel = getStatusLabel($request["status"]);
                            ?>
                        <div class="request-card" data-search="<?= htmlspecialchars(
                            strtolower(
                                $request["team_name"] .
                                    " " .
                                    $request["student_name"],
                            ),
                        ) ?>">

                            <!-- Request Header -->
                            <div class="request-header" style="position: relative;">
                                <div class="request-info">
                                    <?php if (
                                        !empty($request["competition_category"])
                                    ): ?>
                                        <span class="request-competition">
                                            <?= htmlspecialchars(
                                                $request[
                                                    "competition_category"
                                                ],
                                            ) ?>
                                        </span>
                                    <?php endif; ?>
                                    <h3 class="request-title">
                                        <?= htmlspecialchars(
                                            $request["team_name"] ??
                                                "Tim Tanpa Nama",
                                        ) ?>
                                    </h3>
                                </div>
                                <span class="request-status" style="background-color: <?= $statusBgColor ?>; color: <?= $statusTextColor ?>;">
                                    <?= $statusLabel ?>
                                </span>
                                <span class="request-time">
                                    <?= timeAgo($request["created_at"]) ?>
                                </span>
                            </div>

                            <!-- Team Leader -->
                            <div class="request-leader">
                                <div class="leader-avatar">
                                    <?php if (
                                        !empty($request["identity_document"]) &&
                                        file_exists(
                                            "../uploads/identity/" .
                                                $request["identity_document"],
                                        )
                                    ): ?>
                                        <img src="../uploads/identity/<?= htmlspecialchars(
                                            $request["identity_document"],
                                        ) ?>"
                                             alt="<?= htmlspecialchars(
                                                 $request["student_name"],
                                             ) ?>">
                                    <?php else: ?>
                                        <span><?= getInitials(
                                            $request["student_name"],
                                        ) ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="leader-info">
                                    <p class="leader-name"><?= htmlspecialchars(
                                        $request["student_name"],
                                    ) ?></p>
                                    <p class="leader-role">Ketua Tim • <?= htmlspecialchars(
                                        $request["student_major"] ?? "Jurusan",
                                    ) ?></p>
                                </div>
                            </div>

                            <!-- Message -->
                            <?php if (!empty($request["message"])): ?>
                            <div class="request-message">
                                <div class="message-label">Pesan Pengajuan</div>
                                <p class="message-text">
                                    "<?= htmlspecialchars(
                                        $request["message"],
                                    ) ?>"
                                </p>
                            </div>
                            <?php endif; ?>

                            <!-- Actions -->
                            <div class="request-actions">
                                <button class="btn-reject"
                                        onclick="handleRejectRequest(<?= $request[
                                            "id"
                                        ] ?>, event)"
                                        <?= $request["status"] !== "pending"
                                            ? "disabled"
                                            : "" ?>>
                                    Tolak
                                </button>
                                <button class="btn-approve"
                                        onclick="handleApproveRequest(<?= $request[
                                            "id"
                                        ] ?>, event)"
                                        <?= $request["status"] !== "pending"
                                            ? "disabled"
                                            : "" ?>>
                                    Setujui
                                </button>
                            </div>

                        </div>
                        <?php
                        endforeach; ?>
                    </div>
                    <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">📋</div>
                        <h3>Tidak Ada Permintaan</h3>
                        <p>Tidak ada permintaan bimbingan dengan status <?= htmlspecialchars(
                            $filterStatusLabel[$filterStatus] ?? "ini",
                        ) ?>.</p>
                    </div>
                    <?php endif; ?>

                <?php endif; ?>

                <!-- ─── Tab Prestasi Real Data ───── -->
                <?php if ($activeTab === "prestasi"): ?>
                    <div class="page-header" style="margin-bottom: 24px;">
                        <div class="page-header-text">
                            <h2>Verifikasi Prestasi Mahasiswa</h2>
                            <p>Tinjau dan verifikasi pencapaian mahasiswa bimbingan Anda.</p>
                        </div>
                    </div>

                    <!-- Stats Row -->
                    <div style="display: flex; gap: 16px; margin-bottom: 24px; flex-wrap: wrap;">
                        <div style="flex: 1; min-width: 140px; background: #fff7ed; border: 1px solid #fed7aa; border-radius: 10px; padding: 16px; text-align: center;">
                            <div style="font-size: 24px; font-weight: 800; color: #ea580c;"><?= (int) ($achievementsCounts[
                                "pending_achievements"
                            ] ?? 0) ?></div>
                            <div style="font-size: 12px; color: #9a3412; font-weight: 600; margin-top: 4px;">Menunggu Verifikasi</div>
                        </div>
                        <div style="flex: 1; min-width: 140px; background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 10px; padding: 16px; text-align: center;">
                            <div style="font-size: 24px; font-weight: 800; color: var(--blue);"><?= (int) ($achievementsCounts[
                                "approved_achievements"
                            ] ?? 0) ?></div>
                            <div style="font-size: 12px; color: #1e40af; font-weight: 600; margin-top: 4px;">Sudah Diverifikasi</div>
                        </div>
                        <div style="flex: 1; min-width: 140px; background: #fef2f2; border: 1px solid #fecaca; border-radius: 10px; padding: 16px; text-align: center;">
                            <div style="font-size: 24px; font-weight: 800; color: #dc2626;"><?= (int) ($achievementsCounts[
                                "rejected_achievements"
                            ] ?? 0) ?></div>
                            <div style="font-size: 12px; color: #991b1b; font-weight: 600; margin-top: 4px;">Ditolak</div>
                        </div>
                    </div>

                    <!-- Achievement List -->
                    <?php if (empty($achievements)): ?>
                        <div class="empty-state">
                            <div class="empty-state-icon">🏆</div>
                            <h3>Belum Ada Prestasi</h3>
                            <p>Mahasiswa bimbingan Anda belum menginputkan prestasi apapun.</p>
                        </div>
                    <?php else: ?>
                        <div style="display: flex; flex-direction: column; gap: 12px;">
                            <?php foreach ($achievements as $ach): ?>
                            <div class="request-card" style="display: flex; gap: 16px; align-items: flex-start;">
                                <div style="width: 44px; height: 44px; border-radius: 10px; background: #fef3c7; display: grid; place-items: center; flex-shrink: 0; color: #d97706; font-size: 20px;">🏆</div>
                                <div style="flex: 1; min-width: 0;">
                                    <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-bottom: 4px;">
                                        <span style="font-size: 14px; font-weight: 700; color: var(--ink);"><?= htmlspecialchars(
                                            $ach["achievement_title"] ?? "",
                                            ENT_QUOTES,
                                            "UTF-8",
                                        ) ?></span>
                                        <span style="padding: 2px 8px; border-radius: 999px; font-size: 10px; font-weight: 800; background: <?= getAchievementStatusColor(
                                            $ach["verification_status"] ?? "",
                                        ) ?>; color: <?= getAchievementStatusTextColor(
    $ach["verification_status"] ?? "",
) ?>;">
                                            <?= getAchievementVerificationStatus(
                                                $ach["verification_status"] ??
                                                    "",
                                            ) ?>
                                        </span>
                                        <?php if (!empty($ach["level"])): ?>
                                        <span style="padding: 2px 8px; border-radius: 999px; font-size: 10px; font-weight: 700; background: #e0e7ff; color: #3730a3;"><?= getAchievementLevelLabel(
                                            $ach["level"],
                                        ) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div style="font-size: 12px; color: var(--muted);">
                                        <span><?= htmlspecialchars(
                                            $ach["competition_name"] ?? "-",
                                            ENT_QUOTES,
                                            "UTF-8",
                                        ) ?></span>
                                        <?php if (
                                            !empty($ach["year"])
                                        ): ?> • <span><?= htmlspecialchars(
     $ach["year"],
     ENT_QUOTES,
     "UTF-8",
 ) ?></span><?php endif; ?>
                                    </div>
                                    <div style="font-size: 12px; color: var(--muted); margin-top: 4px;">
                                        👤 <?= htmlspecialchars(
                                            $ach["student_name"] ?? "-",
                                            ENT_QUOTES,
                                            "UTF-8",
                                        ) ?>
                                        <?php if (
                                            !empty($ach["student_major"])
                                        ): ?>
                                            • <?= htmlspecialchars(
                                                $ach["student_major"],
                                                ENT_QUOTES,
                                                "UTF-8",
                                            ) ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div style="display: flex; gap: 8px; flex-shrink: 0; align-items: center;">
                                    <?php if (
                                        ($ach["verification_status"] ?? "") ===
                                        "pending"
                                    ): ?>
                                    <button class="btn-reject" onclick="verifyAchievement(<?= (int) $ach[
                                        "id"
                                    ] ?>, 'rejected', event)" style="padding: 6px 12px; font-size: 12px;">Tolak</button>
                                    <button class="btn-approve" onclick="verifyAchievement(<?= (int) $ach[
                                        "id"
                                    ] ?>, 'approved', event)" style="padding: 6px 12px; font-size: 12px;">Setujui</button>
                                    <?php endif; ?>
                                    <?php if (
                                        !empty($ach["certificate_file"])
                                    ): ?>
                                    <a href="../uploads/<?= htmlspecialchars(
                                        $ach["certificate_file"],
                                        ENT_QUOTES,
                                        "UTF-8",
                                    ) ?>" target="_blank" style="padding: 6px 12px; font-size: 12px; border: 1px solid var(--line); border-radius: 6px; background: #fff; color: var(--ink); text-decoration: none;">Lihat Sertifikat</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>

                <?php if ($activeTab === "berkas_dosen"): ?>

                    <!-- Breadcrumb and Header -->
                    <div class="breadcrumb">
                        Verifikasi &gt; <span>Berkas Dosen</span>
                    </div>
                    <div class="page-header" style="margin-bottom: 32px;">
                        <div class="page-header-text">
                            <h2>Verifikasi Berkas Dosen</h2>
                            <p>Tinjau dan validasi dokumen administrasi dosen untuk pembaruan basis data akademik periode Ganjil 2024/2025.</p>
                        </div>
                    </div>

                    <!-- Stats Grid -->
                    <div class="stats-grid">
                        <!-- Stat 1 -->
                        <div class="stat-card">
                            <div class="stat-card-header">
                                <div class="stat-icon-wrapper bg-blue-light">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>
                                </div>
                                <span class="stat-label">Total Berkas</span>
                            </div>
                            <div class="stat-value">128</div>
                            <div class="stat-desc">
                                <span class="text-blue">↗ +12 berkas minggu ini</span>
                            </div>
                        </div>

                        <!-- Stat 2 -->
                        <div class="stat-card">
                            <div class="stat-card-header">
                                <div class="stat-icon-wrapper bg-orange-light">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                                </div>
                                <span class="stat-label">Menunggu Review</span>
                            </div>
                            <div class="stat-value">14</div>
                            <div class="stat-desc">
                                Prioritas: 3 Berkas Mendesak
                            </div>
                        </div>

                        <!-- Stat 3 -->
                        <div class="stat-card">
                            <div class="stat-card-header">
                                <div class="stat-icon-wrapper bg-gray-light">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path><polyline points="9 12 11 14 15 10"></polyline></svg>
                                </div>
                                <span class="stat-label">Berkas Terverifikasi</span>
                            </div>
                            <div class="stat-value">114</div>
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: 89%;"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Antrean List -->
                    <div class="section-header">
                        <h3 class="section-title">Daftar Antrean Verifikasi</h3>
                        <div class="section-actions">
                            <button class="btn-filter">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon></svg>
                                Filter Kategori
                            </button>
                            <button class="btn-sort">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="21" y1="10" x2="3" y2="10"></line><line x1="21" y1="6" x2="3" y2="6"></line><line x1="21" y1="14" x2="3" y2="14"></line><line x1="21" y1="18" x2="3" y2="18"></line></svg>
                                Urutkan
                            </button>
                        </div>
                    </div>

                    <div class="list-antrean">
                        <!-- Card 1 -->
                        <div class="antrean-card">
                            <div class="antrean-icon bg-blue-light">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="7"></circle><polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"></polyline></svg>
                            </div>
                            <div class="antrean-content">
                                <h4 class="antrean-title">Sertifikat Kompetensi Madya</h4>
                                <div class="antrean-meta">
                                    <span class="antrean-badge">PENGEMBANGAN DIRI</span>
                                    <div class="antrean-user">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                                        Prof. Handoko M.Kom
                                    </div>
                                </div>
                            </div>
                            <div class="antrean-actions">
                                <button class="btn-outline-blue">Lihat Berkas</button>
                                <button class="btn-outline-red">Tolak</button>
                                <button class="btn-solid-blue">Setujui</button>
                            </div>
                        </div>

                        <!-- Card 2 -->
                        <div class="antrean-card">
                            <div class="antrean-icon bg-orange-light">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"></path><rect x="8" y="2" width="8" height="4" rx="1" ry="1"></rect><line x1="9" y1="14" x2="15" y2="14"></line><line x1="9" y1="18" x2="15" y2="18"></line><line x1="9" y1="10" x2="9.01" y2="10"></line></svg>
                            </div>
                            <div class="antrean-content">
                                <h4 class="antrean-title">SK Mengajar - Semester Genap 2023</h4>
                                <div class="antrean-meta">
                                    <span class="antrean-badge" style="background:#e0e7ff; color:#3730a3;">ADMINISTRASI</span>
                                    <div class="antrean-user">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                                        Dr. Siti Aminah
                                    </div>
                                </div>
                            </div>
                            <div class="antrean-actions">
                                <button class="btn-outline-blue">Lihat Berkas</button>
                                <button class="btn-outline-red">Tolak</button>
                                <button class="btn-solid-blue">Setujui</button>
                            </div>
                        </div>

                        <!-- Card 3 -->
                        <div class="antrean-card">
                            <div class="antrean-icon bg-gray-light">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 2v7.31"></path><path d="M14 9.3V1.99"></path><path d="M8.5 2h7"></path><path d="M14 9.3a6.5 6.5 0 1 1-4 0"></path><line x1="5.52" y1="16" x2="18.48" y2="16"></line></svg>
                            </div>
                            <div class="antrean-content">
                                <h4 class="antrean-title">Publikasi Jurnal Internasional Scopus Q1</h4>
                                <div class="antrean-meta">
                                    <span class="antrean-badge" style="background:#f3e8ff; color:#6b21a8;">PENELITIAN</span>
                                    <div class="antrean-user">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                                        Budi Santoso Ph.D
                                    </div>
                                </div>
                            </div>
                            <div class="antrean-actions">
                                <button class="btn-outline-blue">Lihat Berkas</button>
                                <button class="btn-outline-red">Tolak</button>
                                <button class="btn-solid-blue">Setujui</button>
                            </div>
                        </div>
                    </div>

                    <!-- Bottom Grid -->
                    <div class="bottom-grid">
                        <div class="chart-card">
                            <h3 class="chart-title">Tren Pengajuan Berkas</h3>
                            <div class="chart-container">
                                <div class="chart-bar-wrapper"><div class="chart-bar" style="height: 20%;"></div></div>
                                <div class="chart-bar-wrapper"><div class="chart-bar" style="height: 40%;"></div></div>
                                <div class="chart-bar-wrapper"><div class="chart-bar active" style="height: 100%;"></div></div>
                                <div class="chart-bar-wrapper"><div class="chart-bar" style="height: 30%;"></div></div>
                                <div class="chart-bar-wrapper"><div class="chart-bar" style="height: 60%;"></div></div>
                                <div class="chart-bar-wrapper"><div class="chart-bar" style="height: 25%;"></div></div>
                            </div>
                            <div class="chart-labels">
                                <div class="chart-label">SEN</div>
                                <div class="chart-label">SEL</div>
                                <div class="chart-label">RAB</div>
                                <div class="chart-label">KAM</div>
                                <div class="chart-label">JUM</div>
                                <div class="chart-label">SAB</div>
                            </div>
                        </div>

                        <div class="help-card">
                            <h3 class="help-title">Butuh Bantuan?</h3>
                            <p class="help-desc">Jika Anda menemukan kendala dalam proses verifikasi digital, hubungi tim IT Pusat untuk bantuan teknis.</p>
                            <button class="btn-white">Hubungi Helpdesk</button>
                        </div>
                    </div>

                <?php endif; ?>

            </main>

        </div>

    </div>

    <!-- ── Handle Request Actions ── -->
    <script>
        function handleApproveRequest(requestId, event) {
            event.preventDefault();

            if (confirm('Apakah Anda yakin ingin menyetujui permintaan ini?')) {
                // Create a form and submit it to a process handler
                fetch('../process/approve_mentoring_request.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'request_id=' + requestId
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Reload the page to show updated status
                        window.location.reload();
                    } else {
                        alert('Gagal memproses permintaan: ' + (data.message || 'Unknown error'));
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Terjadi kesalahan saat memproses permintaan.');
                });
            }
        }

        function handleRejectRequest(requestId, event) {
            event.preventDefault();

            if (confirm('Apakah Anda yakin ingin menolak permintaan ini?')) {
                fetch('../process/reject_mentoring_request.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'request_id=' + requestId
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Reload the page to show updated status
                        window.location.reload();
                    } else {
                        alert('Gagal memproses permintaan: ' + (data.message || 'Unknown error'));
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Terjadi kesalahan saat memproses permintaan.');
                });
            }
        }

        // Search functionality
        const searchInput = document.getElementById('searchInput');
        if (searchInput) {
            searchInput.addEventListener('input', function() {
                const searchTerm = this.value.toLowerCase();
                const cards = document.querySelectorAll('.request-card');

                cards.forEach(card => {
                    const searchData = card.getAttribute('data-search') || '';
                    if (searchData.includes(searchTerm)) {
                        card.style.display = '';
                    } else {
                        card.style.display = 'none';
                    }
                });
            });
        }

        // ── Verifikasi Prestasi ──
        function verifyAchievement(achId, status, event) {
            event.preventDefault();
            const label = status === 'approved' ? 'menyetujui' : 'menolak';
            if (!confirm('Apakah Anda yakin ingin ' + label + ' prestasi ini?')) return;
            fetch('../process/verify_achievement.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'achievement_id=' + achId + '&status=' + status
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) { window.location.reload(); }
                else { alert('Gagal: ' + (data.message || 'Terjadi kesalahan.')); }
            })
            .catch(() => alert('Terjadi kesalahan koneksi.'));
        }
    </script>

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

    <script src="../assets/js/dosen_notif_search.js"></script>

</body>

</html>
