<?php
include "../config/auth_mahasiswa.php";
require_once "../config/koneksi.php";

function redirect_team_create(string $status, string $message): void
{
    $target = $status === 'success' ? '../mahasiswa/teams.php' : '../mahasiswa/create_team.php';
    $query = http_build_query([
        'status' => $status,
        'msg' => $message,
    ]);

    header("Location: {$target}?{$query}");
    exit;
}

function sanitize_text($value): string
{
    if (!is_scalar($value)) {
        return '';
    }

    $value = trim((string) $value);
    $value = strip_tags($value);
    $value = preg_replace('/[\x00-\x1F\x7F]/u', '', $value);

    return $value ?? '';
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../mahasiswa/create_team.php');
    exit;
}

$userId = (int) ($_SESSION['user']['id'] ?? 0);
$teamName = sanitize_text($_POST['team_name'] ?? '');

if ($userId <= 0) {
    redirect_team_create('error', 'Sesi tidak valid. Silakan login ulang.');
}

if ($teamName === '') {
    redirect_team_create('error', 'Nama tim tidak boleh kosong.');
}

if (strlen($teamName) > 100) {
    redirect_team_create('error', 'Nama tim maksimal 100 karakter.');
}

$userStmt = $conn->prepare("SELECT id FROM users WHERE id = ? AND role = 'student' AND status = 'active' LIMIT 1");
if (!$userStmt) {
    redirect_team_create('error', 'Gagal memvalidasi user.');
}
$userStmt->bind_param('i', $userId);
$userStmt->execute();
$userRow = $userStmt->get_result()->fetch_assoc();
$userStmt->close();

if (!$userRow) {
    redirect_team_create('error', 'Akun mahasiswa tidak valid atau belum aktif.');
}

$leaderStmt = $conn->prepare("
    SELECT id, team_name
    FROM teams
    WHERE leader_id = ? AND COALESCE(progress, 0) < 100
    ORDER BY created_at DESC
    LIMIT 1
");
if (!$leaderStmt) {
    redirect_team_create('error', 'Gagal memeriksa status kepemimpinan tim.');
}
$leaderStmt->bind_param('i', $userId);
$leaderStmt->execute();
$activeLeaderTeam = $leaderStmt->get_result()->fetch_assoc();
$leaderStmt->close();

if ($activeLeaderTeam) {
    redirect_team_create('error', 'Kamu masih menjadi leader tim aktif: ' . $activeLeaderTeam['team_name'] . '.');
}

mysqli_begin_transaction($conn);

try {
    $teamStmt = $conn->prepare("
        INSERT INTO teams (team_name, leader_id, competition_id, created_at, progress)
        VALUES (?, ?, NULL, NOW(), 0)
    ");
    if (!$teamStmt) {
        throw new Exception('Gagal menyiapkan data tim.');
    }
    $teamStmt->bind_param('si', $teamName, $userId);
    if (!$teamStmt->execute()) {
        throw new Exception('Tim gagal dibuat.');
    }
    $teamId = (int) mysqli_insert_id($conn);
    $teamStmt->close();

    if ($teamId <= 0) {
        throw new Exception('ID tim tidak valid.');
    }

    $memberStmt = $conn->prepare("
        INSERT INTO team_members (team_id, user_id, role, joined_at)
        VALUES (?, ?, 'leader', NOW())
    ");
    if (!$memberStmt) {
        throw new Exception('Gagal menyiapkan data anggota tim.');
    }
    $memberStmt->bind_param('ii', $teamId, $userId);
    if (!$memberStmt->execute()) {
        throw new Exception('Leader gagal ditambahkan ke anggota tim.');
    }
    $memberStmt->close();

    mysqli_commit($conn);
    redirect_team_create('success', 'Tim "' . $teamName . '" berhasil dibuat.');
} catch (Throwable $e) {
    mysqli_rollback($conn);
    redirect_team_create('error', $e->getMessage());
}
