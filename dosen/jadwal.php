<?php
include "../config/auth_dosen.php";
include "../components/icons.php";
include "../config/koneksi.php";
include "../components/get_fresh_avatar.php";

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

// Tentukan tab aktif
$activeTab = $_GET["tab"] ?? "kalender";
if (!in_array($activeTab, ["kalender", "daftar_sesi"])) {
    $activeTab = "kalender";
}
$showCreateForm = ($_GET["show_form"] ?? "0") === "1";
$scheduleStatus = $_GET["schedule_status"] ?? "";
$scheduleMessage = trim($_GET["schedule_msg"] ?? "");

$myTeams = [];
$teamsQuery = "
    SELECT DISTINCT t.id, t.team_name
    FROM team_supervisors ts
    JOIN teams t ON t.id = ts.team_id
    WHERE ts.lecturer_id = $dosenId
      AND ts.status IN ('approved', 'active')
    ORDER BY t.team_name ASC
";
$teamsResult = mysqli_query($conn, $teamsQuery);
if ($teamsResult) {
    while ($teamRow = mysqli_fetch_assoc($teamsResult)) {
        $myTeams[] = $teamRow;
    }
}

$schedules = [];
$todaySchedules = [];
$upcomingSchedules = [];
$completedSchedules = [];
$cancelledSchedules = [];

$schedulesQuery = "
    SELECT
        s.*,
        t.team_name,
        u.name as leader_name,
        u.major as leader_major,
        ts.status as supervisor_status
    FROM schedules s
    LEFT JOIN teams t ON t.id = s.team_id
    LEFT JOIN team_supervisors ts
        ON ts.team_id = s.team_id
        AND ts.lecturer_id = s.lecturer_id
    LEFT JOIN users u ON u.id = t.leader_id
    WHERE s.lecturer_id = $dosenId
        AND s.event_type = 'mentoring'
        AND (s.team_id IS NULL OR ts.lecturer_id = $dosenId)
    ORDER BY s.start_date ASC
";
$result = mysqli_query($conn, $schedulesQuery);
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $schedules[] = $row;
    }
}

$now = new DateTime();
$today = $now->format("Y-m-d");

foreach ($schedules as $schedule) {
    $status = strtolower(trim($schedule["status"] ?? ""));
    $startDate = !empty($schedule["start_date"])
        ? new DateTime($schedule["start_date"])
        : null;
    $endDate = !empty($schedule["end_date"])
        ? new DateTime($schedule["end_date"])
        : null;
    $startDay = $startDate ? $startDate->format("Y-m-d") : "";

    if (
        in_array(
            $status,
            ["cancelled", "canceled", "dibatalkan", "batal"],
            true,
        )
    ) {
        $cancelledSchedules[] = $schedule;
    } elseif (
        in_array($status, ["completed", "done", "selesai"], true) ||
        ($endDate && $endDate < $now)
    ) {
        $completedSchedules[] = $schedule;
    } elseif ($startDay === $today) {
        $todaySchedules[] = $schedule;
    } elseif (!$startDate || $startDate > $now) {
        $upcomingSchedules[] = $schedule;
    } else {
        $completedSchedules[] = $schedule;
    }
}

