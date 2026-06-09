<?php
// Ensure this component is only included when session and DB are available
$dosenIdSidebar = (int)($_SESSION['user']['id'] ?? 0);
$dosenNameSidebar = 'Dosen';
$dosenMajorSidebar = '-';
$dosenAvatarSidebar = '';

if ($dosenIdSidebar > 0 && isset($conn)) {
    $sbStmt = $conn->prepare("SELECT name, major, avatar FROM users WHERE id = ? LIMIT 1");
    if ($sbStmt) {
        $sbStmt->bind_param('i', $dosenIdSidebar);
        $sbStmt->execute();
        $sbResult = $sbStmt->get_result();
        if ($sbData = $sbResult->fetch_assoc()) {
            $dosenNameSidebar = $sbData['name'];
            $dosenMajorSidebar = $sbData['major'];
            $dosenAvatarSidebar = $sbData['avatar'];
        }
        $sbStmt->close();
    }
}

$sbNameParts = preg_split('/\s+/', trim($dosenNameSidebar));
$sbInitials = '';
foreach ($sbNameParts as $part) {
    if ($part !== '') $sbInitials .= strtoupper(substr($part, 0, 1));
    if (strlen($sbInitials) >= 2) break;
}
$sbInitials = $sbInitials ?: 'D';

// Determine active page
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<aside class="sidebar" id="dosenSidebar">
    <div class="sidebar-header-mobile" style="display:none; justify-content:space-between; align-items:center; padding: 16px;">
        <a class="brand" href="dashboard_dosen.php" aria-label="PrestasiIn dashboard" style="margin:0; padding:0; border:none;">
            <?= icon_svg('trophy', 'brand-icon') ?>
            <span>PrestasiIn</span>
        </a>
        <button id="closeSidebarBtn" style="background:none; border:none; color:var(--ink); cursor:pointer;">
            <svg width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
        </button>
    </div>

    <a class="brand desktop-brand" href="dashboard_dosen.php" aria-label="PrestasiIn dashboard">
        <?= icon_svg('trophy', 'brand-icon') ?>
        <span>PrestasiIn</span>
    </a>

    <a class="profile-card" href="profile.php" style="text-decoration:none;cursor:pointer;" title="Lihat Profil">
        <?php if (!empty($dosenAvatarSidebar)): ?>
            <img src="../<?= htmlspecialchars($dosenAvatarSidebar, ENT_QUOTES, 'UTF-8') ?>" alt="Avatar" style="width:36px; height:36px; border-radius:50%; object-fit:cover; margin-right:8px;">
        <?php else: ?>
            <div class="avatar avatar-sm" style="background: var(--blue-dark); color: white; margin-right:8px;"><?= htmlspecialchars($sbInitials, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>
        <div class="profile-info">
            <h2><?= htmlspecialchars($dosenNameSidebar, ENT_QUOTES, 'UTF-8') ?></h2>
            <p>Dosen Pembimbing</p>
            <span><?= htmlspecialchars($dosenMajorSidebar, ENT_QUOTES, 'UTF-8') ?></span>
        </div>
    </a>

    <nav class="menu" aria-label="Menu dosen">
        <a class="menu-item <?= $currentPage === 'dashboard_dosen.php' ? 'active' : '' ?>" href="dashboard_dosen.php">
            <?= icon_svg('layout', 'menu-icon') ?>
            Beranda
        </a>
        <a class="menu-item <?= $currentPage === 'tim_bimbingan.php' ? 'active' : '' ?>" href="tim_bimbingan.php">
            <?= icon_svg('users', 'menu-icon') ?>
            Tim Bimbingan
        </a>
        <a class="menu-item <?= $currentPage === 'verifikasi_dosen.php' ? 'active' : '' ?>" href="verifikasi_dosen.php">
            <?= icon_svg('check', 'menu-icon') ?>
            Verifikasi Dosen
        </a>
        <a class="menu-item <?= $currentPage === 'jadwal.php' ? 'active' : '' ?>" href="jadwal.php">
            <?= icon_svg('calendar', 'menu-icon') ?>
            Jadwal & Agenda
        </a>
        <a class="menu-item <?= $currentPage === 'edit_profile.php' ? 'active' : '' ?>" href="edit_profile.php">
            <?= icon_svg('user', 'menu-icon') ?>
            Edit Profil
        </a>
    </nav>

    <div class="sidebar-footer">
        <a class="footer-link logout" href="../process/logout.php">
            <?= icon_svg('logout', 'footer-icon') ?>
            Logout
        </a>
    </div>
</aside>
<div id="sidebarOverlay" style="display:none; position:fixed; top:0; left:0; right:0; bottom:0; background:rgba(0,0,0,0.5); z-index:90;"></div>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const toggleBtn = document.getElementById('toggleSidebarBtn');
        const closeBtn = document.getElementById('closeSidebarBtn');
        const sidebar = document.getElementById('dosenSidebar');
        const overlay = document.getElementById('sidebarOverlay');
        
        if(toggleBtn && sidebar) {
            toggleBtn.addEventListener('click', () => {
                sidebar.classList.add('active');
                if(overlay) overlay.style.display = 'block';
            });
        }
        if(closeBtn && sidebar) {
            closeBtn.addEventListener('click', () => {
                sidebar.classList.remove('active');
                if(overlay) overlay.style.display = 'none';
            });
        }
        if(overlay && sidebar) {
            overlay.addEventListener('click', () => {
                sidebar.classList.remove('active');
                overlay.style.display = 'none';
            });
        }
    });
</script>
