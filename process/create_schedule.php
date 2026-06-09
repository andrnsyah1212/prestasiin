<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'lecturer') {
    header('Location: ../login.php');
    exit;
}

function redirectBack(string $status, string $message, bool $keepFormOpen = false): never
{
    $query = [
        'tab' => 'daftar_sesi',
        'schedule_status' => $status,
        'schedule_msg' => $message,
    ];

    if ($keepFormOpen) {
        $query['show_form'] = '1';
    }

    header('Location: ../dosen/jadwal.php?' . http_build_query($query));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectBack('error', 'Metode request tidak valid.', true);
}

$lecturerId = (int) ($_SESSION['user']['id'] ?? 0);
$title = trim($_POST['title'] ?? '');
$description = trim($_POST['description'] ?? '');
$startRaw = trim($_POST['start_date'] ?? '');
$endRaw = trim($_POST['end_date'] ?? '');
$location = trim($_POST['location'] ?? '');
$teamIdRaw = trim($_POST['team_id'] ?? '');

if ($lecturerId <= 0) {
    redirectBack('error', 'Sesi login dosen tidak valid.', true);
}

if ($title === '' || $startRaw === '' || $endRaw === '' || $location === '') {
    redirectBack('error', 'Judul, tanggal mulai, tanggal selesai, dan lokasi wajib diisi.', true);
}

$startDate = DateTime::createFromFormat('Y-m-d\TH:i', $startRaw);
$endDate = DateTime::createFromFormat('Y-m-d\TH:i', $endRaw);
$startErrors = DateTime::getLastErrors();
$endErrors = DateTime::getLastErrors();

if (
    !$startDate ||
    !$endDate ||
    ($startErrors !== false && (($startErrors['warning_count'] ?? 0) > 0 || ($startErrors['error_count'] ?? 0) > 0)) ||
    ($endErrors !== false && (($endErrors['warning_count'] ?? 0) > 0 || ($endErrors['error_count'] ?? 0) > 0))
) {
    redirectBack('error', 'Format tanggal tidak valid.', true);
}

if ($endDate <= $startDate) {
    redirectBack('error', 'Tanggal selesai harus lebih besar dari tanggal mulai.', true);
}

if ($teamIdRaw === '' || !ctype_digit($teamIdRaw)) {
    redirectBack('error', 'Silakan pilih tim bimbingan terlebih dahulu.', true);
}

$teamId = (int) $teamIdRaw;
$teamCheckStmt = $conn->prepare("
    SELECT ts.team_id
    FROM team_supervisors ts
    WHERE ts.team_id = ? AND ts.lecturer_id = ? AND ts.status IN ('approved', 'active')
    LIMIT 1
");
$teamCheckStmt->bind_param('ii', $teamId, $lecturerId);
$teamCheckStmt->execute();
$teamResult = $teamCheckStmt->get_result();
$validTeam = $teamResult ? $teamResult->fetch_assoc() : null;
$teamCheckStmt->close();

if (!$validTeam) {
    redirectBack('error', 'Tim tidak ditemukan atau bukan tim bimbingan Anda.', true);
}

$startSql = $startDate->format('Y-m-d H:i:s');
$endSql = $endDate->format('Y-m-d H:i:s');

$insertStmt = $conn->prepare("
    INSERT INTO schedules (
        lecturer_id,
        team_id,
        title,
        description,
        event_type,
        status,
        start_date,
        end_date,
        location,
        created_at
    ) VALUES (?, ?, ?, ?, 'mentoring', 'scheduled', ?, ?, ?, NOW())
");

$insertStmt->bind_param(
    'iisssss',
    $lecturerId,
    $teamId,
    $title,
    $description,
    $startSql,
    $endSql,
    $location
);

if (!$insertStmt->execute()) {
    $insertStmt->close();
    redirectBack('error', 'Gagal menyimpan jadwal bimbingan.', true);
}

$insertStmt->close();

// ── Kirim notifikasi ke semua anggota tim ─────────────────────────
$memberStmt = $conn->prepare("
    SELECT tm.user_id
    FROM team_members tm
    WHERE tm.team_id = ?
");
$memberStmt->bind_param('i', $teamId);
$memberStmt->execute();
$memberRes = $memberStmt->get_result();
$teamMembers = [];
while ($m = $memberRes->fetch_assoc()) {
    $teamMembers[] = (int)$m['user_id'];
}
$memberStmt->close();

if (!empty($teamMembers)) {
    $notifTitle = 'Jadwal Bimbingan Baru';
    $notifMsg   = "Jadwal '{$title}' telah ditambahkan untuk " . $startDate->format('d M Y, H:i') . " di {$location}.";

    $notifStmt = $conn->prepare("
        INSERT INTO notifications (user_id, title, message, is_read, created_at)
        VALUES (?, ?, ?, 0, NOW())
    ");
    foreach ($teamMembers as $memberId) {
        $notifStmt->bind_param('iss', $memberId, $notifTitle, $notifMsg);
        $notifStmt->execute();
    }
    $notifStmt->close();
}

redirectBack('success', 'Jadwal bimbingan berhasil ditambahkan dan notifikasi terkirim ke anggota tim.');

?>