// ─── Helper Functions ───
function formatTime($datetime)
{
    if (!$datetime) {
        return "-";
    }
    return date("H:i", strtotime($datetime));
}
function formatDateIndo($datetime)
{
    if (!$datetime) {
        return "-";
    }
    $timestamp = strtotime($datetime);
    $hari = ["Minggu", "Senin", "Selasa", "Rabu", "Kamis", "Jumat", "Sabtu"];
    $bulan = [
        "Januari",
        "Februari",
        "Maret",
        "April",
        "Mei",
        "Juni",
        "Juli",
        "Agustus",
        "September",
        "Oktober",
        "November",
        "Desember",
    ];
    return date("j", $timestamp) .
        " " .
        $bulan[date("n", $timestamp) - 1] .
        " " .
        date("Y", $timestamp);
}
function formatFullDateIndo($datetime)
{
    if (!$datetime) {
        return "-";
    }
    $timestamp = strtotime($datetime);
    $hari = ["Minggu", "Senin", "Selasa", "Rabu", "Kamis", "Jumat", "Sabtu"];
    $bulan = [
        "Januari",
        "Februari",
        "Maret",
        "April",
        "Mei",
        "Juni",
        "Juli",
        "Agustus",
        "September",
        "Oktober",
        "November",
        "Desember",
    ];
    return strtoupper($hari[date("w", $timestamp)]) .
        ", " .
        date("j", $timestamp) .
        " " .
        strtoupper($bulan[date("n", $timestamp) - 1]);
}
function getScheduleTeamName($schedule)
{
    return $schedule["team_name"] ?: "Tanpa Tim";
}
function getScheduleSubtitle($schedule)
{
    if (!empty($schedule["leader_name"])) {
        return $schedule["leader_name"] .
            (!empty($schedule["leader_major"])
                ? " - " . $schedule["leader_major"]
                : "");
    }
    return $schedule["description"] ?: "Jadwal dosen";
}
function getScheduleInitials($name)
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
    return $initials ?: "JD";
}
function getScheduleTypeLabel($schedule)
{
    $type = strtolower(trim($schedule["event_type"] ?? ""));
    return $type === "mentoring" ? "Bimbingan" : ucfirst($type ?: "Agenda");
}
function getScheduleModeClass($schedule)
{
    $location = strtolower($schedule["location"] ?? "");
    return str_contains($location, "zoom") ||
        str_contains($location, "online") ||
        str_contains($location, "meet")
        ? " online"
        : "";
}
function getScheduleStatusClass($schedule)
{
    $status = strtolower(trim($schedule["status"] ?? "scheduled"));
    if (in_array($status, ["completed", "done", "selesai"], true)) {
        return "completed";
    }
    if (
        in_array(
            $status,
            ["cancelled", "canceled", "dibatalkan", "batal"],
            true,
        )
    ) {
        return "cancelled";
    }
    if (in_array($status, ["waiting", "pending", "menunggu"], true)) {
        return "waiting";
    }
    return "scheduled";
}
function getScheduleStatusLabel($schedule)
{
    $class = getScheduleStatusClass($schedule);
    if ($class === "completed") {
        return "SELESAI";
    }
    if ($class === "cancelled") {
        return "DIBATALKAN";
    }
    if ($class === "waiting") {
        return "MENUNGGU";
    }
    return "TERJADWAL";
}
function renderScheduleRow($schedule)
{
    $teamName = htmlspecialchars(
        getScheduleTeamName($schedule),
        ENT_QUOTES,
        "UTF-8",
    );
    $subtitle = htmlspecialchars(
        getScheduleSubtitle($schedule),
        ENT_QUOTES,
        "UTF-8",
    );
    $title = htmlspecialchars(
        $schedule["title"] ?: getScheduleTypeLabel($schedule),
        ENT_QUOTES,
        "UTF-8",
    );
    $location = htmlspecialchars(
        $schedule["location"] ?: "-",
        ENT_QUOTES,
        "UTF-8",
    );
    $statusClass = getScheduleStatusClass($schedule);
    $statusLabel = getScheduleStatusLabel($schedule);
    $modeClass = getScheduleModeClass($schedule);
    $initials = htmlspecialchars(
        getScheduleInitials(getScheduleTeamName($schedule)),
        ENT_QUOTES,
        "UTF-8",
    );
    ?>
    <tr>
        <td>
            <div class="team-info">
                <div class="team-avatar"><?= $initials ?></div>
                <div>
                    <span class="team-name"><?= $teamName ?></span>
                    <span class="team-sub"><?= $subtitle ?></span>
                </div>
            </div>
        </td>
        <td>
            <div class="time-date"><?= formatTime($schedule["start_date"]) .
                (!empty($schedule["end_date"])
                    ? " - " . formatTime($schedule["end_date"])
                    : "") ?></div>
            <div class="time-date-sub"><?= formatDateIndo(
                $schedule["start_date"],
            ) ?></div>
        </td>
        <td>
            <div class="badge-type<?= $modeClass ?>">
                <?= icon_svg(
                    $modeClass ? "video-camera" : "building-office-2",
                    "icon-sm",
                ) ?> <?= $title ?>
            </div>
            <div class="time-date-sub"><?= $location ?></div>
        </td>
        <td><span class="status-badge <?= $statusClass ?>"><?= $statusLabel ?></span></td>
    </tr>
    <?php
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jadwal & Agenda Dosen – PrestasiIn</title>
    <link rel="stylesheet" href="../assets/css/dashboard_mahasiswa.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        .dosen-shell {
            display: grid;
            grid-template-columns: 224px minmax(0, 1fr);
            min-height: 100vh;
        }

        .dosen-content {
            display: flex;
            flex-direction: column;
            min-width: 0;
            background: #fdfdfd;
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
            text-decoration: none;
            color: var(--ink);
            background: #fff;
        }

        .account-button:hover {
            background: #f9f9f9;
        }

        /* ── Title Dropdown ── */
        .title-dropdown-container {
            position: relative;
        }

        .title-dropdown-btn {
            display: flex;
            align-items: center;
            gap: 8px;
            background: transparent;
            border: none;
            cursor: pointer;
            padding: 4px 8px;
            margin: -4px -8px;
            border-radius: 8px;
        }

        .title-dropdown-btn:hover {
            background: #f3f4f6;
        }

        .title-dropdown-btn h1 {
            font-size: 18px;
            font-weight: 600;
            margin: 0;
            color: var(--ink);
        }

        .title-dropdown-menu {
            position: absolute;
            top: 100%;
            left: 0;
            margin-top: 8px;
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 8px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            width: 200px;
            z-index: 50;
            display: none;
        }

        .title-dropdown-menu.show {
            display: block;
        }

        .title-dropdown-menu a {
            display: block;
            padding: 10px 16px;
            color: var(--ink);
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
        }

        .title-dropdown-menu a:hover {
            background: #f9f9f9;
        }

        .title-dropdown-menu a.active {
            color: var(--blue);
            background: #eff6ff;
        }

        /* ── Main Content ── */
        .main-content {
            padding: 12px 32px 32px;
            flex: 1;
        }

        /* ── Daftar Sesi Tab ── */
        .header-action {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 24px;
        }

        .header-action h2 {
            font-size: 24px;
            font-weight: 800;
            color: var(--ink);
            margin: 0;
            letter-spacing: -0.5px;
        }

        .btn-primary {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 16px;
            background: var(--blue-dark);
            color: #fff;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            border: none;
            cursor: pointer;
        }

        .btn-primary svg {
            width: 16px;
            height: 16px;
            stroke-width: 2.5;
            fill: none;
            stroke: currentColor;
            stroke-linecap: round;
            stroke-linejoin: round;
        }

        .flash-message {
            margin-bottom: 16px;
            padding: 12px 14px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            border: 1px solid transparent;
        }

        .flash-message.success {
            background: #ecfdf5;
            color: #065f46;
            border-color: #a7f3d0;
        }

        .flash-message.error {
            background: #fef2f2;
            color: #991b1b;
            border-color: #fecaca;
        }

        .create-form-card {
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 12px;
            padding: 18px;
            margin-bottom: 20px;
        }

        .create-form-title {
            margin: 0 0 14px;
            font-size: 16px;
            font-weight: 700;
            color: var(--ink);
        }

        .form-note {
            margin: 0 0 12px;
            font-size: 12px;
            color: #6b7280;
        }

        .schedule-form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }

        .schedule-form-group {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .schedule-form-group.full {
            grid-column: 1 / -1;
        }

        .schedule-form-group label {
            font-size: 12px;
            font-weight: 700;
            color: #4b5563;
        }

        .schedule-form-group input,
        .schedule-form-group select,
        .schedule-form-group textarea {
            width: 100%;
            border: 1px solid var(--line);
            border-radius: 8px;
            padding: 10px 12px;
            font-size: 13px;
            font-family: inherit;
            color: var(--ink);
            background: #fff;
        }

        .schedule-form-group textarea {
            min-height: 90px;
            resize: vertical;
        }

        .schedule-form-actions {
            margin-top: 14px;
            display: flex;
            gap: 10px;
        }

        .btn-secondary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 10px 14px;
            border-radius: 8px;
            border: 1px solid var(--line);
            background: #fff;
            color: var(--ink);
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 12px;
            overflow: hidden;
        }

        .data-table th, .data-table td {
            padding: 16px 20px;
            text-align: left;
            border-bottom: 1px solid var(--line);
        }

        .data-table th {
            font-size: 11px;
            font-weight: 700;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            background: #f9f9f9;
        }

        .data-table td {
            font-size: 13px;
        }

        .data-table tr:last-child td {
            border-bottom: none;
        }

        .team-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .team-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: grid;
            place-items: center;
            font-size: 13px;
            font-weight: 700;
            color: #fff;
            background: var(--blue-dark);
        }

        .team-name {
            font-weight: 700;
            color: var(--ink);
            display: block;
        }

        .team-sub {
            font-size: 11px;
            color: #6b7280;
            margin-top: 2px;
        }

        .time-date {
            font-weight: 600;
        }

        .time-date-sub {
            font-size: 11px;
            color: #6b7280;
            margin-top: 2px;
        }

        .badge-type {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 999px;
            background: #f3f4f6;
            color: #4b5563;
            font-size: 12px;
            font-weight: 600;
        }

        .badge-type.online {
            color: var(--blue);
            background: #eff6ff;
        }

        .status-badge {
            display: inline-flex;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 10px;
            font-weight: 800;
            text-transform: uppercase;
        }

        .status-badge.scheduled {
            background: #e0f2fe;
            color: #0284c7;
        }

        .status-badge.completed {
            background: #ede9fe;
            color: #7c3aed;
        }

        .status-badge.waiting {
            background: #e5e7eb;
            color: #4b5563;
        }

        .status-badge.cancelled {
            background: #fee2e2;
            color: #b91c1c;
        }

        .action-dots {
            color: #9ca3af;
            cursor: pointer;
        }

        .pagination-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-top: 20px;
            font-size: 13px;
            color: #6b7280;
        }

        .pagination-buttons {
            display: flex;
            gap: 8px;
        }

        .btn-outline {
            padding: 8px 16px;
            border: 1px solid var(--line);
            border-radius: 8px;
            background: #fff;
            color: var(--ink);
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
        }

        .schedule-section {
            margin-bottom: 28px;
        }

        .schedule-section h3 {
            font-size: 16px;
            font-weight: 800;
            margin: 0 0 12px;
            color: var(--ink);
        }

        .empty-state {
            display: grid;
            place-items: center;
            gap: 8px;
            padding: 28px;
            border: 1px dashed var(--line);
            border-radius: 12px;
            background: #fff;
            color: #6b7280;
            text-align: center;
        }

        .empty-state strong {
            color: var(--ink);
            font-size: 14px;
        }

        .empty-state p {
            margin: 0;
            font-size: 13px;
        }

        /* ── Kalender Tab ── */
        .kalender-grid {
            display: grid;
            grid-template-columns: 320px minmax(0, 1fr);
            gap: 32px;
            align-items: start;
        }

        .calendar-widget {
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 12px;
            padding: 24px;
            margin-bottom: 20px;
        }

        .calendar-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 24px;
        }

        .calendar-header h3 {
            font-size: 16px;
            font-weight: 700;
        }

        .calendar-nav {
            cursor: pointer;
            color: #6b7280;
        }

        .calendar-days {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            text-align: center;
            font-size: 12px;
            font-weight: 700;
            color: #374151;
            margin-bottom: 12px;
        }

        .calendar-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 4px;
            text-align: center;
        }

        .calendar-cell {
            aspect-ratio: 1;
            display: grid;
            place-items: center;
            font-size: 13px;
            border-radius: 50%;
            cursor: pointer;
            position: relative;
        }

        .calendar-cell.muted {
            color: #d1d5db;
        }

        .calendar-cell.active {
            background: var(--blue);
            color: #fff;
            font-weight: 600;
        }

        .calendar-cell.has-event::after {
            content: '';
            position: absolute;
            bottom: 4px;
            width: 4px;
            height: 4px;
            background: var(--blue);
            border-radius: 50%;
        }

        .calendar-cell.active.has-event::after {
            background: #fff;
        }

        .btn-tambah {
            width: 100%;
            padding: 12px;
            background: var(--blue-dark);
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .agenda-section h3 {
            font-size: 16px;
            font-weight: 700;
            margin-bottom: 16px;
        }

        .agenda-card {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 16px 20px;
            border: 1px solid var(--line);
            border-radius: 12px;
            background: #fff;
            margin-bottom: 12px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.02);
        }

        .agenda-card-left {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .agenda-icon {
            width: 44px;
            height: 44px;
            border-radius: 8px;
            background: #eff6ff;
            color: var(--blue);
            display: grid;
            place-items: center;
        }

        .agenda-icon.orange {
            background: #fff7ed;
            color: #ea580c;
        }

        .agenda-info h4 {
            font-size: 14px;
            font-weight: 700;
            margin-bottom: 4px;
        }

        .agenda-info p {
            font-size: 12px;
            color: #6b7280;
        }

        .tag-segera {
            padding: 4px 10px;
            background: #e0f2fe;
            color: #0284c7;
            border-radius: 4px;
            font-size: 10px;
            font-weight: 800;
        }

        .tag-penting {
            padding: 4px 10px;
            background: #ffedd5;
            color: #c2410c;
            border-radius: 4px;
            font-size: 10px;
            font-weight: 800;
        }

        .mendatang-section {
            margin-top: 40px;
        }

        .timeline-item {
            display: flex;
            gap: 24px;
            position: relative;
            margin-bottom: 24px;
        }

        .timeline-date {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: #f3f4f6;
            color: #4b5563;
            display: grid;
            place-items: center;
            font-size: 12px;
            font-weight: 700;
            flex-shrink: 0;
            z-index: 2;
        }

        .timeline-item::before {
            content: '';
            position: absolute;
            left: 15px;
            top: 32px;
            bottom: -24px;
            width: 2px;
            background: #e5e7eb;
            z-index: 1;
        }

        .timeline-item:last-child::before {
            display: none;
        }

        .timeline-card {
            flex: 1;
            padding: 16px 20px;
            border: 1px solid var(--line);
            border-radius: 12px;
            background: #fdfdfd;
        }

        .timeline-card-sub {
            font-size: 10px;
            font-weight: 800;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
            display: block;
        }

        .timeline-card h4 {
            font-size: 14px;
            font-weight: 700;
            margin-bottom: 4px;
        }

        .timeline-card p {
            font-size: 12px;
            color: #6b7280;
        }

        @media (max-width: 768px) {
            .schedule-form-grid {
                grid-template-columns: 1fr;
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
        <!-- Sidebar -->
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
                <a class="menu-item" href="verifikasi_dosen.php">
                    <?= icon_svg("check", "menu-icon") ?>
                    Verifikasi Dosen
                </a>
                <a class="menu-item active" href="jadwal.php">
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
                <div class="title-dropdown-container">
                    <button class="title-dropdown-btn" onclick="document.getElementById('headerDropdown').classList.toggle('show')">
                        <h1>Jadwal & Agenda <?= $activeTab === "kalender"
                            ? "- Kegiatan"
                            : "- Daftar Sesi" ?></h1>
                        <span class="chevron" style="margin-left: 8px;"></span>
                    </button>
                    <div id="headerDropdown" class="title-dropdown-menu">
                        <a href="?tab=kalender" class="<?= $activeTab ===
                        "kalender"
                            ? "active"
                            : "" ?>">Kegiatan</a>
                        <a href="?tab=daftar_sesi" class="<?= $activeTab ===
                        "daftar_sesi"
                            ? "active"
                            : "" ?>">Daftar Sesi</a>
                    </div>
                </div>

                <?php include "../components/dosen_topbar_actions.php"; ?>
            </header>

            <div class="main-content" onclick="if(!event.target.closest('.title-dropdown-container')) { var d = document.getElementById('headerDropdown'); if(d.classList.contains('show')) d.classList.remove('show'); }">
                <?php if (
                    $scheduleMessage !== "" &&
                    in_array($scheduleStatus, ["success", "error"], true)
                ): ?>
                    <div class="flash-message <?= $scheduleStatus ?>">
                        <?= htmlspecialchars(
                            $scheduleMessage,
                            ENT_QUOTES,
                            "UTF-8",
                        ) ?>
                    </div>
                <?php endif; ?>

                <?php if ($showCreateForm): ?>
                    <section id="create-schedule-form" class="create-form-card">
                        <h2 class="create-form-title">Tambah Jadwal Bimbingan</h2>
                        <p class="form-note">Pilih tim bimbingan lalu isi jadwal mentoring.</p>
                        <form action="../process/create_schedule.php" method="post">
                            <div class="schedule-form-grid">
                                <div class="schedule-form-group">
                                    <label for="schedule-title">Judul</label>
                                    <input id="schedule-title" name="title" type="text" required maxlength="150" placeholder="Contoh: Mentoring Sprint 1">
                                </div>
                                <div class="schedule-form-group">
                                    <label for="schedule-team">Tim Bimbingan</label>
                                    <select id="schedule-team" name="team_id" required>
                                        <option value="">Pilih tim bimbingan</option>
                                        <?php foreach (
                                            $myTeams
                                            as $teamOption
                                        ): ?>
                                            <option value="<?= (int) $teamOption[
                                                "id"
                                            ] ?>">
                                                <?= htmlspecialchars(
                                                    $teamOption["team_name"],
                                                    ENT_QUOTES,
                                                    "UTF-8",
                                                ) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="schedule-form-group">
                                    <label for="schedule-start">Tanggal Mulai</label>
                                    <input id="schedule-start" name="start_date" type="datetime-local" required>
                                </div>
                                <div class="schedule-form-group">
                                    <label for="schedule-end">Tanggal Selesai</label>
                                    <input id="schedule-end" name="end_date" type="datetime-local" required>
                                </div>
                                <div class="schedule-form-group full">
                                    <label for="schedule-location">Lokasi</label>
                                    <input id="schedule-location" name="location" type="text" required maxlength="150" placeholder="Contoh: Ruang D4-201 / Zoom Meeting">
                                </div>
                                <div class="schedule-form-group full">
                                    <label for="schedule-description">Deskripsi</label>
                                    <textarea id="schedule-description" name="description" placeholder="Topik mentoring, target sesi, atau catatan tambahan"></textarea>
                                </div>
                            </div>
                            <div class="schedule-form-actions">
                                <button type="submit" class="btn-primary" <?= empty(
                                    $myTeams
                                )
                                    ? "disabled"
                                    : "" ?>><?= icon_svg(
    "plus",
) ?> Simpan Jadwal</button>
                                <a class="btn-secondary" href="?tab=<?= htmlspecialchars(
                                    $activeTab,
                                    ENT_QUOTES,
                                    "UTF-8",
                                ) ?>">Batal</a>
                            </div>
                            <?php if (empty($myTeams)): ?>
                                <p class="form-note" style="margin-top:10px;color:#991b1b;">Belum ada tim bimbingan yang bisa dipilih. Pastikan Anda sudah memiliki tim dengan status disetujui.</p>
                            <?php endif; ?>
                        </form>
                    </section>
                <?php endif; ?>

                <?php if ($activeTab === "daftar_sesi"): ?>
                    <div class="header-action">
                        <h2>Daftar Sesi Mentoring</h2>
                        <a href="?tab=daftar_sesi&show_form=1#create-schedule-form" class="btn-primary">
                            <?= icon_svg("plus") ?> Buat Sesi Baru
                        </a>
                    </div>

                    <?php $scheduleGroups = [
                        "Jadwal Hari Ini" => [
                            $todaySchedules,
                            "Tidak ada jadwal bimbingan hari ini.",
                        ],
                        "Jadwal Bimbingan Mendatang" => [
                            $upcomingSchedules,
                            "Belum ada jadwal bimbingan mendatang.",
                        ],
                        "Jadwal Selesai" => [
                            $completedSchedules,
                            "Belum ada jadwal bimbingan yang selesai.",
                        ],
                        "Jadwal Dibatalkan" => [
                            $cancelledSchedules,
                            "Belum ada jadwal bimbingan yang dibatalkan.",
                        ],
                    ]; ?>

                    <?php foreach (
                        $scheduleGroups
                        as $sectionTitle => [$items, $emptyText]
                    ): ?>
                        <section class="schedule-section">
                            <h3><?= $sectionTitle ?></h3>
                            <?php if (empty($items)): ?>
                                <div class="empty-state">
                                    <strong>Data kosong</strong>
                                    <p><?= $emptyText ?></p>
                                </div>
                            <?php else: ?>
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th>NAMA TIM</th>
                                            <th>WAKTU & TANGGAL</th>
                                            <th>TIPE SESI</th>
                                            <th>STATUS</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($items as $session): ?>
                                            <?php renderScheduleRow(
                                                $session,
                                            ); ?>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            <?php endif; ?>
                        </section>
                    <?php endforeach; ?>

                <?php else: ?>
                    <div class="kalender-grid">
                        <div class="kalender-left">
                            <div class="calendar-widget">
                                <div class="calendar-header">
                                    <div class="calendar-nav"><?= icon_svg(
                                        "chevron-left",
                                    ) ?></div>
                                    <h3><?= date("F Y") ?></h3>
                                    <div class="calendar-nav"><?= icon_svg(
                                        "chevron-right",
                                    ) ?></div>
                                </div>
                                <div class="calendar-days">
                                    <div>S</div><div>M</div><div>T</div><div>W</div><div>T</div><div>F</div><div>S</div>
                                </div>
                                <div class="calendar-grid">
                                    <?php
                                    $monthStart = new DateTime(date("Y-m-01"));
                                    $daysInMonth = (int) $monthStart->format(
                                        "t",
                                    );
                                    $firstDay = (int) $monthStart->format("w");
                                    $eventDays = [];
                                    foreach ($schedules as $schedule) {
                                        if (
                                            !empty($schedule["start_date"]) &&
                                            date(
                                                "Y-m",
                                                strtotime(
                                                    $schedule["start_date"],
                                                ),
                                            ) === date("Y-m")
                                        ) {
                                            $eventDays[
                                                (int) date(
                                                    "j",
                                                    strtotime(
                                                        $schedule["start_date"],
                                                    ),
                                                )
                                            ] = true;
                                        }
                                    }
                                    for ($i = 0; $i < $firstDay; $i++): ?>
                                        <div class="calendar-cell muted"></div>
                                    <?php endfor;
                                    ?>
                                    <?php for (
                                        $day = 1;
                                        $day <= $daysInMonth;
                                        $day++
                                    ):

                                        $isToday = $day === (int) date("j");
                                        $hasEvent = isset($eventDays[$day]);
                                        ?>
                                        <div class="calendar-cell<?= ($isToday
                                            ? " active"
                                            : "") .
                                            ($hasEvent
                                                ? " has-event"
                                                : "") ?>"><?= $day ?></div>
                                    <?php
                                    endfor; ?>
                                </div>
                            </div>
                            <a class="btn-tambah" href="?tab=kalender&show_form=1#create-schedule-form" style="text-decoration:none;">
                                <?= icon_svg(
                                    "plus-circle",
                                ) ?> Tambah Jadwal Bimbingan
                            </a>
                        </div>

                        <div class="kalender-right">
                            <div class="agenda-section">
                                <h3>Agenda Hari Ini</h3>
                                <?php if (empty($todaySchedules)): ?>
                                    <div class="empty-state">
                                        <strong>Data kosong</strong>
                                        <p>Tidak ada jadwal bimbingan hari ini.</p>
                                    </div>
                                <?php else: ?>
                                    <?php foreach (
                                        $todaySchedules
                                        as $schedule
                                    ): ?>
                                        <div class="agenda-card">
                                            <div class="agenda-card-left">
                                                <div class="agenda-icon">
                                                    <?= icon_svg("users") ?>
                                                </div>
                                                <div class="agenda-info">
                                                    <h4><?= htmlspecialchars(
                                                        $schedule["title"] ?:
                                                        getScheduleTeamName(
                                                            $schedule,
                                                        ),
                                                        ENT_QUOTES,
                                                        "UTF-8",
                                                    ) ?></h4>
                                                    <p><?= formatTime(
                                                        $schedule["start_date"],
                                                    ) .
                                                        (!empty(
                                                            $schedule[
                                                                "end_date"
                                                            ]
                                                        )
                                                            ? " - " .
                                                                formatTime(
                                                                    $schedule[
                                                                        "end_date"
                                                                    ],
                                                                )
                                                            : "") ?> - <?= htmlspecialchars(
     $schedule["location"] ?: "-",
     ENT_QUOTES,
     "UTF-8",
 ) ?></p>
                                                </div>
                                            </div>
                                            <div class="tag-segera">HARI INI</div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>

                            <div class="agenda-section mendatang-section">
                                <h3>Jadwal Bimbingan Mendatang</h3>
                                <?php if (empty($upcomingSchedules)): ?>
                                    <div class="empty-state">
                                        <strong>Data kosong</strong>
                                        <p>Belum ada jadwal bimbingan mendatang.</p>
                                    </div>
                                <?php else: ?>
                                    <?php foreach (
                                        $upcomingSchedules
                                        as $schedule
                                    ): ?>
                                        <div class="timeline-item">
                                            <div class="timeline-date"><?= date(
                                                "d",
                                                strtotime(
                                                    $schedule["start_date"],
                                                ),
                                            ) ?></div>
                                            <div class="timeline-card">
                                                <span class="timeline-card-sub"><?= formatFullDateIndo(
                                                    $schedule["start_date"],
                                                ) ?></span>
                                                <h4><?= htmlspecialchars(
                                                    $schedule["title"] ?:
                                                    getScheduleTeamName(
                                                        $schedule,
                                                    ),
                                                    ENT_QUOTES,
                                                    "UTF-8",
                                                ) ?></h4>
                                                <p><?= formatTime(
                                                    $schedule["start_date"],
                                                ) ?> - <?= htmlspecialchars(
     $schedule["location"] ?: "-",
     ENT_QUOTES,
     "UTF-8",
 ) ?></p>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>

                            <div class="agenda-section mendatang-section">
                                <h3>Jadwal Selesai</h3>
                                <?php if (empty($completedSchedules)): ?>
                                    <div class="empty-state">
                                        <strong>Data kosong</strong>
                                        <p>Belum ada jadwal bimbingan yang selesai.</p>
                                    </div>
                                <?php else: ?>
                                    <?php foreach (
                                        $completedSchedules
                                        as $schedule
                                    ): ?>
                                        <div class="agenda-card">
                                            <div class="agenda-card-left">
                                                <div class="agenda-icon">
                                                    <?= icon_svg("check") ?>
                                                </div>
                                                <div class="agenda-info">
                                                    <h4><?= htmlspecialchars(
                                                        $schedule["title"] ?:
                                                        getScheduleTeamName(
                                                            $schedule,
                                                        ),
                                                        ENT_QUOTES,
                                                        "UTF-8",
                                                    ) ?></h4>
                                                    <p><?= formatDateIndo(
                                                        $schedule["start_date"],
                                                    ) ?> - <?= htmlspecialchars(
     $schedule["location"] ?: "-",
     ENT_QUOTES,
     "UTF-8",
 ) ?></p>
                                                </div>
                                            </div>
                                            <div class="tag-segera">SELESAI</div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>

                            <div class="agenda-section mendatang-section">
                                <h3>Jadwal Dibatalkan</h3>
                                <?php if (empty($cancelledSchedules)): ?>
                                    <div class="empty-state">
                                        <strong>Data kosong</strong>
                                        <p>Belum ada jadwal bimbingan yang dibatalkan.</p>
                                    </div>
                                <?php else: ?>
                                    <?php foreach (
                                        $cancelledSchedules
                                        as $schedule
                                    ): ?>
                                        <div class="agenda-card">
                                            <div class="agenda-card-left">
                                                <div class="agenda-icon orange">
                                                    <?= icon_svg(
                                                        "calendar-days",
                                                    ) ?>
                                                </div>
                                                <div class="agenda-info">
                                                    <h4><?= htmlspecialchars(
                                                        $schedule["title"] ?:
                                                        getScheduleTeamName(
                                                            $schedule,
                                                        ),
                                                        ENT_QUOTES,
                                                        "UTF-8",
                                                    ) ?></h4>
                                                    <p><?= formatDateIndo(
                                                        $schedule["start_date"],
                                                    ) ?> - <?= htmlspecialchars(
     $schedule["location"] ?: "-",
     ENT_QUOTES,
     "UTF-8",
 ) ?></p>
                                                </div>
                                            </div>
                                            <div class="tag-penting">DIBATALKAN</div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </main>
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

    <script src="../assets/js/dosen_notif_search.js"></script>
</body>
</html>
