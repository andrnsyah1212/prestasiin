<?php
require_once __DIR__ . '/icons.php';

$activePage = $activePage ?? '';
$adminUser  = $_SESSION['user'] ?? [];
$adminName  = htmlspecialchars($adminUser['name'] ?? 'Admin PrestasiIn', ENT_QUOTES, 'UTF-8');
$adminInitial = strtoupper(substr($adminUser['name'] ?? 'A', 0, 1));
$adminInitials2 = strtoupper(substr($adminUser['name'] ?? 'A', 0, 2));
$adminCampus  = htmlspecialchars($adminUser['campus'] ?? 'Admin', ENT_QUOTES, 'UTF-8');
$adminEmail   = htmlspecialchars($adminUser['email']  ?? '',      ENT_QUOTES, 'UTF-8');
$adminRole    = htmlspecialchars(ucfirst($adminUser['role'] ?? 'admin'), ENT_QUOTES, 'UTF-8');
$adminAvatar  = $adminUser['avatar'] ?? '';
$pendingVerificationCount = (int)($pendingVerificationCount ?? 0);

$menus = [
    ['key' => 'dashboard',    'label' => 'Dashboard',    'icon' => 'layout', 'href' => 'dashboard_admin.php'],
    ['key' => 'competitions', 'label' => 'Competitions', 'icon' => 'trophy', 'href' => 'competitions.php'],
    ['key' => 'campus',       'label' => 'Campus',       'icon' => 'campus', 'href' => 'campus.php'],
    ['key' => 'achievements', 'label' => 'Achievements', 'icon' => 'medal',  'href' => 'achievements.php'],
    ['key' => 'verification', 'label' => 'Verification', 'icon' => 'shield', 'href' => 'verification.php', 'badge' => $pendingVerificationCount],
];
?>
<aside class="admin-sidebar">
    <a class="admin-brand" href="dashboard_admin.php">
        <span class="brand-mark"><?= icon_svg('trophy'); ?></span>
        <span>PrestasiIn</span>
    </a>

    <!-- ── Mini Profile Box — click → popup ── -->
    <div class="admin-mini-profile sidebar-profile-trigger" id="sidebar-profile-btn" title="Lihat Profil">
        <?php if ($adminAvatar): ?>
            <div class="avatar" style="overflow:hidden;flex:0 0 auto;">
                <img src="../uploads/avatars/<?= htmlspecialchars($adminAvatar); ?>"
                     style="width:100%;height:100%;object-fit:cover;border-radius:50%;" alt="Avatar">
            </div>
        <?php else: ?>
            <div class="avatar avatar-soft" style="flex:0 0 auto;"><?= $adminInitial; ?></div>
        <?php endif; ?>
        <div style="flex:1;min-width:0;">
            <strong><?= $adminName; ?></strong>
            <span><?= $adminCampus; ?></span>
        </div>
        <!-- chevron indicator -->
        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#9aa7b7" stroke-width="2.5" style="flex:0 0 auto;">
            <polyline points="9 18 15 12 9 6"/>
        </svg>
    </div>

    <nav class="admin-nav">
        <?php foreach ($menus as $menu): ?>
            <a class="<?= $activePage === $menu['key'] ? 'active' : ''; ?>" href="<?= htmlspecialchars($menu['href']); ?>">
                <?= icon_svg($menu['icon']); ?>
                <span><?= htmlspecialchars($menu['label']); ?></span>
                <?php if (!empty($menu['badge'])): ?>
                    <span class="menu-badge"><?= (int)$menu['badge']; ?></span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="admin-sidebar-footer">
        <a href="#"><?= icon_svg('help'); ?> Help Center</a>
        <a class="logout-link" href="../process/logout.php"><?= icon_svg('logout'); ?> Logout</a>
        <small>PrestasiIn Admin Console</small>
    </div>
</aside>

<!-- ══════════════════════════════════════════════════════════════════════════
     Profile Slide Panel (muncul saat klik kotak profil sidebar)
════════════════════════════════════════════════════════════════════════════ -->
<div id="profile-panel-backdrop" style="display:none; position:fixed; inset:0; z-index:200; background:rgba(15,23,42,.35);">
</div>

<div id="profile-slide-panel" style="
    position: fixed;
    top: 0; left: -360px; bottom: 0;
    width: 340px;
    z-index: 201;
    background: #fff;
    box-shadow: 4px 0 32px rgba(15,23,42,.18);
    display: flex;
    flex-direction: column;
    overflow-y: auto;
    transition: left .28s cubic-bezier(.4,0,.2,1);
