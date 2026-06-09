<?php
session_start();
require_once '../config/koneksi.php';

header('Content-Type: application/json; charset=utf-8');

function json_response(bool $success, bool $bookmarked = false, string $message = ''): never
{
    $payload = [
        'success' => $success,
        'bookmarked' => $bookmarked,
    ];

    if ($message !== '') {
        $payload['message'] = $message;
    }

    echo json_encode($payload);
    exit;
}

if (!isset($_SESSION['user'])) {
    http_response_code(401);
    json_response(false, false, 'User harus login.');
}

if (($_SESSION['user']['role'] ?? '') !== 'student') {
    http_response_code(403);
    json_response(false, false, 'Akses ditolak.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    json_response(false, false, 'Method tidak valid.');
}

$rawInput = file_get_contents('php://input');
$jsonInput = json_decode($rawInput, true);
$input = is_array($jsonInput) ? $jsonInput : $_POST;

$userId = (int) ($_SESSION['user']['id'] ?? 0);
$competitionId = (int) ($input['competition_id'] ?? $input['id'] ?? 0);
$action = strtolower(trim((string) ($input['action'] ?? 'toggle')));

if ($userId <= 0) {
    http_response_code(401);
    json_response(false, false, 'Sesi tidak valid.');
}

if ($competitionId <= 0) {
    http_response_code(400);
    json_response(false, false, 'Kompetisi tidak valid.');
}

if (!in_array($action, ['add', 'remove', 'toggle'], true)) {
    http_response_code(400);
    json_response(false, false, 'Aksi tidak valid.');
}

$userStmt = $conn->prepare("SELECT id FROM users WHERE id = ? AND role = 'student' LIMIT 1");
if (!$userStmt) {
    http_response_code(500);
    json_response(false, false, 'Gagal memvalidasi user.');
}
$userStmt->bind_param('i', $userId);
$userStmt->execute();
$userExists = $userStmt->get_result()->fetch_assoc();
$userStmt->close();

if (!$userExists) {
    http_response_code(401);
    json_response(false, false, 'User tidak ditemukan.');
}

$compStmt = $conn->prepare("SELECT id FROM competitions WHERE id = ? LIMIT 1");
if (!$compStmt) {
    http_response_code(500);
    json_response(false, false, 'Gagal memvalidasi kompetisi.');
}
$compStmt->bind_param('i', $competitionId);
$compStmt->execute();
$competitionExists = $compStmt->get_result()->fetch_assoc();
$compStmt->close();

if (!$competitionExists) {
    http_response_code(404);
    json_response(false, false, 'Kompetisi tidak ditemukan.');
}

$checkStmt = $conn->prepare("
    SELECT id
    FROM bookmarks
    WHERE user_id = ? AND competition_id = ?
    LIMIT 1
");
if (!$checkStmt) {
    http_response_code(500);
    json_response(false, false, 'Gagal memeriksa bookmark.');
}
$checkStmt->bind_param('ii', $userId, $competitionId);
$checkStmt->execute();
$existing = $checkStmt->get_result()->fetch_assoc();
$checkStmt->close();

if ($action === 'toggle') {
    $action = $existing ? 'remove' : 'add';
}

if ($action === 'add') {
    if ($existing) {
        json_response(true, true);
    }

    $insertStmt = $conn->prepare("
        INSERT INTO bookmarks (user_id, competition_id, created_at)
        VALUES (?, ?, NOW())
    ");
    if (!$insertStmt) {
        http_response_code(500);
        json_response(false, false, 'Gagal menyimpan bookmark.');
    }
    $insertStmt->bind_param('ii', $userId, $competitionId);
    if (!$insertStmt->execute()) {
        $insertStmt->close();
        http_response_code(500);
        json_response(false, false, 'Bookmark gagal disimpan.');
    }
    $insertStmt->close();

    $cleanupStmt = $conn->prepare("
        DELETE b1 FROM bookmarks b1
        INNER JOIN bookmarks b2
            ON b1.user_id = b2.user_id
            AND b1.competition_id = b2.competition_id
            AND b1.id > b2.id
        WHERE b1.user_id = ? AND b1.competition_id = ?
    ");
    if ($cleanupStmt) {
        $cleanupStmt->bind_param('ii', $userId, $competitionId);
        $cleanupStmt->execute();
        $cleanupStmt->close();
    }

    json_response(true, true);
}

$deleteStmt = $conn->prepare("
    DELETE FROM bookmarks
    WHERE user_id = ? AND competition_id = ?
");
if (!$deleteStmt) {
    http_response_code(500);
    json_response(false, (bool) $existing, 'Gagal menghapus bookmark.');
}
$deleteStmt->bind_param('ii', $userId, $competitionId);
if (!$deleteStmt->execute()) {
    $deleteStmt->close();
    http_response_code(500);
    json_response(false, (bool) $existing, 'Bookmark gagal dihapus.');
}
$deleteStmt->close();

json_response(true, false);
