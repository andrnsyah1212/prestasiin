<?php
// Ensure this component is only included when session and DB are available
$dosenIdTb = (int)($_SESSION['user']['id'] ?? 0);
$dosenAvatarTb = '';
$tbInitials = 'D';

if ($dosenIdTb > 0 && isset($conn)) {
    $tbStmt = $conn->prepare("SELECT name, avatar FROM users WHERE id = ? LIMIT 1");
    if ($tbStmt) {
        $tbStmt->bind_param('i', $dosenIdTb);
        $tbStmt->execute();
        $tbResult = $tbStmt->get_result();
        if ($tbData = $tbResult->fetch_assoc()) {
            $dosenAvatarTb = $tbData['avatar'];
            $parts = preg_split('/\s+/', trim($tbData['name']));
            $tbInitials = '';
            foreach ($parts as $p) {
                if ($p !== '') $tbInitials .= strtoupper(substr($p, 0, 1));
                if (strlen($tbInitials) >= 2) break;
            }
        }
        $tbStmt->close();
    }
}
$tbInitials = $tbInitials ?: 'D';

$pageTitleMap = [
    'dashboard_dosen.php' => 'Dashboard Dosen',
    'tim_bimbingan.php' => 'Tim Bimbingan',
    'verifikasi_dosen.php' => 'Verifikasi',
    'jadwal.php' => 'Jadwal & Agenda',
    'profile.php' => 'Profil',
    'edit_profile.php' => 'Edit Profil'
];
$currentPage = basename($_SERVER['PHP_SELF']);
$topbarTitle = $pageTitleMap[$currentPage] ?? 'PrestasiIn';
?>
<header class="topbar">
    <div style="display:flex; align-items:center; gap:16px;">
        <button id="toggleSidebarBtn" class="mobile-toggle-btn" aria-label="Toggle Menu">
            <svg width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path></svg>
        </button>
        <h1><?= htmlspecialchars($topbarTitle, ENT_QUOTES, 'UTF-8') ?></h1>
    </div>
    <div class="top-actions" aria-label="Aksi cepat">
        <a class="icon-button has-badge" href="#" aria-label="Notifikasi">
            <?= icon_svg('bell') ?>
            <span class="badge-dot">3</span>
        </a>
        <a class="account-button" href="profile.php" aria-label="Akun" style="text-decoration: none; color: inherit;">
            <?php if (!empty($dosenAvatarTb)): ?>
                <img src="../<?= htmlspecialchars($dosenAvatarTb, ENT_QUOTES, 'UTF-8') ?>" alt="Avatar" style="width:24px; height:24px; border-radius:50%; object-fit:cover;">
            <?php else: ?>
                <span class="avatar avatar-xs"><?= htmlspecialchars($tbInitials, ENT_QUOTES, 'UTF-8') ?></span>
            <?php endif; ?>
            <span class="chevron"></span>
        </a>
    </div>
</header>
