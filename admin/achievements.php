<?php
include '../config/auth_admin.php';
include '../config/koneksi.php';

$activePage = 'achievements';

function admin_count($conn, $sql, $fallback = 0)
{
    $result = mysqli_query($conn, $sql);
    if (!$result) return $fallback;
    $row = mysqli_fetch_assoc($result);
    return (int)($row['total'] ?? $fallback);
}

$pendingVerificationCount = admin_count($conn, "SELECT COUNT(*) total FROM achievements WHERE verification_status='pending'", 0);
$totalAchievements = admin_count($conn, "SELECT COUNT(*) total FROM achievements", 0);
$approvedAchievements = admin_count($conn, "SELECT COUNT(*) total FROM achievements WHERE verification_status='approved'", 0);
$rejectedAchievements = admin_count($conn, "SELECT COUNT(*) total FROM achievements WHERE verification_status='rejected'", 0);

$achievements = [];
$result = mysqli_query($conn, "SELECT a.*, u.name, u.nim, u.major, COALESCE(SUM(ph.points), 0) earned_points
    FROM achievements a
    LEFT JOIN users u ON a.user_id=u.id
    LEFT JOIN point_histories ph ON ph.achievement_id=a.id
    GROUP BY a.id
    ORDER BY a.created_at DESC
    LIMIT 10");
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) $achievements[] = $row;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Achievements - PrestasiIn</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
<div class="admin-shell">
    <?php include '../components/sidebar_admin.php'; ?>
    <main class="admin-main">
        <?php include '../components/navbar_admin.php'; ?>
        <section class="content content-wide">
            <div class="page-heading">
                <div>
                    <p class="breadcrumb">Dashboard <span>/</span> Achievements</p>
                    <h1>Student Achievements</h1>
                    <p>Monitor and manage academic and non-academic records.</p>
                </div>
                <a class="btn btn-primary" href="../process/export_csv.php?type=achievements"><?= icon_svg('download'); ?> Export Data</a>
            </div>

            <div class="stats-grid figma-stats">
                <article class="card stat-card accent-blue"><div class="icon-btn"><?= icon_svg('medal'); ?></div><strong><?= number_format($totalAchievements); ?></strong><span>Total Achievements</span></article>
                <article class="card stat-card accent-green"><div class="icon-btn"><?= icon_svg('check'); ?></div><strong><?= number_format($approvedAchievements); ?></strong><span>Verified</span></article>
                <article class="card stat-card accent-purple"><div class="icon-btn"><?= icon_svg('clock'); ?></div><strong><?= number_format($pendingVerificationCount); ?></strong><span>Pending Review</span></article>
                <article class="card stat-card accent-red"><div class="icon-btn"><?= icon_svg('shield'); ?></div><strong><?= number_format($rejectedAchievements); ?></strong><span>Rejected</span></article>
            </div>

            <section class="card table-card figma-table">
                <div class="table-toolbar filters">
                    <div class="search-box table-search"><?= icon_svg('search'); ?><input id="ach-search" type="search" placeholder="Search student or NIM..."></div>
                    <select id="ach-semester"><option value="">2023/2024 - Odd</option></select>
                    <select id="ach-category"><option value="">All Categories</option></select>
                    <select id="ach-level"><option value="">All Levels</option></select>
                    <select id="ach-status"><option value="">All Status</option><option value="pending">Pending</option><option value="approved">Approved</option><option value="rejected">Rejected</option></select>
                </div>
                <table class="admin-table">
                    <thead>
                    <tr>
                        <th>Student & NIM</th>
                        <th>Achievement Title</th>
                        <th>Level & Category</th>
                        <th>Date</th>
                        <th>Points</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if ($achievements): foreach ($achievements as $index => $item): ?>
                        <?php $status = strtolower($item['verification_status'] ?? 'pending'); ?>
                        <tr>
                            <td>
                                <div class="student-cell">
                                    <div class="avatar avatar-img"><?= strtoupper(substr($item['name'] ?? 'M', 0, 1)); ?></div>
                                    <div><strong><?= htmlspecialchars($item['name'] ?? 'Mahasiswa'); ?></strong><span><?= htmlspecialchars($item['nim'] ?? '-'); ?></span></div>
                                </div>
                            </td>
                            <td><strong><?= htmlspecialchars($item['achievement_title'] ?? '-'); ?></strong><span><?= htmlspecialchars($item['competition_name'] ?? '-'); ?></span></td>
                            <td><span class="pill"><?= htmlspecialchars(ucfirst($item['level'] ?? '-')); ?></span><span><?= htmlspecialchars($item['major'] ?? '-'); ?></span></td>
                            <td><?= htmlspecialchars($item['created_at'] ? date('d M Y', strtotime($item['created_at'])) : ($item['year'] ?? '-')); ?></td>
                            <td class="points"><?= ((int)($item['earned_points'] ?? 0) > 0) ? '+' . (int)$item['earned_points'] : '--'; ?></td>
                            <td><span class="badge <?= $status; ?>"><?= ucfirst($status); ?></span></td>
                            <td><a class="btn btn-table" href="verification.php?id=<?= (int)($item['id'] ?? 0); ?>">View Details</a></td>
                        </tr>
                    <?php endforeach; else: ?>
                        <tr><td colspan="7">Belum ada data prestasi di database.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
                <div class="table-footer">
                    <span>Showing 1 to <?= count($achievements); ?> of <?= number_format($totalAchievements); ?> achievements</span>
                    <div class="pagination"><a href="#">‹</a><span class="active">1</span><span>2</span><span>3</span><i>...</i><span>125</span><a href="#">›</a></div>
                </div>
            </section>
        </section>
    </main>
</div>
<script src="../assets/js/admin.js"></script>
<script>
(function() {
    const search   = document.getElementById('ach-search');
    const catSel   = document.getElementById('ach-category');
    const lvlSel   = document.getElementById('ach-level');
    const statSel  = document.getElementById('ach-status');
    const tbody    = document.querySelector('.admin-table tbody');
    const rows     = tbody ? Array.from(tbody.querySelectorAll('tr')) : [];

    // Populate level options from data
    const levels = [...new Set(rows.map(r => {
        const pill = r.querySelector('.pill');
        return pill ? pill.textContent.trim() : '';
    }).filter(Boolean))];
    levels.forEach(lv => {
        const opt = document.createElement('option');
        opt.value = lv.toLowerCase();
        opt.textContent = lv;
        lvlSel?.appendChild(opt);
    });

    function doFilter() {
        const q      = (search?.value || '').toLowerCase();
        const lvl    = (lvlSel?.value || '').toLowerCase();
        const status = (statSel?.value || '').toLowerCase();

        rows.forEach(row => {
            if (row.querySelectorAll('td').length < 2) return;
            const text    = row.innerText.toLowerCase();
            const badgeEl = row.querySelector('.badge');
            const badge   = (badgeEl?.textContent || '').toLowerCase().trim();
            const pillEl  = row.querySelector('.pill');
            const pill    = (pillEl?.textContent || '').toLowerCase().trim();

            const ok = (!q || text.includes(q))
                    && (!lvl || pill.includes(lvl))
                    && (!status || badge === status);
            row.style.display = ok ? '' : 'none';
        });
    }

    search?.addEventListener('input', doFilter);
    catSel?.addEventListener('change', doFilter);
    lvlSel?.addEventListener('change', doFilter);
    statSel?.addEventListener('change', doFilter);
})();
</script>
</body>
</html>
