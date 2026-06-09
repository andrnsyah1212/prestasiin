<?php
include "../config/auth_mahasiswa.php";
require_once "../config/koneksi.php";

function redirect_profile(string $status, string $message): void
{
    header("Location: ../mahasiswa/edit_profile.php?status=" . urlencode($status) . "&section=profile&msg=" . urlencode($message));
    exit;
}

function clean_input($value): string
{
    if (!is_scalar($value)) {
        return '';
    }

    $value = (string) $value;
    $value = trim($value);
    $value = strip_tags($value);
    $value = preg_replace('/[\x00-\x1F\x7F]/u', '', $value);
    return $value ?? '';
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../mahasiswa/edit_profile.php");
    exit;
}

$user_id = (int) ($_SESSION['user']['id'] ?? 0);
$name = clean_input($_POST['name'] ?? '');
$email = clean_input($_POST['email'] ?? '');
$major = clean_input($_POST['major'] ?? '');
$campus = clean_input($_POST['campus'] ?? '');

if ($user_id <= 0) {
    redirect_profile('error', 'Sesi tidak valid. Silakan login ulang.');
}

if ($name === '' || $email === '' || $major === '' || $campus === '') {
    redirect_profile('error', 'Nama, email, jurusan, dan kampus wajib diisi.');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    redirect_profile('error', 'Format email tidak valid.');
}

if (strlen($name) > 100 || strlen($email) > 100 || strlen($major) > 100 || strlen($campus) > 100) {
    redirect_profile('error', 'Input terlalu panjang. Maksimal 100 karakter per field.');
}

$check = $conn->prepare("SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1");
if (!$check) {
    redirect_profile('error', 'Gagal memeriksa email.');
}
$check->bind_param("si", $email, $user_id);
$check->execute();
$checkResult = $check->get_result();
if ($checkResult->fetch_assoc()) {
    $check->close();
    redirect_profile('error', 'Email sudah digunakan oleh akun lain.');
}
$check->close();

$stmt = $conn->prepare("
    UPDATE users
    SET name = ?, email = ?, major = ?, campus = ?
    WHERE id = ? AND role = 'student'
");
if (!$stmt) {
    redirect_profile('error', 'Gagal menyiapkan pembaruan profil.');
}

$stmt->bind_param("ssssi", $name, $email, $major, $campus, $user_id);
if (!$stmt->execute()) {
    $stmt->close();
    redirect_profile('error', 'Profil gagal diperbarui.');
}
$affected = $stmt->affected_rows;
$stmt->close();

if ($affected < 0) {
    redirect_profile('error', 'Profil gagal diperbarui.');
}

$_SESSION['user']['name'] = $name;
$_SESSION['user']['email'] = $email;
$_SESSION['user']['major'] = $major;
$_SESSION['user']['campus'] = $campus;

redirect_profile('success', 'Profil berhasil diperbarui.');
