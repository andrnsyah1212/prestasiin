<?php
include "../config/auth_mahasiswa.php";
require_once "../config/koneksi.php";

function redirect_password(string $status, string $message): void
{
    header("Location: ../mahasiswa/edit_profile.php?status=" . urlencode($status) . "&section=password&msg=" . urlencode($message));
    exit;
}

function clean_password($value): string
{
    if (!is_scalar($value)) {
        return '';
    }

    $value = (string) $value;
    return trim(str_replace("\0", '', $value));
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../mahasiswa/edit_profile.php");
    exit;
}

$user_id = (int) ($_SESSION['user']['id'] ?? 0);
$oldPassword = clean_password($_POST['old_password'] ?? '');
$newPassword = clean_password($_POST['new_password'] ?? '');
$confirmPassword = clean_password($_POST['confirm_password'] ?? '');

if ($user_id <= 0) {
    redirect_password('error', 'Sesi tidak valid. Silakan login ulang.');
}

if ($oldPassword === '' || $newPassword === '' || $confirmPassword === '') {
    redirect_password('error', 'Semua field password wajib diisi.');
}

if (strlen($newPassword) < 8) {
    redirect_password('error', 'Password baru minimal 8 karakter.');
}

if ($newPassword !== $confirmPassword) {
    redirect_password('error', 'Konfirmasi password baru tidak sama.');
}

$stmt = $conn->prepare("SELECT password FROM users WHERE id = ? AND role = 'student' LIMIT 1");
if (!$stmt) {
    redirect_password('error', 'Gagal memeriksa password.');
}
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!$user) {
    redirect_password('error', 'Akun tidak ditemukan.');
}

$currentHash = (string) $user['password'];
$oldPasswordValid = password_verify($oldPassword, $currentHash) || hash_equals($currentHash, $oldPassword);

if (!$oldPasswordValid) {
    redirect_password('error', 'Password lama tidak sesuai.');
}

$newHash = password_hash($newPassword, PASSWORD_DEFAULT);
$update = $conn->prepare("UPDATE users SET password = ? WHERE id = ? AND role = 'student'");
if (!$update) {
    redirect_password('error', 'Gagal menyiapkan pembaruan password.');
}
$update->bind_param("si", $newHash, $user_id);

if (!$update->execute()) {
    $update->close();
    redirect_password('error', 'Password gagal diperbarui.');
}
$update->close();

redirect_password('success', 'Password berhasil diperbarui.');
