<?php
session_start();
require_once '../config/koneksi.php';

/* ── 1. Auth guard ──────────────────────────────────────────── */
if (!isset($_SESSION['user'])) {
    header('Location: ../login.php');
    exit;
}
if ($_SESSION['user']['role'] !== 'student') {
    header('Location: ../login.php');
    exit;
}

/* ── Helper: redirect dengan pesan ─────────────────────────── */
function redirectWithMsg(string $status, string $msg): never
{
    $q = http_build_query(['status' => $status, 'msg' => $msg]);
    header("Location: ../mahasiswa/achievements.php?$q");
    exit;
}

/* ── Hanya terima POST ──────────────────────────────────────── */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectWithMsg('error', 'Permintaan tidak valid.');
}

$user = $_SESSION['user'];
$user_id = (int) $user['id'];
$action = trim($_POST['action'] ?? '');

if (!in_array($action, ['upload', 'reupload'], true)) {
    redirectWithMsg('error', 'Aksi tidak dikenali.');
}

/* ══════════════════════════════════════════════════════════════
   2. VALIDASI INPUT
══════════════════════════════════════════════════════════════ */
$competition_name = trim($_POST['competition_name'] ?? '');
$achievement_title = trim($_POST['achievement_title'] ?? '');
$level = trim($_POST['level'] ?? '');
$tanggal_pelaksanaan = trim($_POST['tanggal_pelaksanaan'] ?? '');
$penyelenggara = trim($_POST['penyelenggara'] ?? '');
$kategori = trim($_POST['kategori'] ?? '');
$dosen_pembimbing = trim($_POST['dosen_pembimbing'] ?? '');
$description_raw = trim($_POST['description'] ?? '');
$achievement_id = (int) ($_POST['achievement_id'] ?? 0);

// Gabungkan field extra ke description (agar tidak perlu ALTER TABLE)
$description = '';
if ($penyelenggara !== '')
    $description .= "Penyelenggara: $penyelenggara\n";
if ($kategori !== '')
    $description .= "Kategori: $kategori\n";
if ($dosen_pembimbing !== '')
    $description .= "Dosen Pembimbing: $dosen_pembimbing\n";
if ($description_raw !== '')
    $description .= "Deskripsi: $description_raw";
$description = trim($description);

// Extract tahun dari tanggal_pelaksanaan (format YYYY-MM-DD)
$year_raw = '';
if ($tanggal_pelaksanaan !== '') {
    $dtParts = explode('-', $tanggal_pelaksanaan);
    $year_raw = $dtParts[0] ?? '';
} elseif (!empty($_POST['year'])) {
    $year_raw = trim($_POST['year']);
}

$allowed_levels = ['internal', 'regional', 'nasional', 'internasional'];
$errors = [];

if ($competition_name === '')
    $errors[] = 'Nama lomba wajib diisi.';
if ($achievement_title === '')
    $errors[] = 'Peringkat / pencapaian wajib diisi.';
if (!in_array($level, $allowed_levels, true))
    $errors[] = 'Tingkat tidak valid.';
if ($kategori === '')
    $errors[] = 'Kategori wajib dipilih.';
if ($year_raw === '' || !ctype_digit($year_raw)) {
    $errors[] = 'Tanggal pelaksanaan wajib diisi.';
} else {
    $year = (int) $year_raw;
    if ($year < 2000 || $year > ((int) date('Y') + 1)) {
        $errors[] = 'Tahun tidak valid.';
    }
}


/* ── Validasi re-upload: id harus ada dan milik user ── */
if ($action === 'reupload') {
    if ($achievement_id <= 0) {
        $errors[] = 'ID prestasi tidak valid untuk re-upload.';
    } else {
        $chk = $conn->prepare(
            "SELECT id, verification_status FROM achievements
             WHERE id = ? AND user_id = ?"
        );
        $chk->bind_param('ii', $achievement_id, $user_id);
        $chk->execute();
        $chkRow = $chk->get_result()->fetch_assoc();
        $chk->close();

        if (!$chkRow) {
            $errors[] = 'Prestasi tidak ditemukan atau bukan milik Anda.';
        } elseif ($chkRow['verification_status'] !== 'rejected') {
            $errors[] = 'Hanya prestasi yang ditolak yang bisa di-upload ulang.';
        }
    }
}

