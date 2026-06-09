<?php
include '../config/auth_admin.php';
include '../config/koneksi.php';

$activePage = 'campus';

function admin_count($conn, $sql, $fallback = 0)
{
    $result = mysqli_query($conn, $sql);
    if (!$result) return $fallback;
    $row = mysqli_fetch_assoc($result);
    return (int)($row['total'] ?? $fallback);
}

$pendingVerificationCount = admin_count($conn, "SELECT COUNT(*) total FROM achievements WHERE verification_status='pending'", 0);
$campusTotal = admin_count($conn, "SELECT COUNT(DISTINCT campus) total FROM users WHERE campus IS NOT NULL AND campus<>''", 0);
$unitTotal = admin_count($conn, "SELECT COUNT(DISTINCT major) total FROM users WHERE major IS NOT NULL AND major<>''", 0);
$picTotal = admin_count($conn, "SELECT COUNT(*) total FROM users WHERE role IN ('lecturer','admin')", 0);

$campuses = [];
$result = mysqli_query($conn, "SELECT
        COALESCE(NULLIF(s.campus, ''), 'Kampus Belum Diisi') campus,
        COUNT(s.id) total_students,
        SUM(s.status='active') active_students,
        MIN(s.major) major_sample,
        pic.name pic_name,
        pic.email pic_email
    FROM users s
    LEFT JOIN users pic ON pic.id = (
        SELECT p.id FROM users p
        WHERE p.role IN ('admin','lecturer')
          AND COALESCE(NULLIF(p.campus, ''), 'Kampus Belum Diisi') = COALESCE(NULLIF(s.campus, ''), 'Kampus Belum Diisi')
        ORDER BY FIELD(p.role, 'admin', 'lecturer'), p.id
        LIMIT 1
    )
    WHERE s.role='student'
    GROUP BY COALESCE(NULLIF(s.campus, ''), 'Kampus Belum Diisi'), pic.name, pic.email
    ORDER BY total_students DESC
    LIMIT 8");
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) $campuses[] = $row;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Campus - PrestasiIn</title>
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
                    <p class="breadcrumb">Dashboard <span>/</span> Campus Management</p>
                    <h1>Campus & Units</h1>
                    <p>Manage and organize all academic campuses, faculties, and operational units.</p>
                </div>
                <button class="btn btn-primary" type="button" onclick="document.getElementById('campus-modal').classList.add('show');"><?= icon_svg('plus'); ?> Add Campus/Unit</button>
            </div>

            <div class="stats-grid campus-stats">
                <article class="card stat-card accent-blue"><div class="icon-btn"><?= icon_svg('campus'); ?></div><strong><?= number_format($campusTotal); ?></strong><span>Total Campuses</span></article>
                <article class="card stat-card accent-purple"><div class="icon-btn"><?= icon_svg('grid'); ?></div><strong><?= number_format($unitTotal); ?></strong><span>Active Units/Faculties</span></article>
                <article class="card stat-card accent-green"><div class="icon-btn"><?= icon_svg('users'); ?></div><strong><?= number_format($picTotal); ?></strong><span>Total Admin PICs</span></article>
            </div>

            <section class="card table-card figma-table">
                <div class="table-toolbar filters">
                    <div class="search-box table-search"><?= icon_svg('search'); ?><input type="search" placeholder="Search campus..."></div>
                    <label>Status: <select><option value="all">All</option><option value="active">Active</option><option value="inactive">Inactive</option></select></label>
                    <label>Type: <select><option value="all types">All Types</option></select></label>
                    <a class="btn btn-outline push-right" href="../process/export_csv.php?type=users"><?= icon_svg('download'); ?> Export</a>
                </div>
                <table class="admin-table">
                    <thead>
                    <tr>
                        <th>Campus/Unit Name</th>
                        <th>Code</th>
                        <th>Address/Contact</th>
                        <th>Admin PIC</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if ($campuses): foreach ($campuses as $index => $campus): ?>
                        <?php
                        $status = ((int)($campus['active_students'] ?? 0) > 0) ? 'active' : 'inactive';
                        $code = 'CMP-' . strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', $campus['campus']), 0, 3)) . '-' . str_pad((string)($index + 1), 2, '0', STR_PAD_LEFT);
                        $pic = $campus['pic_name'] ?: '-';
                        $email = $campus['pic_email'] ?: '-';
                        ?>
                        <tr>
                            <td>
                                <div class="student-cell">
                                    <div class="square-icon accent-<?= ['blue','purple','slate'][$index % 3]; ?>"><?= icon_svg(['campus','mentor','file'][$index % 3]); ?></div>
                                    <div><strong><?= htmlspecialchars($campus['campus']); ?></strong><span><?= htmlspecialchars($campus['major_sample'] ?: 'Unit kampus'); ?></span></div>
                                </div>
                            </td>
                            <td><span class="pill"><?= htmlspecialchars($code); ?></span></td>
                            <td><strong><?= (int)$campus['total_students']; ?> mahasiswa</strong><span><?= (int)$campus['active_students']; ?> akun aktif</span></td>
                            <td>
                                <div class="student-cell compact-cell">
                                    <div class="avatar avatar-mini"><?= strtoupper(substr($pic, 0, 1)); ?></div>
                                    <div><strong><?= htmlspecialchars($pic); ?></strong><span><?= htmlspecialchars($email); ?></span></div>
                                </div>
                            </td>
                            <td><span class="badge <?= $status; ?>"><?= ucfirst($status); ?></span></td>
                            <td><button class="btn btn-table" type="button"
                                onclick="openCampusDetail('<?= htmlspecialchars(addslashes($campus['campus']), ENT_QUOTES); ?>', '<?= htmlspecialchars(addslashes($code), ENT_QUOTES); ?>', '<?= (int)$campus['total_students'] ?>', '<?= (int)$campus['active_students'] ?>', '<?= htmlspecialchars(addslashes($pic), ENT_QUOTES); ?>', '<?= htmlspecialchars(addslashes($email), ENT_QUOTES); ?>', '<?= $status ?>')">View</button></td>
                        </tr>
                    <?php endforeach; else: ?>
                        <tr><td colspan="6">Belum ada data kampus dari tabel users.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
                <div class="table-footer">
                    <span>Showing 1 to <?= count($campuses); ?> of 60 units</span>
                    <div class="pagination"><a href="#">‹</a><span class="active">1</span><span>2</span><span>3</span><i>...</i><span>6</span><a href="#">›</a></div>
                </div>
            </section>
        </section>
    </main>
