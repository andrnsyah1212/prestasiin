<?php
include '../config/auth_dosen.php';
require_once '../config/koneksi.php';

header('Content-Type: application/json');

$dosenId = (int)($_SESSION['user']['id'] ?? 0);
$q = trim($_GET['q'] ?? '');

if ($dosenId <= 0 || strlen($q) < 2) {
    echo json_encode(['mahasiswa' => [], 'tim' => [], 'kompetisi' => []]);
    exit;
}

$search = '%' . mysqli_real_escape_string($conn, $q) . '%';

// 1. Cari mahasiswa yang tergabung dalam tim bimbingan dosen ini
$mahasiswaQuery = "
    SELECT DISTINCT u.id, u.name, u.major, u.nim
    FROM users u
    JOIN team_members tm ON tm.user_id = u.id
    JOIN team_supervisors ts ON ts.team_id = tm.team_id
    WHERE ts.lecturer_id = $dosenId
      AND u.role = 'student'
      AND (u.name LIKE '$search' OR u.major LIKE '$search' OR u.nim LIKE '$search')
    ORDER BY u.name ASC
    LIMIT 5
";
$mResult = mysqli_query($conn, $mahasiswaQuery);
$mahasiswa = [];
if ($mResult) {
    while ($row = mysqli_fetch_assoc($mResult)) {
        $mahasiswa[] = $row;
    }
}

// 2. Cari tim yang dibimbing dosen ini
$timQuery = "
    SELECT DISTINCT t.id, t.team_name, c.title as competition_name
    FROM teams t
    JOIN team_supervisors ts ON ts.team_id = t.id
    LEFT JOIN competitions c ON c.id = t.competition_id
    WHERE ts.lecturer_id = $dosenId
      AND (t.team_name LIKE '$search' OR c.title LIKE '$search')
    ORDER BY t.team_name ASC
    LIMIT 5
";
$tResult = mysqli_query($conn, $timQuery);
$tim = [];
if ($tResult) {
    while ($row = mysqli_fetch_assoc($tResult)) {
        $tim[] = $row;
    }
}

// 3. Cari kompetisi yang ada di DB (global)
$kompetisiQuery = "
    SELECT id, title, category
    FROM competitions
    WHERE title LIKE '$search' OR category LIKE '$search'
    ORDER BY title ASC
    LIMIT 5
";
$kResult = mysqli_query($conn, $kompetisiQuery);
$kompetisi = [];
if ($kResult) {
    while ($row = mysqli_fetch_assoc($kResult)) {
        $kompetisi[] = $row;
    }
}

echo json_encode([
    'mahasiswa' => $mahasiswa,
    'tim'       => $tim,
    'kompetisi' => $kompetisi,
]);
?>
