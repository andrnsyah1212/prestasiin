<?php
include '../config/auth_dosen.php';
include '../components/icons.php';
include '../config/koneksi.php';

// ─── Get Dosen Data ────────────────────────────────────────────

$dosen = $_SESSION['user'];
$dosenId = (int)($dosen['id'] ?? 0);
$dosenNameRaw = trim((string)($dosen['name'] ?? ''));
$dosenMajorRaw = trim((string)($dosen['major'] ?? ''));
$dosenEmailRaw = trim((string)($dosen['email'] ?? ''));
$dosenNidnRaw = trim((string)($dosen['nim'] ?? ''));
$dosenStatusRaw = trim((string)($dosen['status'] ?? ''));

$userStmt = $conn->prepare("SELECT name, major, email, nim, status, avatar FROM users WHERE id = ? LIMIT 1");
$userStmt->bind_param('i', $dosenId);
$userStmt->execute();
$userResult = $userStmt->get_result();
$userData = $userResult ? $userResult->fetch_assoc() : null;
$userStmt->close();

$dosenAvatar = null;
if ($userData) {
    $dosenNameRaw = trim((string)($userData['name'] ?? $dosenNameRaw));
    $dosenMajorRaw = trim((string)($userData['major'] ?? $dosenMajorRaw));
    $dosenEmailRaw = trim((string)($userData['email'] ?? $dosenEmailRaw));
    $dosenNidnRaw = trim((string)($userData['nim'] ?? $dosenNidnRaw));
    $dosenStatusRaw = trim((string)($userData['status'] ?? $dosenStatusRaw));
    $dosenAvatar = $userData['avatar'] ?? null;
}

$dosenName = htmlspecialchars($dosenNameRaw !== '' ? $dosenNameRaw : '-', ENT_QUOTES, 'UTF-8');
$dosenMajor = htmlspecialchars($dosenMajorRaw !== '' ? $dosenMajorRaw : '-', ENT_QUOTES, 'UTF-8');
$dosenEmail = htmlspecialchars($dosenEmailRaw !== '' ? $dosenEmailRaw : '-', ENT_QUOTES, 'UTF-8');
$dosenNidn = htmlspecialchars($dosenNidnRaw !== '' ? $dosenNidnRaw : '-', ENT_QUOTES, 'UTF-8');

$nameParts = preg_split('/\s+/', trim($dosenNameRaw));
$initials = '';
foreach ($nameParts as $part) {
    if ($part !== '') $initials .= strtoupper(substr($part, 0, 1));
    if (strlen($initials) >= 2) break;
}
$initials = $initials ?: 'D';

// ─── Fetch Statistics ────────────────────────────────────────

$timDibimbingCount = 0;
$timQuery = "SELECT COUNT(*) as count FROM team_supervisors WHERE lecturer_id = $dosenId AND status = 'active'";
$timResult = mysqli_query($conn, $timQuery);
if ($timResult) { $row = mysqli_fetch_assoc($timResult); $timDibimbingCount = $row['count'] ?? 0; }

$prestasiCount = 0;
$prestasiQuery = "SELECT COUNT(*) as count FROM achievements WHERE verified_by = $dosenId AND verification_status = 'approved'";
$prestasiResult = mysqli_query($conn, $prestasiQuery);
if ($prestasiResult) { $row = mysqli_fetch_assoc($prestasiResult); $prestasiCount = $row['count'] ?? 0; }

$jurnalCount = 0;
$jurnalQuery = "SELECT COUNT(*) as count FROM achievements WHERE (LOWER(competition_name) LIKE '%jurnal%' OR LOWER(achievement_title) LIKE '%jurnal%') AND (user_id = $dosenId OR verified_by = $dosenId)";
$jurnalResult = mysqli_query($conn, $jurnalQuery);
if ($jurnalResult) { $row = mysqli_fetch_assoc($jurnalResult); $jurnalCount = (int)($row['count'] ?? 0); }

// ─── Fetch Profile Extended Data ─────────────────────────────

