<?php
include '../config/auth_dosen.php';
require_once '../config/koneksi.php';

function redirect_edit(string $status, string $message): never
{
    $query = http_build_query([
        'status' => $status,
        'msg' => $message,
    ]);
    header("Location: ../dosen/edit_profile.php?$query");
    exit;
}

function clean_input($value): string
{
    if (!is_scalar($value)) return '';
    $value = trim((string)$value);
    $value = strip_tags($value);
    $value = preg_replace('/[\x00-\x1F\x7F]/u', '', $value);
    return $value ?? '';
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_edit('error', 'Metode request tidak valid.');
}

$userId = (int)($_SESSION['user']['id'] ?? 0);
$name = clean_input($_POST['name'] ?? '');
$email = clean_input($_POST['email'] ?? '');
$bio = trim((string)($_POST['bio'] ?? ''));
$expertise = clean_input($_POST['expertise'] ?? '');
$availability = clean_input($_POST['availability'] ?? '');

if ($userId <= 0) {
    redirect_edit('error', 'Sesi tidak valid. Silakan login ulang.');
}

if ($name === '' || $email === '') {
    redirect_edit('error', 'Nama dan email wajib diisi.');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    redirect_edit('error', 'Format email tidak valid.');
}

if (strlen($name) > 100 || strlen($email) > 100 || strlen($expertise) > 100 || strlen($availability) > 100 || strlen($bio) > 2000) {
    redirect_edit('error', 'Input melebihi batas panjang yang diizinkan.');
}

$checkEmailStmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1");
if (!$checkEmailStmt) {
    redirect_edit('error', 'Gagal memvalidasi email.');
}
$checkEmailStmt->bind_param('si', $email, $userId);
$checkEmailStmt->execute();
$emailResult = $checkEmailStmt->get_result();
if ($emailResult && $emailResult->fetch_assoc()) {
    $checkEmailStmt->close();
    redirect_edit('error', 'Email sudah digunakan akun lain.');
}
$checkEmailStmt->close();

// --- Handle Avatar Upload ---
if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
    $uploadDir = '../uploads/avatars/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    $fileTmpPath = $_FILES['avatar']['tmp_name'];
    $fileName = $_FILES['avatar']['name'];
    $fileSize = $_FILES['avatar']['size'];
    $fileType = $_FILES['avatar']['type'];
    $fileNameCmps = explode(".", $fileName);
    $fileExtension = strtolower(end($fileNameCmps));
    
    $allowedfileExtensions = array('jpg', 'gif', 'png', 'jpeg', 'webp');
    if (in_array($fileExtension, $allowedfileExtensions)) {
        if ($fileSize < 2 * 1024 * 1024) { // 2MB max
            $newFileName = md5(time() . $fileName) . '.' . $fileExtension;
            $dest_path = $uploadDir . $newFileName;
            
            if (move_uploaded_file($fileTmpPath, $dest_path)) {
                $updateAvatarStmt = $conn->prepare("UPDATE users SET avatar = ? WHERE id = ?");
                $updateAvatarStmt->bind_param('si', $newFileName, $userId);
                $updateAvatarStmt->execute();
                $updateAvatarStmt->close();
                
                $_SESSION['user']['avatar'] = $newFileName;
            } else {
                redirect_edit('error', 'Gagal memindahkan file gambar yang diunggah.');
            }
        } else {
            redirect_edit('error', 'Ukuran gambar maksimal 2MB.');
        }
    } else {
        redirect_edit('error', 'Format gambar tidak valid. Hanya JPG, PNG, GIF, WEBP.');
    }
}
// --- End Avatar Upload ---

$updateUserStmt = $conn->prepare("UPDATE users SET name = ?, email = ? WHERE id = ? AND role = 'lecturer'");
if (!$updateUserStmt) {
    redirect_edit('error', 'Gagal menyiapkan update data user.');
}
$updateUserStmt->bind_param('ssi', $name, $email, $userId);
if (!$updateUserStmt->execute()) {
    $updateUserStmt->close();
    redirect_edit('error', 'Gagal memperbarui data user.');
}
$updateUserStmt->close();

$checkProfileStmt = $conn->prepare("SELECT id FROM lecturer_profiles WHERE user_id = ? LIMIT 1");
if (!$checkProfileStmt) {
    redirect_edit('error', 'Gagal memeriksa profil dosen.');
}
$checkProfileStmt->bind_param('i', $userId);
$checkProfileStmt->execute();
$profileResult = $checkProfileStmt->get_result();
$profileRow = $profileResult ? $profileResult->fetch_assoc() : null;
$checkProfileStmt->close();

if ($profileRow) {
    $updateProfileStmt = $conn->prepare("UPDATE lecturer_profiles SET bio = ?, expertise = ?, availability = ? WHERE user_id = ?");
    if (!$updateProfileStmt) {
        redirect_edit('error', 'Gagal menyiapkan update profil dosen.');
    }
    $updateProfileStmt->bind_param('sssi', $bio, $expertise, $availability, $userId);
    if (!$updateProfileStmt->execute()) {
        $updateProfileStmt->close();
        redirect_edit('error', 'Gagal memperbarui profil dosen.');
    }
    $updateProfileStmt->close();
} else {
    $insertProfileStmt = $conn->prepare("INSERT INTO lecturer_profiles (user_id, expertise, bio, availability, rating, created_at) VALUES (?, ?, ?, ?, 0, NOW())");
    if (!$insertProfileStmt) {
        redirect_edit('error', 'Gagal menyiapkan pembuatan profil dosen.');
    }
    $insertProfileStmt->bind_param('isss', $userId, $expertise, $bio, $availability);
    if (!$insertProfileStmt->execute()) {
        $insertProfileStmt->close();
        redirect_edit('error', 'Gagal membuat profil dosen.');
    }
    $insertProfileStmt->close();
}

$_SESSION['user']['name'] = $name;
$_SESSION['user']['email'] = $email;

redirect_edit('success', 'Profil dosen berhasil diperbarui.');
?>