</div>
<!-- Modal Add Campus/Unit -->
<div class="modal-backdrop" id="campus-modal">
    <div class="modal-card" style="max-width: 560px;">
        <div class="card-title">
            <h2>Add Campus / Unit</h2>
            <button class="icon-btn" type="button" onclick="document.getElementById('campus-modal').classList.remove('show');"><?= icon_svg('logout'); ?></button>
        </div>
        <form action="../process/create_campus.php" method="POST">
            <div class="form-grid" style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
                <label style="display:flex;flex-direction:column;gap:4px;grid-column:span 2;">
                    <span style="font-size:13px;font-weight:600;">Campus / Unit Name <span style="color:#ef4444">*</span></span>
                    <input type="text" name="campus_name" required placeholder="e.g. Kampus Utama Surabaya"
                        style="padding:9px 12px;border:1.5px solid #e5e9f0;border-radius:8px;font-family:inherit;font-size:14px;">
                </label>
                <label style="display:flex;flex-direction:column;gap:4px;">
                    <span style="font-size:13px;font-weight:600;">Code</span>
                    <input type="text" name="campus_code" placeholder="e.g. CMP-SBY-01"
                        style="padding:9px 12px;border:1.5px solid #e5e9f0;border-radius:8px;font-family:inherit;font-size:14px;">
                </label>
                <label style="display:flex;flex-direction:column;gap:4px;">
                    <span style="font-size:13px;font-weight:600;">Type</span>
                    <select name="campus_type" style="padding:9px 12px;border:1.5px solid #e5e9f0;border-radius:8px;font-family:inherit;font-size:14px;">
                        <option value="campus">Campus</option>
                        <option value="faculty">Faculty</option>
                        <option value="unit">Unit</option>
                        <option value="department">Department</option>
                    </select>
                </label>
                <label style="display:flex;flex-direction:column;gap:4px;grid-column:span 2;">
                    <span style="font-size:13px;font-weight:600;">Address</span>
                    <input type="text" name="campus_address" placeholder="e.g. Jl. Mayjend Sungkono No.1"
                        style="padding:9px 12px;border:1.5px solid #e5e9f0;border-radius:8px;font-family:inherit;font-size:14px;">
                </label>
                <label style="display:flex;flex-direction:column;gap:4px;">
                    <span style="font-size:13px;font-weight:600;">Admin PIC (User ID)</span>
                    <input type="number" name="pic_id" placeholder="User ID admin PIC"
                        style="padding:9px 12px;border:1.5px solid #e5e9f0;border-radius:8px;font-family:inherit;font-size:14px;">
                </label>
                <label style="display:flex;flex-direction:column;gap:4px;">
                    <span style="font-size:13px;font-weight:600;">Status</span>
                    <select name="status" style="padding:9px 12px;border:1.5px solid #e5e9f0;border-radius:8px;font-family:inherit;font-size:14px;">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </label>
            </div>
            <div style="margin-top:20px;display:flex;justify-content:flex-end;gap:10px;">
                <button type="button" class="btn btn-outline" onclick="document.getElementById('campus-modal').classList.remove('show');">Batal</button>
                <button type="submit" class="btn btn-primary">Save Campus</button>
            </div>
        </form>
    </div>
