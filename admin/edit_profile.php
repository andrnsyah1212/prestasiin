<?php
include '../config/auth_admin.php';
include '../config/koneksi.php';

$activePage = 'dashboard';
$admin = $_SESSION['user'];
$adminId = (int)($admin['id'] ?? 0);
$successMsg = '';
$errorMsg = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $nim      = trim($_POST['nim'] ?? '');
    $campus   = trim($_POST['campus'] ?? '');
    $major    = trim($_POST['major'] ?? '');

    if (empty($name) || empty($email)) {
        $errorMsg = 'Nama dan email wajib diisi.';
    } else {
        $avatarFilename = $admin['avatar'] ?? '';

        // Handle avatar upload
        if (!empty($_FILES['photo']['name']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            $allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
            $fileType = mime_content_type($_FILES['photo']['tmp_name']);
            if (!in_array($fileType, $allowedTypes)) {
                $errorMsg = 'Format foto tidak didukung. Gunakan JPG, PNG, atau WebP.';
            } elseif ($_FILES['photo']['size'] > 2 * 1024 * 1024) {
                $errorMsg = 'Ukuran foto maksimal 2MB.';
            } else {
                $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
                $newFilename = md5('admin_' . $adminId . '_' . time()) . '.' . $ext;
                $uploadDir = '../uploads/avatars/';
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
                if (move_uploaded_file($_FILES['photo']['tmp_name'], $uploadDir . $newFilename)) {
                    $avatarFilename = $newFilename;
                } else {
                    $errorMsg = 'Gagal mengunggah foto. Pastikan folder uploads/avatars/ bisa ditulis.';
                }
            }
        }

        if (!$errorMsg) {
            $stmt = mysqli_prepare($conn,
                "UPDATE users SET name=?, email=?, nim=?, campus=?, major=?, avatar=? WHERE id=?"
            );
            mysqli_stmt_bind_param($stmt, 'ssssssi', $name, $email, $nim, $campus, $major, $avatarFilename, $adminId);
            if (mysqli_stmt_execute($stmt)) {
                // Update session
                $_SESSION['user']['name']   = $name;
                $_SESSION['user']['email']  = $email;
                $_SESSION['user']['nim']    = $nim;
                $_SESSION['user']['campus'] = $campus;
                $_SESSION['user']['major']  = $major;
                $_SESSION['user']['avatar'] = $avatarFilename;

                // Log activity
                $log = 'Admin updated profile: ' . $name;
                $logStmt = mysqli_prepare($conn, "INSERT INTO admin_logs (admin_id, activity, created_at) VALUES (?, ?, NOW())");
                mysqli_stmt_bind_param($logStmt, 'is', $adminId, $log);
                mysqli_stmt_execute($logStmt);

                $successMsg = 'Profil berhasil diperbarui.';
                $admin = $_SESSION['user'];
            } else {
                $errorMsg = 'Gagal menyimpan perubahan. Coba lagi.';
            }
        }
    }
}

$adminName     = htmlspecialchars($admin['name'] ?? 'Admin', ENT_QUOTES, 'UTF-8');
$adminInitials = strtoupper(substr($admin['name'] ?? 'A', 0, 2));
$adminAvatar   = $admin['avatar'] ?? '';

