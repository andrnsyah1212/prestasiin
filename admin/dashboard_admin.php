<?php
include '../config/auth_admin.php';
include '../config/koneksi.php';

$activePage = 'dashboard';

function admin_count($conn, $sql, $fallback = 0)
{
    $result = mysqli_query($conn, $sql);
    if (!$result) return $fallback;
    $row = mysqli_fetch_assoc($result);
    return (int)($row['total'] ?? $fallback);
}

$totalStudents      = admin_count($conn, "SELECT COUNT(*) total FROM users WHERE role='student'", 0);
$pendingAccounts    = admin_count($conn, "SELECT COUNT(*) total FROM users WHERE role='student' AND status='pending'", 0);
$pendingAchievements= admin_count($conn, "SELECT COUNT(*) total FROM achievements WHERE verification_status='pending'", 0);
$totalCompetitions  = admin_count($conn, "SELECT COUNT(*) total FROM competitions", 0);
$campusTotal        = admin_count($conn, "SELECT COUNT(DISTINCT campus) total FROM users WHERE campus IS NOT NULL AND campus<>''", 0);
$approvedAchievements = admin_count($conn, "SELECT COUNT(*) total FROM achievements WHERE verification_status='approved'", 0);
$reviewedThisWeek   = admin_count($conn, "SELECT COUNT(*) total FROM achievements WHERE verified_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)", 0);
$pendingVerificationCount = $pendingAccounts + $pendingAchievements;

$admin       = $_SESSION['user'];
$adminName   = htmlspecialchars($admin['name'] ?? 'Admin', ENT_QUOTES, 'UTF-8');
$adminInitials = strtoupper(substr($admin['name'] ?? 'A', 0, 2));

