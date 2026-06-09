<?php
// ═══════════════════════════════════════════════════════════════════
//  process/bimbingan_process.php
//  Handler POST mahasiswa → ajukan / batalkan bimbingan ke dosen
//  Tabel: mentoring_requests, users, notifications
// ═══════════════════════════════════════════════════════════════════
session_start();
require_once "../config/koneksi.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../mahasiswa/dosen_pembimbing.php");
    exit();
}
if (!isset($_SESSION["user"])) {
    header("Location: ../login.php");
    exit();
}

$user = $_SESSION["user"];
$user_id = (int) $user["id"];
$role = $user["role"] ?? "";
$action = trim($_POST["action"] ?? "");

// ── Helper redirect dengan toast ────────────────────────────────
function redirectBack(string $url, string $status, string $msg): never
{
    $qs = http_build_query(["status" => $status, "msg" => $msg]);
    header("Location: {$url}?{$qs}");
    exit();
}

$backUrl = "../mahasiswa/dosen_pembimbing.php";

// ═══════════════════════════════════════════════════════════════════
//  AKSI: ajukan  (mahasiswa → dosen)
// ═══════════════════════════════════════════════════════════════════
if ($action === "ajukan" && $role === "student") {
    $lecturer_id = (int) ($_POST["lecturer_id"] ?? 0);
    $competition_name = trim($_POST["competition_name"] ?? "");
    $message = trim($_POST["message"] ?? "");

    // Validasi input
    if (!$lecturer_id) {
        redirectBack($backUrl, "error", "Dosen tidak valid.");
    }
    if (
        mb_strlen($competition_name) < 3 ||
        mb_strlen($competition_name) > 200
    ) {
        redirectBack($backUrl, "error", "Nama lomba harus 3–200 karakter.");
    }
    if (mb_strlen($message) < 20 || mb_strlen($message) > 1000) {
        redirectBack($backUrl, "error", "Pesan harus 20–1000 karakter.");
    }

    // Cek dosen ada di tabel users dengan role='lecturer'
    $lecStmt = $conn->prepare(
        "SELECT id, name FROM users WHERE id = ? AND role = 'lecturer' LIMIT 1",
    );
    $lecStmt->bind_param("i", $lecturer_id);
    $lecStmt->execute();
    $lecRow = $lecStmt->get_result()->fetch_assoc();
    $lecStmt->close();

    if (!$lecRow) {
        redirectBack($backUrl, "error", "Dosen tidak ditemukan.");
    }

    // ── Cek duplikasi: tidak boleh ada pengajuan pending/accepted ke dosen yang sama ──
    $dupStmt = $conn->prepare(
        "SELECT id, status FROM mentoring_requests
         WHERE student_id = ? AND lecturer_id = ? AND status IN ('pending','accepted')
         LIMIT 1",
    );
    $dupStmt->bind_param("ii", $user_id, $lecturer_id);
    $dupStmt->execute();
    $dupRow = $dupStmt->get_result()->fetch_assoc();
    $dupStmt->close();

    if ($dupRow) {
        $dupLabel =
            $dupRow["status"] === "accepted"
                ? "aktif"
                : "sedang menunggu respons";
        redirectBack(
            $backUrl,
            "error",
            "Kamu sudah memiliki pengajuan bimbingan ke dosen ini yang " .
                $dupLabel .
                ".",
        );
    }

    // ── Simpan ke mentoring_requests ─────────────────────────────────
    // competition_id = NULL karena form hanya menyimpan nama lomba (teks bebas)
    // Nama lomba digabungkan ke dalam kolom message agar tidak perlu ALTER TABLE
    $fullMessage = "[Lomba: " . $competition_name . "]\n" . $message;

    $mrStmt = $conn->prepare(
        "INSERT INTO mentoring_requests
             (student_id, lecturer_id, competition_id, message, status, created_at)
         VALUES (?, ?, NULL, ?, 'pending', NOW())",
    );
    $mrStmt->bind_param("iis", $user_id, $lecturer_id, $fullMessage);

    if (!$mrStmt->execute()) {
        $mrStmt->close();
        redirectBack(
            $backUrl,
            "error",
            "Gagal menyimpan pengajuan. Coba lagi.",
        );
    }
    $mrStmt->close();

    // ── Kirim notifikasi ke dosen ─────────────────────────────────────
    $notifTitle = "Pengajuan Bimbingan Baru";
    $notifMsg =
        htmlspecialchars($user["name"]) .
        " mengajukan bimbingan untuk lomba: \"{$competition_name}\". Pesan: {$message}";

    $notifStmt = $conn->prepare(
        "INSERT INTO notifications (user_id, title, message, is_read, created_at)
         VALUES (?, ?, ?, 0, NOW())",
    );
    $notifStmt->bind_param("iss", $lecturer_id, $notifTitle, $notifMsg);
    $notifStmt->execute();
    $notifStmt->close();

    redirectBack(
        $backUrl,
        "success",
        "Pengajuan bimbingan berhasil dikirim! Dosen akan menghubungimu segera.",
    );
}

// ═══════════════════════════════════════════════════════════════════
//  AKSI: cancel  (mahasiswa batalkan pengajuan pending)
// ═══════════════════════════════════════════════════════════════════
if ($action === "cancel" && $role === "student") {
    $request_id = (int) ($_POST["request_id"] ?? 0);

    if ($request_id <= 0) {
        redirectBack($backUrl, "error", "ID pengajuan tidak valid.");
    }

    // Pastikan pengajuan milik user ini
    $chkStmt = $conn->prepare(
        "SELECT id, status FROM mentoring_requests
         WHERE id = ? AND student_id = ? LIMIT 1",
    );
    $chkStmt->bind_param("ii", $request_id, $user_id);
    $chkStmt->execute();
    $chkRow = $chkStmt->get_result()->fetch_assoc();
    $chkStmt->close();

    if (!$chkRow) {
        redirectBack($backUrl, "error", "Pengajuan tidak ditemukan.");
    }
    if ($chkRow["status"] !== "pending") {
        redirectBack(
            $backUrl,
            "error",
            "Hanya pengajuan yang masih menunggu yang dapat dibatalkan.",
        );
    }

    // Tandai sebagai 'rejected' (dibatalkan sendiri) — tidak mengubah schema
    $cancelStmt = $conn->prepare(
        "UPDATE mentoring_requests SET status = 'rejected' WHERE id = ? AND student_id = ?",
    );
    $cancelStmt->bind_param("ii", $request_id, $user_id);

    if ($cancelStmt->execute() && $cancelStmt->affected_rows > 0) {
        $cancelStmt->close();
        redirectBack(
            $backUrl,
            "success",
            "Pengajuan bimbingan berhasil dibatalkan.",
        );
    } else {
        $cancelStmt->close();
        redirectBack($backUrl, "error", "Gagal membatalkan pengajuan.");
    }
}

// Fallback
header("Location: ../mahasiswa/dosen_pembimbing.php");
exit();