if ($errors) {
    redirectWithMsg('error', implode(' ', $errors));
}

/* ══════════════════════════════════════════════════════════════
   3. UPLOAD FILE SERTIFIKAT
══════════════════════════════════════════════════════════════ */
$cert_path = null;   // null = tidak ada file baru

if (isset($_FILES['certificate_file']) && $_FILES['certificate_file']['error'] !== UPLOAD_ERR_NO_FILE) {
    $file = $_FILES['certificate_file'];
    $fErr = $file['error'];
    $fSize = $file['size'];
    $fTmp = $file['tmp_name'];
    $fName = $file['name'];

    /* Cek error upload PHP */
    if ($fErr !== UPLOAD_ERR_OK) {
        $phpErrMap = [
            UPLOAD_ERR_INI_SIZE => 'File melebihi batas ukuran server.',
            UPLOAD_ERR_FORM_SIZE => 'File melebihi batas ukuran form.',
            UPLOAD_ERR_PARTIAL => 'File hanya terupload sebagian.',
            UPLOAD_ERR_NO_TMP_DIR => 'Direktori sementara tidak tersedia.',
            UPLOAD_ERR_CANT_WRITE => 'Gagal menyimpan file.',
        ];
        redirectWithMsg('error', $phpErrMap[$fErr] ?? 'Gagal mengupload file.');
    }

    /* Ukuran maks 5 MB */
    if ($fSize > 5 * 1024 * 1024) {
        redirectWithMsg('error', 'Ukuran file tidak boleh melebihi 5 MB.');
    }

    /* Validasi ekstensi & MIME type */
    $ext = strtolower(pathinfo($fName, PATHINFO_EXTENSION));
    $mimeOk = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'pdf' => 'application/pdf'
    ];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeReal = finfo_file($finfo, $fTmp);
    finfo_close($finfo);

    if (!array_key_exists($ext, $mimeOk) || $mimeOk[$ext] !== $mimeReal) {
        redirectWithMsg('error', 'Format file tidak valid. Gunakan JPG, PNG, atau PDF.');
    }

    /* Pastikan folder tujuan ada */
    $uploadDir = __DIR__ . '/../uploads/certificates/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    /* Nama file unik */
    $safeName = 'cert_' . $user_id . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $destPath = $uploadDir . $safeName;

    if (!move_uploaded_file($fTmp, $destPath)) {
        redirectWithMsg('error', 'Gagal menyimpan file sertifikat. Coba lagi.');
    }

    $cert_path = 'uploads/certificates/' . $safeName;   // path relatif dari root project

} elseif ($action === 'upload') {
    /* Upload baru wajib ada file */
    redirectWithMsg('error', 'File sertifikat wajib diupload.');
}
/* Untuk reupload, file boleh tidak ada (hanya update data teks) */

