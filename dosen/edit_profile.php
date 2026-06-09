<?php
include "../config/auth_dosen.php";
include "../components/icons.php";
include "../config/koneksi.php";
include "../components/get_fresh_avatar.php";

$dosen = $_SESSION["user"];
$dosenId = (int) ($dosen["id"] ?? 0);
$dosenAvatar = get_fresh_avatar($conn, $dosenId);

$status = $_GET["status"] ?? "";
$message = trim($_GET["msg"] ?? "");
$activeTab = $_GET["tab"] ?? "profil";
if (!in_array($activeTab, ["profil", "keahlian", "dokumen", "keamanan"])) {
    $activeTab = "profil";
}

// ─── Fetch User Data ───────────────────────────────────────────────
$name = $email = $major = $bio = $bidangUtama = $jabatan = "";

$userStmt = $conn->prepare(
    "SELECT name, email, major FROM users WHERE id = ? AND role = 'lecturer' LIMIT 1",
);
$userStmt->bind_param("i", $dosenId);
$userStmt->execute();
$userData = $userStmt->get_result()->fetch_assoc();
$userStmt->close();
if ($userData) {
    $name = trim($userData["name"] ?? "");
    $email = trim($userData["email"] ?? "");
    $major = trim($userData["major"] ?? "");
}

$profileStmt = $conn->prepare(
    "SELECT bio, expertise, availability FROM lecturer_profiles WHERE user_id = ? LIMIT 1",
);
$profileStmt->bind_param("i", $dosenId);
$profileStmt->execute();
$profileData = $profileStmt->get_result()->fetch_assoc();
$profileStmt->close();
if ($profileData) {
    $bio = trim($profileData["bio"] ?? "");
    $bidangUtama = trim($profileData["expertise"] ?? "");
    $jabatan = trim($profileData["availability"] ?? "");
}

// ─── Fetch Expertise Tags ──────────────────────────────────────────
$expertiseTags = [];
$expStmt = $conn->prepare(
    "SELECT id, expertise_name FROM lecturer_expertise WHERE lecturer_id = ? ORDER BY id ASC",
);
$expStmt->bind_param("i", $dosenId);
$expStmt->execute();
$expResult = $expStmt->get_result();
while ($row = $expResult->fetch_assoc()) {
    $expertiseTags[] = $row;
}
$expStmt->close();

// ─── Fetch Documents ───────────────────────────────────────────────
$documents = [];
$docStmt = $conn->prepare(
    "SELECT id, document_name, document_type, file_path, uploaded_at FROM lecturer_documents WHERE lecturer_id = ? ORDER BY uploaded_at DESC",
);
$docStmt->bind_param("i", $dosenId);
$docStmt->execute();
$docResult = $docStmt->get_result();
while ($row = $docResult->fetch_assoc()) {
    $documents[] = $row;
}
$docStmt->close();

// ─── Initials ─────────────────────────────────────────────────────
$nameParts = preg_split("/\s+/", trim($name));
$initials = "";
foreach ($nameParts as $part) {
    if ($part !== "") {
        $initials .= strtoupper(substr($part, 0, 1));
    }
    if (strlen($initials) >= 2) {
        break;
    }
}
$initials = $initials ?: "D";

$bidangOptions = [
    "Artificial Intelligence",
    "Cybersecurity",
    "Data Science",
    "Machine Learning",
    "Software Engineering",
    "Internet of Things (IoT)",
    "Cloud Computing",
    "Computer Networks",
    "Sistem Informasi",
    "Rekayasa Perangkat Lunak",
    "Multimedia & Desain",
    "Matematika Komputasi",
];

