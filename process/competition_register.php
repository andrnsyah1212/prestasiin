<?php
// ══════════════════════════════════════════════════════════════════
//  process/competition_register.php  –  PrestasiIn  ·  Agra-Tech
//
//  Mendaftarkan mahasiswa ke sebuah kompetisi.
//
//  Flow:
//    POST  competition_id  →  validasi  →  INSERT competition_participants
//                          →  INSERT notifications (konfirmasi ke mahasiswa)
//                          →  redirect competitions.php?status=...&msg=...
//
//  Tabel yang digunakan (READ + WRITE):
//    competitions          (READ  – cek keberadaan & deadline)
//    competition_participants (READ  – cek duplikat | WRITE – insert)
//    notifications         (WRITE – kirim konfirmasi ke mahasiswa)
//
//  Tidak ada perubahan schema. Semua query pakai prepared statement.
// ══════════════════════════════════════════════════════════════════
session_start();
require_once '../config/koneksi.php';

// ── Helper: redirect dengan toast ke competitions.php ────────────
function redirectBack(string $status, string $msg, string $tab = 'semua'): never
{
    $qs = http_build_query([
        'tab'    => $tab,
        'status' => $status,
        'msg'    => $msg,
    ]);
    header("Location: ../mahasiswa/competitions.php?{$qs}");
    exit;
}

// ── 1. Auth guard ────────────────────────────────────────────────
if (!isset($_SESSION['user'])) {
    header('Location: ../login.php');
    exit;
}
if ($_SESSION['user']['role'] !== 'student') {
    header('Location: ../login.php');
    exit;
}

// ── 2. Hanya terima POST ─────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectBack('error', 'Permintaan tidak valid.');
}

$user    = $_SESSION['user'];
$user_id = (int) $user['id'];

// ── 3. Validasi input ────────────────────────────────────────────
$competition_id = (int) ($_POST['competition_id'] ?? 0);

if ($competition_id <= 0) {
    redirectBack('error', 'Kompetisi tidak valid.');
}

// ── 4. Ambil data kompetisi dari DB ──────────────────────────────
$compStmt = $conn->prepare("
    SELECT id, title, registration_deadline
    FROM competitions
    WHERE id = ?
    LIMIT 1
");
$compStmt->bind_param('i', $competition_id);
$compStmt->execute();
$comp = $compStmt->get_result()->fetch_assoc();
$compStmt->close();

if (!$comp) {
    redirectBack('error', 'Kompetisi tidak ditemukan.');
}

// ── 5. Cek deadline pendaftaran ───────────────────────────────────
// Hanya cek jika kolom registration_deadline terisi (tidak NULL / kosong)
if (!empty($comp['registration_deadline'])) {
    $deadline = strtotime($comp['registration_deadline']);
    if ($deadline !== false && $deadline < strtotime('today')) {
        $tglDeadline = date('d M Y', $deadline);
        redirectBack('error',
            'Pendaftaran kompetisi "' . $comp['title'] . '" telah ditutup pada ' . $tglDeadline . '.');
    }
}

// ── 6. Cek duplikasi – mahasiswa sudah terdaftar? ─────────────────
$dupStmt = $conn->prepare("
    SELECT id, status
    FROM competition_participants
    WHERE user_id = ? AND competition_id = ?
    LIMIT 1
");
$dupStmt->bind_param('ii', $user_id, $competition_id);
$dupStmt->execute();
$existing = $dupStmt->get_result()->fetch_assoc();
$dupStmt->close();

if ($existing) {
    $statusLabel = match ($existing['status']) {
        'registered' => 'sudah terdaftar',
        'confirmed'  => 'telah dikonfirmasi',
        'withdrawn'  => 'pernah mengundurkan diri — hubungi panitia untuk mendaftar ulang',
        default      => 'sudah tercatat',
    };
    redirectBack('error',
        'Kamu ' . $statusLabel . ' di kompetisi "' . $comp['title'] . '".');
}

// ── 7. INSERT ke competition_participants ─────────────────────────
// Status default: 'registered' (sesuai konteks tabel — tidak mengubah schema)
$insStmt = $conn->prepare("
    INSERT INTO competition_participants (user_id, competition_id, status, created_at)
    VALUES (?, ?, 'registered', NOW())
");
$insStmt->bind_param('ii', $user_id, $competition_id);

if (!$insStmt->execute()) {
    $insStmt->close();
    redirectBack('error', 'Gagal mendaftar. Silakan coba lagi.');
}
$insStmt->close();

// ── 8. Kirim notifikasi konfirmasi ke mahasiswa ───────────────────
$notifTitle = 'Pendaftaran Kompetisi Berhasil';
$notifMsg   = 'Kamu berhasil mendaftar di kompetisi "' . $comp['title'] . '". '
            . 'Pantau perkembangan di halaman Kompetisi.';

$notifStmt = $conn->prepare("
    INSERT INTO notifications (user_id, title, message, is_read, created_at)
    VALUES (?, ?, ?, 0, NOW())
");
$notifStmt->bind_param('iss', $user_id, $notifTitle, $notifMsg);
$notifStmt->execute();
$notifStmt->close();

// ── 9. Redirect sukses ke tab "Sedang Diikuti" ───────────────────
redirectBack('success',
    'Pendaftaran berhasil! Kamu telah terdaftar di "' . $comp['title'] . '".',
    'sedang_diikuti'
);
