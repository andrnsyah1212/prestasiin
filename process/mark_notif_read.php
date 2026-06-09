<?php
include '../config/auth_dosen.php';
require_once '../config/koneksi.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false]);
    exit;
}

$dosenId = (int)($_SESSION['user']['id'] ?? 0);
if ($dosenId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Sesi tidak valid.']);
    exit;
}

if (!empty($_POST['all'])) {
    // Tandai semua notifikasi dibaca
    $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
    $stmt->bind_param('i', $dosenId);
    $stmt->execute();
    $stmt->close();
    echo json_encode(['success' => true]);
} elseif (!empty($_POST['notif_id'])) {
    $notifId = (int)$_POST['notif_id'];
    $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
    $stmt->bind_param('ii', $notifId, $dosenId);
    $stmt->execute();
    $stmt->close();
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Parameter tidak valid.']);
}
?>
