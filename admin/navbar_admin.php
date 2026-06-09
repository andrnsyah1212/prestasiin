<?php
// components/navbar_admin.php
// Requires: $pendingVerificationCount, $_SESSION['user']
$admin = $_SESSION['user'] ?? [];
$navName     = htmlspecialchars($admin['name'] ?? 'Admin', ENT_QUOTES, 'UTF-8');
$navInitials = strtoupper(substr($admin['name'] ?? 'A', 0, 2));
$navAvatar   = $admin['avatar'] ?? '';
$navCampus   = htmlspecialchars($admin['campus'] ?? 'Administrator', ENT_QUOTES, 'UTF-8');
$notifCount  = (int)($pendingVerificationCount ?? 0);
?>
<header class="admin-navbar" id="admin-navbar">
    <!-- Global Search -->
    <div class="navbar-search" id="navbar-search-wrap">
        <?= icon_svg('search'); ?>
        <input type="search" id="navbar-search-input" placeholder="Search students, achievements, competitions…" autocomplete="off">
        <!-- Search Results Dropdown -->
        <div class="navbar-search-results" id="navbar-search-results" style="display:none;">
            <div class="search-results-inner" id="navbar-search-inner">
                <p class="search-hint">Ketik untuk mencari…</p>
            </div>
        </div>
    </div>

    <div class="navbar-actions">
        <!-- Notification Bell -->
        <div class="navbar-notif-wrap" id="notif-wrap">
            <button class="icon-btn notif-btn" id="notif-btn" type="button" aria-label="Notifikasi">
                <?= icon_svg('bell'); ?>
                <?php if ($notifCount > 0): ?>
                    <span class="notif-badge"><?= $notifCount; ?></span>
                <?php endif; ?>
            </button>
            <!-- Notification Popup -->
            <div class="notif-popup" id="notif-popup" style="display:none;">
                <div class="notif-popup-header">
                    <strong>Notifikasi</strong>
                    <span class="badge pending"><?= $notifCount; ?> pending</span>
                </div>
                <div class="notif-popup-body">
                    <?php if ($notifCount > 0): ?>
                        <a class="notif-item" href="verification.php">
                            <span class="notif-icon accent-yellow"><?= icon_svg('clock'); ?></span>
                            <div>
                                <strong><?= $notifCount; ?> item menunggu verifikasi</strong>
                                <span>Prestasi mahasiswa perlu ditinjau</span>
                            </div>
                        </a>
                    <?php else: ?>
                        <div class="notif-empty">
                            <p>Tidak ada notifikasi baru 🎉</p>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="notif-popup-footer">
                    <a href="verification.php">Lihat semua →</a>
                </div>
            </div>
        </div>

        <!-- Profile Dropdown -->
        <div class="navbar-profile-wrap" id="profile-wrap">
            <button class="profile-trigger" id="profile-btn" type="button" aria-label="Profil Admin">
                <?php if ($navAvatar): ?>
                    <img src="../uploads/avatars/<?= htmlspecialchars($navAvatar); ?>" alt="Foto Profil" class="nav-avatar-img">
                <?php else: ?>
                    <span class="nav-avatar"><?= $navInitials; ?></span>
                <?php endif; ?>
                <span class="nav-name"><?= $navName; ?></span>
                <?= icon_svg('chevron-down'); ?>
            </button>
            <!-- Profile Dropdown -->
            <div class="profile-popup" id="profile-popup" style="display:none;">
                <div class="profile-popup-head">
                    <?php if ($navAvatar): ?>
                        <img src="../uploads/avatars/<?= htmlspecialchars($navAvatar); ?>" alt="Foto" class="pp-avatar-img">
                    <?php else: ?>
                        <div class="pp-avatar"><?= $navInitials; ?></div>
                    <?php endif; ?>
                    <div>
                        <strong><?= $navName; ?></strong>
                        <span>Admin · <?= $navCampus; ?></span>
                    </div>
                </div>
                <div class="profile-popup-body">
                    <a class="pp-item" href="profile_admin.php"><?= icon_svg('user'); ?> Profil Saya</a>
                    <a class="pp-item" href="edit_profile.php"><?= icon_svg('edit'); ?> Edit Profil</a>
                    <a class="pp-item" href="activity_logs.php"><?= icon_svg('shield'); ?> Log Aktivitas</a>
                    <hr style="margin: 6px 0; border: none; border-top: 1px solid var(--line);">
                    <a class="pp-item pp-danger" href="../process/logout.php"><?= icon_svg('logout'); ?> Logout</a>
                </div>
            </div>
        </div>
    </div>
</header>