$bio = 'Belum ada bio.';
$expertisePrimary = 'Belum ada bidang utama.';
$jabatanFungsional = 'Belum ada jabatan.';

$profileQuery = "SELECT * FROM lecturer_profiles WHERE user_id = $dosenId LIMIT 1";
$profileResult = mysqli_query($conn, $profileQuery);
if ($profileResult && mysqli_num_rows($profileResult) > 0) {
    $profileData = mysqli_fetch_assoc($profileResult);
    if (!empty($profileData['bio'])) $bio = trim($profileData['bio']);
    if (!empty($profileData['expertise'])) $expertisePrimary = trim($profileData['expertise']);
    if (!empty($profileData['availability'])) $jabatanFungsional = trim($profileData['availability']);
}
if ($jabatanFungsional === 'Belum ada jabatan.' && $dosenStatusRaw !== '') $jabatanFungsional = $dosenStatusRaw;

$expertiseTags = [];
$expertiseResult = mysqli_query($conn, "SELECT expertise_name FROM lecturer_expertise WHERE lecturer_id = $dosenId ORDER BY id ASC");
if ($expertiseResult) {
    while ($row = mysqli_fetch_assoc($expertiseResult)) {
        if (!empty($row['expertise_name'])) $expertiseTags[] = htmlspecialchars($row['expertise_name']);
    }
}

