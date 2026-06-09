<?php
include '../config/auth_admin.php';
include '../config/koneksi.php';

$activePage = 'competitions';

function admin_count($conn, $sql, $fallback = 0)
{
    $result = mysqli_query($conn, $sql);
    if (!$result) return $fallback;
    $row = mysqli_fetch_assoc($result);
    return (int)($row['total'] ?? $fallback);
}

$pendingVerificationCount = admin_count($conn, "SELECT COUNT(*) total FROM achievements WHERE verification_status='pending'", 0);
$totalCompetitions = admin_count($conn, "SELECT COUNT(*) total FROM competitions", 0);
$activeCompetitions = admin_count($conn, "SELECT COUNT(*) total FROM competitions WHERE registration_deadline >= CURDATE() AND competition_date >= CURDATE()", 0);
$upcomingCompetitions = admin_count($conn, "SELECT COUNT(*) total FROM competitions WHERE competition_date > CURDATE()", 0);
$participantsTotal = admin_count($conn, "SELECT COUNT(*) total FROM competition_participants", 0);

$competitions = [];
$result = mysqli_query($conn, "SELECT c.*, COUNT(cp.id) participant_count
    FROM competitions c
    LEFT JOIN competition_participants cp ON cp.competition_id=c.id
    GROUP BY c.id
    ORDER BY c.created_at DESC
    LIMIT 10");
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) $competitions[] = $row;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Competitions - PrestasiIn</title>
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
                    <p class="breadcrumb">Dashboard <span>/</span> Competitions</p>
                    <h1>Competition Management</h1>
                    <p>Manage, monitor, and organize all academic competitions across campuses.</p>
                </div>
                <button class="btn btn-primary" type="button" onclick="document.getElementById('competition-modal').classList.add('show');"><?= icon_svg('plus'); ?> Add Competition</button>
            </div>

            <div class="stats-grid figma-stats">
                <article class="card stat-card accent-blue"><div class="icon-btn"><?= icon_svg('trophy'); ?></div><strong><?= number_format($totalCompetitions); ?></strong><span>Total Competitions</span></article>
                <article class="card stat-card accent-purple"><div class="icon-btn"><?= icon_svg('play-circle'); ?></div><strong><?= number_format($activeCompetitions); ?></strong><span>Active Now</span></article>
                <article class="card stat-card accent-yellow"><div class="icon-btn"><?= icon_svg('calendar'); ?></div><strong><?= number_format($upcomingCompetitions); ?></strong><span>Upcoming (Next 30 Days)</span></article>
                <article class="card stat-card accent-green"><div class="icon-btn"><?= icon_svg('users'); ?></div><strong><?= number_format($participantsTotal); ?></strong><span>Total Participants</span></article>
            </div>

            <section class="card table-card figma-table">
                <div class="table-toolbar filters">
                    <div class="search-box table-search"><?= icon_svg('search'); ?><input id="comp-search" type="search" placeholder="Search competitions..."></div>
                    <label>Status: <select id="comp-status"><option value="">All</option><option value="active">Active</option><option value="upcoming">Upcoming</option><option value="completed">Completed</option></select></label>
                    <label>Level: <select id="comp-level"><option value="">All Levels</option><option value="internal">Internal</option><option value="regional">Regional</option><option value="nasional">Nasional</option><option value="internasional">Internasional</option></select></label>
                    <a class="btn btn-outline push-right" href="../process/export_csv.php?type=competitions"><?= icon_svg('download'); ?> Export</a>
                </div>
                <table class="admin-table">
                    <thead>
                    <tr>
                        <th>Competition Name</th>
                        <th>Level</th>
                        <th>Organizer</th>
                        <th>Dates</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if ($competitions): foreach ($competitions as $index => $item): ?>
                        <?php
                        $today = date('Y-m-d');
                        $date = $item['competition_date'] ?? $today;
                        $deadline = $item['registration_deadline'] ?? $today;
                        $status = $date < $today ? 'completed' : ($deadline >= $today ? 'active' : 'upcoming');
                        ?>
                        <tr>
                            <td>
                                <div class="student-cell">
                                    <div class="square-icon accent-<?= ['blue','purple','green','cyan'][$index % 4]; ?>"><?= icon_svg(['grid','play-circle','rocket','trophy'][$index % 4]); ?></div>
                                    <div><strong><?= htmlspecialchars($item['title'] ?? '-'); ?></strong><span><?= htmlspecialchars($item['category'] ?? '-'); ?></span></div>
                                </div>
                            </td>
                            <td><span class="pill"><?= htmlspecialchars(ucfirst($item['level'] ?? '-')); ?></span></td>
                            <td><strong><?= htmlspecialchars($item['organizer'] ?? '-'); ?></strong><span><?= htmlspecialchars($item['registration_link'] ?? '-'); ?></span></td>
                            <td><?= $deadline ? htmlspecialchars(date('M d', strtotime($deadline))) : '-'; ?> - <?= $date ? htmlspecialchars(date('M d, Y', strtotime($date))) : '-'; ?><span><?= (int)($item['participant_count'] ?? 0); ?> peserta terdaftar</span></td>
                            <td><span class="badge <?= $status; ?>"><?= ucfirst($status); ?></span></td>
                            <td><button class="btn btn-table" type="button"
                                onclick="openCompDetail(<?= (int)($item['id'] ?? 0) ?>, '<?= htmlspecialchars(addslashes($item['title'] ?? ''), ENT_QUOTES); ?>', '<?= htmlspecialchars(addslashes($item['organizer'] ?? ''), ENT_QUOTES); ?>', '<?= htmlspecialchars(addslashes($item['category'] ?? ''), ENT_QUOTES); ?>', '<?= htmlspecialchars(addslashes(ucfirst($item['level'] ?? '')), ENT_QUOTES); ?>', '<?= htmlspecialchars(addslashes($status), ENT_QUOTES); ?>', <?= (int)($item['participant_count'] ?? 0) ?>, '<?= htmlspecialchars(addslashes($deadline ?? ''), ENT_QUOTES); ?>', '<?= htmlspecialchars(addslashes($date ?? ''), ENT_QUOTES); ?>')">View Details</button></td>
                        </tr>
                    <?php endforeach; else: ?>
                        <tr><td colspan="6">Belum ada data kompetisi di database.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
                <div class="table-footer">
                    <span>Showing 1 to <?= count($competitions); ?> of <?= number_format($totalCompetitions); ?> competitions</span>
                    <div class="pagination"><a href="#">‹</a><span class="active">1</span><span>2</span><span>3</span><i>...</i><span>12</span><a href="#">›</a></div>
                </div>
            </section>
        </section>
    </main>
