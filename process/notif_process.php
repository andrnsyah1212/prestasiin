<?php
// ══════════════════════════════════════════════════════════════════
//  process/notif_process.php  –  PrestasiIn  ·  Agra-Tech
//  Handler untuk aksi notifikasi mahasiswa:
//    · mark_read      → AJAX POST  → JSON response
//    · mark_all_read  → form POST  → redirect ke notifications.php
// ══════════════════════════════════════════════════════════════════
session_start();
require_once '../config/koneksi.php';

// ── Auth guard ───────────────────────────────────────────────────
if (!isset($_SESSION['user'])) {
    // AJAX → JSON, form POST → redirect
    if (isAjax()) {
        jsonOut(false, 'Sesi tidak ditemukan. Silakan login kembali.', 0);
    }
    header('Location: ../login.php');
    exit;
}

if ($_SESSION['user']['role'] !== 'student') {
    if (isAjax()) jsonOut(false, 'Akses ditolak.', 0);
    header('Location: ../login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../mahasiswa/notifications.php');
    exit;
}

$user    = $_SESSION['user'];
$user_id = (int) $user['id'];
$action  = trim($_POST['action'] ?? '');

// ── Helper: apakah request AJAX ─────────────────────────────────
function isAjax(): bool
{
    // Fetch API tidak mengirim X-Requested-With, deteksi via Accept header
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    $xrw    = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';
    return str_contains($accept, 'application/json')
        || strtolower($xrw) === 'xmlhttprequest';
}

// ── Helper: output JSON dan exit ─────────────────────────────────
function jsonOut(bool $success, string $message, int $unread_count): never
{
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success'      => $success,
        'message'      => $message,
        'unread_count' => $unread_count,
    ]);
    exit;
}

// ── Helper: hitung unread milik user ─────────────────────────────
function countUnread(mysqli $conn, int $user_id): int
{
    $stmt = $conn->prepare(
        "SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0"
    );
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $stmt->bind_result($cnt);
    $stmt->fetch();
    $stmt->close();
    return (int) $cnt;
}

// ══════════════════════════════════════════════════════════════════
//  AKSI: mark_read  (AJAX — tandai satu notifikasi)
// ══════════════════════════════════════════════════════════════════
if ($action === 'mark_read') {

    $notif_id = (int) ($_POST['notif_id'] ?? 0);

    if ($notif_id <= 0) {
        jsonOut(false, 'ID notifikasi tidak valid.', countUnread($conn, $user_id));
    }

    // Pastikan notifikasi milik user ini dan belum dibaca
    $chk = $conn->prepare(
        "SELECT id, is_read FROM notifications WHERE id = ? AND user_id = ? LIMIT 1"
    );
    $chk->bind_param('ii', $notif_id, $user_id);
    $chk->execute();
    $row = $chk->get_result()->fetch_assoc();
    $chk->close();

    if (!$row) {
        jsonOut(false, 'Notifikasi tidak ditemukan.', countUnread($conn, $user_id));
    }

    if ((int) $row['is_read'] === 1) {
        // Sudah dibaca — kembalikan sukses saja (idempoten)
        jsonOut(true, 'Sudah ditandai dibaca.', countUnread($conn, $user_id));
    }

    // Update is_read = 1
    $upd = $conn->prepare(
        "UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?"
    );
    $upd->bind_param('ii', $notif_id, $user_id);

    if ($upd->execute()) {
        $upd->close();
        jsonOut(true, 'Notifikasi ditandai sudah dibaca.', countUnread($conn, $user_id));
    } else {
        $err = $upd->error;
        $upd->close();
        jsonOut(false, 'Gagal memperbarui notifikasi: ' . $err, countUnread($conn, $user_id));
    }
}

// ══════════════════════════════════════════════════════════════════
//  AKSI: mark_all_read  (form POST — tandai semua unread)
// ══════════════════════════════════════════════════════════════════
if ($action === 'mark_all_read') {

    $redirect_filter = $_POST['redirect_filter'] ?? 'all';
    $allowed_filters = ['all', 'unread', 'read'];
    if (!in_array($redirect_filter, $allowed_filters, true)) {
        $redirect_filter = 'all';
    }

    $backUrl = '../mahasiswa/notifications.php'
             . '?filter=' . urlencode($redirect_filter);

    // Cek apakah ada unread untuk user ini
    $cnt = countUnread($conn, $user_id);
    if ($cnt === 0) {
        header($backUrl . '&status=success&msg='
            . urlencode('Semua notifikasi sudah dibaca.'));
        exit;
    }

    // Tandai semua is_read = 1 milik user
    $upd = $conn->prepare(
        "UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0"
    );
    $upd->bind_param('i', $user_id);

    if ($upd->execute()) {
        $affected = $upd->affected_rows;
        $upd->close();
        $msg = $affected . ' notifikasi berhasil ditandai sudah dibaca.';
        header('Location: ' . $backUrl . '&status=success&msg=' . urlencode($msg));
    } else {
        $err = $upd->error;
        $upd->close();
        header('Location: ' . $backUrl . '&status=error&msg='
            . urlencode('Gagal memperbarui notifikasi: ' . $err));
    }
    exit;
}

// ── Fallback: aksi tidak dikenali ───────────────────────────────
if (isAjax()) {
    jsonOut(false, 'Aksi tidak dikenali.', countUnread($conn, $user_id));
}
header('Location: ../mahasiswa/notifications.php');
exit;
