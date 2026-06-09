<?php
include '../config/auth_admin.php';
include '../config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $campusName = trim($_POST['campus_name'] ?? '');
    $campusCode = trim($_POST['campus_code'] ?? '');
    $campusType = trim($_POST['campus_type'] ?? '');
    $campusAddress = trim($_POST['campus_address'] ?? '');
    $picId = (int)($_POST['pic_id'] ?? 0);
    $status = trim($_POST['status'] ?? 'active');
    
    // In our system, campus is just an attribute in the users table.
    // To represent a new campus that may not have students yet, 
    // we can either add a new admin user for that campus, or just rely on a separate campus table if it existed.
    // Since we queried DISTINCT campus from users, we'll create a dummy 'unit' admin user to establish the campus.
    
    if ($campusName !== '') {
        $email = strtolower(str_replace(' ', '', $campusName)) . '@prestasiin.ac.id';
        $hashed = password_hash('password123', PASSWORD_DEFAULT);
        
        $stmt = mysqli_prepare($conn, "INSERT INTO users (name, email, password, role, campus, major, status, created_at) VALUES (?, ?, ?, 'admin', ?, ?, ?, NOW())");
        $dummyName = "Admin " . $campusName;
        mysqli_stmt_bind_param($stmt, 'ssssss', $dummyName, $email, $hashed, $campusName, $campusType, $status);
        mysqli_stmt_execute($stmt);
        
        $adminId = (int)($_SESSION['user']['id'] ?? 0);
        if ($adminId > 0) {
            $logText = "Added new campus/unit: $campusName ($campusCode)";
            $logStmt = mysqli_prepare($conn, "INSERT INTO admin_logs (admin_id, activity, created_at) VALUES (?, ?, NOW())");
            mysqli_stmt_bind_param($logStmt, 'is', $adminId, $logText);
            mysqli_stmt_execute($logStmt);
        }
    }
}

header('Location: ../admin/campus.php');
exit;
