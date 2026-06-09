<?php
include "../config/auth_mahasiswa.php";
require_once "../config/koneksi.php";
require_once "../components/icons.php";

$user = $_SESSION['user'];
$userId = (int) ($user['id'] ?? 0);
$currentYear = (int) date('Y');

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function level_label(string $level): string
{
    return match (strtolower($level)) {
        'internal' => 'Internal',
        'regional' => 'Regional',
        'nasional' => 'Nasional',
        'internasional' => 'Internasional',
        default => $level ? ucfirst($level) : '-',
    };
}

$rawName = $user['name'] ?? 'Mahasiswa';
$nameParts = preg_split('/\s+/', trim($rawName));
$initials = '';
foreach ($nameParts as $part) {
    if ($part !== '') {
        $initials .= strtoupper(substr($part, 0, 1));
    }
    if (strlen($initials) >= 2) {
        break;
    }
}
$initials = $initials ?: 'M';

$summary = [
    'total' => 0,
    'approved' => 0,
    'pending' => 0,
    'rejected' => 0,
];

$summaryStmt = $conn->prepare("
    SELECT
        COUNT(*) AS total,
        COALESCE(SUM(verification_status = 'approved'), 0) AS approved,
        COALESCE(SUM(verification_status = 'pending'), 0) AS pending,
        COALESCE(SUM(verification_status = 'rejected'), 0) AS rejected
    FROM achievements
    WHERE user_id = ?
");
$summaryStmt->bind_param('i', $userId);
$summaryStmt->execute();
$summaryResult = $summaryStmt->get_result();
if ($row = $summaryResult->fetch_assoc()) {
    $summary = [
        'total' => (int) $row['total'],
        'approved' => (int) $row['approved'],
        'pending' => (int) $row['pending'],
        'rejected' => (int) $row['rejected'],
    ];
}
$summaryStmt->close();

$yearLabels = [];
$yearValues = [];
$yearStmt = $conn->prepare("
    SELECT year, COUNT(*) AS total
    FROM achievements
    WHERE user_id = ? AND year IS NOT NULL AND year <> ''
    GROUP BY year
    ORDER BY year ASC
");
$yearStmt->bind_param('i', $userId);
$yearStmt->execute();
$yearResult = $yearStmt->get_result();
while ($row = $yearResult->fetch_assoc()) {
    $yearLabels[] = (string) $row['year'];
    $yearValues[] = (int) $row['total'];
}
$yearStmt->close();

$levelLabels = ['Internal', 'Regional', 'Nasional', 'Internasional'];
$levelValuesMap = [
    'internal' => 0,
    'regional' => 0,
    'nasional' => 0,
    'internasional' => 0,
];
$levelStmt = $conn->prepare("
    SELECT LOWER(level) AS level_name, COUNT(*) AS total
    FROM achievements
    WHERE user_id = ? AND level IS NOT NULL AND level <> ''
    GROUP BY LOWER(level)
");
$levelStmt->bind_param('i', $userId);
$levelStmt->execute();
$levelResult = $levelStmt->get_result();
while ($row = $levelResult->fetch_assoc()) {
    $levelName = strtolower((string) $row['level_name']);
    if (array_key_exists($levelName, $levelValuesMap)) {
        $levelValuesMap[$levelName] = (int) $row['total'];
    }
}
$levelStmt->close();
$levelValues = array_values($levelValuesMap);

$statusLabels = ['Approved', 'Pending', 'Rejected'];
$statusValuesMap = [
    'approved' => $summary['approved'],
    'pending' => $summary['pending'],
    'rejected' => $summary['rejected'],
];
$statusValues = array_values($statusValuesMap);

$thisYearTotal = 0;
$thisYearStmt = $conn->prepare("
    SELECT COUNT(*) AS total
    FROM achievements
    WHERE user_id = ? AND year = ?
");
$thisYearStmt->bind_param('ii', $userId, $currentYear);
$thisYearStmt->execute();
$thisYearResult = $thisYearStmt->get_result();
if ($row = $thisYearResult->fetch_assoc()) {
    $thisYearTotal = (int) $row['total'];
}
$thisYearStmt->close();

$highestLevel = '-';
$levelRank = [
    'internal' => 1,
    'regional' => 2,
    'nasional' => 3,
    'internasional' => 4,
];
foreach ($levelValuesMap as $level => $count) {
    if ($count <= 0) {
        continue;
    }

    if ($highestLevel === '-' || $levelRank[$level] > $levelRank[strtolower($highestLevel)]) {
        $highestLevel = level_label($level);
    }
}

$successRate = $summary['total'] > 0
    ? round(($summary['approved'] / $summary['total']) * 100, 1)
    : 0;

$notifUnread = 0;
$notifStmt = $conn->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
if ($notifStmt) {
    $notifStmt->bind_param('i', $userId);
    $notifStmt->execute();
    $notifStmt->bind_result($notifUnread);
    $notifStmt->fetch();
    $notifStmt->close();
}

$chartYearLabels = $yearLabels ?: [(string) $currentYear];
$chartYearValues = $yearValues ?: [0];
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Achievement Analytics - PrestasiIn</title>
    <link rel="stylesheet" href="../assets/css/dashboard_mahasiswa.css">
    <link rel="stylesheet" href="../assets/css/achievements.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .analytics-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 22px;
            padding-top: 8px;
        }

        .analytics-header > div:first-child {
            flex: 1;
            min-width: 0;
        }

        .analytics-header h1 {
            margin: 0 0 6px;
            color: var(--ink);
            font-size: 26px;
            font-weight: 800;
            line-height: 1.2;
        }

        .analytics-header p {
            margin: 0;
            color: var(--muted);
            font-size: 13px;
            line-height: 1.5;
        }

        .analytics-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            flex-shrink: 0;
            align-items: flex-start;
        }

        .analytics-link {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 38px;
            border: 1.5px solid var(--line);
            border-radius: 10px;
            background: #fff;
            color: var(--blue);
            padding: 0 16px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 700;
        }

        .analytics-link:hover {
            border-color: var(--blue);
            background: var(--blue-soft);
        }

        .analytics-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 16px;
            margin-bottom: 22px;
        }

        .analytics-card {
            background: #fff;
            border: 1px solid #e0eaf6;
            border-radius: 16px;
            padding: 20px;
            box-shadow: 0 12px 30px rgba(31, 115, 201, .06);
        }

        .analytics-card-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 14px;
        }

        /* ═══ ICON BOX — absolute positioning, 100% presisi ═══ */
        .analytics-card-icon {
            width: 40px;
            height: 40px;
            min-width: 40px;
            min-height: 40px;
            border-radius: 12px;
            position: relative;  /* anchor untuk absolute child */
            display: block;
            background: #eff6ff;
            color: var(--blue);
            overflow: hidden;
            flex-shrink: 0;
            padding: 0;
            margin: 0;
            box-sizing: border-box;
        }

        /* Span wrapper dari icon_svg() — absolute center */
        .analytics-card-icon > *,
        .analytics-card-icon .icon-svg,
        .analytics-card-icon span {
            position: absolute !important;
            top: 50% !important;
            left: 50% !important;
            transform: translate(-50%, -50%) !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            width: 20px;
            height: 20px;
            padding: 0;
            margin: 0;
            line-height: 0;
            font-size: 0;
        }

        /* SVG itu sendiri */
        .analytics-card-icon svg,
        .analytics-card-icon .icon-svg svg {
            width: 20px !important;
            height: 20px !important;
            display: block;
            padding: 0;
            margin: 0;
            flex-shrink: 0;
        }

        /* ── Icon di tombol "Daftar Prestasi" ── */
        .analytics-link {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }
        .analytics-link > *,
        .analytics-link .icon-svg,
        .analytics-link span {
            display: inline-flex;
            align-items: center;
            flex-shrink: 0;
            line-height: 0;
        }
        .analytics-link svg {
            width: 16px !important;
            height: 16px !important;
            display: block;
            margin: 0;
            padding: 0;
        }

        .analytics-card small {
            color: #94a3b8;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: .7px;
            text-transform: uppercase;
        }

        .analytics-card strong {
            display: block;
            color: var(--ink);
            font-size: 28px;
            font-weight: 800;
            line-height: 1;
        }

        .analytics-card span {
            display: block;
            margin-top: 8px;
            color: var(--muted);
            font-size: 12px;
            line-height: 1.45;
        }

        .tone-green  .analytics-card-icon { background: #dcfce7; color: #15803d; }
        .tone-orange .analytics-card-icon { background: #fef3c7; color: #b45309; }
        .tone-red    .analytics-card-icon { background: #fee2e2; color: #b91c1c; }
        .tone-purple .analytics-card-icon { background: #ede9fe; color: #6d28d9; }

        .chart-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.35fr) minmax(320px, .65fr);
            gap: 18px;
            margin-top: 22px;
        }

        .chart-card {
            background: #fff;
            border: 1px solid #e0eaf6;
            border-radius: 16px;
            padding: 22px;
            min-height: 360px;
            box-shadow: 0 12px 30px rgba(31, 115, 201, .06);
        }

        .chart-card.compact {
            min-height: 300px;
        }

        .chart-title {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 18px;
        }

        .chart-title h2 {
            margin: 0 0 4px;
            color: var(--ink);
            font-size: 17px;
            font-weight: 800;
        }

        .chart-title p {
            margin: 0;
            color: var(--muted);
            font-size: 12px;
        }

        .chart-canvas-wrap {
            position: relative;
            height: 280px;
        }

        .chart-card.compact .chart-canvas-wrap {
            height: 220px;
        }

        .status-summary {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
            margin-top: 18px;
        }

        .status-box {
            border-radius: 12px;
            padding: 14px;
            border: 1px solid #e5edf7;
            background: #f8fafc;
        }

        .status-box strong {
            display: block;
            color: var(--ink);
            font-size: 20px;
            font-weight: 800;
        }

        .status-box span {
            color: var(--muted);
            font-size: 12px;
            font-weight: 700;
        }

        @media (max-width: 1180px) {
            .analytics-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .chart-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 720px) {
            .analytics-header {
                flex-direction: column;
            }

            .analytics-grid,
            .status-summary {
                grid-template-columns: 1fr;
            }

            .chart-card {
                padding: 18px;
            }

            .chart-canvas-wrap {
                height: 240px;
            }
        }
    </style>
</head>

<body>
    <div class="dashboard-shell">
        <aside class="sidebar">
            <a class="brand" href="dashboard_mahasiswa.php" aria-label="PrestasiIn dashboard">
                <?= icon_svg('trophy', 'brand-icon') ?>
                <span>PrestasiIn</span>
            </a>

            <a class="profile-card" href="profile.php" style="text-decoration:none;cursor:pointer;" title="Lihat Profil">
                <div class="avatar avatar-sm"><?= e($initials) ?></div>
                <div class="profile-info">
                    <h2><?= e($user['name'] ?? '') ?></h2>
                    <p>NRP <?= e($user['nim'] ?? '-') ?></p>
                    <?php if (!empty($user['major'])): ?>
                        <span><?= e($user['major']) ?></span>
                    <?php endif; ?>
                </div>
            </a>

            <nav class="menu" aria-label="Menu mahasiswa">
                <a class="menu-item" href="dashboard_mahasiswa.php">
                    <?= icon_svg('layout', 'menu-icon') ?> Dashboard
                </a>
                <a class="menu-item" href="competitions.php">
                    <?= icon_svg('trophy', 'menu-icon') ?> Competitions
                </a>
                <a class="menu-item" href="teams.php">
                    <?= icon_svg('users', 'menu-icon') ?> Teams
                </a>
                <a class="menu-item active" href="achievements.php">
                    <?= icon_svg('medal', 'menu-icon') ?> Achievements
                </a>
                <a class="menu-item" href="dosen_pembimbing.php">
                    <?= icon_svg('mentor', 'menu-icon') ?> Dosen Pembimbing
                </a>
            </nav>

            <div class="sidebar-footer">
                <a class="footer-link" href="help.php">
                    <?= icon_svg('help', 'footer-icon') ?> Help Center
                </a>
                <a class="footer-link logout" href="../process/logout.php">
                    <?= icon_svg('logout', 'footer-icon') ?> Logout
                </a>
                <small>&copy; 2025 PrestasiIn - Agra-Tech</small>
            </div>
        </aside>

        <main class="content">
            <header class="topbar">
                <h1>
                    <a href="dashboard_mahasiswa.php" class="breadcrumb-link">Mahasiswa</a>
                    <span class="breadcrumb-sep">/</span>
                    Achievement Analytics
                </h1>
                <div class="top-actions" aria-label="Aksi cepat">
                    <button class="icon-button" type="button" aria-label="Cari">
                        <?= icon_svg('search') ?>
                    </button>
                    <a class="icon-button<?= $notifUnread > 0 ? ' has-badge' : '' ?>" href="notifications.php" aria-label="Notifikasi">
                        <?= icon_svg('bell') ?>
                        <?php if ($notifUnread > 0): ?>
                            <span class="badge-dot"><?= $notifUnread > 9 ? '9+' : (int) $notifUnread ?></span>
                        <?php endif; ?>
                    </a>
                    <a class="icon-button" href="profile.php" aria-label="Pengaturan">
                        <?= icon_svg('settings') ?>
                    </a>
                    <a class="account-button" href="profile.php" aria-label="Akun">
                        <span class="avatar avatar-xs"><?= e($initials) ?></span>
                        <span class="chevron"></span>
                    </a>
                </div>
            </header>

            <div class="analytics-header">
                <div>
                    <h1>Achievement Analytics</h1>
                    <p>Ringkasan performa prestasi berdasarkan tahun, level kompetisi, dan status verifikasi.</p>
                </div>
                <div class="analytics-actions">
                    <a class="analytics-link" href="achievements.php">
                        <?= icon_svg('medal') ?>
                        Daftar Prestasi
                    </a>
                </div>
            </div>

            <section class="analytics-grid" aria-label="Top statistics">
                <article class="analytics-card">
                    <div class="analytics-card-top">
                        <small>Total Prestasi</small>
                        <span class="analytics-card-icon"><?= icon_svg('medal') ?></span>
                    </div>
                    <strong><?= (int) $summary['total'] ?></strong>
                    <span>Semua prestasi yang pernah kamu upload.</span>
                </article>

                <article class="analytics-card tone-green">
                    <div class="analytics-card-top">
                        <small>Tingkat Keberhasilan Verifikasi</small>
                        <span class="analytics-card-icon"><?= icon_svg('check') ?></span>
                    </div>
                    <strong><?= e($successRate) ?>%</strong>
                    <span><?= (int) $summary['approved'] ?> dari <?= (int) $summary['total'] ?> prestasi sudah approved.</span>
                </article>

                <article class="analytics-card tone-orange">
                    <div class="analytics-card-top">
                        <small>Prestasi Tahun Ini</small>
                        <span class="analytics-card-icon"><?= icon_svg('calendar') ?></span>
                    </div>
                    <strong><?= (int) $thisYearTotal ?></strong>
                    <span>Total prestasi pada tahun <?= $currentYear ?>.</span>
                </article>

                <article class="analytics-card tone-purple">
                    <div class="analytics-card-top">
                        <small>Prestasi Tertinggi</small>
                        <span class="analytics-card-icon"><?= icon_svg('trophy') ?></span>
                    </div>
                    <strong><?= e($highestLevel) ?></strong>
                    <span>Level kompetisi tertinggi dari data prestasi.</span>
                </article>
            </section>

            <section class="analytics-grid" aria-label="Status statistics">
                <article class="analytics-card">
                    <div class="analytics-card-top">
                        <small>Total Prestasi</small>
                        <span class="analytics-card-icon"><?= icon_svg('points') ?></span>
                    </div>
                    <strong><?= (int) $summary['total'] ?></strong>
                    <span>Jumlah seluruh data prestasi.</span>
                </article>

                <article class="analytics-card tone-green">
                    <div class="analytics-card-top">
                        <small>Prestasi Approved</small>
                        <span class="analytics-card-icon"><?= icon_svg('check') ?></span>
                    </div>
                    <strong><?= (int) $summary['approved'] ?></strong>
                    <span>Prestasi yang sudah terverifikasi.</span>
                </article>

                <article class="analytics-card tone-orange">
                    <div class="analytics-card-top">
                        <small>Prestasi Pending</small>
                        <span class="analytics-card-icon"><?= icon_svg('clock') ?></span>
                    </div>
                    <strong><?= (int) $summary['pending'] ?></strong>
                    <span>Prestasi yang masih menunggu verifikasi.</span>
                </article>

                <article class="analytics-card tone-red">
                    <div class="analytics-card-top">
                        <small>Prestasi Rejected</small>
                        <span class="analytics-card-icon"><?= icon_svg('shield') ?></span>
                    </div>
                    <strong><?= (int) $summary['rejected'] ?></strong>
                    <span>Prestasi yang ditolak saat verifikasi.</span>
                </article>
            </section>

            <section class="chart-grid" aria-label="Achievement charts">
                <article class="chart-card">
                    <div class="chart-title">
                        <div>
                            <h2>Prestasi per Tahun</h2>
                            <p>Distribusi jumlah prestasi berdasarkan kolom tahun.</p>
                        </div>
                    </div>
                    <div class="chart-canvas-wrap">
                        <canvas id="yearChart"></canvas>
                    </div>
                </article>

                <article class="chart-card compact">
                    <div class="chart-title">
                        <div>
                            <h2>Status Verifikasi</h2>
                            <p>Approved, pending, dan rejected.</p>
                        </div>
                    </div>
                    <div class="chart-canvas-wrap">
                        <canvas id="statusChart"></canvas>
                    </div>
                </article>
            </section>

            <section class="chart-card" style="margin-top:18px;">
                <div class="chart-title">
                    <div>
                        <h2>Prestasi per Level</h2>
                        <p>Internal, regional, nasional, dan internasional.</p>
                    </div>
                </div>
                <div class="chart-canvas-wrap">
                    <canvas id="levelChart"></canvas>
                </div>
                <div class="status-summary">
                    <?php foreach ($levelValuesMap as $level => $count): ?>
                        <div class="status-box">
                            <strong><?= (int) $count ?></strong>
                            <span><?= e(level_label($level)) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        </main>
    </div>

    <script>
        const chartFont = {
            family: 'Inter, system-ui, sans-serif'
        };

        Chart.defaults.font.family = chartFont.family;
        Chart.defaults.color = '#64748b';

        const yearLabels = <?= json_encode($chartYearLabels) ?>;
        const yearValues = <?= json_encode($chartYearValues) ?>;
        const levelLabels = <?= json_encode($levelLabels) ?>;
        const levelValues = <?= json_encode($levelValues) ?>;
        const statusLabels = <?= json_encode($statusLabels) ?>;
        const statusValues = <?= json_encode($statusValues) ?>;

        new Chart(document.getElementById('yearChart'), {
            type: 'bar',
            data: {
                labels: yearLabels,
                datasets: [{
                    label: 'Jumlah Prestasi',
                    data: yearValues,
                    backgroundColor: '#2563eb',
                    borderColor: '#1d4ed8',
                    borderWidth: 1,
                    borderRadius: 8,
                    maxBarThickness: 48
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { precision: 0 },
                        grid: { color: '#e8edf5' }
                    },
                    x: {
                        grid: { display: false }
                    }
                }
            }
        });

        new Chart(document.getElementById('levelChart'), {
            type: 'bar',
            data: {
                labels: levelLabels,
                datasets: [{
                    label: 'Jumlah Prestasi',
                    data: levelValues,
                    backgroundColor: ['#38bdf8', '#22c55e', '#f59e0b', '#8b5cf6'],
                    borderRadius: 8,
                    maxBarThickness: 56
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    x: {
                        beginAtZero: true,
                        ticks: { precision: 0 },
                        grid: { color: '#e8edf5' }
                    },
                    y: {
                        grid: { display: false }
                    }
                }
            }
        });

        new Chart(document.getElementById('statusChart'), {
            type: 'doughnut',
            data: {
                labels: statusLabels,
                datasets: [{
                    data: statusValues,
                    backgroundColor: ['#22c55e', '#f59e0b', '#ef4444'],
                    borderColor: '#ffffff',
                    borderWidth: 4,
                    hoverOffset: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '68%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            usePointStyle: true,
                            boxWidth: 8,
                            padding: 18
                        }
                    }
                }
            }
        });
    </script>
</body>

</html>
