<?php
/**
 * components/dosen_topbar_actions.php
 *
 * Shared topbar actions: Search toggle + Notifikasi dropdown + Settings + Account
 *
 * Requires in the parent file:
 *   - $conn      (mysqli connection)
 *   - $dosenId   (int)
 *   - $initials  (string)
 */

// Get fresh avatar from database
include_once __DIR__ . '/get_fresh_avatar.php';
$_userAvatar = get_fresh_avatar($conn, $dosenId);

// ─── Notifikasi Data ─────────────────────────────────────
$_notifCountQ = mysqli_query($conn, "SELECT COUNT(*) as c FROM notifications WHERE user_id = $dosenId AND is_read = 0");
$_notifCount  = $_notifCountQ ? (int)(mysqli_fetch_assoc($_notifCountQ)['c'] ?? 0) : 0;

$_notifListQ  = mysqli_query($conn, "SELECT id, title, message, is_read, created_at FROM notifications WHERE user_id = $dosenId ORDER BY created_at DESC LIMIT 5");
$_notifList   = [];
if ($_notifListQ) {
    while ($n = mysqli_fetch_assoc($_notifListQ)) {
        $_notifList[] = $n;
    }
}
?>
<!-- ── Topbar Actions (shared) ── -->
<div class="top-actions" aria-label="Aksi cepat">

    <!-- Search Toggle -->
    <button class="icon-button" type="button" aria-label="Cari (Ctrl+K)" onclick="toggleSearch()" id="searchToggleBtn">
        <?= icon_svg('search') ?>
    </button>

    <!-- Notifikasi Dropdown -->
    <div class="notif-wrapper">
        <button class="icon-button has-badge" type="button" aria-label="Notifikasi" id="notifBtn" onclick="toggleNotif()">
            <?= icon_svg('bell') ?>
            <?php if ($_notifCount > 0): ?>
            <span class="badge-dot"><?= $_notifCount ?></span>
            <?php endif; ?>
        </button>
        <div class="notif-dropdown" id="notifDropdown">
            <div class="notif-header">
                <h4>Notifikasi<?= $_notifCount > 0 ? " (<span style='color:var(--blue)'>$_notifCount baru</span>)" : '' ?></h4>
                <button class="notif-mark-all" onclick="markAllRead()">Tandai semua dibaca</button>
            </div>
            <?php if (empty($_notifList)): ?>
                <div class="notif-empty">Tidak ada notifikasi.</div>
            <?php else: ?>
                <?php foreach ($_notifList as $_notif): ?>
                <div class="notif-item <?= !$_notif['is_read'] ? 'unread' : '' ?>" onclick="markRead(<?= (int)$_notif['id'] ?>)">
                    <div class="notif-dot <?= $_notif['is_read'] ? 'read' : '' ?>"></div>
                    <div class="notif-text">
                        <strong><?= htmlspecialchars($_notif['title'] ?? '', ENT_QUOTES, 'UTF-8') ?></strong>
                        <p><?= htmlspecialchars($_notif['message'] ?? '', ENT_QUOTES, 'UTF-8') ?></p>
                        <div class="notif-time"><?= !empty($_notif['created_at']) ? date('d M Y · H:i', strtotime($_notif['created_at'])) : '' ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
            <div class="notif-footer"><a href="#">Lihat semua notifikasi →</a></div>
        </div>
    </div>

    <!-- Settings -->
    <a class="icon-button" href="profile.php" aria-label="Pengaturan">
        <?= icon_svg('settings') ?>
    </a>

    <!-- Account -->
    <a class="account-button" href="profile.php" aria-label="Akun" style="text-decoration: none; color: inherit;">
        <span class="avatar avatar-xs" style="overflow: hidden; display: flex; align-items: center; justify-content: center;">
            <?php if (!empty($_userAvatar) && file_exists("../uploads/avatars/" . $_userAvatar)): ?>
                <img src="../uploads/avatars/<?= htmlspecialchars($_userAvatar, ENT_QUOTES, 'UTF-8') ?>" style="width: 100%; height: 100%; object-fit: cover;">
            <?php else: ?>
                <?= htmlspecialchars($initials, ENT_QUOTES, 'UTF-8') ?>
            <?php endif; ?>
        </span>
        <span class="chevron"></span>
    </a>
</div>
