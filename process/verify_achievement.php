<?php
include '../config/auth_dosen.php';
require_once '../config/koneksi.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$dosenId = (int)($_SESSION['user']['id'] ?? 0);
$achievementId = (int)($_POST['achievement_id'] ?? 0);
$status = trim($_POST['status'] ?? '');

if ($dosenId <= 0 || $achievementId <= 0 || !in_array($status, ['approved', 'rejected'], true)) {
    echo json_encode(['success' => false, 'message' => 'Data tidak valid.']);
    exit;
}

// Pastikan achievement berasal dari mahasiswa yang dibimbing dosen ini
$checkStmt = $conn->prepare("
    SELECT a.id, a.user_id
    FROM achievements a
    JOIN team_members tm ON tm.user_id = a.user_id
    JOIN team_supervisors ts ON ts.team_id = tm.team_id
    WHERE a.id = ? AND ts.lecturer_id = ?
    LIMIT 1
");
$checkStmt->bind_param('ii', $achievementId, $dosenId);
$checkStmt->execute();
$checkResult = $checkStmt->get_result();
$row = $checkResult ? $checkResult->fetch_assoc() : null;
$checkStmt->close();

if (!$row) {
    echo json_encode(['success' => false, 'message' => 'Prestasi tidak ditemukan atau akses ditolak.']);
    exit;
}

$studentId = (int)$row['user_id'];
$verifiedAt = $status === 'approved' ? date('Y-m-d H:i:s') : null;

$updateStmt = $conn->prepare(
    "UPDATE achievements SET verification_status = ?, verified_by = ?, verified_at = ? WHERE id = ?"
);
$updateStmt->bind_param('siis', $status, $dosenId, $verifiedAt, $achievementId);

if ($updateStmt->execute()) {
    $updateStmt->close();

    // Notifikasi ke mahasiswa
    $notifTitle = $status === 'approved' ? 'Prestasi Diverifikasi' : 'Prestasi Ditolak';
    $notifMsg = $status === 'approved'
        ? 'Selamat! Prestasi Anda telah diverifikasi oleh dosen pembimbing.'
        : 'Maaf, prestasi Anda belum dapat diverifikasi. Hubungi dosen pembimbing untuk informasi lebih lanjut.';

    $notifStmt = $conn->prepare("INSERT INTO notifications (user_id, title, message) VALUES (?, ?, ?)");
    $notifStmt->bind_param('iss', $studentId, $notifTitle, $notifMsg);
    $notifStmt->execute();
    $notifStmt->close();

    echo json_encode(['success' => true]);
} else {
    $updateStmt->close();
    echo json_encode(['success' => false, 'message' => 'Gagal memperbarui status prestasi.']);
}
?>