$profileDocuments = [];
$docResult = mysqli_query($conn, "SELECT id, document_name, document_type, file_path, uploaded_at FROM lecturer_documents WHERE lecturer_id = $dosenId ORDER BY uploaded_at DESC LIMIT 10");
if ($docResult) { while ($row = mysqli_fetch_assoc($docResult)) $profileDocuments[] = $row; }
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Dosen – PrestasiIn</title>
    <link rel="stylesheet" href="../assets/css/dashboard_mahasiswa.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        /* ── Base Overrides ── */
        body { font-family: 'Plus Jakarta Sans', sans-serif; }

        .dosen-shell { display: grid; grid-template-columns: 224px minmax(0, 1fr); min-height: 100vh; }
        .dosen-content { display: flex; flex-direction: column; min-width: 0; background: #f0f4f8; }

        /* ── Topbar ── */
        .topbar { display: flex; align-items: center; justify-content: space-between; padding: 14px 28px; background: #fff; border-bottom: 1px solid #e5e9ef; }
        .topbar h1 { font-size: 17px; font-weight: 700; margin: 0; color: #0f172a; }
        .top-actions { display: flex; align-items: center; gap: 10px; }
        .account-button { display: flex; align-items: center; gap: 8px; padding: 5px 10px 5px 5px; border: 1px solid #e5e9ef; border-radius: 10px; background: #fff; text-decoration: none; color: #0f172a; transition: background .2s, border-color .2s; }
        .account-button:hover { background: #f8fafc; border-color: #cbd5e1; }

        /* ── Main Content ── */
        .main-content { padding: 28px 32px; flex: 1; display: flex; justify-content: center; }
        .profile-wrapper { width: 100%; max-width: 860px; display: flex; flex-direction: column; gap: 20px; }

        /* ── Hero Card ── */
        .hero-card {
            background: #fff;
            border-radius: 20px;
            border: 1px solid #e5e9ef;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0,0,0,.04);
        }
        .hero-banner {
            height: 140px;
            background: linear-gradient(135deg, #1e40af 0%, #2563eb 40%, #3b82f6 70%, #60a5fa 100%);
            position: relative;
        }
        .hero-banner::after {
            content: '';
            position: absolute;
            inset: 0;
            background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.05'%3E%3Ccircle cx='30' cy='30' r='20'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E") repeat;
        }
        .hero-body { padding: 0 28px 28px; }
        .hero-avatar-row { display: flex; align-items: flex-end; justify-content: space-between; margin-top: -64px; margin-bottom: 20px; }
        .hero-avatar {
            width: 128px; height: 128px; border-radius: 50%;
            background: #1e3a8a; color: #fff;
            display: flex; align-items: center; justify-content: center;
            font-size: 42px; font-weight: 800;
            border: 5px solid #fff;
            box-shadow: 0 6px 20px rgba(0,0,0,.2);
            overflow: hidden; flex-shrink: 0; position: relative;
        }
        .hero-avatar img { width: 100%; height: 100%; object-fit: cover; }
        .status-dot { position: absolute; bottom: 4px; right: 4px; width: 16px; height: 16px; background: #22c55e; border: 3px solid #fff; border-radius: 50%; }
        .hero-btn-group { display: flex; gap: 10px; padding-bottom: 4px; }
        .btn-primary-solid {
            background: #2563eb; color: #fff;
            padding: 9px 20px; border-radius: 9px; font-size: 13px; font-weight: 700;
            text-decoration: none; border: none; cursor: pointer; transition: background .2s;
            display: inline-flex; align-items: center; gap: 6px;
        }
        .btn-primary-solid:hover { background: #1d4ed8; }
        .btn-icon-outline {
            background: #f8fafc; color: #64748b;
            width: 38px; height: 38px; border-radius: 9px;
            border: 1px solid #e2e8f0; cursor: pointer;
            display: inline-flex; align-items: center; justify-content: center;
            transition: background .2s, border-color .2s;
        }
        .btn-icon-outline:hover { background: #f1f5f9; border-color: #cbd5e1; }
        .btn-icon-outline svg { width: 16px; height: 16px; }
        .hero-name { font-size: 22px; font-weight: 800; color: #0f172a; margin: 0 0 4px; }
        .hero-nidn { font-size: 13px; color: #64748b; margin: 0; }
        .hero-dept { display: inline-flex; align-items: center; gap: 5px; background: #eff6ff; color: #1d4ed8; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; margin-top: 10px; }

        /* ── Stats Row ── */
        .stats-row { display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; }
        .stat-card {
            background: #fff; border: 1px solid #e5e9ef; border-radius: 14px;
            padding: 20px; text-align: center;
            box-shadow: 0 1px 2px rgba(0,0,0,.03);
            transition: transform .2s, box-shadow .2s;
        }
        .stat-card:hover { transform: translateY(-2px); box-shadow: 0 6px 16px rgba(0,0,0,.07); }
        .stat-icon { width: 40px; height: 40px; border-radius: 10px; display: flex; align-items: center; justify-content: center; margin: 0 auto 10px; }
        .stat-icon svg { width: 20px; height: 20px; }
        .stat-icon.blue { background: #eff6ff; color: #2563eb; }
        .stat-icon.green { background: #f0fdf4; color: #16a34a; }
        .stat-icon.amber { background: #fffbeb; color: #d97706; }
        .stat-num { font-size: 28px; font-weight: 800; color: #0f172a; line-height: 1; margin-bottom: 4px; }
        .stat-label { font-size: 12px; color: #64748b; font-weight: 500; }

        /* ── Info Grid ── */
        .info-row-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        .info-card {
            background: #fff; border: 1px solid #e5e9ef; border-radius: 16px;
            padding: 22px; box-shadow: 0 1px 2px rgba(0,0,0,.03);
        }
        .card-title {
            display: flex; align-items: center; gap: 8px;
            font-size: 13px; font-weight: 700; color: #0f172a;
            text-transform: uppercase; letter-spacing: 0.5px;
            margin-bottom: 18px; padding-bottom: 12px;
            border-bottom: 1px solid #f1f5f9;
        }
        .card-title svg { width: 15px; height: 15px; color: #2563eb; }
        .info-row { display: flex; justify-content: space-between; align-items: center; padding: 10px 0; border-bottom: 1px solid #f8fafc; }
        .info-row:last-child { border-bottom: none; padding-bottom: 0; }
        .info-label { font-size: 12px; color: #94a3b8; font-weight: 500; }
        .info-value { font-size: 13px; font-weight: 600; color: #1e293b; text-align: right; max-width: 60%; }
        .badge-dept { background: #fef3c7; color: #92400e; padding: 3px 9px; border-radius: 5px; font-size: 10px; font-weight: 800; letter-spacing: 0.4px; }
        .email-link { color: #2563eb; text-decoration: none; font-size: 12px; }
        .email-link:hover { text-decoration: underline; }

        /* ── Tags ── */
        .tags-wrap { display: flex; flex-wrap: wrap; gap: 7px; margin-bottom: 16px; }
        .skill-tag { background: #f1f5f9; color: #475569; padding: 5px 12px; border-radius: 20px; font-size: 12px; font-weight: 500; transition: background .2s; }
        .skill-tag:hover { background: #e2e8f0; }

        /* ── Bio ── */
        .bio-quote {
            background: linear-gradient(135deg, #f8fafc 0%, #f0f4f8 100%);
            border-left: 3px solid #2563eb; border-radius: 0 10px 10px 0;
            padding: 14px 16px; font-size: 13px; color: #475569;
            font-style: italic; line-height: 1.65;
        }

        /* ── Documents ── */
        .section-card {
            background: #fff; border: 1px solid #e5e9ef; border-radius: 16px;
            overflow: hidden; box-shadow: 0 1px 2px rgba(0,0,0,.03);
        }
        .section-card-header {
            display: flex; justify-content: space-between; align-items: center;
            padding: 18px 22px; border-bottom: 1px solid #f1f5f9;
        }
        .section-card-header .card-title { margin: 0; padding: 0; border: none; }
        .section-card-body { padding: 18px 22px; }
        .link-add { font-size: 12px; color: #2563eb; font-weight: 600; text-decoration: none; background: #eff6ff; padding: 6px 12px; border-radius: 7px; transition: background .2s; }
        .link-add:hover { background: #dbeafe; }

        .doc-item { display: flex; align-items: center; gap: 12px; padding: 12px; border: 1px solid #f1f5f9; border-radius: 10px; background: #fafbfc; transition: border-color .2s; }
        .doc-item:hover { border-color: #dbeafe; }
        .doc-icon { width: 36px; height: 36px; border-radius: 8px; display: grid; place-items: center; font-size: 9px; font-weight: 800; flex-shrink: 0; }
        .doc-details { flex: 1; min-width: 0; }
        .doc-details h4 { font-size: 13px; font-weight: 600; color: #1e293b; margin: 0 0 2px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .doc-details p { font-size: 11px; color: #94a3b8; margin: 0; }
        .btn-dl { font-size: 11px; font-weight: 600; color: #2563eb; text-decoration: none; background: #eff6ff; padding: 5px 10px; border-radius: 6px; white-space: nowrap; transition: background .2s; }
        .btn-dl:hover { background: #dbeafe; }

        .empty-state { text-align: center; padding: 30px 20px; color: #94a3b8; font-size: 13px; }
        .empty-state a { color: #2563eb; text-decoration: none; font-weight: 600; }

        /* ── Settings ── */
        .settings-list { display: flex; flex-direction: column; gap: 2px; }
        .setting-item {
            display: flex; align-items: center; gap: 14px; padding: 14px 16px;
            border-radius: 10px; text-decoration: none; color: inherit;
            transition: background .15s; cursor: pointer;
        }
        .setting-item:hover { background: #f8fafc; }
        .setting-item-icon { width: 38px; height: 38px; border-radius: 10px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .setting-item-icon svg { width: 18px; height: 18px; }
        .si-blue { background: #eff6ff; color: #2563eb; }
        .si-violet { background: #f5f3ff; color: #7c3aed; }
        .si-orange { background: #fff7ed; color: #ea580c; }
        .setting-text { flex: 1; }
        .setting-text h4 { font-size: 13px; font-weight: 600; color: #1e293b; margin: 0 0 2px; }
        .setting-text p { font-size: 12px; color: #94a3b8; margin: 0; }
        .setting-arrow svg { width: 16px; height: 16px; color: #cbd5e1; }

        /* ── Footer ── */
        .profile-footer { text-align: center; padding: 8px 0 4px; font-size: 11px; color: #cbd5e1; }

        /* ── Responsive ── */
        @media (max-width: 900px) { .info-row-grid { grid-template-columns: 1fr; } }
        @media (max-width: 768px) {
            .dosen-shell { grid-template-columns: 1fr; }
            .main-content { padding: 16px; }
            .stats-row { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<div class="dosen-shell">
    <aside class="sidebar">
        <a class="brand" href="dashboard_dosen.php" aria-label="PrestasiIn dashboard">
            <?= icon_svg('trophy', 'brand-icon') ?><span>PrestasiIn</span>
        </a>
        <a class="profile-card" href="profile.php" style="text-decoration:none;cursor:pointer;">
            <div class="avatar avatar-sm" style="background:var(--blue-dark);color:#fff;overflow:hidden;display:flex;align-items:center;justify-content:center;">
                <?php if (!empty($dosenAvatar) && file_exists("../uploads/avatars/" . $dosenAvatar)): ?>
                    <img src="../uploads/avatars/<?= htmlspecialchars($dosenAvatar, ENT_QUOTES, 'UTF-8') ?>" style="width:100%;height:100%;object-fit:cover;">
                <?php else: ?>
                    <?= htmlspecialchars($initials, ENT_QUOTES, 'UTF-8') ?>
                <?php endif; ?>
            </div>
            <div class="profile-info">
                <h2><?= htmlspecialchars($dosenNameRaw !== '' ? $dosenNameRaw : 'Dosen', ENT_QUOTES, 'UTF-8') ?></h2>
                <p>Dosen Pembimbing</p>
                <span><?= $dosenMajor ?></span>
            </div>
        </a>
        <nav class="menu" aria-label="Menu dosen">
            <a class="menu-item" href="dashboard_dosen.php"><?= icon_svg('layout', 'menu-icon') ?>Beranda</a>
            <a class="menu-item" href="tim_bimbingan.php"><?= icon_svg('users', 'menu-icon') ?>Tim Bimbingan</a>
            <a class="menu-item" href="verifikasi_dosen.php"><?= icon_svg('check', 'menu-icon') ?>Verifikasi Dosen</a>
            <a class="menu-item" href="jadwal.php"><?= icon_svg('calendar', 'menu-icon') ?>Jadwal &amp; Agenda</a>
            <a class="menu-item" href="edit_profile.php"><?= icon_svg('user', 'menu-icon') ?>Edit Profil</a>
        </nav>
        <div class="sidebar-footer">
            <a class="footer-link" href="#"><?= icon_svg('help', 'footer-icon') ?>Help Center</a>
            <a class="footer-link logout" href="../process/logout.php"><?= icon_svg('logout', 'footer-icon') ?>Logout</a>
            <small>© 2025 PrestasiIn – Agra-Tech</small>
        </div>
    </aside>

    <main class="dosen-content">
        <header class="topbar">
            <h1>Profil Saya</h1>
            <div class="top-actions">
                <a class="account-button" href="profile.php" style="text-decoration:none;color:inherit;">
                    <span class="avatar avatar-xs" style="overflow:hidden;display:flex;align-items:center;justify-content:center;">
                        <?php if (!empty($dosenAvatar) && file_exists("../uploads/avatars/" . $dosenAvatar)): ?>
                            <img src="../uploads/avatars/<?= htmlspecialchars($dosenAvatar, ENT_QUOTES, 'UTF-8') ?>" style="width:100%;height:100%;object-fit:cover;">
                        <?php else: ?>
                            <?= htmlspecialchars($initials, ENT_QUOTES, 'UTF-8') ?>
                        <?php endif; ?>
                    </span>
                    <span class="chevron"></span>
                </a>
            </div>
        </header>

        <div class="main-content">
            <div class="profile-wrapper">

                <!-- ── Hero Card ── -->
                <div class="hero-card">
                    <div class="hero-banner"></div>
                    <div class="hero-body">
                        <div class="hero-avatar-row">
                            <div class="hero-avatar">
                                <?php if (!empty($dosenAvatar) && file_exists("../uploads/avatars/" . $dosenAvatar)): ?>
                                    <img src="../uploads/avatars/<?= htmlspecialchars($dosenAvatar, ENT_QUOTES, 'UTF-8') ?>">
                                <?php else: ?>
                                    <?= htmlspecialchars($initials, ENT_QUOTES, 'UTF-8') ?>
                                <?php endif; ?>
                                <div class="status-dot"></div>
                            </div>
                            <div class="hero-btn-group">
                                <a href="edit_profile.php" class="btn-primary-solid">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:14px;height:14px;"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                    Edit Profil
                                </a>
                                <button class="btn-icon-outline" title="Bagikan profil" onclick="navigator.clipboard && navigator.clipboard.writeText(window.location.href)">
                                    <?= icon_svg('share') ?>
                                </button>
                            </div>
                        </div>
                        <h2 class="hero-name"><?= $dosenName ?></h2>
                        <p class="hero-nidn">NIDN: <?= $dosenNidn ?></p>
                        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-top:10px;">
                            <span class="hero-dept">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:12px;height:12px;"><path d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z"/></svg>
                                <?= $dosenMajor ?>
                            </span>
                            <?php if (!empty($jabatanFungsional) && $jabatanFungsional !== 'Belum ada jabatan.'): ?>
                            <span style="background:#f0fdf4;color:#15803d;padding:4px 12px;border-radius:20px;font-size:12px;font-weight:600;">
                                <?= htmlspecialchars($jabatanFungsional, ENT_QUOTES, 'UTF-8') ?>
                            </span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- ── Stats Row ── -->
                <div class="stats-row">
                    <div class="stat-card">
                        <div class="stat-icon blue"><?= icon_svg('users') ?></div>
                        <div class="stat-num"><?= $timDibimbingCount ?></div>
                        <div class="stat-label">Tim Dibimbing</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon green"><?= icon_svg('check-circle') ?></div>
                        <div class="stat-num"><?= $prestasiCount ?></div>
                        <div class="stat-label">Prestasi Terverifikasi</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon amber"><?= icon_svg('book-open') ?></div>
                        <div class="stat-num"><?= $jurnalCount ?></div>
                        <div class="stat-label">Publikasi Jurnal</div>
                    </div>
                </div>

                <!-- ── Info Grid ── -->
                <div class="info-row-grid">
                    <!-- Personal Info -->
                    <div class="info-card">
                        <div class="card-title"><?= icon_svg('user') ?> Informasi Pribadi</div>
                        <div class="info-row">
                            <span class="info-label">Departemen</span>
                            <span class="info-value"><?= $dosenMajor ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Jabatan Fungsional</span>
                            <span class="info-value"><?= htmlspecialchars($jabatanFungsional, ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Bidang Utama</span>
                            <span class="info-value"><span class="badge-dept"><?= htmlspecialchars(strtoupper($expertisePrimary), ENT_QUOTES, 'UTF-8') ?></span></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Email Institusi</span>
                            <span class="info-value"><a href="mailto:<?= $dosenEmail ?>" class="email-link"><?= $dosenEmail ?></a></span>
                        </div>
                    </div>

                    <!-- Skills & Bio -->
                    <div class="info-card">
                        <div class="card-title"><?= icon_svg('academic-cap') ?> Keahlian &amp; Spesialisasi</div>
                        <div class="tags-wrap">
                            <?php if (!empty($expertiseTags)): ?>
                                <?php foreach($expertiseTags as $tag): ?>
                                    <span class="skill-tag"><?= $tag ?></span>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <span class="skill-tag" style="color:#94a3b8;">Belum ada data keahlian</span>
                            <?php endif; ?>
                        </div>
                        <div class="bio-quote">"<?= htmlspecialchars($bio, ENT_QUOTES, 'UTF-8') ?>"</div>
                    </div>
                </div>

                <!-- ── Documents ── -->
                <div class="section-card">
                    <div class="section-card-header">
                        <div class="card-title"><?= icon_svg('document-text') ?> Dokumen Pendukung</div>
                        <a href="edit_profile.php?tab=dokumen" class="link-add">+ Tambah Dokumen</a>
                    </div>
                    <div class="section-card-body">
                        <?php if (empty($profileDocuments)): ?>
                            <div class="empty-state">
                                Belum ada dokumen yang diunggah. <a href="edit_profile.php?tab=dokumen">Unggah sekarang</a>
                            </div>
                        <?php else: ?>
                        <div style="display:flex;flex-direction:column;gap:8px;">
                            <?php foreach ($profileDocuments as $doc):
                                $ext = strtoupper(pathinfo($doc['file_path'], PATHINFO_EXTENSION));
                                $typeColors = ['PDF' => ['#dbeafe','#1e40af'], 'ZIP' => ['#fef9c3','#854d0e'], 'DOC' => ['#e0e7ff','#3730a3'], 'DOCX' => ['#e0e7ff','#3730a3']];
                                [$bg, $tc] = $typeColors[$ext] ?? ['#f3f4f6', '#374151'];
                            ?>
                            <div class="doc-item">
                                <div class="doc-icon" style="background:<?= $bg ?>;color:<?= $tc ?>;"><?= $ext ?></div>
                                <div class="doc-details">
                                    <h4><?= htmlspecialchars($doc['document_name'], ENT_QUOTES, 'UTF-8') ?></h4>
                                    <p><?= htmlspecialchars($doc['document_type'] ?? '-', ENT_QUOTES, 'UTF-8') ?> &bull; <?= !empty($doc['uploaded_at']) ? date('d M Y', strtotime($doc['uploaded_at'])) : '-' ?></p>
                                </div>
                                <a href="../uploads/docs/<?= htmlspecialchars($doc['file_path'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="btn-dl">Unduh</a>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- ── Settings ── -->
                <div class="section-card">
                    <div class="section-card-header">
                        <div class="card-title"><?= icon_svg('cog-8-tooth') ?> Pengaturan Akun</div>
                    </div>
                    <div class="section-card-body" style="padding:10px 14px;">
                        <div class="settings-list">
                            <a href="edit_profile.php?tab=keamanan" class="setting-item">
                                <div class="setting-item-icon si-blue"><?= icon_svg('shield-check') ?></div>
                                <div class="setting-text">
                                    <h4>Keamanan &amp; Kata Sandi</h4>
                                    <p>Ubah kata sandi akun Anda</p>
                                </div>
                                <div class="setting-arrow"><?= icon_svg('chevron-right') ?></div>
                            </a>
                            <a href="edit_profile.php?tab=keahlian" class="setting-item">
                                <div class="setting-item-icon si-violet"><?= icon_svg('star') ?></div>
                                <div class="setting-text">
                                    <h4>Keahlian &amp; Spesialisasi</h4>
                                    <p><?= count($expertiseTags) ?> keahlian terdaftar</p>
                                </div>
                                <div class="setting-arrow"><?= icon_svg('chevron-right') ?></div>
                            </a>
                            <a href="edit_profile.php?tab=dokumen" class="setting-item">
                                <div class="setting-item-icon si-orange"><?= icon_svg('document-text') ?></div>
                                <div class="setting-text">
                                    <h4>Dokumen Pendukung</h4>
                                    <p><?= count($profileDocuments) ?> dokumen tersimpan</p>
                                </div>
                                <div class="setting-arrow"><?= icon_svg('chevron-right') ?></div>
                            </a>
                        </div>
                    </div>
                </div>

                <div class="profile-footer">Sistem Administrasi Akademik Internal © 2025 &bull; PrestasiIn v2.5.0</div>

            </div>
        </div>
    </main>
</div>
</body>
</html>
