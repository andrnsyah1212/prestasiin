<?php
include '../config/auth_admin.php';
include '../config/koneksi.php';

$type = $_GET['type'] ?? '';

if ($type === 'achievements') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=achievements_export_' . date('Y-m-d') . '.csv');

    $output = fopen('php://output', 'w');
    fputcsv($output, ['ID', 'Nama Mahasiswa', 'NIM', 'Prodi', 'Judul Prestasi', 'Kompetisi', 'Level', 'Status Verifikasi', 'Poin', 'Tanggal Pengajuan']);

    $query = "
        SELECT a.id, u.name, u.nim, u.major, a.achievement_title, a.competition_name, a.level, a.verification_status, 
               COALESCE(SUM(ph.points), 0) as points, a.created_at
        FROM achievements a
        LEFT JOIN users u ON a.user_id = u.id
        LEFT JOIN point_histories ph ON ph.achievement_id = a.id
        GROUP BY a.id
        ORDER BY a.created_at DESC
    ";
    $result = mysqli_query($conn, $query);

    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            fputcsv($output, [
                $row['id'],
                $row['name'],
                $row['nim'],
                $row['major'],
                $row['achievement_title'],
                $row['competition_name'],
                $row['level'],
                $row['verification_status'],
                $row['points'],
                date('Y-m-d H:i:s', strtotime($row['created_at']))
            ]);
        }
    }
    fclose($output);
    exit;

} elseif ($type === 'competitions') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=competitions_export_' . date('Y-m-d') . '.csv');

    $output = fopen('php://output', 'w');
    fputcsv($output, ['ID', 'Nama Kompetisi', 'Kategori', 'Penyelenggara', 'Level', 'Batas Pendaftaran', 'Tanggal Kompetisi', 'Jumlah Peserta']);

    $query = "
        SELECT c.id, c.title, c.category, c.organizer, c.level, c.registration_deadline, c.competition_date, COUNT(cp.id) as participant_count
        FROM competitions c
        LEFT JOIN competition_participants cp ON cp.competition_id = c.id
        GROUP BY c.id
        ORDER BY c.created_at DESC
    ";
    $result = mysqli_query($conn, $query);

    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            fputcsv($output, [
                $row['id'],
                $row['title'],
                $row['category'],
                $row['organizer'],
                $row['level'],
                $row['registration_deadline'],
                $row['competition_date'],
                $row['participant_count']
            ]);
        }
    }
    fclose($output);
    exit;
}

// Redirect back if type is invalid
header('Location: ../admin/dashboard_admin.php');
exit;
