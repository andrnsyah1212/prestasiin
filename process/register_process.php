<?php
session_start();
include '../config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../register.php');
    exit;
}

$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$confirmPassword = $_POST['confirm_password'] ?? '';
$role = $_POST['role'] ?? 'student';
$allowedRoles = ['student', 'lecturer', 'admin'];

if ($name === '' || $email === '' || $password === '' || $confirmPassword === '') {
    header('Location: ../register.php?error=empty');
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header('Location: ../register.php?error=email');
    exit;
}

if (strlen($password) < 8) {
    header('Location: ../register.php?error=password_length');
    exit;
}

if ($password !== $confirmPassword) {
    header('Location: ../register.php?error=password_match');
    exit;
}

if (!in_array($role, $allowedRoles, true)) {
    $role = 'student';
}

$stmt = mysqli_prepare($conn, 'SELECT id FROM users WHERE email = ? LIMIT 1');
mysqli_stmt_bind_param($stmt, 's', $email);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (mysqli_fetch_assoc($result)) {
    header('Location: ../register.php?error=email_exists');
    exit;
}

$_SESSION['register'] = [
    'name' => $name,
    'email' => $email,
    'password' => $password,
    'role' => $role
];

header('Location: ../register-step2.php');
exit;
