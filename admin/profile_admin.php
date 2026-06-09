<?php
include '../config/auth_admin.php';
include '../config/koneksi.php';

$activePage = 'dashboard';

function admin_count($conn, $sql, $fallback = 0) {
    $result = mysqli_query($conn, $sql);
    if (!$result) return $fallback;
    $row = mysqli_fetch_assoc($result);
    return (int)($row['total'] ?? $fallback);
}

// ── Load fresh admin data from DB ──────────────────────────────────────────
$adminId = (int)($_SESSION['user']['id'] ?? 0);
$adminRow = [];
if ($adminId > 0) {
    $r = mysqli_query($conn, "SELECT * FROM users WHERE id=$adminId LIMIT 1");
    if ($r) $adminRow = mysqli_fetch_assoc($r) ?: [];
}
// Merge DB data into session fallbacks
$admin = array_merge($_SESSION['user'] ?? [], $adminRow);

$adminName     = htmlspecialchars($admin['name']   ?? 'Admin',         ENT_QUOTES, 'UTF-8');
$adminEmail    = htmlspecialchars($admin['email']  ?? '',               ENT_QUOTES, 'UTF-8');
$adminNim      = htmlspecialchars($admin['nim']    ?? '',               ENT_QUOTES, 'UTF-8');
$adminCampus   = htmlspecialchars($admin['campus'] ?? '',               ENT_QUOTES, 'UTF-8');
$adminMajor    = htmlspecialchars($admin['major']  ?? '',               ENT_QUOTES, 'UTF-8');
$adminAvatar   = $admin['avatar']  ?? '';
$adminInitials = strtoupper(substr($admin['name'] ?? 'A', 0, 2));
$adminStatus   = ucfirst($admin['status'] ?? 'active');
$adminRole     = ucfirst($admin['role']   ?? 'admin');
$adminCreated  = !empty($admin['created_at']) ? date('d M Y', strtotime($admin['created_at'])) : '-';

// ── Stats ───────────────────────────────────────────────────────────────────
$totalStudents      = admin_count($conn, "SELECT COUNT(*) total FROM users WHERE role='student'");
$pendingAchievements= admin_count($conn, "SELECT COUNT(*) total FROM achievements WHERE verification_status='pending'");
$totalCompetitions  = admin_count($conn, "SELECT COUNT(*) total FROM competitions");
$campusTotal        = admin_count($conn, "SELECT COUNT(DISTINCT campus) total FROM users WHERE campus IS NOT NULL AND campus<>''");
$approvedTotal      = admin_count($conn, "SELECT COUNT(*) total FROM achievements WHERE verification_status='approved'");
$pendingVerificationCount = $pendingAchievements
    + admin_count($conn, "SELECT COUNT(*) total FROM users WHERE role='student' AND status='pending'");

// ── Activity Stats (verifikasi 7 hari) ─────────────────────────────────────
$verifiedThisWeek = admin_count($conn, "SELECT COUNT(*) total FROM achievements WHERE verified_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) AND verification_status='approved'");
$verifiedLastWeek = admin_count($conn, "SELECT COUNT(*) total FROM achievements WHERE verified_at >= DATE_SUB(NOW(), INTERVAL 14 DAY) AND verified_at < DATE_SUB(NOW(), INTERVAL 7 DAY) AND verification_status='approved'");
$reviewTotal      = admin_count($conn, "SELECT COUNT(*) total FROM achievements WHERE verification_status IN ('approved','rejected')");

$weekPct = 0;
if ($verifiedLastWeek > 0) {
    $weekPct = round((($verifiedThisWeek - $verifiedLastWeek) / $verifiedLastWeek) * 100, 1);
}

// ── Chart data (7 days) ────────────────────────────────────────────────────
$chartData   = array_fill(0, 7, 0);
$chartLabels = [];
for ($i = 6; $i >= 0; $i--) $chartLabels[] = date('d/m', strtotime("-$i days"));
$cr = mysqli_query($conn, "SELECT DATE(verified_at) vdate, COUNT(*) cnt FROM achievements WHERE verified_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) GROUP BY DATE(verified_at)");
if ($cr) { while ($row = mysqli_fetch_assoc($cr)) { $d = (int)((strtotime(date('Y-m-d')) - strtotime($row['vdate']))/86400); if ($d>=0&&$d<7) $chartData[6-$d]=(int)$row['cnt']; } }
$maxChart = max(max($chartData), 1);

