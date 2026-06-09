<?php
include '../config/auth_dosen.php';
require_once '../config/koneksi.php';

function redirectPw(string $status, string $msg): never {
    header("Location: ../dosen/edit_profile.php?tab=keamanan&status=$status&msg=" . urlencode($msg));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectPw('error', 'Metode tidak valid.');
}

$dosenId = (int)($_SESSION['user']['id'] ?? 0);
if ($dosenId <= 0) {
    redirectPw('error', 'Sesi tidak valid.');
}

$currentPassword = $_POST['current_password'] ?? '';
$newPassword     = $_POST['new_password'] ?? '';
$confirmPassword = $_POST['confirm_password'] ?? '';

if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
    redirectPw('error', 'Semua field kata sandi wajib diisi.');
}

if ($newPassword !== $confirmPassword) {
    redirectPw('error', 'Kata sandi baru dan konfirmasi tidak cocok.');
}

if (strlen($newPassword) < 8) {
    redirectPw('error', 'Kata sandi baru minimal 8 karakter.');
}

// Ambil hash password sekarang
$stmt = $conn->prepare("SELECT password FROM users WHERE id = ? AND role = 'lecturer' LIMIT 1");
$stmt->bind_param('i', $dosenId);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$row) {
    redirectPw('error', 'Akun tidak ditemukan.');
}

if (!password_verify($currentPassword, $row['password'])) {
    redirectPw('error', 'Kata sandi saat ini tidak sesuai.');
}

$newHash = password_hash($newPassword, PASSWORD_DEFAULT);
$updateStmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
$updateStmt->bind_param('si', $newHash, $dosenId);

if ($updateStmt->execute()) {
    $updateStmt->close();
    redirectPw('success', 'Kata sandi berhasil diperbarui.');
} else {
    $updateStmt->close();
    redirectPw('error', 'Gagal memperbarui kata sandi. Silakan coba lagi.');
}
?>
