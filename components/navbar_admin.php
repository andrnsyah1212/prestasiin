<?php
require_once __DIR__ . '/icons.php';

$adminUser = $_SESSION['user'] ?? [];
$navbarName = htmlspecialchars($adminUser['name'] ?? 'Admin', ENT_QUOTES, 'UTF-8');
$navbarEmail = htmlspecialchars($adminUser['email'] ?? 'admin@prestasiin.id', ENT_QUOTES, 'UTF-8');
$navbarInitial = strtoupper(substr($adminUser['name'] ?? 'A', 0, 1));
$navbarCampus = htmlspecialchars($adminUser['campus'] ?? 'Admin', ENT_QUOTES, 'UTF-8');
?>
<header class="admin-navbar">
    <div class="search-box">
        <?= icon_svg('search'); ?>
        <input type="search" placeholder="Search competitions, students, NIM...">
    </div>

    <div class="navbar-actions" style="position:relative;">
        <button class="icon-btn" type="button" data-sidebar-toggle aria-label="Toggle sidebar">
            <?= icon_svg('layout'); ?>
        </button>
        <button class="icon-btn has-dot" type="button" aria-label="Notifications" onclick="document.getElementById('nav-notif-dropdown').classList.toggle('show')">
            <?= icon_svg('bell'); ?>
        </button>
        <div id="nav-notif-dropdown" class="nav-dropdown" style="display:none; position:absolute; top:48px; right:150px; background:#fff; border:1px solid #e5e9f0; border-radius:8px; box-shadow:0 4px 12px rgba(0,0,0,0.1); width:280px; z-index:100; padding:12px; font-size:13px;">
            <div style="font-weight:600; padding-bottom:8px; border-bottom:1px solid #e5e9f0; margin-bottom:8px;">Notifications</div>
            <div style="color:#6b7280; text-align:center; padding:12px 0;">Tidak ada notifikasi baru</div>
        </div>

        <div class="profile-chip" style="cursor:pointer; position:relative;" onclick="document.getElementById('nav-profile-dropdown').classList.toggle('show')">
            <div>
                <strong><?= $navbarName; ?></strong>
                <span><?= $navbarCampus; ?></span>
            </div>
            <div class="avatar">
                <?php if (!empty($adminUser['avatar'])): ?>
                    <img src="../uploads/avatars/<?= htmlspecialchars($adminUser['avatar']); ?>" alt="Profile" style="width:100%; height:100%; border-radius:50%; object-fit:cover;">
                <?php else: ?>
                    <?= $navbarInitial; ?>
                <?php endif; ?>
            </div>
            <?= icon_svg('chevron-down'); ?>
            
            <div id="nav-profile-dropdown" class="nav-dropdown" style="display:none; position:absolute; top:48px; right:0; background:#fff; border:1px solid #e5e9f0; border-radius:8px; box-shadow:0 4px 12px rgba(0,0,0,0.1); width:200px; z-index:100;">
                <div style="padding:12px; border-bottom:1px solid #e5e9f0;">
                    <div style="font-weight:600; font-size:14px; color:#111827;"><?= $navbarName; ?></div>
                    <div style="font-size:12px; color:#6b7280;"><?= $navbarEmail; ?></div>
                </div>
                <div style="padding:8px 0;">
                    <a href="dashboard_admin.php" style="display:block; padding:8px 16px; font-size:13px; color:#4b5563; text-decoration:none;">My Profile</a>
                    <a href="edit_profile.php" style="display:block; padding:8px 16px; font-size:13px; color:#4b5563; text-decoration:none;">Edit Profile</a>
                    <a href="dashboard_admin.php" style="display:block; padding:8px 16px; font-size:13px; color:#4b5563; text-decoration:none;">Settings</a>
                </div>
                <div style="border-top:1px solid #e5e9f0; padding:8px 0;">
                    <a href="../process/logout.php" style="display:block; padding:8px 16px; font-size:13px; color:#ef4444; text-decoration:none; font-weight:500;">Log Out</a>
                </div>
            </div>
        </div>
    </div>
</header>
<style>
.nav-dropdown.show { display: block !important; }
.nav-dropdown a:hover { background: #f8fafc; color: #111827 !important; }
</style>
<script>
document.addEventListener('click', function(e) {
    const notif = document.getElementById('nav-notif-dropdown');
    const prof = document.getElementById('nav-profile-dropdown');
    if (!e.target.closest('.has-dot') && !e.target.closest('#nav-notif-dropdown') && notif) {
        notif.classList.remove('show');
    }
    if (!e.target.closest('.profile-chip') && prof) {
        prof.classList.remove('show');
    }
});
</script>