</div>

<div class="modal-backdrop" id="competition-modal">
    <div class="modal-card">
        <div class="card-title"><h2>Add Competition</h2><button class="icon-btn" type="button" onclick="document.getElementById('competition-modal').classList.remove('show');"><?= icon_svg('logout'); ?></button></div>
        <form action="../process/create_competition.php" method="POST">
            <div class="form-grid">
                <label style="display: flex; flex-direction: column; gap: 4px;"><span>Competition Name</span><input type="text" name="title" required placeholder="Contoh: Gemastik XVI" style="padding: 8px; border: 1px solid #ddd; border-radius: 4px;"></label>
                <label style="display: flex; flex-direction: column; gap: 4px;"><span>Organizer</span><input type="text" name="organizer" required placeholder="Contoh: Puspresnas" style="padding: 8px; border: 1px solid #ddd; border-radius: 4px;"></label>
                <label style="display: flex; flex-direction: column; gap: 4px;"><span>Category</span><input type="text" name="category" required placeholder="Contoh: IT / Non-IT" style="padding: 8px; border: 1px solid #ddd; border-radius: 4px;"></label>
                <label style="display: flex; flex-direction: column; gap: 4px;"><span>Level</span>
                    <select name="level" required style="padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                        <option value="internal">Internal</option>
                        <option value="regional">Regional</option>
                        <option value="nasional">Nasional</option>
                        <option value="internasional">Internasional</option>
                    </select>
                </label>
                <label style="display: flex; flex-direction: column; gap: 4px;"><span>Registration Deadline</span><input type="date" name="registration_deadline" required style="padding: 8px; border: 1px solid #ddd; border-radius: 4px;"></label>
                <label style="display: flex; flex-direction: column; gap: 4px;"><span>Competition Date</span><input type="date" name="competition_date" required style="padding: 8px; border: 1px solid #ddd; border-radius: 4px;"></label>
            </div>
            <div style="margin-top: 20px; text-align: right;">
                <button class="btn btn-primary" type="submit">Save Competition</button>
            </div>
        </form>
    </div>
