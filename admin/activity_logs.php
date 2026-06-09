<?php
include '../config/auth_admin.php';
include '../config/koneksi.php';

$activePage = 'dashboard'; // Keep dashboard active since it's likely a sub-page

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Total count for pagination
$countResult = mysqli_query($conn, "SELECT COUNT(*) as total FROM admin_logs");
$countRow = mysqli_fetch_assoc($countResult);
$totalLogs = (int)$countRow['total'];
$totalPages = ceil($totalLogs / $limit);

$logs = [];
$query = "
    SELECT l.*, u.name as admin_name 
    FROM admin_logs l 
    LEFT JOIN users u ON l.admin_id = u.id 
    ORDER BY l.created_at DESC 
    LIMIT $limit OFFSET $offset
";
$result = mysqli_query($conn, $query);
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $logs[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Activity Logs - PrestasiIn</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <style>
        .log-table th { background: var(--surface); color: var(--ink); font-weight: 600; padding: 12px 16px; text-align: left; border-bottom: 1px solid var(--line); }
        .log-table td { padding: 12px 16px; border-bottom: 1px solid var(--line-soft); font-size: 14px; }
        .log-table tr:hover td { background: #f9fbfd; }
    </style>
</head>
<body>
<div class="admin-shell">
    <?php include '../components/sidebar_admin.php'; ?>
    <main class="admin-main">
        <?php include '../components/navbar_admin.php'; ?>
        <section class="content content-wide">
            <div class="page-heading">
                <div>
                    <p class="breadcrumb">Dashboard <span>/</span> Activity Logs</p>
                    <h1>System Activity Logs</h1>
                    <p>Track all administrative actions and system events.</p>
                </div>
            </div>

            <section class="card table-card">
                <table class="admin-table log-table" style="width: 100%; border-collapse: collapse;">
                    <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Admin</th>
                        <th>Aktivitas</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if ($logs): foreach ($logs as $log): ?>
                        <tr>
                            <td style="white-space: nowrap;"><?= htmlspecialchars(date('d M Y, H:i:s', strtotime($log['created_at']))); ?></td>
                            <td><strong><?= htmlspecialchars($log['admin_name'] ?? 'System/Unknown'); ?></strong></td>
                            <td><?= htmlspecialchars($log['activity']); ?></td>
                        </tr>
                    <?php endforeach; else: ?>
                        <tr><td colspan="3" style="text-align: center; padding: 20px;">Belum ada log aktivitas.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
                <?php if ($totalPages > 1): ?>
                <div class="table-footer">
                    <span>Showing <?= count($logs) ?> logs on page <?= $page ?> of <?= $totalPages ?></span>
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="?page=<?= $page - 1 ?>">‹ Prev</a>
                        <?php endif; ?>
                        <span class="active"><?= $page ?></span>
                        <?php if ($page < $totalPages): ?>
                            <a href="?page=<?= $page + 1 ?>">Next ›</a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
            </section>
        </section>
    </main>
</div>
<script src="../assets/js/admin.js"></script>
</body>
</html>