">
    <!-- Panel Header / Cover -->
    <div style="background:linear-gradient(135deg,#4f46e5,#9257f9); padding:28px 22px 20px; position:relative; flex:0 0 auto;">
        <button id="profile-panel-close" style="
            position:absolute; top:14px; right:14px;
            background:rgba(255,255,255,.2); border:none; border-radius:50%;
            width:30px; height:30px; display:grid; place-items:center; cursor:pointer; color:#fff;
        ">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        </button>
        <!-- Avatar besar -->
        <div style="width:72px; height:72px; border-radius:14px; border:3px solid rgba(255,255,255,.6); overflow:hidden; background:#dbeeff; display:grid; place-items:center; color:#0874c9; font-size:22px; font-weight:900; margin-bottom:14px;">
            <?php if ($adminAvatar): ?>
                <img src="../uploads/avatars/<?= htmlspecialchars($adminAvatar); ?>" style="width:100%;height:100%;object-fit:cover;" alt="Avatar">
            <?php else: ?>
                <?= $adminInitials2; ?>
            <?php endif; ?>
        </div>
        <div style="color:#fff;">
            <div style="font-size:17px; font-weight:800; line-height:1.2;"><?= $adminName; ?></div>
            <div style="font-size:12px; opacity:.85; margin-top:3px;"><?= $adminRole; ?> &middot; <?= $adminCampus; ?></div>
            <?php if ($adminEmail): ?>
            <div style="font-size:11px; opacity:.7; margin-top:2px;"><?= $adminEmail; ?></div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Panel Body -->
    <div style="padding:18px 20px; flex:1; display:flex; flex-direction:column; gap:6px;">

        <!-- Quick links -->
        <div style="font-size:10px; font-weight:800; color:#94a3b8; text-transform:uppercase; letter-spacing:.06em; margin-bottom:6px;">
            Menu Profil
        </div>

        <a href="profile_admin.php" style="display:flex; align-items:center; gap:12px; padding:11px 14px; border-radius:10px; text-decoration:none; color:#334155; font-size:13px; font-weight:600; transition:.15s; border:1px solid #e5e9f0;">
            <span style="width:32px;height:32px;border-radius:8px;background:#ede9fe;color:#7c3aed;display:grid;place-items:center;">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-7 8-7s8 3 8 7"/></svg>
            </span>
            Lihat Profil Lengkap
        </a>

        <a href="edit_profile.php" style="display:flex; align-items:center; gap:12px; padding:11px 14px; border-radius:10px; text-decoration:none; color:#334155; font-size:13px; font-weight:600; transition:.15s; border:1px solid #e5e9f0; margin-top:4px;">
            <span style="width:32px;height:32px;border-radius:8px;background:#dbeafe;color:#2563eb;display:grid;place-items:center;">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
            </span>
            Edit Profil
        </a>

        <a href="dashboard_admin.php" style="display:flex; align-items:center; gap:12px; padding:11px 14px; border-radius:10px; text-decoration:none; color:#334155; font-size:13px; font-weight:600; transition:.15s; border:1px solid #e5e9f0; margin-top:4px;">
            <span style="width:32px;height:32px;border-radius:8px;background:#dcfce7;color:#16a34a;display:grid;place-items:center;">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/></svg>
            </span>
            Overview Dashboard
        </a>

        <div style="flex:1;"></div>

        <!-- Logout -->
        <a href="../process/logout.php" style="display:flex; align-items:center; gap:12px; padding:11px 14px; border-radius:10px; text-decoration:none; color:#ef4444; font-size:13px; font-weight:700; transition:.15s; border:1px solid #fecaca; background:#fff7f7;">
            <span style="width:32px;height:32px;border-radius:8px;background:#fee2e2;color:#ef4444;display:grid;place-items:center;">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
            </span>
            Logout Sekarang
        </a>
    </div>
</div>

<style>
.sidebar-profile-trigger {
    cursor: pointer;
    transition: background .15s, box-shadow .15s;
    position: relative;
}
.sidebar-profile-trigger:hover {
    background: rgba(91,108,255,.06);
    box-shadow: 0 0 0 2px rgba(91,108,255,.15);
}
#profile-slide-panel a:hover {
    background: #f8faff;
    border-color: #c7d2fe !important;
}
</style>

<script>
(function () {
    const btn       = document.getElementById('sidebar-profile-btn');
    const panel     = document.getElementById('profile-slide-panel');
    const backdrop  = document.getElementById('profile-panel-backdrop');
    const closeBtn  = document.getElementById('profile-panel-close');

    function openPanel() {
        backdrop.style.display = 'block';
        panel.style.left = '278px'; // ≈ sidebar width
    }
    function closePanel() {
        panel.style.left = '-360px';
        setTimeout(() => { backdrop.style.display = 'none'; }, 280);
    }

    if (btn)      btn.addEventListener('click', openPanel);
    if (closeBtn) closeBtn.addEventListener('click', closePanel);
    if (backdrop) backdrop.addEventListener('click', closePanel);
})();
</script>