</div>
<!-- Competition Detail Modal -->
<div class="modal-backdrop" id="comp-detail-modal">
    <div class="modal-card" style="max-width:520px;">
        <div class="card-title">
            <h2 id="comp-detail-title">Competition Detail</h2>
            <button class="icon-btn" type="button" onclick="document.getElementById('comp-detail-modal').classList.remove('show');"><?= icon_svg('logout'); ?></button>
        </div>
        <div style="display:flex;flex-direction:column;gap:12px;padding-top:8px;">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                <div style="padding:12px;background:var(--surface);border-radius:8px;border:1px solid var(--line);">
                    <span style="font-size:11px;color:var(--ink-muted);font-weight:600;text-transform:uppercase;letter-spacing:.05em;">Organizer</span>
                    <p id="comp-detail-organizer" style="margin:4px 0 0;font-size:14px;font-weight:600;"></p>
                </div>
                <div style="padding:12px;background:var(--surface);border-radius:8px;border:1px solid var(--line);">
                    <span style="font-size:11px;color:var(--ink-muted);font-weight:600;text-transform:uppercase;letter-spacing:.05em;">Category</span>
                    <p id="comp-detail-category" style="margin:4px 0 0;font-size:14px;font-weight:600;"></p>
                </div>
                <div style="padding:12px;background:var(--surface);border-radius:8px;border:1px solid var(--line);">
                    <span style="font-size:11px;color:var(--ink-muted);font-weight:600;text-transform:uppercase;letter-spacing:.05em;">Level</span>
                    <p id="comp-detail-level" style="margin:4px 0 0;font-size:14px;font-weight:600;"></p>
                </div>
                <div style="padding:12px;background:var(--surface);border-radius:8px;border:1px solid var(--line);">
                    <span style="font-size:11px;color:var(--ink-muted);font-weight:600;text-transform:uppercase;letter-spacing:.05em;">Status</span>
                    <p id="comp-detail-status" style="margin:4px 0 0;font-size:14px;font-weight:600;"></p>
                </div>
                <div style="padding:12px;background:var(--surface);border-radius:8px;border:1px solid var(--line);">
                    <span style="font-size:11px;color:var(--ink-muted);font-weight:600;text-transform:uppercase;letter-spacing:.05em;">Registration Deadline</span>
                    <p id="comp-detail-deadline" style="margin:4px 0 0;font-size:14px;font-weight:600;"></p>
                </div>
                <div style="padding:12px;background:var(--surface);border-radius:8px;border:1px solid var(--line);">
                    <span style="font-size:11px;color:var(--ink-muted);font-weight:600;text-transform:uppercase;letter-spacing:.05em;">Competition Date</span>
                    <p id="comp-detail-date" style="margin:4px 0 0;font-size:14px;font-weight:600;"></p>
                </div>
            </div>
            <div style="padding:12px;background:#eff6ff;border-radius:8px;border:1px solid #bfdbfe;display:flex;align-items:center;gap:12px;">
                <strong style="font-size:22px;" id="comp-detail-participants">0</strong>
                <span style="font-size:13px;color:#1d4ed8;">Peserta terdaftar</span>
            </div>
        </div>
    </div>
</div>

<script src="../assets/js/admin.js"></script>
<script>
function openCompDetail(id, title, organizer, category, level, status, participants, deadline, date) {
    document.getElementById('comp-detail-title').textContent = title || 'Competition Detail';
    document.getElementById('comp-detail-organizer').textContent = organizer || '-';
    document.getElementById('comp-detail-category').textContent = category || '-';
    document.getElementById('comp-detail-level').textContent = level || '-';
    document.getElementById('comp-detail-status').textContent = status || '-';
    document.getElementById('comp-detail-deadline').textContent = deadline || '-';
    document.getElementById('comp-detail-date').textContent = date || '-';
    document.getElementById('comp-detail-participants').textContent = participants;
    document.getElementById('comp-detail-modal').classList.add('show');
}

// Close on backdrop click
document.getElementById('comp-detail-modal').addEventListener('click', function(e) {
    if (e.target === this) this.classList.remove('show');
});
document.getElementById('competition-modal').addEventListener('click', function(e) {
    if (e.target === this) this.classList.remove('show');
});

// Search & Filter
(function() {
    const search  = document.getElementById('comp-search');
    const statSel = document.getElementById('comp-status');
    const lvlSel  = document.getElementById('comp-level');
    const tbody   = document.querySelector('.admin-table tbody');
    const rows    = tbody ? Array.from(tbody.querySelectorAll('tr')) : [];

    function doFilter() {
        const q      = (search?.value || '').toLowerCase();
        const status = (statSel?.value || '').toLowerCase();
        const level  = (lvlSel?.value || '').toLowerCase();

        rows.forEach(row => {
            if (row.querySelectorAll('td').length < 2) return;
            const text   = row.innerText.toLowerCase();
            const badge  = (row.querySelector('.badge')?.textContent || '').toLowerCase().trim();
            const pill   = (row.querySelector('.pill')?.textContent || '').toLowerCase().trim();

            const ok = (!q || text.includes(q))
                    && (!status || badge === status)
                    && (!level || pill.includes(level));
            row.style.display = ok ? '' : 'none';
        });
    }

    search?.addEventListener('input', doFilter);
    statSel?.addEventListener('change', doFilter);
    lvlSel?.addEventListener('change', doFilter);
})();
</script>
</body>
</html>