// Tab labels
$tabConfig = [
    "profil" => ["icon" => "user", "label" => "Info Profil"],
    "keahlian" => ["icon" => "star", "label" => "Keahlian & Spesialisasi"],
    "dokumen" => ["icon" => "document-text", "label" => "Dokumen Pendukung"],
    "keamanan" => ["icon" => "shield-check", "label" => "Keamanan Akun"],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profil Dosen – PrestasiIn</title>
    <link rel="stylesheet" href="../assets/css/dashboard_mahasiswa.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }

        .dosen-shell { display: grid; grid-template-columns: 224px minmax(0, 1fr); min-height: 100vh; }
        .dosen-content { display: flex; flex-direction: column; min-width: 0; background: #f0f4f8; }

        /* ── Topbar ── */
        .topbar { display: flex; align-items: center; justify-content: space-between; padding: 14px 28px; background: #fff; border-bottom: 1px solid #e5e9ef; }
        .topbar h1 { font-size: 17px; font-weight: 700; margin: 0; color: #0f172a; }
        .top-actions { display: flex; align-items: center; gap: 10px; }
        .account-button { display: flex; align-items: center; gap: 8px; padding: 5px 10px 5px 5px; border: 1px solid #e5e9ef; border-radius: 10px; background: #fff; text-decoration: none; color: #0f172a; transition: background .2s; }
        .account-button:hover { background: #f8fafc; }

        /* ── Layout ── */
        .main-content { padding: 24px 28px; flex: 1; }
        .edit-profile-wrapper { display: grid; grid-template-columns: 248px minmax(0, 1fr); gap: 20px; max-width: 1020px; }

        /* ── Left Panel ── */
        .profile-left-card {
            background: #fff;
            border: 1px solid #e5e9ef;
            border-radius: 18px;
            overflow: hidden;
            height: fit-content;
            position: sticky;
            top: 24px;
            box-shadow: 0 1px 3px rgba(0,0,0,.04);
        }

        /* Avatar Upload Section */
        .avatar-section {
            background: linear-gradient(160deg, #1e40af 0%, #3b82f6 100%);
            padding: 28px 20px 20px;
            text-align: center;
            position: relative;
        }
        .avatar-upload-outer {
            position: relative;
            width: 90px; height: 90px;
            margin: 0 auto 14px;
        }
        .avatar-ring {
            width: 90px; height: 90px; border-radius: 50%;
            border: 3px solid rgba(255,255,255,0.4);
            padding: 3px;
        }
        .avatar-preview {
            width: 100%; height: 100%; border-radius: 50%;
            background: #1e3a8a; color: #fff;
            display: flex; align-items: center; justify-content: center;
            font-size: 28px; font-weight: 800; overflow: hidden;
        }
        .avatar-preview img { width: 100%; height: 100%; object-fit: cover; }

        /* Upload trigger button */
        .avatar-upload-trigger {
            position: absolute;
            bottom: 0; right: -2px;
            width: 30px; height: 30px;
            background: #fff;
            color: #2563eb;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            cursor: pointer;
            box-shadow: 0 2px 8px rgba(0,0,0,.2);
            border: 2px solid #fff;
            transition: transform .2s, box-shadow .2s;
        }
        .avatar-upload-trigger:hover { transform: scale(1.1); box-shadow: 0 4px 12px rgba(0,0,0,.25); }
        .avatar-upload-trigger svg { width: 14px; height: 14px; }

        /* Drop zone overlay */
        .avatar-drop-zone {
            display: none;
            position: absolute;
            inset: 0;
            background: rgba(37,99,235,0.85);
            border-radius: 50%;
            align-items: center; justify-content: center;
            color: #fff; font-size: 11px; font-weight: 700;
            text-align: center; cursor: pointer;
            border: 2px dashed rgba(255,255,255,.7);
        }
        .avatar-upload-outer:hover .avatar-drop-zone { display: flex; }
        .avatar-drop-zone svg { width: 20px; height: 20px; display: block; margin: 0 auto 4px; }

        #avatarInput { display: none; }

        .avatar-name { font-size: 14px; font-weight: 700; color: #fff; margin: 0 0 2px; }
        .avatar-role { font-size: 12px; color: rgba(255,255,255,.75); margin: 0; }

        /* Save photo row */
        .avatar-save-row {
            display: none;
            padding: 10px 16px;
            background: #f0f4f8;
            border-top: 1px solid #e5e9ef;
        }
        .btn-save-photo {
            width: 100%; padding: 9px; border: none; border-radius: 9px;
            background: #2563eb; color: #fff; font-size: 12px; font-weight: 700;
            cursor: pointer; transition: background .2s;
            display: flex; align-items: center; justify-content: center; gap: 6px;
        }
        .btn-save-photo:hover { background: #1d4ed8; }
        .btn-save-photo svg { width: 14px; height: 14px; }

        /* Photo size hint */
        .photo-hint {
            padding: 10px 16px;
            background: #f8fafc;
            border-bottom: 1px solid #f1f5f9;
            font-size: 11px; color: #94a3b8; text-align: center;
        }

        /* ── Left Nav ── */
        .left-nav { padding: 10px 10px; display: flex; flex-direction: column; gap: 2px; }
        .left-nav-item {
            display: flex; align-items: center; gap: 10px;
            padding: 10px 12px; border-radius: 10px;
            font-size: 13px; font-weight: 500; color: #475569;
            text-decoration: none; transition: background .15s, color .15s;
        }
        .left-nav-item svg { width: 15px; height: 15px; color: #94a3b8; flex-shrink: 0; }
        .left-nav-item:hover { background: #f8fafc; color: #1e293b; }
        .left-nav-item.active { background: #eff6ff; color: #1d4ed8; font-weight: 700; }
        .left-nav-item.active svg { color: #2563eb; }
        .left-nav-badge { margin-left: auto; background: #e0f2fe; color: #0284c7; font-size: 10px; font-weight: 700; padding: 2px 7px; border-radius: 20px; }
        .left-nav-footer { padding: 10px 12px 12px; border-top: 1px solid #f1f5f9; margin-top: 4px; }
        .left-nav-footer a { display: flex; align-items: center; gap: 8px; font-size: 12px; color: #94a3b8; text-decoration: none; padding: 6px 0; transition: color .15s; }
        .left-nav-footer a:hover { color: #475569; }
        .left-nav-footer a svg { width: 14px; height: 14px; }

        /* ── Flash ── */
        .flash { margin-bottom: 16px; padding: 12px 16px; border-radius: 10px; font-size: 13px; font-weight: 600; border: 1px solid transparent; display: flex; align-items: center; gap: 10px; }
        .flash.success { background: #f0fdf4; color: #166534; border-color: #bbf7d0; }
        .flash.error { background: #fef2f2; color: #991b1b; border-color: #fecaca; }
        .flash svg { width: 16px; height: 16px; flex-shrink: 0; }

        /* ── Edit Card ── */
        .edit-card {
            background: #fff;
            border: 1px solid #e5e9ef;
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0,0,0,.04);
        }
        .edit-card-header {
            padding: 20px 24px 18px;
            border-bottom: 1px solid #f1f5f9;
            background: linear-gradient(180deg, #fafbfc 0%, #fff 100%);
        }
        .edit-card-header h2 { font-size: 16px; font-weight: 800; margin: 0 0 3px; color: #0f172a; }
        .edit-card-header p { font-size: 13px; color: #94a3b8; margin: 0; }
        .edit-card-body { padding: 22px 24px; }

        /* ── Form ── */
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        .field { display: flex; flex-direction: column; gap: 6px; }
        .field.full { grid-column: 1 / -1; }
        .field label { font-size: 11px; font-weight: 700; color: #64748b; letter-spacing: 0.4px; text-transform: uppercase; }
        .field input, .field select, .field textarea {
            width: 100%; border: 1px solid #e2e8f0; border-radius: 9px;
            padding: 10px 13px; font-size: 13px; font-family: inherit;
            color: #1e293b; background: #fff;
            transition: border-color .2s, box-shadow .2s;
            box-sizing: border-box;
        }
        .field input:focus, .field select:focus, .field textarea:focus {
            outline: none; border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37,99,235,.1);
        }
        .field input:hover:not(:focus), .field select:hover:not(:focus), .field textarea:hover:not(:focus) {
            border-color: #cbd5e1;
        }
        .field textarea { min-height: 110px; resize: vertical; }
        .field-hint { font-size: 11px; color: #94a3b8; margin-top: 4px; }

        /* ── Section Divider ── */
        .section-sep { border: none; border-top: 1px solid #f1f5f9; margin: 20px 0; }
        .section-label { font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.6px; color: #94a3b8; margin-bottom: 14px; }

        /* ── Tags ── */
        .tag-input-wrap {
            border: 1px solid #e2e8f0; border-radius: 9px;
            padding: 8px; min-height: 48px;
            display: flex; flex-wrap: wrap; gap: 6px;
            cursor: text; transition: border-color .2s, box-shadow .2s;
        }
        .tag-input-wrap:focus-within { border-color: #2563eb; box-shadow: 0 0 0 3px rgba(37,99,235,.1); }
        .tag-chip { display: inline-flex; align-items: center; gap: 5px; background: #eff6ff; color: #1d4ed8; border-radius: 20px; padding: 4px 11px; font-size: 12px; font-weight: 600; }
        .tag-chip button { background: none; border: none; cursor: pointer; color: #93c5fd; padding: 0; line-height: 1; font-size: 15px; transition: color .15s; }
        .tag-chip button:hover { color: #ef4444; }
        .tag-text-input { border: none; outline: none; font-size: 13px; font-family: inherit; min-width: 140px; flex: 1; background: transparent; padding: 4px; }
        .expertise-suggestions {
            display: none; position: absolute; background: #fff;
            border: 1px solid #e2e8f0; border-radius: 10px;
            box-shadow: 0 8px 24px rgba(0,0,0,.1); z-index: 100;
            max-height: 220px; overflow-y: auto; width: 100%;
        }
        .expertise-suggestion-item { padding: 10px 14px; font-size: 13px; cursor: pointer; color: #1e293b; transition: background .1s; }
        .expertise-suggestion-item:hover { background: #f8fafc; }
        .suggestion-wrapper { position: relative; }

        /* ── Document List ── */
        .doc-list { display: flex; flex-direction: column; gap: 8px; }
        .doc-list-item { display: flex; align-items: center; gap: 12px; padding: 12px 14px; border: 1px solid #f1f5f9; border-radius: 10px; background: #fafbfc; transition: border-color .2s; }
        .doc-list-item:hover { border-color: #dbeafe; }
        .doc-type-badge { width: 36px; height: 36px; border-radius: 8px; background: #dbeafe; color: #1e40af; display: grid; place-items: center; font-size: 9px; font-weight: 800; flex-shrink: 0; }
        .doc-info { flex: 1; min-width: 0; }
        .doc-info strong { font-size: 13px; font-weight: 600; display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; color: #1e293b; }
        .doc-info span { font-size: 11px; color: #94a3b8; }
        .doc-actions { display: flex; gap: 6px; flex-shrink: 0; }
        .btn-doc-del { padding: 5px 10px; border: 1px solid #fecaca; border-radius: 7px; background: #fff; color: #dc2626; font-size: 11px; font-weight: 600; cursor: pointer; transition: background .2s; }
        .btn-doc-del:hover { background: #fef2f2; }
        .btn-doc-view { padding: 5px 10px; border: 1px solid #e2e8f0; border-radius: 7px; background: #fff; color: #475569; font-size: 11px; font-weight: 600; text-decoration: none; transition: background .2s; }
        .btn-doc-view:hover { background: #f8fafc; }

        /* ── Doc Upload Area ── */
        .doc-upload-area {
            border: 2px dashed #e2e8f0; border-radius: 12px;
            padding: 28px; text-align: center; color: #94a3b8;
            cursor: pointer; transition: border-color .2s, background .2s;
            font-size: 13px; display: block;
        }
        .doc-upload-area:hover { border-color: #2563eb; background: #f0f7ff; }
        .doc-upload-area strong { display: block; font-size: 14px; font-weight: 700; color: #1e293b; margin-bottom: 4px; }
        .upload-icon { width: 40px; height: 40px; background: #eff6ff; border-radius: 10px; display: flex; align-items: center; justify-content: center; margin: 0 auto 12px; }
        .upload-icon svg { width: 20px; height: 20px; color: #2563eb; }

        /* ── Password Fields ── */
        .password-field-wrap { position: relative; }
        .password-field-wrap input { padding-right: 44px; }
        .toggle-pw { position: absolute; right: 13px; top: 50%; transform: translateY(-50%); cursor: pointer; color: #94a3b8; background: none; border: none; transition: color .15s; }
        .toggle-pw:hover { color: #2563eb; }
        .toggle-pw svg { width: 16px; height: 16px; }

        /* ── Password Strength ── */
        .pw-strength { margin-top: 6px; }
        .pw-strength-bar { height: 4px; border-radius: 2px; background: #f1f5f9; overflow: hidden; }
        .pw-strength-fill { height: 100%; width: 0%; border-radius: 2px; transition: width .3s, background .3s; }
        .pw-strength-text { font-size: 10px; font-weight: 600; margin-top: 4px; }

        /* ── Password Tips ── */
        .pw-tips {
            margin-top: 14px; padding: 12px 14px;
            background: #f0f7ff; border-radius: 9px;
            font-size: 12px; color: #1e40af; border-left: 3px solid #3b82f6;
        }
        .pw-tips strong { font-weight: 700; }

        /* ── Actions ── */
        .form-actions { display: flex; gap: 10px; margin-top: 22px; padding-top: 20px; border-top: 1px solid #f1f5f9; }
        .btn-primary {
            display: inline-flex; align-items: center; gap: 7px;
            padding: 10px 22px; border: none; border-radius: 9px;
            background: #2563eb; color: #fff; font-size: 13px;
            font-weight: 700; text-decoration: none; cursor: pointer;
            transition: background .2s; font-family: inherit;
        }
        .btn-primary:hover { background: #1d4ed8; }
        .btn-secondary {
            display: inline-flex; align-items: center; gap: 7px;
            padding: 10px 18px; border: 1px solid #e2e8f0; border-radius: 9px;
            background: #fff; color: #475569; font-size: 13px;
            font-weight: 600; text-decoration: none; font-family: inherit; cursor: pointer;
            transition: background .2s, border-color .2s;
        }
        .btn-secondary:hover { background: #f8fafc; border-color: #cbd5e1; }

        /* ── Danger Zone ── */
        .danger-zone { border: 1px solid #fecaca; border-radius: 12px; padding: 18px 20px; background: #fff5f5; margin-top: 24px; }
        .danger-zone h4 { font-size: 13px; font-weight: 700; color: #dc2626; margin: 0 0 6px; display: flex; align-items: center; gap: 6px; }
        .danger-zone p { font-size: 12px; color: #7f1d1d; margin: 0 0 14px; line-height: 1.5; }
        .btn-danger { padding: 9px 16px; border: 1px solid #dc2626; border-radius: 8px; background: #fff; color: #dc2626; font-size: 12px; font-weight: 700; cursor: pointer; font-family: inherit; transition: background .2s; }
        .btn-danger:hover { background: #fef2f2; }

        /* ── Tab header breadcrumb ── */
        .tab-breadcrumb { display: flex; align-items: center; gap: 6px; margin-bottom: 16px; font-size: 12px; color: #94a3b8; }
        .tab-breadcrumb a { color: #2563eb; text-decoration: none; font-weight: 600; }
        .tab-breadcrumb a:hover { text-decoration: underline; }
        .tab-breadcrumb span { color: #cbd5e1; }

        @media (max-width: 900px) { .edit-profile-wrapper { grid-template-columns: 1fr; } .profile-left-card { position: static; } }
        @media (max-width: 768px) { .dosen-shell { grid-template-columns: 1fr; } .main-content { padding: 14px; } .form-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
<div class="dosen-shell">
    <aside class="sidebar">
        <a class="brand" href="dashboard_dosen.php" aria-label="PrestasiIn dashboard">
            <?= icon_svg("trophy", "brand-icon") ?><span>PrestasiIn</span>
        </a>
        <a class="profile-card" href="profile.php" style="text-decoration:none;cursor:pointer;">
            <div class="avatar avatar-sm" style="background:var(--blue-dark);color:#fff;overflow:hidden;display:flex;align-items:center;justify-content:center;">
                <?php if (
                    !empty($dosenAvatar) &&
                    file_exists("../uploads/avatars/" . $dosenAvatar)
                ): ?>
                    <img src="../uploads/avatars/<?= htmlspecialchars(
                        $dosenAvatar,
                        ENT_QUOTES,
                        "UTF-8",
                    ) ?>" style="width:100%;height:100%;object-fit:cover;">
                <?php else: ?>
                    <?= htmlspecialchars($initials, ENT_QUOTES, "UTF-8") ?>
                <?php endif; ?>
            </div>
            <div class="profile-info">
                <h2><?= htmlspecialchars(
                    $name !== "" ? $name : "Dosen",
                    ENT_QUOTES,
                    "UTF-8",
                ) ?></h2>
                <p>Dosen Pembimbing</p>
                <span><?= htmlspecialchars(
                    $major !== "" ? $major : "-",
                    ENT_QUOTES,
                    "UTF-8",
                ) ?></span>
            </div>
        </a>
        <nav class="menu" aria-label="Menu dosen">
            <a class="menu-item" href="dashboard_dosen.php"><?= icon_svg(
                "layout",
                "menu-icon",
            ) ?>Beranda</a>
            <a class="menu-item" href="tim_bimbingan.php"><?= icon_svg(
                "users",
                "menu-icon",
            ) ?>Tim Bimbingan</a>
            <a class="menu-item" href="verifikasi_dosen.php"><?= icon_svg(
                "check",
                "menu-icon",
            ) ?>Verifikasi Dosen</a>
            <a class="menu-item" href="jadwal.php"><?= icon_svg(
                "calendar",
                "menu-icon",
            ) ?>Jadwal &amp; Agenda</a>
            <a class="menu-item active" href="edit_profile.php"><?= icon_svg(
                "user",
                "menu-icon",
            ) ?>Edit Profil</a>
        </nav>
        <div class="sidebar-footer">
            <a class="footer-link" href="#"><?= icon_svg(
                "help",
                "footer-icon",
            ) ?>Help Center</a>
            <a class="footer-link logout" href="../process/logout.php"><?= icon_svg(
                "logout",
                "footer-icon",
            ) ?>Logout</a>
            <small>© 2025 PrestasiIn – Agra-Tech</small>
        </div>
    </aside>

    <main class="dosen-content">
        <header class="topbar">
            <h1>Edit Profil</h1>
            <div class="top-actions">
                <a class="account-button" href="profile.php" style="text-decoration:none;color:inherit;">
                    <span class="avatar avatar-xs" style="overflow:hidden;display:flex;align-items:center;justify-content:center;">
                        <?php if (
                            !empty($dosenAvatar) &&
                            file_exists("../uploads/avatars/" . $dosenAvatar)
                        ): ?>
                            <img src="../uploads/avatars/<?= htmlspecialchars(
                                $dosenAvatar,
                                ENT_QUOTES,
                                "UTF-8",
                            ) ?>" style="width:100%;height:100%;object-fit:cover;">
                        <?php else: ?>
                            <?= htmlspecialchars(
                                $initials,
                                ENT_QUOTES,
                                "UTF-8",
                            ) ?>
                        <?php endif; ?>
                    </span>
                    <span class="chevron"></span>
                </a>
            </div>
        </header>

        <div class="main-content">
            <?php if (
                $message !== "" &&
                in_array($status, ["success", "error"], true)
            ): ?>
                <div class="flash <?= htmlspecialchars(
                    $status,
                    ENT_QUOTES,
                    "UTF-8",
                ) ?>" style="max-width: 1020px; margin-bottom: 16px;">
                    <?php if ($status === "success"): ?>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 11-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                    <?php else: ?>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    <?php endif; ?>
                    <?= htmlspecialchars($message, ENT_QUOTES, "UTF-8") ?>
                </div>
            <?php endif; ?>

            <div class="edit-profile-wrapper">

                <!-- ── Left Panel ── -->
                <div class="profile-left-card">
                    <!-- Avatar Upload -->
                    <form action="../process/update_lecturer_profile.php" method="post" enctype="multipart/form-data" id="avatarForm">
                        <div class="avatar-section">
                            <div class="avatar-upload-outer">
                                <div class="avatar-ring">
                                    <label for="avatarInput" class="avatar-preview" id="avatarPreview" title="Klik untuk ganti foto">
                                        <?php if (
                                            !empty($dosenAvatar) &&
                                            file_exists(
                                                "../uploads/avatars/" .
                                                    $dosenAvatar,
                                            )
                                        ): ?>
                                            <img src="../uploads/avatars/<?= htmlspecialchars(
                                                $dosenAvatar,
                                                ENT_QUOTES,
                                                "UTF-8",
                                            ) ?>" id="previewImg">
                                        <?php else: ?>
                                            <span id="initialsSpan"><?= htmlspecialchars(
                                                $initials,
                                                ENT_QUOTES,
                                                "UTF-8",
                                            ) ?></span>
                                        <?php endif; ?>
                                    </label>
                                </div>
                                <!-- Camera badge -->
                                <label for="avatarInput" class="avatar-upload-trigger" title="Ubah foto profil">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                                        <path d="M23 19a2 2 0 01-2 2H3a2 2 0 01-2-2V8a2 2 0 012-2h4l2-3h6l2 3h4a2 2 0 012 2z"/>
                                        <circle cx="12" cy="13" r="4"/>
                                    </svg>
                                </label>
                                <!-- Hover drop overlay -->
                                <label for="avatarInput" class="avatar-drop-zone">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="16 16 12 12 8 16"/><line x1="12" y1="12" x2="12" y2="21"/><path d="M20.39 18.39A5 5 0 0018 9h-1.26A8 8 0 103 16.3"/></svg>
                                    Unggah Foto
                                </label>
                                <input type="file" id="avatarInput" name="avatar" accept="image/jpeg,image/png,image/webp,image/gif" onchange="previewAvatar(this)">
                            </div>
                            <p class="avatar-name"><?= htmlspecialchars(
                                $name ?: "Dosen",
                                ENT_QUOTES,
                                "UTF-8",
                            ) ?></p>
                            <p class="avatar-role"><?= htmlspecialchars(
                                $jabatan ?: "Dosen Pembimbing",
                                ENT_QUOTES,
                                "UTF-8",
                            ) ?></p>
                        </div>

                        <div class="photo-hint">JPG, PNG, WebP &bull; Maks. 2 MB &bull; Rasio 1:1</div>

                        <!-- Hidden fields -->
                        <input type="hidden" name="name" value="<?= htmlspecialchars(
                            $name,
                            ENT_QUOTES,
                            "UTF-8",
                        ) ?>">
                        <input type="hidden" name="email" value="<?= htmlspecialchars(
                            $email,
                            ENT_QUOTES,
                            "UTF-8",
                        ) ?>">
                        <input type="hidden" name="expertise" value="<?= htmlspecialchars(
                            $bidangUtama,
                            ENT_QUOTES,
                            "UTF-8",
                        ) ?>">
                        <input type="hidden" name="availability" value="<?= htmlspecialchars(
                            $jabatan,
                            ENT_QUOTES,
                            "UTF-8",
                        ) ?>">
                        <input type="hidden" name="bio" value="<?= htmlspecialchars(
                            $bio,
                            ENT_QUOTES,
                            "UTF-8",
                        ) ?>">

                        <div id="avatarSaveRow" class="avatar-save-row">
                            <button type="submit" class="btn-save-photo">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                                Simpan Foto Profil
                            </button>
                            <p style="text-align:center;font-size:11px;color:#94a3b8;margin:6px 0 0;" id="avatarFileName"></p>
                        </div>
                    </form>

                    <!-- Nav -->
                    <nav class="left-nav">
                        <a href="?tab=profil" class="left-nav-item <?= $activeTab ===
                        "profil"
                            ? "active"
                            : "" ?>">
                            <?= icon_svg("user") ?> Info Profil
                        </a>
                        <a href="?tab=keahlian" class="left-nav-item <?= $activeTab ===
                        "keahlian"
                            ? "active"
                            : "" ?>">
                            <?= icon_svg("star") ?> Keahlian &amp; Spesialisasi
                            <?php if (
                                !empty($expertiseTags)
                            ): ?><span class="left-nav-badge"><?= count(
    $expertiseTags,
) ?></span><?php endif; ?>
                        </a>
                        <a href="?tab=dokumen" class="left-nav-item <?= $activeTab ===
                        "dokumen"
                            ? "active"
                            : "" ?>">
                            <?= icon_svg("document-text") ?> Dokumen Pendukung
                            <?php if (
                                !empty($documents)
                            ): ?><span class="left-nav-badge"><?= count(
    $documents,
) ?></span><?php endif; ?>
                        </a>
                        <a href="?tab=keamanan" class="left-nav-item <?= $activeTab ===
                        "keamanan"
                            ? "active"
                            : "" ?>">
                            <?= icon_svg("shield-check") ?> Keamanan Akun
                        </a>
                    </nav>
                    <div class="left-nav-footer">
                        <a href="profile.php">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                            Lihat Profil Publik
                        </a>
                    </div>
                </div>
                <!-- end left panel -->

                <!-- ── Right Panel ── -->
                <div>
                    <!-- Breadcrumb -->
                    <div class="tab-breadcrumb">
                        <a href="profile.php">Profil</a>
                        <span>›</span>
                        <span>Edit Profil</span>
                        <span>›</span>
                        <strong style="color:#1e293b;"><?= htmlspecialchars(
                            $tabConfig[$activeTab]["label"],
                            ENT_QUOTES,
                            "UTF-8",
                        ) ?></strong>
                    </div>

                    <?php if ($activeTab === "profil"): ?>
                    <!-- ══ Tab: Info Profil ══ -->
                    <div class="edit-card">
                        <div class="edit-card-header">
                            <h2>Informasi Profil</h2>
                            <p>Perbarui data diri dan informasi profesional Anda.</p>
                        </div>
                        <div class="edit-card-body">
                            <form action="../process/update_lecturer_profile.php" method="post" enctype="multipart/form-data">
                                <div class="section-label">Data Diri</div>
                                <div class="form-grid">
                                    <div class="field">
                                        <label for="name">Nama Lengkap</label>
                                        <input id="name" name="name" type="text" maxlength="100" required value="<?= htmlspecialchars(
                                            $name,
                                            ENT_QUOTES,
                                            "UTF-8",
                                        ) ?>" placeholder="Nama lengkap beserta gelar">
                                    </div>
                                    <div class="field">
                                        <label for="email">Email Institusi</label>
                                        <input id="email" name="email" type="email" maxlength="100" required value="<?= htmlspecialchars(
                                            $email,
                                            ENT_QUOTES,
                                            "UTF-8",
                                        ) ?>">
                                    </div>
                                    <div class="field">
                                        <label for="expertise">Bidang Utama</label>
                                        <select id="expertise" name="expertise">
                                            <option value="" <?= empty(
                                                $bidangUtama
                                            )
                                                ? "selected"
                                                : "" ?>>Pilih bidang utama</option>
                                            <?php foreach (
                                                $bidangOptions
                                                as $opt
                                            ): ?>
                                            <option value="<?= htmlspecialchars(
                                                $opt,
                                                ENT_QUOTES,
                                                "UTF-8",
                                            ) ?>" <?= strcasecmp(
    $opt,
    $bidangUtama,
) === 0
    ? "selected"
    : "" ?>>
                                                <?= htmlspecialchars(
                                                    $opt,
                                                    ENT_QUOTES,
                                                    "UTF-8",
                                                ) ?>
                                            </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="field">
                                        <label for="availability">Jabatan Fungsional</label>
                                        <input id="availability" name="availability" type="text" maxlength="100" value="<?= htmlspecialchars(
                                            $jabatan,
                                            ENT_QUOTES,
                                            "UTF-8",
                                        ) ?>" placeholder="Contoh: Lektor, Asisten Ahli">
                                    </div>
                                    <div class="field full">
                                        <label for="bio">Bio / Deskripsi</label>
                                        <textarea id="bio" name="bio" maxlength="2000" placeholder="Tuliskan bio singkat mengenai diri Anda..."><?= htmlspecialchars(
                                            $bio,
                                            ENT_QUOTES,
                                            "UTF-8",
                                        ) ?></textarea>
                                        <span class="field-hint">Maksimal 2000 karakter</span>
                                    </div>
                                </div>
                                <div class="form-actions">
                                    <button type="submit" class="btn-primary">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="width:14px;height:14px;"><polyline points="20 6 9 17 4 12"/></svg>
                                        Simpan Perubahan
                                    </button>
                                    <a href="profile.php" class="btn-secondary">Batal</a>
                                </div>
                            </form>
                        </div>
                    </div>

                    <?php elseif ($activeTab === "keahlian"): ?>
                    <!-- ══ Tab: Keahlian ══ -->
                    <div class="edit-card">
                        <div class="edit-card-header">
                            <h2>Keahlian &amp; Spesialisasi</h2>
                            <p>Tambahkan tag keahlian teknis dan bidang penelitian Anda.</p>
                        </div>
                        <div class="edit-card-body">
                            <div class="section-label">Keahlian yang Tersimpan (<?= count(
                                $expertiseTags,
                            ) ?>)</div>
                            <div class="suggestion-wrapper">
                                <div class="tag-input-wrap" id="tagWrap" onclick="document.getElementById('tagTextInput').focus()">
                                    <?php foreach ($expertiseTags as $tag): ?>
                                    <span class="tag-chip" data-id="<?= (int) $tag[
                                        "id"
                                    ] ?>">
                                        <?= htmlspecialchars(
                                            $tag["expertise_name"],
                                            ENT_QUOTES,
                                            "UTF-8",
                                        ) ?>
                                        <button type="button" onclick="removeTag(<?= (int) $tag[
                                            "id"
                                        ] ?>, this)" title="Hapus">×</button>
                                    </span>
                                    <?php endforeach; ?>
                                    <input type="text" id="tagTextInput" class="tag-text-input" placeholder="<?= empty(
                                        $expertiseTags
                                    )
                                        ? "Ketik keahlian lalu tekan Enter..."
                                        : "Tambah keahlian..." ?>" autocomplete="off" oninput="showSuggestions(this.value)" onkeydown="handleTagKey(event)">
                                </div>
                                <div class="expertise-suggestions" id="expSuggestions">
                                    <?php foreach ($bidangOptions as $opt): ?>
                                    <div class="expertise-suggestion-item" onclick="addTagFromSuggestion('<?= htmlspecialchars(
                                        $opt,
                                        ENT_QUOTES,
                                        "UTF-8",
                                    ) ?>')"><?= htmlspecialchars(
    $opt,
    ENT_QUOTES,
    "UTF-8",
) ?></div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <p class="field-hint" style="margin-top: 8px;">Tekan <kbd style="background:#f1f5f9;border:1px solid #e2e8f0;border-radius:4px;padding:1px 5px;font-size:11px;">Enter</kbd> atau <kbd style="background:#f1f5f9;border:1px solid #e2e8f0;border-radius:4px;padding:1px 5px;font-size:11px;">Tab</kbd> untuk menambahkan keahlian baru.</p>
                        </div>
                    </div>

                    <?php elseif ($activeTab === "dokumen"): ?>
                    <!-- ══ Tab: Dokumen ══ -->
                    <div class="edit-card">
                        <div class="edit-card-header">
                            <h2>Dokumen Pendukung</h2>
                            <p>Unggah CV, sertifikat, atau berkas akademik lainnya.</p>
                        </div>
                        <div class="edit-card-body">
                            <form action="../process/upload_lecturer_doc.php" method="post" enctype="multipart/form-data" id="docUploadForm">
                                <div class="section-label">Unggah Dokumen Baru</div>
                                <div class="form-grid" style="margin-bottom: 16px;">
                                    <div class="field">
                                        <label for="doc_name">Nama Dokumen</label>
                                        <input id="doc_name" name="document_name" type="text" required maxlength="255" placeholder="Contoh: CV 2025">
                                    </div>
                                    <div class="field">
                                        <label for="doc_type">Tipe Dokumen</label>
                                        <select id="doc_type" name="document_type">
                                            <option value="CV">CV / Resume</option>
                                            <option value="Sertifikasi">Sertifikasi</option>
                                            <option value="SK">SK / Surat Keterangan</option>
                                            <option value="Publikasi">Publikasi / Jurnal</option>
                                            <option value="Lainnya">Lainnya</option>
                                        </select>
                                    </div>
                                    <div class="field full">
                                        <label for="doc_file">File Dokumen</label>
                                        <label class="doc-upload-area" for="doc_file" id="docUploadLabel">
                                            <div class="upload-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="16 16 12 12 8 16"/><line x1="12" y1="12" x2="12" y2="21"/><path d="M20.39 18.39A5 5 0 0018 9h-1.26A8 8 0 103 16.3"/></svg></div>
                                            <strong>Klik untuk pilih file</strong>
                                            PDF, DOC, DOCX, ZIP — Maks. 5MB
                                        </label>
                                        <input type="file" id="doc_file" name="doc_file" accept=".pdf,.doc,.docx,.zip" style="display:none;" onchange="updateDocLabel(this)">
                                    </div>
                                </div>
                                <button type="submit" class="btn-primary">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="width:14px;height:14px;"><polyline points="16 16 12 12 8 16"/><line x1="12" y1="12" x2="12" y2="21"/></svg>
                                    Unggah Dokumen
                                </button>
                            </form>

                            <hr class="section-sep">
                            <div class="section-label">Dokumen Tersimpan (<?= count(
                                $documents,
                            ) ?>)</div>

                            <?php if (empty($documents)): ?>
                                <div style="text-align:center;padding:24px;color:#94a3b8;font-size:13px;">Belum ada dokumen yang diunggah.</div>
                            <?php else: ?>
                                <div class="doc-list">
                                    <?php foreach ($documents as $doc): ?>
                                    <?php
                                    $ext = strtoupper(
                                        pathinfo(
                                            $doc["file_path"],
                                            PATHINFO_EXTENSION,
                                        ),
                                    );
                                    $typeColors = [
                                        "PDF" => "#dbeafe",
                                        "ZIP" => "#fef9c3",
                                        "DOC" => "#e0e7ff",
                                        "DOCX" => "#e0e7ff",
                                    ];
                                    $bgColor = $typeColors[$ext] ?? "#f3f4f6";
                                    ?>
                                    <div class="doc-list-item" id="doc-<?= (int) $doc[
                                        "id"
                                    ] ?>">
                                        <div class="doc-type-badge" style="background:<?= $bgColor ?>;"><?= $ext ?></div>
                                        <div class="doc-info">
                                            <strong><?= htmlspecialchars(
                                                $doc["document_name"],
                                                ENT_QUOTES,
                                                "UTF-8",
                                            ) ?></strong>
                                            <span><?= htmlspecialchars(
                                                $doc["document_type"] ?? "-",
                                                ENT_QUOTES,
                                                "UTF-8",
                                            ) ?> &bull; <?= !empty(
     $doc["uploaded_at"]
 )
     ? date("d M Y", strtotime($doc["uploaded_at"]))
     : "-" ?></span>
                                        </div>
                                        <div class="doc-actions">
                                            <a href="../uploads/docs/<?= htmlspecialchars(
                                                $doc["file_path"],
                                                ENT_QUOTES,
                                                "UTF-8",
                                            ) ?>" target="_blank" class="btn-doc-view">Lihat</a>
                                            <button class="btn-doc-del" onclick="deleteDoc(<?= (int) $doc[
                                                "id"
                                            ] ?>, this)">Hapus</button>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php elseif ($activeTab === "keamanan"): ?>
                    <!-- ══ Tab: Keamanan ══ -->
                    <div class="edit-card">
                        <div class="edit-card-header">
                            <h2>Keamanan Akun</h2>
                            <p>Perbarui kata sandi akun Anda secara berkala untuk keamanan optimal.</p>
                        </div>
                        <div class="edit-card-body">
                            <form action="../process/update_password.php" method="post" id="passwordForm">
                                <div class="section-label">Ganti Kata Sandi</div>
                                <div class="form-grid">
                                    <div class="field full">
                                        <label for="current_password">Kata Sandi Saat Ini</label>
                                        <div class="password-field-wrap">
                                            <input id="current_password" name="current_password" type="password" required placeholder="Masukkan kata sandi saat ini">
                                            <button type="button" class="toggle-pw" onclick="togglePw('current_password', this)"><?= icon_svg(
                                                "eye",
                                            ) ?></button>
                                        </div>
                                    </div>
                                    <div class="field">
                                        <label for="new_password">Kata Sandi Baru</label>
                                        <div class="password-field-wrap">
                                            <input id="new_password" name="new_password" type="password" required minlength="8" placeholder="Minimal 8 karakter" oninput="checkStrength(this.value)">
                                            <button type="button" class="toggle-pw" onclick="togglePw('new_password', this)"><?= icon_svg(
                                                "eye",
                                            ) ?></button>
                                        </div>
                                        <div class="pw-strength" id="pwStrength" style="display:none;">
                                            <div class="pw-strength-bar"><div class="pw-strength-fill" id="pwFill"></div></div>
                                            <div class="pw-strength-text" id="pwText"></div>
                                        </div>
                                    </div>
                                    <div class="field">
                                        <label for="confirm_password">Konfirmasi Kata Sandi Baru</label>
                                        <div class="password-field-wrap">
                                            <input id="confirm_password" name="confirm_password" type="password" required placeholder="Ulangi kata sandi baru">
                                            <button type="button" class="toggle-pw" onclick="togglePw('confirm_password', this)"><?= icon_svg(
                                                "eye",
                                            ) ?></button>
                                        </div>
                                    </div>
                                </div>

                                <div class="pw-tips">
                                    <strong>Tips:</strong> Gunakan kombinasi huruf besar, kecil, angka, dan simbol untuk kata sandi yang kuat.
                                </div>

                                <div class="form-actions">
                                    <button type="submit" class="btn-primary">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="width:14px;height:14px;"><polyline points="20 6 9 17 4 12"/></svg>
                                        Perbarui Kata Sandi
                                    </button>
                                    <a href="profile.php" class="btn-secondary">Batal</a>
                                </div>
                            </form>

                            <div class="danger-zone">
                                <h4>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:14px;height:14px;"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                                    Zona Berbahaya
                                </h4>
                                <p>Tindakan berikut bersifat permanen dan tidak dapat dibatalkan. Pastikan Anda memahami risikonya sebelum melanjutkan.</p>
                                <button type="button" class="btn-danger" onclick="alert('Fitur hapus akun memerlukan konfirmasi admin. Hubungi IT Support.')">
                                    Hapus Akun Saya
                                </button>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                </div>
                <!-- end right -->
            </div>
            <!-- end wrapper -->
        </div>
    </main>
</div>

<script>
// ── Avatar Preview ──
function previewAvatar(input) {
    if (!input.files || !input.files[0]) return;
    const file = input.files[0];

    // Validate size (2MB)
    if (file.size > 2 * 1024 * 1024) {
        alert('Ukuran foto terlalu besar. Maksimal 2MB.');
        input.value = '';
        return;
    }

    const reader = new FileReader();
    reader.onload = function(e) {
        const wrap = document.getElementById('avatarPreview');
        wrap.innerHTML = '<img src="' + e.target.result + '" style="width:100%;height:100%;object-fit:cover;border-radius:50%;">';
    };
    reader.readAsDataURL(file);

    document.getElementById('avatarSaveRow').style.display = 'block';
    const nameEl = document.getElementById('avatarFileName');
    if (nameEl) {
        const sizeKB = Math.round(file.size / 1024);
        nameEl.textContent = file.name + ' (' + (sizeKB > 1024 ? (sizeKB/1024).toFixed(1)+'MB' : sizeKB+'KB') + ')';
    }
}

// ── Tag Input (Keahlian) ──
const allSuggestions = <?= json_encode($bidangOptions) ?>;

function showSuggestions(val) {
    const box = document.getElementById('expSuggestions');
    if (!box) return;
    const items = box.querySelectorAll('.expertise-suggestion-item');
    const lc = val.toLowerCase();
    let visible = 0;
    items.forEach(el => {
        const match = !lc || el.textContent.toLowerCase().includes(lc);
        el.style.display = match ? '' : 'none';
        if (match) visible++;
    });
    box.style.display = visible > 0 ? 'block' : 'none';
}

document.addEventListener('click', function(e) {
    if (!e.target.closest('.suggestion-wrapper')) {
        const box = document.getElementById('expSuggestions');
        if (box) box.style.display = 'none';
    }
});

function handleTagKey(e) {
    if (e.key === 'Enter' || e.key === 'Tab') {
        e.preventDefault();
        const val = e.target.value.trim();
        if (val) addTag(val);
    }
}

function addTag(name) {
    fetch('../process/update_expertise.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'action=add&name=' + encodeURIComponent(name)
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            const chip = createChip(data.id, name);
            const inputEl = document.getElementById('tagTextInput');
            document.getElementById('tagWrap').insertBefore(chip, inputEl);
            inputEl.value = '';
            inputEl.placeholder = 'Tambah keahlian...';
            document.getElementById('expSuggestions').style.display = 'none';
        } else {
            alert(data.message || 'Gagal menambahkan keahlian.');
        }
    })
    .catch(() => alert('Terjadi kesalahan koneksi.'));
}

function addTagFromSuggestion(name) {
    document.getElementById('tagTextInput').value = name;
    document.getElementById('expSuggestions').style.display = 'none';
    addTag(name);
}

function createChip(id, name) {
    const span = document.createElement('span');
    span.className = 'tag-chip';
    span.dataset.id = id;
    span.innerHTML = escHtml(name) + ' <button type="button" onclick="removeTag(' + id + ', this)" title="Hapus">&times;</button>';
    return span;
}

function removeTag(id, btn) {
    if (!confirm('Hapus keahlian ini?')) return;
    fetch('../process/update_expertise.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'action=delete&id=' + id
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) btn.closest('.tag-chip').remove();
        else alert(data.message || 'Gagal menghapus keahlian.');
    });
}

// ── Password Toggle ──
function togglePw(fieldId, btn) {
    const f = document.getElementById(fieldId);
    if (f.type === 'password') { f.type = 'text'; btn.style.color = 'var(--blue)'; }
    else { f.type = 'password'; btn.style.color = ''; }
}

// ── Password Strength ──
function checkStrength(val) {
    const el = document.getElementById('pwStrength');
    const fill = document.getElementById('pwFill');
    const text = document.getElementById('pwText');
    if (!el) return;
    if (!val) { el.style.display = 'none'; return; }
    el.style.display = 'block';
    let score = 0;
    if (val.length >= 8) score++;
    if (val.length >= 12) score++;
    if (/[A-Z]/.test(val)) score++;
    if (/[0-9]/.test(val)) score++;
    if (/[^A-Za-z0-9]/.test(val)) score++;
    const levels = [
        { pct: '20%', color: '#ef4444', label: 'Sangat Lemah', textColor: '#ef4444' },
        { pct: '40%', color: '#f97316', label: 'Lemah', textColor: '#f97316' },
        { pct: '60%', color: '#eab308', label: 'Sedang', textColor: '#ca8a04' },
        { pct: '80%', color: '#22c55e', label: 'Kuat', textColor: '#16a34a' },
        { pct: '100%', color: '#10b981', label: 'Sangat Kuat', textColor: '#059669' },
    ];
    const lvl = levels[Math.min(score - 1, 4)] || levels[0];
    fill.style.width = lvl.pct; fill.style.background = lvl.color;
    text.textContent = lvl.label; text.style.color = lvl.textColor;
}

// ── Password Confirm Validation ──
const pwForm = document.getElementById('passwordForm');
if (pwForm) {
    pwForm.addEventListener('submit', function(e) {
        const np = document.getElementById('new_password').value;
        const cp = document.getElementById('confirm_password').value;
        if (np !== cp) {
            e.preventDefault();
            alert('Kata sandi baru dan konfirmasi tidak cocok.');
        }
    });
}

// ── Doc Upload Label ──
function updateDocLabel(input) {
    const label = document.getElementById('docUploadLabel');
    if (input.files && input.files[0]) {
        const f = input.files[0];
        const sizeKB = Math.round(f.size / 1024);
        label.innerHTML = '<div class="upload-icon" style="background:#d1fae5;"><svg viewBox="0 0 24 24" fill="none" stroke="#16a34a" stroke-width="2" style="width:20px;height:20px;"><polyline points="20 6 9 17 4 12"/></svg></div><strong>' + escHtml(f.name) + '</strong>' + (sizeKB > 1024 ? (sizeKB/1024).toFixed(1)+'MB' : sizeKB+'KB');
        label.style.borderColor = '#22c55e';
        label.style.background = '#f0fdf4';
    }
}

// ── Delete Doc ──
function deleteDoc(id, btn) {
    if (!confirm('Hapus dokumen ini?')) return;
    fetch('../process/delete_lecturer_doc.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'doc_id=' + id
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) document.getElementById('doc-' + id).remove();
        else alert(data.message || 'Gagal menghapus dokumen.');
    });
}

function escHtml(str) {
    const d = document.createElement('div');
    d.textContent = str;
    return d.innerHTML;
}
</script>
</body>
</html>
