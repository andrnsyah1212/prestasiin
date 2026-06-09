<?php
include '../config/auth_admin.php';
include '../config/koneksi.php';

$activePage = 'verification';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $achievementId = (int)($_POST['achievement_id'] ?? 0);
    $action = $_POST['action'] ?? '';
    $reviewNote = trim($_POST['review_note'] ?? '');
    $adminId = (int)($_SESSION['user']['id'] ?? 0);

    if ($achievementId > 0 && in_array($action, ['approved', 'rejected', 'revision'], true)) {
        $currentResult = mysqli_query($conn, "SELECT user_id, verification_status FROM achievements WHERE id=$achievementId LIMIT 1");
        $currentAchievement = $currentResult ? mysqli_fetch_assoc($currentResult) : null;
        $newStatus = $action === 'revision' ? 'rejected' : $action;
        $reason = $reviewNote ?: ($action === 'revision' ? 'Perlu revisi dokumen pengajuan.' : null);

        $stmt = mysqli_prepare($conn, "UPDATE achievements SET verification_status=?, rejection_reason=?, verified_by=?, verified_at=NOW() WHERE id=?");
        mysqli_stmt_bind_param($stmt, 'ssii', $newStatus, $reason, $adminId, $achievementId);
        mysqli_stmt_execute($stmt);

        if ($action === 'approved') {
            $userId = (int)($currentAchievement['user_id'] ?? $_POST['user_id'] ?? 0);
            $wasAlreadyApproved = ($currentAchievement['verification_status'] ?? '') === 'approved';
            if ($userId > 0 && !$wasAlreadyApproved) {
                $points = 250;
                $existingPoint = mysqli_query($conn, "SELECT id FROM reputation_points WHERE user_id=$userId ORDER BY id ASC LIMIT 1");
                $pointRow = $existingPoint ? mysqli_fetch_assoc($existingPoint) : null;
                if ($pointRow) {
                    $pointId = (int)$pointRow['id'];
                    mysqli_query($conn, "UPDATE reputation_points SET points=points+$points, updated_at=NOW() WHERE id=$pointId");
                } else {
                    $pointStmt = mysqli_prepare($conn, "INSERT INTO reputation_points (user_id, points, updated_at) VALUES (?, ?, NOW())");
                    mysqli_stmt_bind_param($pointStmt, 'ii', $userId, $points);
                    mysqli_stmt_execute($pointStmt);
                }

                $historyReason = 'Achievement approved by admin';
                $historyStmt = mysqli_prepare($conn, "INSERT INTO point_histories (user_id, achievement_id, points, reason, created_at) VALUES (?, ?, ?, ?, NOW())");
                mysqli_stmt_bind_param($historyStmt, 'iiis', $userId, $achievementId, $points, $historyReason);
                mysqli_stmt_execute($historyStmt);
            }
        }

        if ($adminId > 0) {
            $logText = 'Achievement #' . $achievementId . ' updated to ' . $newStatus;
            $logStmt = mysqli_prepare($conn, "INSERT INTO admin_logs (admin_id, activity, created_at) VALUES (?, ?, NOW())");
            mysqli_stmt_bind_param($logStmt, 'is', $adminId, $logText);
            mysqli_stmt_execute($logStmt);
        }

        header('Location: verification.php?status=' . urlencode($newStatus));
        exit;
    }
}

if (isset($_GET['status'])) {
    $message = 'Status berhasil diperbarui: ' . htmlspecialchars($_GET['status'], ENT_QUOTES, 'UTF-8');
}

function admin_count($conn, $sql, $fallback = 0)
{
    $result = mysqli_query($conn, $sql);
    if (!$result) return $fallback;
    $row = mysqli_fetch_assoc($result);
    return (int)($row['total'] ?? $fallback);
}

$pendingVerificationCount = admin_count($conn, "SELECT COUNT(*) total FROM achievements WHERE verification_status='pending'", 0)
    + admin_count($conn, "SELECT COUNT(*) total FROM users WHERE role='student' AND status='pending'", 0);

$selectedId = (int)($_GET['id'] ?? 0);
$where = $selectedId > 0 ? "a.id = $selectedId" : "a.verification_status='pending'";
$achievementSql = "SELECT a.*, u.name, u.email, u.nim, u.major, u.campus
    FROM achievements a
    LEFT JOIN users u ON a.user_id = u.id
    WHERE $where
    ORDER BY a.created_at ASC
    LIMIT 1";
$achievementResult = mysqli_query($conn, $achievementSql);
$selected = $achievementResult ? mysqli_fetch_assoc($achievementResult) : null;

$queue = [];
$queueResult = mysqli_query($conn, "SELECT a.id, a.achievement_title, a.verification_status, u.name FROM achievements a LEFT JOIN users u ON a.user_id=u.id ORDER BY a.created_at DESC LIMIT 6");
if ($queueResult) {
    while ($row = mysqli_fetch_assoc($queueResult)) $queue[] = $row;
}