</div>

<!-- Campus Detail Modal -->
<div class="modal-backdrop" id="campus-detail-modal">
    <div class="modal-card" style="max-width:520px;">
        <div class="card-title">
            <h2 id="campus-detail-title">Campus Detail</h2>
            <button class="icon-btn" type="button" onclick="document.getElementById('campus-detail-modal').classList.remove('show');"><?= icon_svg('logout'); ?></button>
        </div>
        <div style="display:flex;flex-direction:column;gap:12px;padding-top:8px;">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                <div style="padding:12px;background:var(--surface);border-radius:8px;border:1px solid var(--line);">
                    <span style="font-size:11px;color:var(--ink-muted);font-weight:600;text-transform:uppercase;letter-spacing:.05em;">Code</span>
                    <p id="campus-detail-code" style="margin:4px 0 0;font-size:14px;font-weight:600;"></p>
                </div>
                <div style="padding:12px;background:var(--surface);border-radius:8px;border:1px solid var(--line);">
                    <span style="font-size:11px;color:var(--ink-muted);font-weight:600;text-transform:uppercase;letter-spacing:.05em;">Status</span>
                    <p id="campus-detail-status" style="margin:4px 0 0;font-size:14px;font-weight:600;"></p>
                </div>
                <div style="padding:12px;background:var(--surface);border-radius:8px;border:1px solid var(--line);grid-column:span 2;">
                    <span style="font-size:11px;color:var(--ink-muted);font-weight:600;text-transform:uppercase;letter-spacing:.05em;">Admin PIC</span>
                    <p id="campus-detail-pic" style="margin:4px 0 0;font-size:14px;font-weight:600;"></p>
                    <p id="campus-detail-email" style="margin:2px 0 0;font-size:12px;color:var(--ink-muted);"></p>
                </div>
            </div>
            <div style="padding:12px;background:#eff6ff;border-radius:8px;border:1px solid #bfdbfe;display:flex;align-items:center;gap:12px;">
                <strong style="font-size:22px;" id="campus-detail-students">0</strong>
                <span style="font-size:13px;color:#1d4ed8;">Mahasiswa ( <span id="campus-detail-active">0</span> aktif )</span>
            </div>
        </div>
    </div>
</div>

<script src="../assets/js/admin.js"></script>
<script>
function openCampusDetail(name, code, students, activeStudents, pic, email, status) {
    document.getElementById('campus-detail-title').textContent = name || 'Campus Detail';
    document.getElementById('campus-detail-code').textContent = code || '-';
    document.getElementById('campus-detail-status').textContent = status || '-';
    document.getElementById('campus-detail-pic').textContent = pic || '-';
    document.getElementById('campus-detail-email').textContent = email || '-';
    document.getElementById('campus-detail-students').textContent = students || '0';
    document.getElementById('campus-detail-active').textContent = activeStudents || '0';
    document.getElementById('campus-detail-modal').classList.add('show');
}

document.getElementById('campus-detail-modal').addEventListener('click', function(e) {
    if (e.target === this) this.classList.remove('show');
});

// --- Search & Filter Table ---
(function() {
    const searchInput = document.querySelector('.table-search input[type="search"]');
    const statusSelect = document.querySelectorAll('.filters select')[0];
    const typeSelect   = document.querySelectorAll('.filters select')[1];
    const tbody = document.querySelector('.admin-table tbody');
    const rows  = tbody ? Array.from(tbody.querySelectorAll('tr')) : [];

    function filterTable() {
        const q       = (searchInput?.value || '').toLowerCase().trim();
        const status  = (statusSelect?.value || 'all').toLowerCase();
        const type    = (typeSelect?.value || 'all types').toLowerCase();

        rows.forEach(row => {
            const text       = row.innerText.toLowerCase();
            const badgeEl    = row.querySelector('.badge');
            const badgeText  = (badgeEl?.textContent || '').toLowerCase();

            const matchSearch = !q || text.includes(q);
            const matchStatus = status === 'all' || badgeText === status;
            const matchType   = type === 'all types' || text.includes(type);

            row.style.display = (matchSearch && matchStatus && matchType) ? '' : 'none';
        });
    }

    searchInput?.addEventListener('input', filterTable);
    statusSelect?.addEventListener('change', filterTable);
    typeSelect?.addEventListener('change', filterTable);
})();

// Close modal on backdrop click
document.getElementById('campus-modal').addEventListener('click', function(e) {
    if (e.target === this) this.classList.remove('show');
});
</script>
</body>
</html>