<style>
/* === NAVBAR ENHANCEMENTS === */
.admin-navbar {
    position: relative;
    z-index: 200;
}
/* Search */
.navbar-search {
    position: relative;
    flex: 1;
    max-width: 420px;
}
.navbar-search-results {
    position: absolute;
    top: calc(100% + 6px);
    left: 0;
    right: 0;
    background: #fff;
    border: 1px solid var(--line, #e5e9f0);
    border-radius: 10px;
    box-shadow: 0 8px 24px rgba(0,0,0,.12);
    z-index: 300;
    overflow: hidden;
    max-height: 320px;
    overflow-y: auto;
}
.search-results-inner { padding: 8px 0; }
.search-hint { text-align: center; color: var(--ink-muted); font-size: 13px; padding: 16px; }
.search-result-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 9px 16px;
    text-decoration: none;
    color: var(--ink, #111);
    font-size: 13px;
    transition: background .1s;
}
.search-result-item:hover { background: var(--surface, #f8fafc); }
.search-result-item strong { display: block; font-weight: 600; }
.search-result-item span { color: var(--ink-muted); font-size: 12px; }
.search-result-icon {
    width: 32px; height: 32px; border-radius: 8px;
    display: flex; align-items: center; justify-content: center;
    background: var(--surface); flex-shrink: 0;
}
.search-no-result { text-align: center; color: var(--ink-muted); font-size: 13px; padding: 20px; }

/* Notif Bell */
.notif-btn { position: relative; }
.notif-badge {
    position: absolute; top: 2px; right: 2px;
    background: #ef4444; color: #fff;
    font-size: 10px; font-weight: 700;
    min-width: 16px; height: 16px;
    border-radius: 50%; display: flex; align-items: center; justify-content: center;
    padding: 0 3px; border: 2px solid #fff;
    line-height: 1;
}
.notif-popup {
    position: absolute;
    top: calc(100% + 8px);
    right: -40px;
    width: 300px;
    background: #fff;
    border: 1px solid var(--line, #e5e9f0);
    border-radius: 12px;
    box-shadow: 0 8px 24px rgba(0,0,0,.13);
    z-index: 300;
    overflow: hidden;
}
.notif-popup-header {
    display: flex; align-items: center; justify-content: space-between;
    padding: 12px 16px;
    border-bottom: 1px solid var(--line);
    font-size: 14px;
}
.notif-popup-body { padding: 8px 0; }
.notif-item {
    display: flex; align-items: flex-start; gap: 10px;
    padding: 10px 16px;
    text-decoration: none; color: var(--ink);
    font-size: 13px; transition: background .1s;
}
.notif-item:hover { background: var(--surface); }
.notif-item strong { display: block; font-weight: 600; }
.notif-item span   { color: var(--ink-muted); font-size: 12px; }
.notif-icon {
    width: 32px; height: 32px; border-radius: 8px;
    display: flex; align-items: center; justify-content: center;
    flex-shrink: 0;
}
.notif-empty { padding: 20px; text-align: center; font-size: 13px; color: var(--ink-muted); }
.notif-popup-footer {
    border-top: 1px solid var(--line);
    padding: 10px 16px;
    text-align: center;
    font-size: 13px;
}
.notif-popup-footer a { color: var(--blue, #2563eb); text-decoration: none; font-weight: 600; }

/* Profile Dropdown */
.navbar-notif-wrap,
.navbar-profile-wrap { position: relative; }
.profile-trigger {
    display: flex; align-items: center; gap: 8px;
    background: none; border: 1.5px solid var(--line, #e5e9f0);
    border-radius: 40px; padding: 5px 12px 5px 5px;
    cursor: pointer; font-family: inherit;
    transition: background .15s, border-color .15s;
}
.profile-trigger:hover { background: var(--surface); border-color: var(--blue, #2563eb); }
.nav-avatar {
    width: 30px; height: 30px; border-radius: 50%;
    background: var(--blue, #2563eb); color: #fff;
    font-size: 12px; font-weight: 700;
    display: flex; align-items: center; justify-content: center;
    flex-shrink: 0;
}
.nav-avatar-img {
    width: 30px; height: 30px; border-radius: 50%;
    object-fit: cover; flex-shrink: 0;
}
.nav-name { font-size: 13px; font-weight: 600; color: var(--ink); max-width: 120px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.profile-popup {
    position: absolute; top: calc(100% + 8px); right: 0;
    width: 240px;
    background: #fff;
    border: 1px solid var(--line, #e5e9f0);
    border-radius: 12px;
    box-shadow: 0 8px 24px rgba(0,0,0,.13);
    z-index: 300; overflow: hidden;
}
.profile-popup-head {
    display: flex; align-items: center; gap: 10px;
    padding: 14px 16px; background: var(--surface);
    border-bottom: 1px solid var(--line);
    font-size: 13px;
}
.pp-avatar {
    width: 38px; height: 38px; border-radius: 50%;
    background: var(--blue, #2563eb); color: #fff;
    font-size: 14px; font-weight: 700;
    display: flex; align-items: center; justify-content: center;
    flex-shrink: 0;
}
.pp-avatar-img {
    width: 38px; height: 38px; border-radius: 50%;
    object-fit: cover; flex-shrink: 0;
}
.profile-popup-head strong { display: block; font-weight: 700; font-size: 13px; }
.profile-popup-head span   { color: var(--ink-muted); font-size: 11px; }
.profile-popup-body { padding: 6px 0; }
.pp-item {
    display: flex; align-items: center; gap: 9px;
    padding: 9px 16px;
    text-decoration: none; color: var(--ink);
    font-size: 13px; font-weight: 500;
    transition: background .1s;
}
.pp-item svg { width: 15px; height: 15px; opacity: .7; }
.pp-item:hover { background: var(--surface); }
.pp-danger { color: #ef4444 !important; }
.pp-danger:hover { background: #fef2f2 !important; }
</style>

<script>
(function() {
    // Generic popup toggle helper
    function bindPopup(btnId, popupId, wrapId) {
        const btn   = document.getElementById(btnId);
        const popup = document.getElementById(popupId);
        if (!btn || !popup) return;
        btn.addEventListener('click', function(e) {
            e.stopPropagation();
            const isOpen = popup.style.display !== 'none';
            // Close all popups first
            document.querySelectorAll('.notif-popup, .profile-popup').forEach(p => p.style.display = 'none');
            popup.style.display = isOpen ? 'none' : 'block';
        });
    }

    bindPopup('notif-btn',   'notif-popup',   'notif-wrap');
    bindPopup('profile-btn', 'profile-popup', 'profile-wrap');

    // Close popups when clicking outside
    document.addEventListener('click', function() {
        document.querySelectorAll('.notif-popup, .profile-popup').forEach(p => p.style.display = 'none');
    });

    // --- Global Search ---
    const searchInput   = document.getElementById('navbar-search-input');
    const searchResults = document.getElementById('navbar-search-results');
    const searchInner   = document.getElementById('navbar-search-inner');

    const navLinks = [
        { label: 'Dashboard', url: 'dashboard_admin.php', desc: 'Halaman profil admin' },
        { label: 'Verification Center', url: 'verification.php', desc: 'Verifikasi prestasi mahasiswa' },
        { label: 'Achievements', url: 'achievements.php', desc: 'Data prestasi mahasiswa' },
        { label: 'Competitions', url: 'competitions.php', desc: 'Manajemen kompetisi' },
        { label: 'Campus Management', url: 'campus.php', desc: 'Data kampus & unit' },
        { label: 'Activity Logs', url: 'activity_logs.php', desc: 'Log aktivitas sistem' },
        { label: 'Edit Profil', url: 'edit_profile.php', desc: 'Perbarui profil admin' },
    ];

    if (searchInput) {
        searchInput.addEventListener('focus', function() {
            if (this.value.trim() === '') {
                renderSearchResults('');
            }
            searchResults.style.display = 'block';
        });

        searchInput.addEventListener('input', function() {
            renderSearchResults(this.value.trim());
            searchResults.style.display = 'block';
        });

        searchInput.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                searchResults.style.display = 'none';
                this.blur();
            }
        });
    }

    document.addEventListener('click', function(e) {
        if (!document.getElementById('navbar-search-wrap')?.contains(e.target)) {
            if (searchResults) searchResults.style.display = 'none';
        }
    });

    function renderSearchResults(q) {
        if (!searchInner) return;
        const lower = q.toLowerCase();
        const matches = lower
            ? navLinks.filter(n => n.label.toLowerCase().includes(lower) || n.desc.toLowerCase().includes(lower))
            : navLinks;

        if (!matches.length) {
            searchInner.innerHTML = '<p class="search-no-result">Tidak ada hasil untuk "<em>' + escHtml(q) + '</em>"</p>';
            return;
        }
        searchInner.innerHTML = matches.map(m => `
            <a class="search-result-item" href="${m.url}">
                <span class="search-result-icon">🔍</span>
                <div><strong>${escHtml(m.label)}</strong><span>${escHtml(m.desc)}</span></div>
            </a>`).join('');
    }

    function escHtml(str) {
        return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }
})();
</script>