function admin_count($conn, $sql, $fallback = 0) {
    $result = mysqli_query($conn, $sql);
    if (!$result) return $fallback;
    $row = mysqli_fetch_assoc($result);
    return (int)($row['total'] ?? $fallback);
}
$pendingVerificationCount = admin_count($conn, "SELECT COUNT(*) total FROM achievements WHERE verification_status='pending'", 0)
    + admin_count($conn, "SELECT COUNT(*) total FROM users WHERE role='student' AND status='pending'", 0);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profil Admin - PrestasiIn</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <style>
        .photo-upload-wrap {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 24px;
            padding: 20px;
            background: var(--surface, #f8fafc);
            border-radius: 12px;
            border: 1px solid var(--line, #e5e9f0);
        }
        .photo-preview {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--blue, #2563eb);
            flex-shrink: 0;
        }
        .photo-avatar-fallback {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: var(--blue, #2563eb);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            font-weight: 700;
            flex-shrink: 0;
            border: 3px solid var(--blue, #2563eb);
        }
        .photo-upload-info { flex: 1; }
        .photo-upload-info h3 { font-size: 15px; font-weight: 600; margin: 0 0 4px; }
        .photo-upload-info p  { font-size: 13px; color: var(--ink-muted, #6b7280); margin: 0 0 12px; }
        .upload-label {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 16px;
            background: var(--blue, #2563eb);
            color: #fff;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: background .15s;
        }
        .upload-label:hover { background: #1d4ed8; }
        #photo-input { display: none; }

        .edit-form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }
        .edit-form-grid .span-2 { grid-column: span 2; }
        .form-field {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        .form-field label {
            font-size: 13px;
            font-weight: 600;
            color: var(--ink, #111827);
        }
        .form-field input,
        .form-field select,
        .form-field textarea {
            padding: 9px 12px;
            border: 1.5px solid var(--line, #e5e9f0);
            border-radius: 8px;
            font-size: 14px;
            font-family: inherit;
            color: var(--ink, #111827);
            background: #fff;
            transition: border-color .15s;
            outline: none;
        }
        .form-field input:focus,
        .form-field select:focus,
        .form-field textarea:focus {
            border-color: var(--blue, #2563eb);
            box-shadow: 0 0 0 3px rgba(37,99,235,.1);
        }
        .form-field input[readonly] {
            background: var(--surface, #f8fafc);
            color: var(--ink-muted, #6b7280);
            cursor: not-allowed;
        }
        .form-actions {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 12px;
            padding-top: 20px;
            border-top: 1px solid var(--line, #e5e9f0);
            margin-top: 8px;
        }
        .alert {
            padding: 12px 16px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 500;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .alert-success { background: #d1fae5; color: #065f46; border: 1px solid #6ee7b7; }
        .alert-error   { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
        .section-sep {
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .08em;
            color: var(--ink-muted, #6b7280);
            margin: 24px 0 12px;
            padding-bottom: 8px;
            border-bottom: 1px solid var(--line, #e5e9f0);
        }
        @media (max-width: 640px) {
            .edit-form-grid { grid-template-columns: 1fr; }
            .edit-form-grid .span-2 { grid-column: span 1; }
        }
    </style>
</head>
<body>
<div class="admin-shell">
    <?php include '../components/sidebar_admin.php'; ?>
    <main class="admin-main">
        <?php include '../components/navbar_admin.php'; ?>
        <section class="content content-narrow">
            <div class="page-heading">
                <div>
                    <p class="breadcrumb">Dashboard <span>/</span> <a href="dashboard_admin.php">Profil</a> <span>/</span> Edit Profil</p>
                    <h1>Edit Profil Admin</h1>
                    <p>Perbarui informasi pribadi dan foto profil akun Anda.</p>
                </div>
                <a href="dashboard_admin.php" class="btn btn-outline">← Kembali</a>
            </div>

            <?php if ($successMsg): ?>
                <div class="alert alert-success">✅ <?= htmlspecialchars($successMsg); ?></div>
            <?php endif; ?>
            <?php if ($errorMsg): ?>
                <div class="alert alert-error">⚠️ <?= htmlspecialchars($errorMsg); ?></div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">
                <section class="card panel-card">

                    <!-- Photo Upload -->
                    <div class="photo-upload-wrap">
                        <?php if ($adminAvatar): ?>
                            <img id="photo-preview-img" class="photo-preview" src="../uploads/avatars/<?= htmlspecialchars($adminAvatar); ?>" alt="Foto Profil">
                        <?php else: ?>
                            <div class="photo-avatar-fallback" id="photo-fallback"><?= $adminInitials; ?></div>
                            <img id="photo-preview-img" class="photo-preview" src="" alt="Foto Profil" style="display:none;">
                        <?php endif; ?>
                        <div class="photo-upload-info">
                            <h3>Foto Profil</h3>
                            <p>Format JPG, PNG, atau WebP. Maksimal 2MB. Disarankan 200×200px atau lebih.</p>
                            <label class="upload-label" for="photo-input">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                                Pilih Foto
                            </label>
                            <input type="file" id="photo-input" name="photo" accept="image/jpeg,image/png,image/webp">
                        </div>
                    </div>

                    <!-- Personal Info -->
                    <p class="section-sep">Informasi Pribadi</p>
                    <div class="edit-form-grid">
                        <div class="form-field">
                            <label for="name">Nama Lengkap <span style="color:#ef4444">*</span></label>
                            <input type="text" id="name" name="name" required
                                value="<?= htmlspecialchars($admin['name'] ?? '', ENT_QUOTES); ?>"
                                placeholder="Nama lengkap Anda">
                        </div>
                        <div class="form-field">
                            <label for="nim">NIP / ID Operator</label>
                            <input type="text" id="nim" name="nim"
                                value="<?= htmlspecialchars($admin['nim'] ?? '', ENT_QUOTES); ?>"
                                placeholder="Nomor induk pegawai">
                        </div>
                        <div class="form-field">
                            <label for="email">Email Institusi <span style="color:#ef4444">*</span></label>
                            <input type="email" id="email" name="email" required
                                value="<?= htmlspecialchars($admin['email'] ?? '', ENT_QUOTES); ?>"
                                placeholder="email@kampus.ac.id">
                        </div>
                    </div>

                    <!-- Campus Info -->
                    <p class="section-sep">Informasi Kampus</p>
                    <div class="edit-form-grid">
                        <div class="form-field">
                            <label for="campus">Kampus</label>
                            <input type="text" id="campus" name="campus"
                                value="<?= htmlspecialchars($admin['campus'] ?? '', ENT_QUOTES); ?>"
                                placeholder="Nama kampus">
                        </div>
                        <div class="form-field">
                            <label for="major">Departemen / Unit Kerja</label>
                            <input type="text" id="major" name="major"
                                value="<?= htmlspecialchars($admin['major'] ?? '', ENT_QUOTES); ?>"
                                placeholder="Contoh: Administrator Sistem, BIRO IT">
                        </div>
                        <div class="form-field">
                            <label>Role</label>
                            <input type="text" readonly value="<?= htmlspecialchars(ucfirst($admin['role'] ?? 'admin'), ENT_QUOTES); ?>">
                        </div>
                        <div class="form-field">
                            <label>Status Akun</label>
                            <input type="text" readonly value="<?= htmlspecialchars(ucfirst($admin['status'] ?? 'active'), ENT_QUOTES); ?>">
                        </div>
                    </div>

                    <div class="form-actions">
                        <a href="dashboard_admin.php" class="btn btn-outline">Batal</a>
                        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                    </div>
                </section>
            </form>
        </section>
    </main>
</div>

<script src="../assets/js/admin.js"></script>
<script>
// Live photo preview
document.getElementById('photo-input').addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = function(ev) {
        const img = document.getElementById('photo-preview-img');
        const fallback = document.getElementById('photo-fallback');
        img.src = ev.target.result;
        img.style.display = 'block';
        if (fallback) fallback.style.display = 'none';
    };
    reader.readAsDataURL(file);
});
</script>
</body>
</html>