$pendingUsers = [];
$userResult = mysqli_query($conn, "SELECT id, name, email, nim, status, identity_document FROM users WHERE role='student' AND status='pending' ORDER BY created_at ASC LIMIT 4");
if ($userResult) {
    while ($row = mysqli_fetch_assoc($userResult)) $pendingUsers[] = $row;
}

$certificate = $selected['certificate_file'] ?? '';
$certificatePath = $certificate ? '../' . $certificate : '';
$certificateExt = strtolower(pathinfo($certificate, PATHINFO_EXTENSION));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verification - PrestasiIn</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
<div class="admin-shell">
    <?php include '../components/sidebar_admin.php'; ?>
    <main class="admin-main verification-main">
        <?php include '../components/navbar_admin.php'; ?>
        <?php if ($message): ?><div class="toast-message"><?= $message; ?></div><?php endif; ?>

        <?php if ($selected): ?>
        <section class="verification-workspace">
            <aside class="review-panel">
                <p class="breadcrumb">Verification <span>/</span> <?= htmlspecialchars($selected['name']); ?> <span>/</span> #<?= (int)$selected['id']; ?></p>
                <span class="badge <?= htmlspecialchars($selected['verification_status']); ?>"><?= htmlspecialchars(ucfirst($selected['verification_status'])); ?></span>
                <h1><?= htmlspecialchars($selected['achievement_title']); ?></h1>
                <p><?= htmlspecialchars($selected['competition_name']); ?></p>

                <div class="student-card">
                    <div class="avatar avatar-img"><?= strtoupper(substr($selected['name'], 0, 1)); ?></div>
                    <div><strong><?= htmlspecialchars($selected['name']); ?></strong><span>NIM: <?= htmlspecialchars($selected['nim']); ?></span><span><?= htmlspecialchars($selected['major']); ?></span></div>
                    <button class="icon-btn" type="button"><?= icon_svg('mail'); ?></button>
                </div>

                <div class="detail-grid verification-detail">
                    <div class="detail-box"><span>Program Studi</span><strong><?= htmlspecialchars($selected['major'] ?: '-'); ?></strong></div>
                    <div class="detail-box"><span>Level</span><strong><?= htmlspecialchars(ucfirst($selected['level'])); ?></strong></div>
                    <div class="detail-box"><span>Achievement Date</span><strong><?= htmlspecialchars($selected['year']); ?></strong></div>
                    <div class="detail-box"><span>Proposed Points</span><strong class="points">+250 pts</strong></div>
                </div>

                <h3 class="section-label">Verification Checklist</h3>
                <div class="checklist">
                    <label class="check-item"><input type="checkbox"> <span><strong>Certificate Authenticity</strong><small>Verify signatures and institutional seals</small></span></label>
                    <label class="check-item"><input type="checkbox"> <span><strong>Event Legitimacy</strong><small>Confirm competition record and organizer</small></span></label>
                    <label class="check-item"><input type="checkbox"> <span><strong>Documentation Match</strong><small>Photos and links match the claim</small></span></label>
                </div>

                <form method="POST" class="decision-form">
                    <input type="hidden" name="achievement_id" value="<?= (int)$selected['id']; ?>">
                    <input type="hidden" name="user_id" value="<?= (int)$selected['user_id']; ?>">
                    <label class="review-label">Review Decision</label>
                    <textarea class="review-box" name="review_note" placeholder="Add comments or revision notes..."></textarea>
                    <div class="decision-actions">
                        <button class="btn btn-danger-ghost" type="submit" name="action" value="rejected">Reject</button>
                        <button class="btn btn-warning" type="submit" name="action" value="revision">Request Rev.</button>
                        <button class="btn btn-primary" type="submit" name="action" value="approved">Approve</button>
                    </div>
                </form>

                <div class="history compact-history">
                    <h3 class="section-label">Activity History</h3>
                    <div class="timeline">
                        <div class="timeline-item"><strong>Opened for review by Admin</strong><span>Today, 08:41 AM</span></div>
                        <div class="timeline-item"><strong>Submitted by <?= htmlspecialchars($selected['name']); ?></strong><span><?= htmlspecialchars(date('l, H:i', strtotime($selected['created_at']))); ?></span></div>
                    </div>
                </div>
            </aside>

            <section class="document-panel">
                <div class="document-toolbar">
                    <div><span class="file-dot"><?= icon_svg('file'); ?></span><strong><?= $certificate ? htmlspecialchars($certificate) : 'Tidak ada file sertifikat'; ?></strong><small><?= $certificate ? 'uploads/certificates' : '-'; ?></small></div>
                    <div class="document-tools">
                        <button class="icon-btn" type="button"><?= icon_svg('zoom-in'); ?></button>
                        <span>100%</span>
                        <button class="icon-btn" type="button"><?= icon_svg('download'); ?></button>
                    </div>
                </div>
                <div class="document-preview" data-document-preview>
                    <?php if ($certificate && $certificateExt === 'pdf'): ?>
                        <iframe src="<?= htmlspecialchars($certificatePath); ?>" style="width: 100%; height: 600px; border: none; border-radius: 8px;"></iframe>
                    <?php elseif ($certificate && in_array($certificateExt, ['jpg', 'jpeg', 'png', 'webp'], true)): ?>
                        <img src="<?= htmlspecialchars($certificatePath); ?>" alt="Preview sertifikat">
                    <?php else: ?>
                        <div class="document-empty">
                            <span class="badge pending">No File</span>
                            <h2>File sertifikat belum tersedia</h2>
                            <p>Preview akan muncul otomatis jika kolom certificate_file berisi file PDF atau gambar dari folder uploads/certificates.</p>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="thumb-strip">
                    <?php if ($certificate): ?>
                        <button class="thumb active" type="button"><?= icon_svg('file'); ?><span><?= htmlspecialchars($certificate); ?></span></button>
                    <?php else: ?>
                        <button class="thumb active" type="button"><?= icon_svg('file'); ?><span>No file</span></button>
                    <?php endif; ?>
                </div>
            </section>
        </section>
        <?php else: ?>
            <section class="content content-wide">
                <div class="card">
                    <span class="badge completed">Queue Empty</span>
                    <h1 style="margin:14px 0 8px">Belum ada prestasi yang perlu diverifikasi</h1>
                    <p class="muted-text">Data akan muncul otomatis dari tabel achievements dengan status pending.</p>
                </div>
            </section>
        <?php endif; ?>

        <section class="content content-wide">
            <div class="grid-2">
                <section class="card">
                    <div class="card-title"><h2>Achievement Queue</h2><a class="btn btn-light" href="achievements.php">View All</a></div>
                    <div class="activity-list">
                        <?php if ($queue): foreach ($queue as $item): ?>
                            <a class="activity-item" href="verification.php?id=<?= (int)$item['id']; ?>">
                                <div><strong><?= htmlspecialchars($item['achievement_title'] ?? '-'); ?></strong><span><?= htmlspecialchars($item['name'] ?? 'Mahasiswa'); ?></span></div>
                                <span class="badge <?= htmlspecialchars($item['verification_status'] ?? 'pending'); ?>"><?= htmlspecialchars($item['verification_status'] ?? 'pending'); ?></span>
                            </a>
                        <?php endforeach; else: ?>
                            <p class="muted-text">Belum ada data achievements.</p>
                        <?php endif; ?>
                    </div>
                </section>
                <section class="card">
                    <div class="card-title"><h2>Pending Account</h2></div>
                    <div class="activity-list">
                        <?php foreach ($pendingUsers as $student): ?>
                            <div class="activity-item">
                                <div><strong><?= htmlspecialchars($student['name']); ?></strong><span><?= htmlspecialchars($student['email']); ?></span></div>
                                <div class="inline-actions">
                                    <?php if (!empty($student['identity_document'])): ?>
                                        <button class="btn btn-outline btn-sm" type="button" onclick="previewKtm('<?= htmlspecialchars($student['identity_document'], ENT_QUOTES, 'UTF-8'); ?>', '<?= htmlspecialchars($student['name'], ENT_QUOTES, 'UTF-8'); ?>')">Lihat KTM</button>
                                    <?php endif; ?>
                                    <a class="btn btn-danger-ghost btn-sm" href="../process/reject_user.php?id=<?= (int)$student['id']; ?>">Reject</a>
                                    <a class="btn btn-primary btn-sm" href="../process/approve_user.php?id=<?= (int)$student['id']; ?>">Approve</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <?php if (!$pendingUsers): ?><p class="muted-text">Tidak ada akun mahasiswa yang menunggu verifikasi.</p><?php endif; ?>
                    </div>
                </section>
            </div>
        </section>
    </main>
</div>

<!-- Modal KTM -->
<div class="modal-backdrop" id="ktm-modal" style="display:none;">
    <div class="modal-card" style="max-width: 500px;">
        <div class="card-title">
            <h2 id="ktm-title">Preview KTM</h2>
            <button class="icon-btn" type="button" onclick="document.getElementById('ktm-modal').style.display='none';"><?= icon_svg('logout'); ?></button>
        </div>
        <div class="modal-body" style="text-align:center; padding: 20px;">
            <img id="ktm-image" src="" alt="KTM Preview" style="max-width: 100%; border-radius: 8px;">
        </div>
    </div>
</div>

<script src="../assets/js/admin.js"></script>
<script>
function previewKtm(filename, name) {
    document.getElementById('ktm-title').textContent = 'KTM: ' + name;
    document.getElementById('ktm-image').src = '../uploads/identity/' + filename;
    document.getElementById('ktm-modal').style.display = 'flex';
}
</script>
</body>
</html>