/* ══════════════════════════════════════════════════════════════
   4. SIMPAN KE DATABASE
══════════════════════════════════════════════════════════════ */
if ($action === 'upload') {
    /* INSERT baru — status otomatis pending */
    $ins = $conn->prepare("
        INSERT INTO achievements
            (user_id, competition_name, achievement_title, level, year,
             certificate_file, description, verification_status, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', NOW())
    ");
    // 7 tanda ? → i s s s s s s  (user_id=int, sisanya=string)
    $ins->bind_param(
        'issssss',
        $user_id,
        $competition_name,
        $achievement_title,
        $level,
        $year_raw,
        $cert_path,
        $description
    );


    if (!$ins->execute()) {
        redirectWithMsg('error', 'Gagal menyimpan prestasi: ' . $ins->error);
    }
    $new_id = $ins->insert_id;
    $ins->close();

    /* Notifikasi ke semua dosen (role = 'lecturer') & operator (role = 'admin') */
    $notifMsg = htmlspecialchars($user['name']) . " mengupload prestasi baru: \"" . $achievement_title . "\" di " . $competition_name . ". Menunggu verifikasi.";
    $notifTitle = 'Prestasi Baru Menunggu Verifikasi';

    $dosenQ = $conn->query("SELECT id FROM users WHERE role IN ('lecturer','admin')");
    if ($dosenQ) {
        $notifStmt = $conn->prepare(
            "INSERT INTO notifications (user_id, title, message, is_read, created_at)
             VALUES (?, ?, ?, 0, NOW())"
        );
        while ($d = $dosenQ->fetch_assoc()) {
            $notifStmt->bind_param('iss', $d['id'], $notifTitle, $notifMsg);
            $notifStmt->execute();
        }
        $notifStmt->close();
    }

    redirectWithMsg('success', 'Prestasi berhasil diupload! Menunggu verifikasi dosen.');

} else {
    /* REUPLOAD — reset ke pending, update data & file jika ada */
    if ($cert_path !== null) {
        /* Ada file baru → hapus file lama */
        $oldQ = $conn->prepare("SELECT certificate_file FROM achievements WHERE id = ?");
        $oldQ->bind_param('i', $achievement_id);
        $oldQ->execute();
        $oldRow = $oldQ->get_result()->fetch_assoc();
        $oldQ->close();

        if (!empty($oldRow['certificate_file'])) {
            $oldFile = __DIR__ . '/../' . $oldRow['certificate_file'];
            if (file_exists($oldFile)) {
                @unlink($oldFile);
            }
        }

        $upd = $conn->prepare("
            UPDATE achievements
            SET competition_name  = ?,
                achievement_title = ?,
                level             = ?,
                year              = ?,
                description       = ?,
                certificate_file  = ?,
                verification_status = 'pending',
                rejection_reason  = NULL,
                verified_by       = NULL,
                verified_at       = NULL
            WHERE id = ? AND user_id = ?
        ");
        $upd->bind_param(
            'ssssssii',
            $competition_name,
            $achievement_title,
            $level,
            $year_raw,
            $description,
            $cert_path,
            $achievement_id,
            $user_id
        );
    } else {
        /* Tidak ada file baru → hanya update data teks */
        $upd = $conn->prepare("
            UPDATE achievements
            SET competition_name  = ?,
                achievement_title = ?,
                level             = ?,
                year              = ?,
                description       = ?,
                verification_status = 'pending',
                rejection_reason  = NULL,
                verified_by       = NULL,
                verified_at       = NULL
            WHERE id = ? AND user_id = ?
        ");
        $upd->bind_param(
            'sssssii',
            $competition_name,
            $achievement_title,
            $level,
            $year_raw,
            $description,
            $achievement_id,
            $user_id
        );
    }

    if (!$upd->execute()) {
        redirectWithMsg('error', 'Gagal mengupdate prestasi: ' . $upd->error);
    }
    $upd->close();

    /* Notifikasi ulang ke dosen & admin */
    $notifMsg = htmlspecialchars($user['name']) . " mengirim ulang prestasi: \"" . $achievement_title . "\". Harap verifikasi kembali.";
    $notifTitle = 'Prestasi Diupload Ulang – Perlu Verifikasi';

    $dosenQ = $conn->query("SELECT id FROM users WHERE role IN ('lecturer','admin')");
    if ($dosenQ) {
        $notifStmt = $conn->prepare(
            "INSERT INTO notifications (user_id, title, message, is_read, created_at)
             VALUES (?, ?, ?, 0, NOW())"
        );
        while ($d = $dosenQ->fetch_assoc()) {
            $notifStmt->bind_param('iss', $d['id'], $notifTitle, $notifMsg);
            $notifStmt->execute();
        }
        $notifStmt->close();
    }

    redirectWithMsg('success', 'Sertifikat berhasil diupload ulang! Menunggu verifikasi dosen.');
}
