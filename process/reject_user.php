<?php
include '../config/auth_admin.php';
include '../config/koneksi.php';

$id = (int)($_GET['id'] ?? 0);

if ($id > 0) {
    $stmt = mysqli_prepare($conn, "UPDATE users SET status='rejected' WHERE id=?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);

    $adminId = (int)($_SESSION['user']['id'] ?? 0);
    if ($adminId > 0) {
        $logText = "Rejected student account ID #$id";
        $logStmt = mysqli_prepare($conn, "INSERT INTO admin_logs (admin_id, activity, created_at) VALUES (?, ?, NOW())");
        mysqli_stmt_bind_param($logStmt, 'is', $adminId, $logText);
        mysqli_stmt_execute($logStmt);
    }
}

header('Location: ../admin/verification.php');
exit;