// Chart data — 7 days verified achievements
$chartData = array_fill(0, 7, 0);
$chartLabels = [];
for ($i = 6; $i >= 0; $i--) {
    $chartLabels[] = date('M d', strtotime("-$i days"));
}
$chartResult = mysqli_query($conn, "
    SELECT DATE(verified_at) as vdate, COUNT(*) as cnt
    FROM achievements
    WHERE verified_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
    AND verification_status IN ('approved','rejected')
    GROUP BY DATE(verified_at)
");
if ($chartResult) {
    while ($row = mysqli_fetch_assoc($chartResult)) {
        $daysAgo = (int)((strtotime(date('Y-m-d')) - strtotime($row['vdate'])) / 86400);
        if ($daysAgo >= 0 && $daysAgo < 7) $chartData[6 - $daysAgo] = (int)$row['cnt'];
    }
}
$maxChart = max(max($chartData), 1);

// Top performers
$topPerformers = [];
$perfResult = mysqli_query($conn, "
    SELECT u.name, u.major, COUNT(a.id) pts
    FROM achievements a
    JOIN users u ON u.id = a.user_id
    WHERE a.verification_status = 'approved'
    GROUP BY a.user_id, u.name, u.major
    ORDER BY pts DESC
    LIMIT 3
");
if ($perfResult) {
    while ($row = mysqli_fetch_assoc($perfResult)) $topPerformers[] = $row;
}

// Recent activity (latest achievement submissions)
$recentActivity = [];
$recentResult = mysqli_query($conn, "
    SELECT u.name student_name, u.nim, a.competition_name, a.achievement_title, a.level, a.created_at, a.verification_status, a.id
    FROM achievements a
    JOIN users u ON u.id = a.user_id
    ORDER BY a.created_at DESC
    LIMIT 5
");
if ($recentResult) {
    while ($row = mysqli_fetch_assoc($recentResult)) $recentActivity[] = $row;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - PrestasiIn</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <style>
        /* ── Overview Dashboard Styles ── */
        .overview-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 24px;
        }
        .overview-header h1 { margin: 0 0 4px; font-size: 24px; }
        .overview-header p  { margin: 0; color: var(--muted); font-size: 13px; }

        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0,1fr));
            gap: 18px;
            margin-bottom: 24px;
        }
        .kpi-card {
            padding: 20px 22px;
            border: 1px solid var(--line);
            border-radius: var(--radius);
            background: var(--surface);
            box-shadow: var(--shadow);
        }
        .kpi-card-label { font-size: 12px; color: var(--muted); font-weight: 600; margin-bottom: 10px; }
        .kpi-card-value { font-size: 30px; font-weight: 800; line-height: 1; color: #1e293b; }
        .kpi-badge {
            display: inline-flex;
            align-items: center;
            gap: 3px;
            padding: 2px 8px;
            border-radius: 99px;
            font-size: 11px;
            font-weight: 700;
            margin-bottom: 8px;
        }
        .kpi-badge.up   { background: #dcfce7; color: #16a34a; }
        .kpi-badge.down { background: #fee2e2; color: #dc2626; }
        .kpi-badge.neutral { background: #f1f5f9; color: #64748b; }

        .overview-body {
            display: grid;
            grid-template-columns: minmax(0,1.6fr) 320px;
            gap: 20px;
            margin-bottom: 24px;
        }

        .chart-card { padding: 22px; border: 1px solid var(--line); border-radius: var(--radius); background: #fff; box-shadow: var(--shadow); }
        .chart-card-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 6px; }
        .chart-card-header h2 { margin: 0; font-size: 16px; }
        .chart-card-header p { margin: 0; font-size: 12px; color: var(--muted); }

        .bar-chart-wrap {
            margin-top: 18px;
            display: flex;
            align-items: flex-end;
            gap: 6px;
            height: 120px;
        }
        .bar-col {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 4px;
            height: 100%;
            justify-content: flex-end;
        }
        .bar-fill {
            width: 100%;
            border-radius: 4px 4px 0 0;
            background: linear-gradient(180deg, #6472ff 0%, #a5b4fc 100%);
            min-height: 6px;
            transition: height .3s ease;
        }
        .bar-label { font-size: 9px; color: var(--muted); font-weight: 600; }
        .chart-legend { display: flex; gap: 16px; margin-top: 12px; }
        .chart-legend span { display: flex; align-items: center; gap: 6px; font-size: 11px; color: #64748b; }
        .chart-legend span::before { content:''; width: 10px; height: 10px; border-radius: 50%; background: linear-gradient(135deg,#6472ff,#a5b4fc); }

        .top-card { padding: 20px; border: 1px solid var(--line); border-radius: var(--radius); background: #fff; box-shadow: var(--shadow); }
        .top-card-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px; }
        .top-card-header h2 { margin: 0; font-size: 16px; }
        .top-card-header a { font-size: 12px; color: var(--blue); font-weight: 600; }

        .top-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 0;
            border-bottom: 1px solid var(--line-soft);
        }
        .top-item:last-child { border-bottom: 0; }
        .top-item-avatar {
            width: 40px; height: 40px; border-radius: 50%;
            background: linear-gradient(135deg, #6472ff, #a78bfa);
            color: #fff; font-weight: 800; font-size: 14px;
            display: grid; place-items: center; flex: 0 0 auto;
        }
        .top-item-name { font-size: 13px; font-weight: 700; color: #1e293b; }
        .top-item-sub  { font-size: 11px; color: var(--muted); }
        .top-item-pts  { margin-left: auto; font-size: 14px; font-weight: 800; color: #6472ff; white-space: nowrap; }

        .activity-card { padding: 0; border: 1px solid var(--line); border-radius: var(--radius); background: #fff; box-shadow: var(--shadow); overflow: hidden; }
        .activity-card-header {
            display: flex; align-items: center; justify-content: space-between;
            padding: 20px 22px 14px;
        }
        .activity-card-header h2 { margin: 0; font-size: 16px; }
        .activity-card-header p  { margin: 0; font-size: 12px; color: var(--muted); }

        .activity-table-wrap { overflow-x: auto; }
        .activity-table { width: 100%; border-collapse: collapse; }
        .activity-table th {
            padding: 10px 18px;
            background: #f8fbff;
            font-size: 10px; font-weight: 900;
            text-transform: uppercase; letter-spacing: .04em;
            color: #6b7890; text-align: left;
            border-bottom: 1px solid var(--line-soft);
        }
        .activity-table td {
            padding: 13px 18px;
            border-bottom: 1px solid var(--line-soft);
            font-size: 12px; vertical-align: middle;
        }
        .activity-table tr:last-child td { border-bottom: 0; }
        .activity-table tr:hover td { background: #fbfdff; }
        .act-name  { font-weight: 700; color: #1e293b; display: block; }
        .act-sub   { font-size: 11px; color: var(--muted); }
        .act-action a { font-size: 12px; font-weight: 700; color: var(--blue); }
        .act-action span { font-size: 12px; color: var(--muted); }
    </style>
</head>
<body>
<div class="admin-shell">
    <?php include '../components/sidebar_admin.php'; ?>
    <main class="admin-main">
        <?php include '../components/navbar_admin.php'; ?>
        <section class="content content-wide">

            <!-- Header -->
            <div class="overview-header">
                <div>
                    <h1>Overview Dashboard</h1>
                    <p>Welcome back, here's what's happening today.</p>
                </div>
                <a class="btn btn-primary" href="competitions.php"><?= icon_svg('plus'); ?> New Competition</a>
            </div>

            <!-- KPI Cards -->
            <div class="kpi-grid">
                <div class="kpi-card">
                    <div style="display:flex; align-items:center; gap:10px; margin-bottom:10px;">
                        <div class="square-icon accent-purple" style="width:38px;height:38px;border-radius:10px;"><?= icon_svg('trophy'); ?></div>
                        <span class="kpi-badge up">▲ +12.5%</span>
                    </div>
                    <div class="kpi-card-value"><?= number_format($approvedAchievements); ?></div>
                    <div class="kpi-card-label" style="margin-top:6px;">Total Achievements</div>
                </div>
                <div class="kpi-card">
                    <div style="display:flex; align-items:center; gap:10px; margin-bottom:10px;">
                        <div class="square-icon" style="width:38px;height:38px;border-radius:10px;background:#fef3c7;color:#d97706;"><?= icon_svg('calendar'); ?></div>
                        <span class="kpi-badge down">▼ -2.4%</span>
                    </div>
                    <div class="kpi-card-value"><?= number_format($pendingVerificationCount); ?></div>
                    <div class="kpi-card-label" style="margin-top:6px;">Pending Verifications</div>
                </div>
                <div class="kpi-card">
                    <div style="display:flex; align-items:center; gap:10px; margin-bottom:10px;">
                        <div class="square-icon accent-green" style="width:38px;height:38px;border-radius:10px;"><?= icon_svg('play-circle'); ?></div>
                        <span class="kpi-badge up">▲ +8.1%</span>
                    </div>
                    <div class="kpi-card-value"><?= number_format($totalCompetitions); ?></div>
                    <div class="kpi-card-label" style="margin-top:6px;">Active Competitions</div>
                </div>
                <div class="kpi-card">
                    <div style="display:flex; align-items:center; gap:10px; margin-bottom:10px;">
                        <div class="square-icon" style="width:38px;height:38px;border-radius:10px;background:#ede9fe;color:#7c3aed;"><?= icon_svg('campus'); ?></div>
                        <span class="kpi-badge neutral">— 0.0%</span>
                    </div>
                    <div class="kpi-card-value"><?= number_format($campusTotal); ?></div>
                    <div class="kpi-card-label" style="margin-top:6px;">Registered Campuses</div>
                </div>
            </div>

            <!-- Chart + Top Performers -->
            <div class="overview-body">
                <!-- Bar Chart -->
                <div class="chart-card">
                    <div class="chart-card-header">
                        <div>
                            <h2>Achievement Submissions</h2>
                            <p>Daily trend of verification activity over 7 days</p>
                        </div>
                        <div style="display:flex;gap:8px;">
                            <button class="btn btn-outline" style="min-height:30px;font-size:11px;" onclick="setChartView('line')" id="btn-line">Line</button>
                            <button class="btn btn-primary" style="min-height:30px;font-size:11px;" onclick="setChartView('bar')" id="btn-bar">Bar</button>
                        </div>
                    </div>
                    <div class="bar-chart-wrap" id="bar-chart">
                        <?php foreach ($chartData as $i => $val):
                            $pct = max(round(($val / $maxChart) * 100), 6);
                        ?>
                        <div class="bar-col">
                            <div class="bar-fill" style="height:<?= $pct ?>%;" title="<?= $val ?> reviews"></div>
                            <div class="bar-label"><?= date('d/m', strtotime("-" . (6 - $i) . " days")); ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="chart-legend">
                        <span>Submissions</span>
                        <span style="color:#10b981;">Verified</span>
                    </div>
                </div>

                <!-- Top Performers -->
                <div class="top-card">
                    <div class="top-card-header">
                        <h2>Top Performers</h2>
                        <a href="achievements.php">View All</a>
                    </div>
                    <?php if ($topPerformers): foreach ($topPerformers as $perf): ?>
                    <div class="top-item">
                        <div class="top-item-avatar"><?= strtoupper(substr($perf['name'], 0, 2)); ?></div>
                        <div>
                            <div class="top-item-name"><?= htmlspecialchars($perf['name']); ?></div>
                            <div class="top-item-sub"><?= htmlspecialchars($perf['major'] ?: '-'); ?></div>
                        </div>
                        <div class="top-item-pts"><?= (int)$perf['pts']; ?> pts</div>
                    </div>
                    <?php endforeach; else: ?>
                    <div style="padding:24px 0; text-align:center; color:var(--muted); font-size:13px;">Belum ada data prestasi.</div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Recent Activity Table -->
            <div class="activity-card">
                <div class="activity-card-header">
                    <div>
                        <h2>Recent Activity</h2>
                        <p>Latest achievement submissions requiring verification.</p>
                    </div>
                    <div style="display:flex;align-items:center;gap:10px;">
                        <div class="search-box" style="width:200px;height:34px;">
                            <?= icon_svg('search'); ?>
                            <input type="search" id="act-search" placeholder="Search records...">
                        </div>
                        <button class="icon-btn" type="button" title="Filter"><?= icon_svg('grid'); ?></button>
                    </div>
                </div>
                <div class="activity-table-wrap">
                    <table class="activity-table">
                        <thead>
                            <tr>
                                <th>Student Name</th>
                                <th>Competition</th>
                                <th>Category</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody id="act-body">
                        <?php if ($recentActivity): foreach ($recentActivity as $act):
                            $statusClass = match($act['verification_status']) {
                                'pending'  => 'pending',
                                'approved' => 'approved',
                                'rejected' => 'rejected',
                                default    => 'pending'
                            };
                        ?>
                        <tr>
                            <td>
                                <div class="student-cell">
                                    <div class="avatar avatar-mini"><?= strtoupper(substr($act['student_name'], 0, 2)); ?></div>
                                    <div>
                                        <span class="act-name"><?= htmlspecialchars($act['student_name']); ?></span>
                                        <span class="act-sub">ID: <?= htmlspecialchars($act['nim'] ?? '-'); ?></span>
                                    </div>
                                </div>
                            </td>
                            <td><?= htmlspecialchars($act['competition_name'] ?? '-'); ?></td>
                            <td><?= htmlspecialchars($act['achievement_title'] ?? $act['competition_name'] ?? '-'); ?></td>
                            <td><?= htmlspecialchars(date('M d, Y', strtotime($act['created_at']))); ?></td>
                            <td><span class="badge <?= $statusClass; ?>"><?= ucfirst($act['verification_status']); ?></span></td>
                            <td class="act-action">
                                <?php if ($act['verification_status'] === 'pending'): ?>
                                <a href="verification.php">Review</a>
                                <?php else: ?>
                                <span>Details</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; else: ?>
                        <tr><td colspan="6" style="text-align:center;padding:32px;color:var(--muted);">Belum ada data aktivitas terbaru.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </section>
    </main>
</div>

<script src="../assets/js/admin.js"></script>
<script>
// Search recent activity table
document.getElementById('act-search')?.addEventListener('input', function() {
    const q = this.value.toLowerCase();
    document.querySelectorAll('#act-body tr').forEach(function(row) {
        row.style.display = row.innerText.toLowerCase().includes(q) ? '' : 'none';
    });
});

// Chart view toggle (visual only — bars already rendered)
function setChartView(type) {
    document.getElementById('btn-bar').className = type === 'bar' ? 'btn btn-primary' : 'btn btn-outline';
    document.getElementById('btn-line').className = type === 'line' ? 'btn btn-primary' : 'btn btn-outline';
    // bars are always shown; line-style is a cosmetic difference for now
}
document.getElementById('btn-bar').style.minHeight = '30px';
document.getElementById('btn-bar').style.fontSize  = '11px';
document.getElementById('btn-line').style.minHeight = '30px';
document.getElementById('btn-line').style.fontSize  = '11px';
</script>
</body>
</html>
