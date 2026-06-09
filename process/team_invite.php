<?php
session_start();
require_once "../config/koneksi.php";

function wants_json(string $action): bool
{
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    $requestedWith = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';

    return in_array($action, ['search', 'invite'], true)
        || stripos($accept, 'application/json') !== false
        || strtolower($requestedWith) === 'xmlhttprequest';
}

function json_out(bool $success, string $message = '', array $extra = []): void
{
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array_merge([
        'success' => $success,
        'message' => $message,
    ], $extra));
    exit;
}

function redirect_teams(string $status, string $message): void
{
    $query = http_build_query([
        'status' => $status,
        'msg' => $message,
    ]);

    header("Location: ../mahasiswa/teams.php?{$query}");
    exit;
}

function request_input(): array
{
    $raw = file_get_contents('php://input');
    $json = json_decode($raw, true);

    return is_array($json) ? $json : $_POST;
}

function clean_text($value): string
{
    if (!is_scalar($value)) {
        return '';
    }

    $value = trim((string) $value);
    $value = strip_tags($value);
    $value = preg_replace('/[\x00-\x1F\x7F]/u', '', $value);

    return $value ?? '';
}

function ensure_team_leader(mysqli $conn, int $teamId, int $userId, bool $asJson): array
{
    if ($teamId <= 0) {
        $asJson ? json_out(false, 'Tim tidak valid.') : redirect_teams('error', 'Tim tidak valid.');
    }

    $stmt = $conn->prepare("SELECT id, team_name FROM teams WHERE id = ? AND leader_id = ? LIMIT 1");
    if (!$stmt) {
        $asJson ? json_out(false, 'Gagal memvalidasi tim.') : redirect_teams('error', 'Gagal memvalidasi tim.');
    }
    $stmt->bind_param('ii', $teamId, $userId);
    $stmt->execute();
    $team = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$team) {
        $asJson ? json_out(false, 'Hanya team leader yang boleh mengundang anggota.') : redirect_teams('error', 'Akses tim ditolak.');
    }

    return $team;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(false, 'Method tidak valid.');
}

$input = request_input();
$action = strtolower(clean_text($input['action'] ?? ''));
$asJson = wants_json($action);
$userId = (int) ($_SESSION['user']['id'] ?? 0);

if (!isset($_SESSION['user'])) {
    $asJson ? json_out(false, 'User harus login.') : redirect_teams('error', 'User harus login.');
}

if (($_SESSION['user']['role'] ?? '') !== 'student') {
    $asJson ? json_out(false, 'Akses ditolak.') : redirect_teams('error', 'Akses ditolak.');
}

if ($userId <= 0) {
    $asJson ? json_out(false, 'Sesi tidak valid.') : redirect_teams('error', 'Sesi tidak valid.');
}

if (!in_array($action, ['search', 'invite', 'terima', 'tolak'], true)) {
    $asJson ? json_out(false, 'Aksi tidak valid.') : redirect_teams('error', 'Aksi tidak valid.');
}