// ── Recent activity logs ───────────────────────────────────────────────────
$activityLogs = [];
if ($adminId > 0) {
    $lr = mysqli_query($conn, "SELECT activity, created_at FROM admin_logs WHERE admin_id=$adminId ORDER BY created_at DESC LIMIT 5");
    if ($lr) while ($row = mysqli_fetch_assoc($lr)) $activityLogs[] = $row;
}

// ── Handle change password (POST) ─────────────────────────────────────────
$pwMsg = ''; $pwError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_password') {
    $oldPw = $_POST['old_password'] ?? '';
    $newPw = $_POST['new_password'] ?? '';
    $conPw = $_POST['confirm_password'] ?? '';
    if (strlen($newPw) < 6) {
        $pwError = 'Password baru minimal 6 karakter.';
    } elseif ($newPw !== $conPw) {
        $pwError = 'Konfirmasi password tidak cocok.';
    } else {
        $fetchPw = mysqli_query($conn, "SELECT password FROM users WHERE id=$adminId LIMIT 1");
        $pwRow = $fetchPw ? mysqli_fetch_assoc($fetchPw) : null;
        if ($pwRow && password_verify($oldPw, $pwRow['password'])) {
            $hash = password_hash($newPw, PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($conn, "UPDATE users SET password=? WHERE id=?");
            mysqli_stmt_bind_param($stmt, 'si', $hash, $adminId);
            if (mysqli_stmt_execute($stmt)) {
                $pwMsg = 'Password berhasil diubah.';
                $log = 'Admin changed password';
                $ls = mysqli_prepare($conn, "INSERT INTO admin_logs (admin_id, activity, created_at) VALUES (?,?,NOW())");
                mysqli_stmt_bind_param($ls, 'is', $adminId, $log);
                mysqli_stmt_execute($ls);
            } else { $pwError = 'Gagal menyimpan password baru.'; }
        } else { $pwError = 'Password lama tidak sesuai.'; }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Admin - PrestasiIn</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <style>
        /* ── Profile Page Specific ── */
        .profile-hero { overflow: hidden; margin-bottom: 0; border-radius: var(--radius) var(--radius) 0 0; }
        .profile-cover { height: 130px; background: linear-gradient(135deg,#4f46e5,#9257f9,#6472ff); display: flex; justify-content: flex-end; padding: 20px 28px; position: relative; }
        .profile-cover::after { content:''; position:absolute; inset:0; background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='60' height='60'%3E%3Ccircle cx='30' cy='30' r='28' fill='none' stroke='rgba(255,255,255,.08)' stroke-width='1'/%3E%3C/svg%3E") repeat; opacity:.7; }
        .profile-summary { background:#fff; border: 1px solid var(--line); border-top: none; padding: 0 32px 20px 140px; display: flex; align-items: center; gap: 20px; position: relative; min-height: 90px; }
        .profile-avatar-xl { position: absolute; left: 28px; top: -46px; width: 90px; height: 90px; border: 5px solid #fff; border-radius: 14px; display: grid; place-items: center; color: #0874c9; background: #dbeeff; box-shadow: 0 8px 18px rgba(31,41,55,.18); font-size: 28px; font-weight: 900; overflow: hidden; }
        .profile-avatar-xl img { width:100%; height:100%; object-fit:cover; }
        .profile-avatar-badge { position:absolute; bottom:-2px; right:-2px; width:22px; height:22px; background:#6472ff; border:2px solid #fff; border-radius:50%; display:grid; place-items:center; }
        .profile-copy h1 { margin:0 0 3px; font-size:22px; font-weight:800; }
        .profile-copy p  { margin:0; color:#4b5563; font-size:12px; }
        .profile-metrics { margin-left:auto; display:grid; grid-template-columns:repeat(4,minmax(60px,1fr)); gap:28px; text-align:center; }
        .profile-metrics strong { display:block; color:#0369a1; font-size:20px; font-weight:800; }
        .profile-metrics span { color:#65758a; font-size:9px; font-weight:800; text-transform:uppercase; letter-spacing:.05em; }

        /* Tabs */
        .tabs-line { border-bottom:1px solid var(--line); display:flex; gap:28px; margin-bottom:20px; background:#fff; border:1px solid var(--line); border-top:none; padding:0 32px; }
        .tabs-line a { position:relative; padding:13px 0; color:#64748b; font-size:12px; font-weight:700; cursor:pointer; text-decoration:none; }
        .tabs-line a.active { color:#0b74bd; }
        .tabs-line a.active::after { content:''; position:absolute; left:0; right:0; bottom:-1px; height:3px; background:#0b74bd; border-radius:999px 999px 0 0; }

        /* Tab content */
        [data-tab-pane] { display:none; }
        [data-tab-pane].active { display:block; }

        /* Grid */
        .profile-grid { display:grid; grid-template-columns:minmax(0,1.4fr) 320px; gap:20px; }
        .profile-col  { display:grid; gap:18px; align-content:start; }

        /* Info fields */
        .info-grid { display:grid; grid-template-columns:1fr 1fr; gap:13px; }
        .info-field label { display:block; color:#708096; font-size:10px; font-weight:700; margin-bottom:5px; text-transform:uppercase; letter-spacing:.04em; }
        .info-field input { width:100%; min-height:40px; padding:0 12px; border:1px solid #c8d4e4; border-radius:8px; background:#f6f9fe; color:#334155; font-size:12px; outline:0; }
        .span-2 { grid-column: span 2; }

        /* Security */
        .sec-item { min-height:54px; padding:10px 14px; border:1px solid var(--line); border-radius:11px; background:#fbfdff; display:flex; align-items:center; gap:12px; }
        .sec-icon { width:36px; height:36px; border-radius:50%; display:grid; place-items:center; background:#dbeafe; color:#3b82f6; flex:0 0 auto; }
        .sec-item > div:nth-child(2) { flex:1; }
        .sec-item strong { display:block; font-size:12px; margin-bottom:2px; }
        .sec-item span { color:var(--muted); font-size:11px; }

        /* Chart bars */
        .stat-bars { display:flex; align-items:flex-end; gap:4px; height:80px; }
        .stat-bar { flex:1; border-radius:3px 3px 0 0; background:#e5eff7; min-height:4px; }
        .stat-bar.hi { background:#6472ff; }
        .stat-bar-label { font-size:9px; color:var(--muted); text-align:center; margin-top:3px; }
        .stat-mini-grid { display:grid; grid-template-columns:1fr 1fr; gap:10px; margin-top:12px; }
        .stat-mini { padding:10px; border:1px solid #cdd8e8; border-radius:8px; }
        .stat-mini span { color:#718096; font-size:9px; font-weight:800; text-transform:uppercase; }
        .stat-mini strong { display:block; margin:2px 0; font-size:18px; font-weight:800; }
        .stat-mini small.up { color:#16a34a; font-size:10px; }
        .stat-mini small.neutral { color:#64748b; font-size:10px; }

        /* Toggle switch */
        .notif-row { min-height:30px; display:flex; align-items:center; justify-content:space-between; gap:12px; color:#2f3a4c; font-size:12px; font-weight:600; }
        .sw { width:34px; height:18px; border-radius:999px; background:#cbd5e1; position:relative; flex:0 0 auto; cursor:pointer; transition:.2s; }
        .sw::after { content:''; position:absolute; top:2px; left:2px; width:14px; height:14px; border-radius:50%; background:#fff; transition:.18s; }
        .sw.on { background:#0874c9; }
        .sw.on::after { left:18px; }

        /* Session item */
        .sesi-item { padding:10px 0; border-bottom:1px solid var(--line-soft); }
        .sesi-item:last-child { border-bottom:0; }
        .sesi-item strong { display:block; font-size:12px; margin-bottom:2px; }
        .sesi-item span { color:var(--muted); font-size:11px; }
        .sesi-badge { display:inline-flex; align-items:center; gap:4px; font-size:10px; font-weight:700; color:#16a34a; }
        .sesi-badge::before { content:''; width:6px; height:6px; border-radius:50%; background:#16a34a; }

        /* Danger zone */
        .danger-zone { margin-top:4px; padding:20px 22px; border:1px solid #fecaca; border-radius:var(--radius); background:#fff7f7; display:flex; justify-content:space-between; align-items:center; gap:20px; }
        .danger-zone h2 { margin:0 0 6px; color:#dc2626; font-size:16px; display:flex; align-items:center; gap:8px; }
        .danger-zone p  { margin:0; color:#ef4444; font-size:12px; }

        /* Modal */
        .modal-backdrop { position:fixed; inset:0; z-index:80; background:rgba(15,23,42,.42); display:none; place-items:center; padding:24px; }
        .modal-backdrop.show { display:grid; }
        .modal-card { width:min(480px,100%); padding:28px; border-radius:18px; background:#fff; box-shadow:0 28px 80px rgba(15,23,42,.25); }
        .modal-card h2 { margin:0 0 18px; font-size:18px; }
        .modal-field { margin-bottom:14px; }
        .modal-field label { display:block; font-size:11px; font-weight:700; color:#708096; margin-bottom:6px; text-transform:uppercase; }
        .modal-field input { width:100%; min-height:40px; padding:0 13px; border:1px solid #c8d4e4; border-radius:8px; outline:0; font-size:13px; }
        .modal-field input:focus { border-color:#6472ff; }
        .modal-actions { display:flex; justify-content:flex-end; gap:10px; margin-top:20px; }
        .alert-msg { padding:10px 14px; border-radius:8px; font-size:12px; font-weight:600; margin-bottom:14px; }
        .alert-success { background:#ecfdf5; color:#047857; border:1px solid #bbf7d0; }
        .alert-error { background:#fff7ed; color:#c2410c; border:1px solid #fed7aa; }

        /* Activity log list */
        .log-list { display:grid; gap:0; }
        .log-item { padding:10px 0; border-bottom:1px solid var(--line-soft); display:flex; align-items:flex-start; gap:10px; }
        .log-item:last-child { border-bottom:0; }
        .log-dot { width:8px; height:8px; border-radius:50%; background:#6472ff; flex:0 0 auto; margin-top:4px; box-shadow: 0 0 0 3px #edf0ff; }
        .log-item strong { display:block; font-size:11px; margin-bottom:2px; }
        .log-item span   { color:var(--muted); font-size:10px; }

        @media (max-width: 900px) {
            .profile-grid { grid-template-columns: 1fr; }
            .profile-summary { flex-direction:column; align-items:flex-start; padding: 60px 20px 20px; }
            .profile-metrics { margin-left:0; grid-template-columns:repeat(2,1fr); }
        }
    </style>
</head>
<body>
<div class="admin-shell">
    <?php include '../components/sidebar_admin.php'; ?>
    <main class="admin-main">
        <?php include '../components/navbar_admin.php'; ?>
        <section class="content content-narrow">

            <!-- Profile Hero -->
            <div class="profile-hero">
                <div class="profile-cover">
                    <a href="edit_profile.php" style="z-index:1;position:relative; display:inline-flex; align-items:center; gap:6px; padding:0 14px; height:30px; border-radius:8px; font-size:11px; font-weight:700; color:#fff; background:rgba(255,255,255,.2); border:1px solid rgba(255,255,255,.35); text-decoration:none; backdrop-filter:blur(6px); transition:.15s; white-space:nowrap;" onmouseover="this.style.background='rgba(255,255,255,.32)'" onmouseout="this.style.background='rgba(255,255,255,.2)'">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                        Edit Profil
                    </a>
                </div>
                <div class="profile-summary">
                    <!-- Avatar -->
                    <div class="profile-avatar-xl">
                        <?php if ($adminAvatar): ?>
                            <img src="../uploads/avatars/<?= htmlspecialchars($adminAvatar); ?>" alt="Foto Profil">
                        <?php else: ?>
                            <?= $adminInitials; ?>
                        <?php endif; ?>
                        <div class="profile-avatar-badge">
                            <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="3"><path d="M20 6L9 17l-5-5"/></svg>
                        </div>
                    </div>
                    <!-- Info -->
                    <div class="profile-copy">
                        <h1><?= $adminName; ?></h1>
                        <p><?= $adminRole; ?> &middot; <?= $adminCampus ?: 'PrestasiIn'; ?></p>
                    </div>
                    <!-- Metrics -->
                    <div class="profile-metrics">
                        <div><strong><?= number_format($totalStudents, 0, ',', '.'); ?></strong><span>Managed</span></div>
                        <div><strong><?= number_format($approvedTotal, 0, ',', '.'); ?></strong><span>Verifikasi</span></div>
                        <div><strong><?= number_format($totalCompetitions, 0, ',', '.'); ?></strong><span>Kompetisi</span></div>
                        <div><strong><?= number_format($campusTotal, 0, ',', '.'); ?></strong><span>Kampus</span></div>
                    </div>
                </div>
            </div>

            <!-- Tabs -->
            <nav class="tabs-line" id="profile-tabs">
                <a class="active" href="#" data-tab="informasi">Informasi Pribadi</a>
                <a href="#" data-tab="statistik">Statistik Aktivitas</a>
                <a href="#" data-tab="pengaturan">Pengaturan Akun</a>
            </nav>

            <!-- ── TAB 1: Informasi Pribadi ─────────────────────────────── -->
            <div data-tab-pane="informasi" class="active">
                <div class="profile-grid">
                    <div class="profile-col">
                        <!-- Info Card -->
                        <div class="card">
                            <div class="card-title compact">
                                <h2 style="font-size:15px;">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#6472ff" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-7 8-7s8 3 8 7"/></svg>
                                    Informasi Pribadi
                                </h2>
                                <a class="btn btn-outline" href="edit_profile.php" style="min-height:28px;font-size:11px;">Edit</a>
                            </div>
                            <div class="info-grid">
                                <div class="info-field">
                                    <label>Nama Lengkap</label>
                                    <input type="text" value="<?= $adminName; ?>" readonly>
                                </div>
                                <div class="info-field">
                                    <label>NIP / ID Operator</label>
                                    <input type="text" value="<?= $adminNim ?: '-'; ?>" readonly>
                                </div>
                                <div class="info-field">
                                    <label>Email Institusi</label>
                                    <input type="email" value="<?= $adminEmail; ?>" readonly>
                                </div>
                                <div class="info-field">
                                    <label>Status Akun</label>
                                    <input type="text" value="<?= $adminStatus; ?>" readonly>
                                </div>
                                <div class="info-field span-2">
                                    <label>Departemen / Unit Kerja</label>
                                    <input type="text" value="<?= $adminMajor ?: '-'; ?>" readonly>
                                </div>
                                <div class="info-field">
                                    <label>Kampus</label>
                                    <input type="text" value="<?= $adminCampus ?: '-'; ?>" readonly>
                                </div>
                                <div class="info-field">
                                    <label>Bergabung Sejak</label>
                                    <input type="text" value="<?= $adminCreated; ?>" readonly>
                                </div>
                            </div>
                        </div>

                        <!-- Keamanan Akun -->
                        <div class="card">
                            <div class="card-title compact">
                                <h2 style="font-size:15px;">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#6472ff" stroke-width="2"><path d="M12 2l7 4v5c0 5-3.5 9.3-7 11C8.5 20.3 5 16 5 11V6l7-4z"/></svg>
                                    Keamanan Akun
                                </h2>
                            </div>
                            <div class="security-list">
                                <div class="sec-item">
                                    <div class="sec-icon">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>
                                    </div>
                                    <div>
                                        <strong>Kata Sandi</strong>
                                        <span>Klik tombol untuk ubah password akun</span>
                                    </div>
                                    <button class="btn btn-outline" onclick="document.getElementById('pw-modal').classList.add('show');" style="min-height:28px;font-size:11px;">Ubah Sandi</button>
                                </div>
                                <div class="sec-item">
                                    <div class="sec-icon" style="background:#dcfce7;color:#16a34a;">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="5" y="2" width="14" height="20" rx="2"/><line x1="12" y1="18" x2="12.01" y2="18"/></svg>
                                    </div>
                                    <div>
                                        <strong>Session Aktif</strong>
                                        <span>Login dari browser saat ini</span>
                                    </div>
                                    <span class="badge approved" style="font-size:10px;">AKTIF</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Right column -->
                    <div class="profile-col">
                        <!-- Statistik ringkas -->
                        <div class="card">
                            <div class="card-title compact">
                                <h2 style="font-size:15px;">Statistik Aktivitas</h2>
                                <span style="font-size:11px;color:var(--muted);">7 Hari Terakhir</span>
                            </div>
                            <!-- mini bar chart -->
                            <div>
                                <div class="stat-bars">
                                    <?php foreach ($chartData as $i => $val):
                                        $pct = max(round(($val / $maxChart) * 100), 5);
                                        $isMax = ($val === max($chartData));
                                    ?>
                                    <div style="flex:1; display:flex; flex-direction:column; align-items:center; gap:3px; height:100%; justify-content:flex-end;">
                                        <div class="stat-bar <?= $isMax ? 'hi' : ''; ?>" style="height:<?= $pct ?>%; width:100%;"></div>
                                        <div class="stat-bar-label"><?= date('d', strtotime("-" . (6-$i) . " days")); ?></div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                                <div class="stat-mini-grid">
                                    <div class="stat-mini">
                                        <span>Verifikasi</span>
                                        <strong><?= $verifiedThisWeek; ?></strong>
                                        <small class="<?= $weekPct >= 0 ? 'up' : 'neutral'; ?>">
                                            <?= $weekPct >= 0 ? '+' : ''; ?><?= $weekPct; ?>% vs minggu lalu
                                        </small>
                                    </div>
                                    <div class="stat-mini">
                                        <span>Review</span>
                                        <strong><?= $reviewTotal; ?></strong>
                                        <small class="neutral">Total reviewed</small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Preferensi Notifikasi -->
                        <div class="card">
                            <div class="card-title compact">
                                <h2 style="font-size:15px;">Preferensi Notifikasi</h2>
                            </div>
                            <div style="display:grid; gap:10px;">
                                <div class="notif-row">
                                    <span>Pengajuan Prestasi Baru</span>
                                    <div class="sw on" data-notif="achievement" onclick="this.classList.toggle('on'); saveNotif(this);"></div>
                                </div>
                                <div class="notif-row">
                                    <span>Pesan Sistem &amp; Update</span>
                                    <div class="sw on" data-notif="system" onclick="this.classList.toggle('on'); saveNotif(this);"></div>
                                </div>
                                <div class="notif-row">
                                    <span>Laporan Mingguan</span>
                                    <div class="sw" data-notif="weekly" onclick="this.classList.toggle('on'); saveNotif(this);"></div>
                                </div>
                                <div class="notif-row">
                                    <span>Alert Keamanan</span>
                                    <div class="sw on" data-notif="security" onclick="this.classList.toggle('on'); saveNotif(this);"></div>
                                </div>
                            </div>
                        </div>

                        <!-- Sesi Aktif -->
                        <div class="card">
                            <div class="card-title compact">
                                <h2 style="font-size:15px;">Sesi Aktif</h2>
                            </div>
                            <div class="sesi-item">
                                <strong>
                                    <?php
                                    $ua = $_SERVER['HTTP_USER_AGENT'] ?? 'Browser';
                                    if (str_contains($ua,'Windows')) $os='Windows';
                                    elseif (str_contains($ua,'Mac')) $os='Mac';
                                    elseif (str_contains($ua,'Linux')) $os='Linux';
                                    elseif (str_contains($ua,'iPhone')) $os='iPhone';
                                    elseif (str_contains($ua,'Android')) $os='Android';
                                    else $os='Perangkat';
                                    echo htmlspecialchars($os); ?> &bull; <?php echo htmlspecialchars($_SERVER['REMOTE_ADDR'] ?? 'localhost'); ?>
                                </strong>
                                <span class="sesi-badge">Sesi ini &bull; Aktif sekarang</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Zona Berbahaya -->
                <div class="danger-zone" style="margin-top:20px;">
                    <div>
                        <h2>
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                            Zona Berbahaya
                        </h2>
                        <p>Tindakan di bawah ini bersifat permanen dan akan berpengaruh pada akses data operasional Anda.</p>
                    </div>
                    <div style="display:flex;gap:10px;flex-wrap:wrap;">
                        <a href="../process/logout.php" class="btn btn-danger-solid">Logout Sekarang</a>
                        <button class="btn btn-outline" type="button" onclick="if(confirm('Yakin ingin menonaktifkan akun ini?')) window.location='../process/deactivate_account.php';">Nonaktifkan Akun</button>
                    </div>
                </div>
            </div><!-- end tab informasi -->

            <!-- ── TAB 2: Statistik Aktivitas ──────────────────────────── -->
            <div data-tab-pane="statistik">
                <div class="profile-grid">
                    <div class="profile-col">
                        <div class="card">
                            <div class="card-title compact">
                                <h2 style="font-size:15px;">Log Aktivitas</h2>
                            </div>
                            <?php if ($activityLogs): ?>
                            <div class="log-list">
                                <?php foreach ($activityLogs as $log): ?>
                                <div class="log-item">
                                    <div class="log-dot"></div>
                                    <div>
                                        <strong><?= htmlspecialchars($log['activity']); ?></strong>
                                        <span><?= date('d M Y, H:i', strtotime($log['created_at'])); ?></span>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <?php else: ?>
                            <p style="color:var(--muted);font-size:13px;padding:12px 0;">Belum ada log aktivitas.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="profile-col">
                        <div class="card">
                            <div class="card-title compact"><h2 style="font-size:15px;">Ringkasan Kontribusi</h2></div>
                            <div class="stat-mini-grid">
                                <div class="stat-mini"><span>Total Approved</span><strong><?= $approvedTotal; ?></strong><small class="up">Prestasi terverifikasi</small></div>
                                <div class="stat-mini"><span>Pending</span><strong><?= $pendingAchievements; ?></strong><small class="neutral">Menunggu review</small></div>
                                <div class="stat-mini"><span>Mahasiswa</span><strong><?= $totalStudents; ?></strong><small class="neutral">User terdaftar</small></div>
                                <div class="stat-mini"><span>Kompetisi</span><strong><?= $totalCompetitions; ?></strong><small class="neutral">Event aktif</small></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div><!-- end statistik -->

            <!-- ── TAB 3: Pengaturan Akun ──────────────────────────────── -->
            <div data-tab-pane="pengaturan">
                <div class="profile-grid">
                    <div class="profile-col">
                        <div class="card">
                            <div class="card-title compact"><h2 style="font-size:15px;">Pengaturan Password</h2></div>
                            <?php if ($pwMsg): ?><div class="alert-msg alert-success"><?= htmlspecialchars($pwMsg); ?></div><?php endif; ?>
                            <?php if ($pwError): ?><div class="alert-msg alert-error"><?= htmlspecialchars($pwError); ?></div><?php endif; ?>
                            <form method="POST">
                                <input type="hidden" name="action" value="change_password">
                                <div class="modal-field">
                                    <label>Password Saat Ini</label>
                                    <input type="password" name="old_password" required placeholder="Masukkan password lama">
                                </div>
                                <div class="modal-field">
                                    <label>Password Baru</label>
                                    <input type="password" name="new_password" required placeholder="Minimal 6 karakter">
                                </div>
                                <div class="modal-field">
                                    <label>Konfirmasi Password Baru</label>
                                    <input type="password" name="confirm_password" required placeholder="Ulangi password baru">
                                </div>
                                <div style="margin-top:16px;">
                                    <button type="submit" class="btn btn-primary">Simpan Password</button>
                                </div>
                            </form>
                        </div>
                    </div>
                    <div class="profile-col">
                        <div class="card">
                            <div class="card-title compact"><h2 style="font-size:15px;">Preferensi Notifikasi</h2></div>
                            <div style="display:grid; gap:10px;">
                                <div class="notif-row"><span>Pengajuan Prestasi Baru</span><div class="sw on" data-notif="achievement" onclick="this.classList.toggle('on'); saveNotif(this);"></div></div>
                                <div class="notif-row"><span>Pesan Sistem &amp; Update</span><div class="sw on" data-notif="system" onclick="this.classList.toggle('on'); saveNotif(this);"></div></div>
                                <div class="notif-row"><span>Laporan Mingguan</span><div class="sw" data-notif="weekly" onclick="this.classList.toggle('on'); saveNotif(this);"></div></div>
                                <div class="notif-row"><span>Alert Keamanan</span><div class="sw on" data-notif="security" onclick="this.classList.toggle('on'); saveNotif(this);"></div></div>
                            </div>
                        </div>
                        <div class="card" style="border-color:#fecaca;background:#fff7f7;">
                            <h2 style="color:#dc2626;font-size:15px;margin:0 0 8px;">Zona Berbahaya</h2>
                            <p style="color:#ef4444;font-size:12px;margin:0 0 16px;">Tindakan ini tidak dapat dibatalkan.</p>
                            <div style="display:flex;gap:10px;">
                                <a href="../process/logout.php" class="btn btn-danger-solid" style="font-size:12px;">Logout Sekarang</a>
                                <button class="btn btn-outline" style="font-size:12px;" onclick="if(confirm('Yakin ingin menonaktifkan akun?')) alert('Hubungi superadmin untuk menonaktifkan akun.');">Nonaktifkan Akun</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div><!-- end pengaturan -->

        </section>
    </main>
</div>

<!-- Modal Ubah Sandi -->
<div class="modal-backdrop" id="pw-modal">
    <div class="modal-card">
        <div class="card-title" style="margin-bottom:18px;">
            <h2 style="margin:0;">Ubah Kata Sandi</h2>
            <button class="icon-btn" onclick="document.getElementById('pw-modal').classList.remove('show');"><?= icon_svg('logout'); ?></button>
        </div>
        <?php if ($pwMsg): ?><div class="alert-msg alert-success"><?= htmlspecialchars($pwMsg); ?></div><?php endif; ?>
        <?php if ($pwError): ?><div class="alert-msg alert-error"><?= htmlspecialchars($pwError); ?></div><?php endif; ?>
        <form method="POST" id="pw-form">
            <input type="hidden" name="action" value="change_password">
            <div class="modal-field">
                <label>Password Saat Ini</label>
                <input type="password" name="old_password" required placeholder="Masukkan password lama">
            </div>
            <div class="modal-field">
                <label>Password Baru</label>
                <input type="password" name="new_password" required placeholder="Minimal 6 karakter">
            </div>
            <div class="modal-field">
                <label>Konfirmasi Password Baru</label>
                <input type="password" name="confirm_password" required placeholder="Ulangi password baru">
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-outline" onclick="document.getElementById('pw-modal').classList.remove('show');">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>
<!-- Close modal on backdrop click -->
<script>document.getElementById('pw-modal').addEventListener('click', function(e){ if(e.target===this) this.classList.remove('show'); });</script>
<?php if ($pwError): ?><script>document.getElementById('pw-modal').classList.add('show');</script><?php endif; ?>

<script src="../assets/js/admin.js"></script>
<script>
// ── Tab Navigation ────────────────────────────────────────────────────────
(function () {
    const tabs  = document.querySelectorAll('#profile-tabs a[data-tab]');
    const panes = document.querySelectorAll('[data-tab-pane]');
    function showTab(name) {
        tabs.forEach(t => t.classList.toggle('active', t.dataset.tab === name));
        panes.forEach(p => p.classList.toggle('active', p.dataset.tabPane === name));
        history.replaceState(null, '', '#' + name);
    }
    tabs.forEach(t => t.addEventListener('click', function(e){ e.preventDefault(); showTab(this.dataset.tab); }));
    // Restore from hash
    const hash = location.hash.replace('#','');
    if (hash && [...tabs].some(t => t.dataset.tab === hash)) showTab(hash);
})();

// ── Notification preferences (localStorage) ───────────────────────────────
function saveNotif(el) {
    const key = 'notif_' + el.dataset.notif;
    localStorage.setItem(key, el.classList.contains('on') ? '1' : '0');
}
// Restore saved preferences
document.querySelectorAll('.sw[data-notif]').forEach(function(sw) {
    const saved = localStorage.getItem('notif_' + sw.dataset.notif);
    if (saved !== null) {
        sw.classList.toggle('on', saved === '1');
    }
});
</script>
</body>
</html>
