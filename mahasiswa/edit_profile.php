<?php
include "../config/auth_mahasiswa.php";
require_once "../config/koneksi.php";
require_once "../components/icons.php";

$user = $_SESSION['user'];
$user_id = (int) ($user['id'] ?? 0);

$profile = [
    'name' => '',
    'email' => '',
    'nim' => '',
    'major' => '',
    'campus' => '',
];

$stmt = $conn->prepare("
    SELECT id, name, email, nim, major, campus
    FROM users
    WHERE id = ? AND role = 'student'
    LIMIT 1
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $profile = $row;
}
$stmt->close();

if (empty($profile['id'])) {
    header("Location: ../login.php");
    exit;
}

$rawName = $profile['name'] ?: ($user['name'] ?? 'Mahasiswa');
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

$notif_unread = 0;
$nq = $conn->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
if ($nq) {
    $nq->bind_param("i", $user_id);
    $nq->execute();
    $nq->bind_result($notif_unread);
    $nq->fetch();
    $nq->close();
}

$status = $_GET['status'] ?? '';
$message = trim($_GET['msg'] ?? '');
$section = $_GET['section'] ?? 'profile';

if (!in_array($status, ['success', 'error'], true)) {
    $status = '';
}
if (!in_array($section, ['profile', 'password'], true)) {
    $section = 'profile';
}

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profil Mahasiswa - PrestasiIn</title>
    <link rel="stylesheet" href="../assets/css/dashboard_mahasiswa.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        .dashboard-shell {
            grid-template-columns: 224px minmax(0, 1fr);
        }

        .content {
            overflow-y: auto;
            padding: 0;
        }

        .ep-wrap {
            padding: 0 24px 40px;
        }

        .ep-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 18px;
            margin-bottom: 22px;
        }

        .ep-header h2 {
            margin: 0 0 6px;
            color: #172554;
            font-size: 26px;
            font-weight: 800;
        }

        .ep-header p {
            margin: 0;
            color: #64748b;
            font-size: 14px;
        }

        .ep-back {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            border: 1px solid #dbe3ef;
            background: #fff;
            color: #1e40af;
            border-radius: 10px;
            min-height: 42px;
            padding: 0 14px;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            box-shadow: 0 8px 20px rgba(15, 23, 42, .05);
        }

        .ep-back .icon-svg {
            width: 16px;
            height: 16px;
            flex: 0 0 16px;
        }

        .ep-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.15fr) minmax(320px, .85fr);
            gap: 22px;
            align-items: start;
        }

        .ep-card {
            background: #fff;
            border: 1px solid #e8edf5;
            border-radius: 16px;
            padding: 26px;
            box-shadow: 0 16px 40px rgba(15, 23, 42, .05);
        }

        .ep-card-title {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 22px;
        }

        .ep-card-icon {
            width: 40px;
            height: 40px;
            border-radius: 12px;
            background: #eff6ff;
            color: #1d4ed8;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .ep-card-icon .icon-svg,
        .ep-card-icon svg {
            width: 20px;
            height: 20px;
        }

        .ep-card-title h3 {
            margin: 0;
            color: #1e293b;
            font-size: 17px;
            font-weight: 800;
        }

        .ep-card-title p {
            margin: 2px 0 0;
            color: #94a3b8;
            font-size: 12px;
        }

        .ep-form {
            display: grid;
            gap: 16px;
        }

        .ep-form.two-cols {
            grid-template-columns: 1fr 1fr;
        }

        .ep-field {
            display: flex;
            flex-direction: column;
            gap: 7px;
        }

        .ep-field.full {
            grid-column: 1 / -1;
        }

        .ep-field label {
            color: #64748b;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: .3px;
            text-transform: uppercase;
        }

        .ep-field input {
            width: 100%;
            min-height: 44px;
            border: 1px solid #dbe3ef;
            border-radius: 10px;
            background: #f8fafc;
            color: #1e293b;
            font: inherit;
            font-size: 14px;
            font-weight: 600;
            padding: 0 14px;
            outline: none;
            transition: border-color .18s, box-shadow .18s, background .18s;
        }

        .ep-field input:focus {
            border-color: #2563eb;
            background: #fff;
            box-shadow: 0 0 0 4px rgba(37, 99, 235, .10);
        }

        .ep-field input[readonly] {
            color: #64748b;
            background: #eef2f7;
            cursor: not-allowed;
        }

        .ep-help {
            color: #94a3b8;
            font-size: 12px;
            line-height: 1.5;
        }

        .ep-actions {
            display: flex;
            justify-content: flex-end;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 8px;
        }

        .ep-actions.full {
            grid-column: 1 / -1;
        }

        .ep-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            flex: 0 0 auto;
            width: auto;
            min-width: 120px;
            height: 44px;
            min-height: 44px;
            max-height: 44px;
            border-radius: 10px;
            border: 0;
            padding: 0 18px;
            font: inherit;
            font-size: 13px;
            font-weight: 800;
            line-height: 1;
            cursor: pointer;
            text-decoration: none;
            white-space: nowrap;
            box-sizing: border-box;
        }

        .ep-btn .icon-svg {
            width: 16px;
            height: 16px;
            flex: 0 0 16px;
        }

        .ep-btn .icon-svg svg,
        .ep-back .icon-svg svg {
            width: 100%;
            height: 100%;
        }

        .ep-btn-primary {
            background: #1d4ed8;
            color: #fff;
            box-shadow: 0 12px 24px rgba(29, 78, 216, .22);
        }

        .ep-btn-secondary {
            border: 1px solid #dbe3ef;
            background: #fff;
            color: #475569;
        }

        .ep-alert {
            margin-bottom: 18px;
            border-radius: 12px;
            padding: 13px 15px;
            font-size: 13px;
            font-weight: 700;
            border: 1px solid;
        }

        .ep-alert.success {
            background: #ecfdf5;
            color: #047857;
            border-color: #bbf7d0;
        }

        .ep-alert.error {
            background: #fef2f2;
            color: #b91c1c;
            border-color: #fecaca;
        }

        @media (max-width: 1100px) {
            .ep-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 720px) {
            .ep-wrap {
                padding: 0 16px 32px;
            }

            .ep-header {
                flex-direction: column;
            }

            .ep-form.two-cols {
                grid-template-columns: 1fr;
            }

            .ep-actions {
                flex-direction: column-reverse;
            }

            .ep-btn {
                width: 100%;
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

            <a class="profile-card" href="profile.php" style="text-decoration:none;cursor:pointer;" title="Lihat Profil Saya">
                <div class="avatar avatar-sm"><?= e($initials) ?></div>
                <div class="profile-info">
                    <h2><?= e($profile['name']) ?></h2>
                    <p>NRP <?= e($profile['nim']) ?></p>
                    <span><?= e($profile['major']) ?></span>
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
                <a class="menu-item" href="achievements.php">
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
                    Edit Profil
                </h1>
                <div class="top-actions" aria-label="Aksi cepat">
                    <button class="icon-button" type="button" aria-label="Cari">
                        <?= icon_svg('search') ?>
                    </button>
                    <a class="icon-button<?= $notif_unread > 0 ? ' has-badge' : '' ?>" href="notifications.php" aria-label="Notifikasi">
                        <?= icon_svg('bell') ?>
                        <?php if ($notif_unread > 0): ?>
                            <span class="badge-dot"><?= min((int) $notif_unread, 9) ?></span>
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

            <div class="ep-wrap">
                <div class="ep-header">
                    <div>
                        <h2>Edit Profil Mahasiswa</h2>
                        <p>Perbarui data akademik dan keamanan akun PrestasiIn.</p>
                    </div>
                    <a class="ep-back" href="profile.php">
                        <?= icon_svg('user') ?>
                        Kembali ke Profil
                    </a>
                </div>

                <?php if ($status && $message): ?>
                    <div class="ep-alert <?= e($status) ?>">
                        <?= e($message) ?>
                    </div>
                <?php endif; ?>

                <div class="ep-grid">
                    <section class="ep-card" id="profile-form">
                        <div class="ep-card-title">
                            <span class="ep-card-icon"><?= icon_svg('user') ?></span>
                            <div>
                                <h3>Informasi Profil</h3>
                                <p>Nama, email, jurusan, dan kampus.</p>
                            </div>
                        </div>

                        <form class="ep-form two-cols" action="../process/update_profile.php" method="POST" autocomplete="off">
                            <div class="ep-field full">
                                <label for="name">Nama Lengkap</label>
                                <input type="text" id="name" name="name" value="<?= e($profile['name']) ?>" maxlength="100" required>
                            </div>

                            <div class="ep-field">
                                <label for="email">Email</label>
                                <input type="email" id="email" name="email" value="<?= e($profile['email']) ?>" maxlength="100" required>
                            </div>

                            <div class="ep-field">
                                <label for="nim">NIM</label>
                                <input type="text" id="nim" name="nim" value="<?= e($profile['nim']) ?>" readonly>
                                <span class="ep-help">NIM dikunci mengikuti data registrasi.</span>
                            </div>

                            <div class="ep-field">
                                <label for="major">Jurusan</label>
                                <input type="text" id="major" name="major" value="<?= e($profile['major']) ?>" maxlength="100" required>
                            </div>

                            <div class="ep-field">
                                <label for="campus">Kampus</label>
                                <input type="text" id="campus" name="campus" value="<?= e($profile['campus']) ?>" maxlength="100" required>
                            </div>

                            <div class="ep-actions full">
                                <a class="ep-btn ep-btn-secondary" href="profile.php">Batal</a>
                                <button class="ep-btn ep-btn-primary" type="submit">
                                    <?= icon_svg('check') ?>
                                    Simpan Profil
                                </button>
                            </div>
                        </form>
                    </section>

                    <section class="ep-card" id="password-form">
                        <div class="ep-card-title">
                            <span class="ep-card-icon"><?= icon_svg('lock') ?></span>
                            <div>
                                <h3>Ganti Password</h3>
                                <p>Gunakan minimal 8 karakter untuk password baru.</p>
                            </div>
                        </div>

                        <form class="ep-form" action="../process/change_password.php" method="POST" autocomplete="off">
                            <div class="ep-field">
                                <label for="old_password">Password Lama</label>
                                <input type="password" id="old_password" name="old_password" minlength="1" required>
                            </div>

                            <div class="ep-field">
                                <label for="new_password">Password Baru</label>
                                <input type="password" id="new_password" name="new_password" minlength="8" required>
                            </div>

                            <div class="ep-field">
                                <label for="confirm_password">Konfirmasi Password Baru</label>
                                <input type="password" id="confirm_password" name="confirm_password" minlength="8" required>
                            </div>

                            <div class="ep-actions">
                                <button class="ep-btn ep-btn-primary" type="submit">
                                    <?= icon_svg('lock') ?>
                                    Update Password
                                </button>
                            </div>
                        </form>
                    </section>
                </div>
            </div>
        </main>
    </div>

    <?php if ($section === 'password'): ?>
        <script>
            document.getElementById('password-form')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        </script>
    <?php endif; ?>
</body>

</html>