if ($action === 'search') {
    $teamId = (int) ($input['team_id'] ?? 0);
    $keyword = clean_text($input['q'] ?? '');
    ensure_team_leader($conn, $teamId, $userId, true);

    if (strlen($keyword) < 2) {
        json_out(true, '', ['students' => []]);
    }

    $like = '%' . $keyword . '%';
    $stmt = $conn->prepare("
        SELECT
            u.id,
            u.name,
            u.nim,
            u.major,
            CASE WHEN tm.id IS NULL THEN 0 ELSE 1 END AS is_member,
            CASE WHEN ti.id IS NULL THEN 0 ELSE 1 END AS has_pending_invite
        FROM users u
        LEFT JOIN team_members tm
            ON tm.user_id = u.id AND tm.team_id = ?
        LEFT JOIN team_invitations ti
            ON ti.receiver_id = u.id AND ti.team_id = ? AND ti.status = 'pending'
        WHERE u.role = 'student'
          AND u.status = 'active'
          AND u.id <> ?
          AND (u.name LIKE ? OR u.nim LIKE ?)
        ORDER BY u.name ASC
        LIMIT 12
    ");
    if (!$stmt) {
        json_out(false, 'Gagal mencari mahasiswa.');
    }
    $stmt->bind_param('iiiss', $teamId, $teamId, $userId, $like, $like);
    $stmt->execute();
    $result = $stmt->get_result();
    $students = [];
    while ($row = $result->fetch_assoc()) {
        $students[] = [
            'id' => (int) $row['id'],
            'name' => $row['name'],
            'nim' => $row['nim'] ?? '-',
            'major' => $row['major'] ?? '-',
            'is_member' => (bool) $row['is_member'],
            'has_pending_invite' => (bool) $row['has_pending_invite'],
        ];
    }
    $stmt->close();

    json_out(true, '', ['students' => $students]);
}

if ($action === 'invite') {
    $teamId = (int) ($input['team_id'] ?? 0);
    $receiverId = (int) ($input['receiver_id'] ?? 0);
    $team = ensure_team_leader($conn, $teamId, $userId, true);

    if ($receiverId <= 0) {
        json_out(false, 'Mahasiswa tidak valid.');
    }

    if ($receiverId === $userId) {
        json_out(false, 'Tidak boleh mengundang diri sendiri.');
    }

    $userStmt = $conn->prepare("SELECT id, name FROM users WHERE id = ? AND role = 'student' AND status = 'active' LIMIT 1");
    if (!$userStmt) {
        json_out(false, 'Gagal memvalidasi mahasiswa.');
    }
    $userStmt->bind_param('i', $receiverId);
    $userStmt->execute();
    $receiver = $userStmt->get_result()->fetch_assoc();
    $userStmt->close();

    if (!$receiver) {
        json_out(false, 'Mahasiswa tidak ditemukan atau belum aktif.');
    }

    $memberStmt = $conn->prepare("SELECT id FROM team_members WHERE team_id = ? AND user_id = ? LIMIT 1");
    if (!$memberStmt) {
        json_out(false, 'Gagal memeriksa anggota tim.');
    }
    $memberStmt->bind_param('ii', $teamId, $receiverId);
    $memberStmt->execute();
    $alreadyMember = $memberStmt->get_result()->fetch_assoc();
    $memberStmt->close();

    if ($alreadyMember) {
        json_out(false, 'Mahasiswa sudah menjadi anggota tim ini.');
    }

    $pendingStmt = $conn->prepare("
        SELECT id
        FROM team_invitations
        WHERE team_id = ? AND receiver_id = ? AND status = 'pending'
        LIMIT 1
    ");
    if (!$pendingStmt) {
        json_out(false, 'Gagal memeriksa undangan pending.');
    }
    $pendingStmt->bind_param('ii', $teamId, $receiverId);
    $pendingStmt->execute();
    $pendingInvite = $pendingStmt->get_result()->fetch_assoc();
    $pendingStmt->close();

    if ($pendingInvite) {
        json_out(false, 'Mahasiswa sudah memiliki undangan pending untuk tim ini.');
    }

    $insertStmt = $conn->prepare("
        INSERT INTO team_invitations (team_id, sender_id, receiver_id, status, created_at)
        VALUES (?, ?, ?, 'pending', NOW())
    ");
    if (!$insertStmt) {
        json_out(false, 'Gagal menyiapkan undangan.');
    }
    $insertStmt->bind_param('iii', $teamId, $userId, $receiverId);
    if (!$insertStmt->execute()) {
        $insertStmt->close();
        json_out(false, 'Undangan gagal dikirim.');
    }
    $insertStmt->close();

    json_out(true, 'Undangan ke ' . $receiver['name'] . ' berhasil dikirim.', [
        'invited' => true,
        'team_name' => $team['team_name'],
    ]);
}

$inviteId = (int) ($input['invite_id'] ?? 0);
if ($inviteId <= 0) {
    redirect_teams('error', 'Undangan tidak valid.');
}

$inviteStmt = $conn->prepare("
    SELECT team_id, receiver_id, status
    FROM team_invitations
    WHERE id = ? AND receiver_id = ?
    LIMIT 1
");
if (!$inviteStmt) {
    redirect_teams('error', 'Gagal memeriksa undangan.');
}
$inviteStmt->bind_param('ii', $inviteId, $userId);
$inviteStmt->execute();
$invite = $inviteStmt->get_result()->fetch_assoc();
$inviteStmt->close();

if (!$invite || $invite['status'] !== 'pending') {
    redirect_teams('error', 'Undangan tidak ditemukan atau sudah diproses.');
}

if ($action === 'tolak') {
    $rejectStmt = $conn->prepare("UPDATE team_invitations SET status = 'rejected' WHERE id = ? AND receiver_id = ?");
    if (!$rejectStmt) {
        redirect_teams('error', 'Gagal menolak undangan.');
    }
    $rejectStmt->bind_param('ii', $inviteId, $userId);
    $rejectStmt->execute();
    $rejectStmt->close();

    redirect_teams('success', 'Undangan berhasil ditolak.');
}

mysqli_begin_transaction($conn);

try {
    $updateStmt = $conn->prepare("UPDATE team_invitations SET status = 'accepted' WHERE id = ? AND receiver_id = ?");
    if (!$updateStmt) {
        throw new Exception('Gagal menerima undangan.');
    }
    $updateStmt->bind_param('ii', $inviteId, $userId);
    $updateStmt->execute();
    $updateStmt->close();

    $memberStmt = $conn->prepare("
        INSERT INTO team_members (team_id, user_id, role, joined_at)
        SELECT ?, ?, 'member', NOW()
        WHERE NOT EXISTS (
            SELECT 1 FROM team_members WHERE team_id = ? AND user_id = ?
        )
    ");
    if (!$memberStmt) {
        throw new Exception('Gagal menambahkan anggota.');
    }
    $teamId = (int) $invite['team_id'];
    $memberStmt->bind_param('iiii', $teamId, $userId, $teamId, $userId);
    $memberStmt->execute();
    $memberStmt->close();

    mysqli_commit($conn);
    redirect_teams('success', 'Kamu berhasil bergabung ke tim.');
} catch (Throwable $e) {
    mysqli_rollback($conn);
    redirect_teams('error', $e->getMessage());
}
