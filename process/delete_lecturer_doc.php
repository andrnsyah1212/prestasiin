<?php
include '../config/auth_dosen.php';
require_once '../config/koneksi.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$dosenId = (int)($_SESSION['user']['id'] ?? 0);
$docId   = (int)($_POST['doc_id'] ?? 0);

if ($dosenId <= 0 || $docId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Data tidak valid.']);
    exit;
}

// Ambil path file sebelum hapus
$fetchStmt = $conn->prepare("SELECT file_path FROM lecturer_documents WHERE id = ? AND lecturer_id = ? LIMIT 1");
$fetchStmt->bind_param('ii', $docId, $dosenId);
$fetchStmt->execute();
$row = $fetchStmt->get_result()->fetch_assoc();
$fetchStmt->close();

if (!$row) {
    echo json_encode(['success' => false, 'message' => 'Dokumen tidak ditemukan.']);
    exit;
}

$delStmt = $conn->prepare("DELETE FROM lecturer_documents WHERE id = ? AND lecturer_id = ?");
$delStmt->bind_param('ii', $docId, $dosenId);

if ($delStmt->execute() && $delStmt->affected_rows > 0) {
    $delStmt->close();
    // Hapus file fisik
    $filePath = '../uploads/docs/' . $row['file_path'];
    if (file_exists($filePath)) {
        @unlink($filePath);
    }
    echo json_encode(['success' => true]);
} else {
    $delStmt->close();
    echo json_encode(['success' => false, 'message' => 'Gagal menghapus dokumen.']);
}
?>
