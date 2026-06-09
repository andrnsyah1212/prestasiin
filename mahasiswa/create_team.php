<?php
include "../config/auth_mahasiswa.php";
require_once "../config/koneksi.php";
require_once "../components/icons.php";

$user = $_SESSION["user"];
$user_id = (int) ($user["id"] ?? 0);
$rawName = $user["name"] ?? "Mahasiswa";
$name = htmlspecialchars($rawName, ENT_QUOTES, "UTF-8");
$nim = htmlspecialchars($user["nim"] ?? "-", ENT_QUOTES, "UTF-8");
$major = htmlspecialchars($user["major"] ?? "Informatika", ENT_QUOTES, "UTF-8");

$nameParts = preg_split("/\s+/", trim($rawName));
$initials = "";
foreach ($nameParts as $part) {
    if ($part !== "") {
        $initials .= strtoupper(substr($part, 0, 1));
    }
    if (strlen($initials) >= 2) {
        break;
    }
}
$initials = $initials ?: "M";

$notif_unread = 0;
$nq = $conn->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
if ($nq) {
    $nq->bind_param("i", $user_id);
    $nq->execute();
    $nq->bind_result($notif_unread);
    $nq->fetch();
    $nq->close();
}

$activeLeaderTeam = null;
$leaderStmt = $conn->prepare("
    SELECT id, team_name
    FROM teams
    WHERE leader_id = ? AND COALESCE(progress, 0) < 100
    ORDER BY created_at DESC
    LIMIT 1
");
if ($leaderStmt) {
    $leaderStmt->bind_param("i", $user_id);
    $leaderStmt->execute();
    $activeLeaderTeam = $leaderStmt->get_result()->fetch_assoc();
    $leaderStmt->close();
}

$status = $_GET["status"] ?? "";
$message = trim($_GET["msg"] ?? "");
if (!in_array($status, ["success", "error"], true)) {
    $status = "";
}

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Tim - PrestasiIn</title>
    <link rel="stylesheet" href="../assets/css/dashboard_mahasiswa.css">
    <link rel="stylesheet" href="../assets/css/teams.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        .create-team-wrap {
            max-width: 780px;
        }

        .create-team-card {
            background: #fff;
            border: 1px solid #e0eaf6;
            border-radius: 16px;
            padding: 26px;
            box-shadow: 0 16px 40px rgba(15, 23, 42, .05);
        }

        .create-team-title {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 22px;
        }

        .create-team-icon {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            background: var(--blue-soft);
            color: var(--blue);
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .create-team-icon .icon-svg {
            width: 20px;
            height: 20px;
        }

        .create-team-title h3 {
            margin: 0 0 3px;
            color: var(--ink);
            font-size: 18px;
            font-weight: 800;
        }

        .create-team-title p {
            margin: 0;
            color: var(--muted);
            font-size: 13px;
        }

        .team-form {
            display: grid;
            gap: 16px;
        }

        .team-field {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .team-field label {
            color: #64748b;
            font-size: 12px;
            font-weight: 800;
            letter-spacing: .4px;
            text-transform: uppercase;
        }

        .team-field input {
            width: 100%;
            height: 46px;
            border: 1.5px solid var(--line);
            border-radius: 10px;
            background: #f8fafc;
            color: var(--ink);
            font: inherit;
            font-size: 14px;
            font-weight: 600;
            padding: 0 14px;
            outline: none;
            transition: border-color .18s, box-shadow .18s, background .18s;
        }

        .team-field input:focus {
            border-color: var(--blue);
            background: #fff;
            box-shadow: 0 0 0 4px rgba(31, 115, 201, .10);
        }

        .team-help {
            color: var(--muted);
            font-size: 12px;
            line-height: 1.5;
        }

        .team-form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 6px;
        }

        .team-form-actions .btn {
            min-width: 126px;
            height: 44px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 800;
            text-decoration: none;
        }

        .team-form-actions .btn .icon-svg {
            width: 16px;
            height: 16px;
        }

        .btn-secondary {
            border: 1.5px solid var(--line);
            background: #fff;
            color: var(--muted);
        }

        .team-flash {
            border-radius: 12px;
            padding: 13px 15px;
            margin-bottom: 18px;
            border: 1px solid;
            font-size: 13px;
            font-weight: 700;
        }

        .team-flash.success {
            background: #ecfdf5;
            color: #047857;
            border-color: #bbf7d0;
        }

        .team-flash.error {
            background: #fef2f2;
            color: #b91c1c;
            border-color: #fecaca;
        }

        .team-locked {
            background: #fff7ed;
            border: 1px solid #fed7aa;
            color: #9a3412;
            border-radius: 12px;
            padding: 14px 16px;
            margin-bottom: 18px;
            font-size: 13px;
            line-height: 1.5;
        }

        @media (max-width: 720px) {
            .team-form-actions {
                flex-direction: column-reverse;
            }

            .team-form-actions .btn {
                width: 100%;
            }
        }
    </style>
</head>

<body>
<div class="dashboard-shell">
    <aside class="sidebar">
        <a class="brand" href="dashboard_mahasiswa.php" aria-label="PrestasiIn dashboard">
            <?= icon_svg("trophy", "brand-icon") ?>
            <span>PrestasiIn</span>
        </a>

        <a class="profile-card" href="profile.php" style="text-decoration:none;cursor:pointer;" title="Lihat Profil">
            <div class="avatar avatar-sm"><?= e($initials) ?></div>
            <div class="profile-info">
                <h2><?= $name ?></h2>
                <p>NRP <?= $nim ?></p>
                <span><?= $major ?></span>
            </div>
        </a>

        <nav class="menu" aria-label="Menu mahasiswa">
            <a class="menu-item" href="dashboard_mahasiswa.php">
                <?= icon_svg("layout", "menu-icon") ?> Dashboard
            </a>
            <a class="menu-item" href="competitions.php">
                <?= icon_svg("trophy", "menu-icon") ?> Competitions
            </a>
            <a class="menu-item active" href="teams.php">
                <?= icon_svg("users", "menu-icon") ?> Teams
            </a>
            <a class="menu-item" href="achievements.php">
                <?= icon_svg("medal", "menu-icon") ?> Achievements
            </a>
            <a class="menu-item" href="dosen_pembimbing.php">
                <?= icon_svg("mentor", "menu-icon") ?> Dosen Pembimbing
            </a>
        </nav>

        <div class="sidebar-footer">
            <a class="footer-link" href="help.php">
                <?= icon_svg("help", "footer-icon") ?> Help Center
            </a>
            <a class="footer-link logout" href="../process/logout.php">
                <?= icon_svg("logout", "footer-icon") ?> Logout
            </a>
            <small>&copy; 2025 PrestasiIn - Agra-Tech</small>
        </div>
    </aside>

    <main class="content">
        <header class="topbar">
            <h1>
                <a href="dashboard_mahasiswa.php" class="breadcrumb-link">Mahasiswa</a>
                <span class="breadcrumb-sep">/</span>
                Buat Tim
            </h1>
            <div class="top-actions" aria-label="Aksi cepat">
                <button class="icon-button" type="button" aria-label="Cari">
                    <?= icon_svg("search") ?>
                </button>
                <a class="icon-button<?= $notif_unread > 0 ? " has-badge" : "" ?>" href="notifications.php" aria-label="Notifikasi">
                    <?= icon_svg("bell") ?>
                    <?php if ($notif_unread > 0): ?>
                        <span class="badge-dot"><?= $notif_unread > 9 ? "9+" : (int) $notif_unread ?></span>
                    <?php endif; ?>
                </a>
                <a class="icon-button" href="profile.php" aria-label="Pengaturan">
                    <?= icon_svg("settings") ?>
                </a>
                <a class="account-button" href="profile.php" aria-label="Akun">
                    <span class="avatar avatar-xs"><?= e($initials) ?></span>
                    <span class="chevron"></span>
                </a>
            </div>
        </header>

        <div class="page-header">
            <div class="page-header-copy">
                <h2 class="page-title">Buat Tim Baru</h2>
                <p class="page-sub">Mulai tim lomba baru. Kamu otomatis menjadi leader dan anggota pertama.</p>
            </div>
            <a class="btn btn-primary" href="teams.php">
                <?= icon_svg("users", "btn-icon") ?>
                Kembali ke Teams
            </a>
        </div>

        <div class="create-team-wrap">
            <?php if ($status && $message): ?>
                <div class="team-flash <?= e($status) ?>"><?= e($message) ?></div>
            <?php endif; ?>

            <?php if ($activeLeaderTeam): ?>
                <div class="team-locked">
                    Kamu masih menjadi leader tim aktif <strong><?= e($activeLeaderTeam["team_name"]) ?></strong>.
                    Selesaikan tim tersebut sebelum membuat tim baru.
                </div>
            <?php endif; ?>

            <section class="create-team-card">
                <div class="create-team-title">
                    <span class="create-team-icon"><?= icon_svg("rocket") ?></span>
                    <div>
                        <h3>Informasi Tim</h3>
                        <p>Nama tim akan digunakan di halaman Teams dan undangan anggota.</p>
                    </div>
                </div>

                <form class="team-form" action="../process/create_team.php" method="POST" autocomplete="off">
                    <div class="team-field">
                        <label for="team_name">Nama Tim</label>
                        <input
                            type="text"
                            id="team_name"
                            name="team_name"
                            maxlength="100"
                            placeholder="Contoh: Garuda Tech Squad"
                            required
                            <?= $activeLeaderTeam ? "disabled" : "" ?>
                        >
                        <span class="team-help">Nama tim wajib diisi dan maksimal 100 karakter.</span>
                    </div>

                    <div class="team-form-actions">
                        <a class="btn btn-secondary" href="teams.php">Batal</a>
                        <button class="btn btn-primary" type="submit" <?= $activeLeaderTeam ? "disabled" : "" ?>>
                            <?= icon_svg("plus") ?>
                            Buat Tim
                        </button>
                    </div>
                </form>
            </section>
        </div>
    </main>
</div>
</body>
</html>
