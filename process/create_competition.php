<?php
include '../config/auth_admin.php';
include '../config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $organizer = trim($_POST['organizer'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $level = trim($_POST['level'] ?? 'internal');
    $registration_deadline = $_POST['registration_deadline'] ?? null;
    $competition_date = $_POST['competition_date'] ?? null;

    if ($title !== '') {
        $stmt = mysqli_prepare($conn, "INSERT INTO competitions (title, organizer, category, level, registration_deadline, competition_date, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
        mysqli_stmt_bind_param($stmt, 'ssssss', $title, $organizer, $category, $level, $registration_deadline, $competition_date);
        mysqli_stmt_execute($stmt);

        // Log the activity
        $adminId = (int)($_SESSION['user']['id'] ?? 0);
        if ($adminId > 0) {
            $logText = "Added new competition: $title";
            $logStmt = mysqli_prepare($conn, "INSERT INTO admin_logs (admin_id, activity, created_at) VALUES (?, ?, NOW())");
            mysqli_stmt_bind_param($logStmt, 'is', $adminId, $logText);
            mysqli_stmt_execute($logStmt);
        }
    }
}

header('Location: ../admin/competitions.php');
exit;
