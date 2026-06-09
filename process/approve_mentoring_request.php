<?php
header('Content-Type: application/json');

include '../config/auth_dosen.php';
include '../config/koneksi.php';

// Check if request_id is provided
if (!isset($_POST['request_id'])) {
    echo json_encode(['success' => false, 'message' => 'Request ID is required']);
    exit;
}

$requestId = (int)$_POST['request_id'];
$dosenId = (int)($_SESSION['user']['id'] ?? 0);

// Verify the request belongs to this lecturer
$verifyQuery = "
    SELECT id, lecturer_id, status FROM mentoring_requests 
    WHERE id = $requestId AND lecturer_id = $dosenId
";
$verifyResult = mysqli_query($conn, $verifyQuery);

if (!$verifyResult || mysqli_num_rows($verifyResult) === 0) {
    echo json_encode(['success' => false, 'message' => 'Request not found or unauthorized']);
    exit;
}

$request = mysqli_fetch_assoc($verifyResult);

// Check if already processed
if ($request['status'] !== 'pending') {
    echo json_encode(['success' => false, 'message' => 'Request is already processed']);
    exit;
}

// Update status to accepted
$updateQuery = "
    UPDATE mentoring_requests 
    SET status = 'accepted' 
    WHERE id = $requestId
";

if (mysqli_query($conn, $updateQuery)) {
    // Get request details for notification
    $detailsQuery = "
        SELECT mr.student_id, t.team_name, u.name as student_name
        FROM mentoring_requests mr
        LEFT JOIN teams t ON t.leader_id = mr.student_id
        LEFT JOIN users u ON u.id = mr.student_id
        WHERE mr.id = $requestId
    ";
    $detailsResult = mysqli_query($conn, $detailsQuery);
    $details = mysqli_fetch_assoc($detailsResult);

    // Create notification for student
    if ($details['student_id']) {
        $studentId = (int)$details['student_id'];
        $notificationMessage = 'Permintaan bimbingan Anda untuk tim ' . ($details['team_name'] ?? 'Tim Anda') . ' telah disetujui oleh dosen pembimbing.';
        
        $notifQuery = "
            INSERT INTO notifications (user_id, title, message, created_at)
            VALUES ($studentId, 'Permintaan Bimbingan Disetujui', '$notificationMessage', NOW())
        ";
        mysqli_query($conn, $notifQuery);
    }

    echo json_encode(['success' => true, 'message' => 'Request approved successfully']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to update request: ' . mysqli_error($conn)]);
}
?>
