<?php
include '../config/auth_dosen.php';
require_once '../config/koneksi.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$dosenId = (int)($_SESSION['user']['id'] ?? 0);
if ($dosenId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Sesi tidak valid.']);
    exit;
}

$action = trim($_POST['action'] ?? '');

if ($action === 'add') {
    $name = trim($_POST['name'] ?? '');
    if ($name === '' || strlen($name) > 100) {
        echo json_encode(['success' => false, 'message' => 'Nama keahlian tidak valid.']);
        exit;
    }

    // Cek duplikat
    $checkStmt = $conn->prepare("SELECT id FROM lecturer_expertise WHERE lecturer_id = ? AND expertise_name = ? LIMIT 1");
    $checkStmt->bind_param('is', $dosenId, $name);
    $checkStmt->execute();
    $existing = $checkStmt->get_result()->fetch_assoc();
    $checkStmt->close();

    if ($existing) {
        echo json_encode(['success' => false, 'message' => 'Keahlian sudah ada.']);
        exit;
    }

    $insertStmt = $conn->prepare("INSERT INTO lecturer_expertise (lecturer_id, expertise_name) VALUES (?, ?)");
    $insertStmt->bind_param('is', $dosenId, $name);
    if ($insertStmt->execute()) {
        $newId = $conn->insert_id;
        $insertStmt->close();
        echo json_encode(['success' => true, 'id' => $newId]);
    } else {
        $insertStmt->close();
        echo json_encode(['success' => false, 'message' => 'Gagal menyimpan keahlian.']);
    }

} elseif ($action === 'delete') {
    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 0) {
        echo json_encode(['success' => false, 'message' => 'ID tidak valid.']);
        exit;
    }

    $delStmt = $conn->prepare("DELETE FROM lecturer_expertise WHERE id = ? AND lecturer_id = ?");
    $delStmt->bind_param('ii', $id, $dosenId);
    if ($delStmt->execute() && $delStmt->affected_rows > 0) {
        $delStmt->close();
        echo json_encode(['success' => true]);
    } else {
        $delStmt->close();
        echo json_encode(['success' => false, 'message' => 'Keahlian tidak ditemukan.']);
    }

} else {
    echo json_encode(['success' => false, 'message' => 'Aksi tidak dikenal.']);
}
?>
