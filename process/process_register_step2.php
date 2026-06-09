<?php
session_start();
include '../config/koneksi.php';

if (!isset($_SESSION['register'])) {
    header('Location: ../register.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../register-step2.php');
    exit;
}

$name = $_SESSION['register']['name'];
$email = $_SESSION['register']['email'];
$password = $_SESSION['register']['password'];
$role = $_SESSION['register']['role'];
$nim = trim($_POST['nim'] ?? '');
$major = trim($_POST['major'] ?? '');
$campus = 'PENS';
$status = 'pending';

if ($nim === '' || $major === '') {
    header('Location: ../register-step2.php?error=empty');
    exit;
}

if (!isset($_FILES['identity_document']) || $_FILES['identity_document']['error'] !== UPLOAD_ERR_OK) {
    header('Location: ../register-step2.php?error=file');
    exit;
}

$file = $_FILES['identity_document'];
$maxSize = 2 * 1024 * 1024;
$allowedExtensions = ['jpg', 'jpeg', 'png', 'pdf'];
$extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

if ($file['size'] > $maxSize || !in_array($extension, $allowedExtensions, true)) {
    header('Location: ../register-step2.php?error=file_type');
    exit;
}

$uploadDir = '../uploads/identity/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0775, true);
}

$safeBaseName = preg_replace('/[^a-zA-Z0-9_-]/', '_', pathinfo($file['name'], PATHINFO_FILENAME));
$fileName = time() . '_' . $safeBaseName . '.' . $extension;
$targetPath = $uploadDir . $fileName;

if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
    header('Location: ../register-step2.php?error=upload');
    exit;
}

$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

$query = "INSERT INTO users
    (name, email, password, role, nim, major, campus, identity_document, status)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param(
    $stmt,
    'sssssssss',
    $name,
    $email,
    $hashedPassword,
    $role,
    $nim,
    $major,
    $campus,
    $fileName,
    $status
);

if (mysqli_stmt_execute($stmt)) {
    unset($_SESSION['register']);
    header('Location: ../register-step2.php?success=1');
    exit;
}

if (file_exists($targetPath)) {
    unlink($targetPath);
}

header('Location: ../register-step2.php?error=database');
exit;
