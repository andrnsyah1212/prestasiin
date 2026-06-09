<?php
include '../config/auth_dosen.php';
require_once '../config/koneksi.php';

$dosenId = (int)($_SESSION['user']['id'] ?? 0);

function redirectDoc(string $status, string $msg): never {
    header("Location: ../dosen/edit_profile.php?tab=dokumen&status=$status&msg=" . urlencode($msg));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $dosenId <= 0) {
    redirectDoc('error', 'Akses tidak valid.');
}

$docName = trim(strip_tags($_POST['document_name'] ?? ''));
$docType = trim($_POST['document_type'] ?? 'Lainnya');
$allowed_types = ['CV', 'Sertifikasi', 'SK', 'Publikasi', 'Lainnya'];
if (!in_array($docType, $allowed_types)) $docType = 'Lainnya';

if ($docName === '' || strlen($docName) > 255) {
    redirectDoc('error', 'Nama dokumen tidak valid.');
}

if (!isset($_FILES['doc_file']) || $_FILES['doc_file']['error'] !== UPLOAD_ERR_OK) {
    redirectDoc('error', 'File tidak valid atau gagal diunggah.');
}

$allowedExts = ['pdf', 'doc', 'docx', 'zip'];
$fileExt     = strtolower(pathinfo($_FILES['doc_file']['name'], PATHINFO_EXTENSION));
if (!in_array($fileExt, $allowedExts)) {
    redirectDoc('error', 'Format file tidak didukung. Gunakan PDF, DOC, DOCX, atau ZIP.');
}

if ($_FILES['doc_file']['size'] > 5 * 1024 * 1024) {
    redirectDoc('error', 'Ukuran file melebihi batas 5MB.');
}

$uploadDir = '../uploads/docs/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

$safeFileName = $dosenId . '_' . time() . '_' . md5($docName) . '.' . $fileExt;
$targetPath   = $uploadDir . $safeFileName;

if (!move_uploaded_file($_FILES['doc_file']['tmp_name'], $targetPath)) {
    redirectDoc('error', 'Gagal memindahkan file ke server.');
}

$insertStmt = $conn->prepare(
    "INSERT INTO lecturer_documents (lecturer_id, document_name, document_type, file_path, uploaded_at) VALUES (?, ?, ?, ?, NOW())"
);
$insertStmt->bind_param('isss', $dosenId, $docName, $docType, $safeFileName);

if ($insertStmt->execute()) {
    $insertStmt->close();
    redirectDoc('success', 'Dokumen berhasil diunggah.');
} else {
    $insertStmt->close();
    @unlink($targetPath);
    redirectDoc('error', 'Gagal menyimpan data dokumen ke database.');
}
?>
