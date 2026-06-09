<?php
session_start();
require_once '../config/koneksi.php';
require_once '../components/icons.php';

// Auth guard
if (!isset($_SESSION['user'])) {
    header('Location: ../login.php');
    exit;
}
if ($_SESSION['user']['role'] !== 'student') {
    echo 'Akses ditolak.';
    exit;
}

$user = $_SESSION['user'];
$user_id = (int) $user['id'];

// ── Inisial avatar ───────────────────────────────────────────────
$rawName = $user['name'] ?? 'Mahasiswa';
$nameParts = preg_split('/\s+/', trim($rawName));
$initials = '';
foreach ($nameParts as $part) {
    $initials .= strtoupper(substr($part, 0, 1));
    if (strlen($initials) >= 2)
        break;
}
$initials = $initials ?: 'M';

// ── Ambil semua prestasi milik user ─────────────────────────────
$achievements = [];
$stmt = $conn->prepare("
    SELECT
        a.id,
        a.competition_name,
        a.achievement_title,
        a.level,
        a.year,
        a.certificate_file,
        a.description,
        a.created_at,
        a.verification_status,
        a.rejection_reason,
        u.name AS verified_by_name
    FROM achievements a
    LEFT JOIN users u ON a.verified_by = u.id
    WHERE a.user_id = ?
    ORDER BY a.created_at DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $achievements[] = $row;
}
$stmt->close();

// ── Hitung ringkasan ─────────────────────────────────────────────
$total = count($achievements);
$approved = count(array_filter($achievements, fn($a) => $a['verification_status'] === 'approved'));
$pending = count(array_filter($achievements, fn($a) => $a['verification_status'] === 'pending'));
$rejected = count(array_filter($achievements, fn($a) => $a['verification_status'] === 'rejected'));

// ── Notif unread (untuk badge topbar) ────────────────────────────
$notif_unread = 0;
$nq = $conn->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
$nq->bind_param("i", $user_id);
$nq->execute();
$nq->bind_result($notif_unread);
$nq->fetch();
$nq->close();

// ── Pesan dari achievement_process.php (via redirect query string) ─
$toast_status = '';
$toast_msg    = '';
if (!empty($_GET['status']) && !empty($_GET['msg'])) {
    $toast_status = in_array($_GET['status'], ['success','error'], true)
        ? $_GET['status'] : '';
    $toast_msg    = htmlspecialchars(strip_tags($_GET['msg']));
}

// ── Helper: level badge label ────────────────────────────────────
function levelLabel(string $lvl): string
{
    return match ($lvl) {
        'internal' => 'Internal',
        'regional' => 'Regional',
        'nasional' => 'Nasional',
        'internasional' => 'Internasional',
        default => ucfirst($lvl),
    };
}

// ── Helper: warna kartu berdasarkan status ───────────────────────
function cardAccent(string $status): string
{
    return match ($status) {
        'approved' => 'accent-blue',
        'pending' => 'accent-orange',
        'rejected' => 'accent-red',
        default => 'accent-gray',
    };
}

// ── Helper: ikon banner berdasarkan status ───────────────────────
function bannerIcon(string $status): string
{
    return match ($status) {
        'approved' => '
            <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="rgba(255,255,255,0.9)" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="12" cy="8" r="6"/><path d="M8 14l-4 8h16l-4-8"/>
            </svg>',
        'pending' => '
            <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="rgba(255,255,255,0.9)" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
              <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
            </svg>',
        'rejected' => '
            <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="rgba(255,255,255,0.9)" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/>
            </svg>',
        default => '🏆',
    };
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Achievements – PrestasiIn</title>
    <link rel="stylesheet" href="../assets/css/dashboard_mahasiswa.css">
    <link rel="stylesheet" href="../assets/css/achievements.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        /* ── Fix: card-banner icon centering ── */
        .card-banner {
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
        }

        .card-banner svg {
            display: block;
            flex-shrink: 0;
            width: 32px !important;
            height: 32px !important;
        }

        /* ── Fix: upload-icon size ── */
        .upload-icon {
            width: 16px !important;
            height: 16px !important;
            flex-shrink: 0;
        }

        /* ── Fix: analytics-link SVG size ── */
        .btn-upload-new svg:not(.upload-icon) {
            width: 16px !important;
            height: 16px !important;
            flex-shrink: 0;
        }
    </style>
</head>

<body>
    <div class="dashboard-shell">

        <!-- ═══ SIDEBAR ═══ -->
        <aside class="sidebar">
            <a class="brand" href="dashboard_mahasiswa.php" aria-label="PrestasiIn dashboard">
                <?= icon_svg('trophy', 'brand-icon') ?>
                <span>PrestasiIn</span>
            </a>

            <a class="profile-card" href="profile.php" style="text-decoration:none;cursor:pointer;" title="Lihat Profil">
                <div class="avatar avatar-sm"><?= htmlspecialchars($initials) ?></div>
                <div class="profile-info">
                    <h2><?= htmlspecialchars($user['name'] ?? '') ?></h2>
                    <p>NRP <?= htmlspecialchars($user['nim'] ?? '') ?></p>
                    <?php if (!empty($user['major'])): ?>
                        <span><?= htmlspecialchars($user['major']) ?></span>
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
                <small>© 2025 PrestasiIn – Agra-Tech</small>
            </div>
        </aside>

        <!-- ═══ KONTEN UTAMA ═══ -->
        <main class="content">

            <!-- Topbar -->
            <header class="topbar">
                <h1>
                    <a href="dashboard_mahasiswa.php" class="breadcrumb-link">Mahasiswa</a>
                    <span class="breadcrumb-sep">›</span>
                    Achievement
                </h1>
                <div class="top-actions" aria-label="Aksi cepat">
                    <button class="icon-button" type="button" aria-label="Cari">
                        <?= icon_svg('search') ?>
                    </button>
                    <a class="icon-button has-badge" href="notifications.php" aria-label="Notifikasi">
                        <?= icon_svg('bell') ?>
                        <?php if ($notif_unread > 0): ?>
                            <span class="badge-dot"><?= $notif_unread ?></span>
                        <?php endif; ?>
                    </a>
                    <a class="icon-button" href="profile.php" aria-label="Pengaturan">
                        <?= icon_svg('settings') ?>
                    </a>
                    <a class="account-button" href="profile.php" aria-label="Akun">
                        <span class="avatar avatar-xs"><?= htmlspecialchars($initials) ?></span>
                        <span class="chevron"></span>
                    </a>
                </div>
            </header>

            <!-- Page Header -->
            <div class="ach-header">
                <div>
                    <h1>Prestasi Saya</h1>
                    <p>Semua pencapaian dan sertifikat yang telah kamu raih</p>
                </div>
                <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
                    <a class="btn-upload-new" href="achievement_analytics.php" style="background:#fff;color:#1f73c9;border:1.5px solid #bfdbfe;">
                        <?= icon_svg('activity') ?>
                        Analytics
                    </a>
                    <button class="btn-upload-new" onclick="openModal()">
                        <svg class="upload-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
                            stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                            <polyline points="17 8 12 3 7 8" />
                            <line x1="12" y1="3" x2="12" y2="15" />
                        </svg>
                        Upload Prestasi Baru
                    </button>
                </div>
            </div>

            <!-- Stat Pills -->
            <div class="stat-pills">
                <span class="stat-pill pill-total">🏆 <?= $total ?> Total Prestasi</span>
                <span class="stat-pill pill-approved">✅ <?= $approved ?> Terverifikasi</span>
                <span class="stat-pill pill-pending">⏰ <?= $pending ?> Pending</span>
                <span class="stat-pill pill-rejected">❌ <?= $rejected ?> Ditolak</span>
            </div>

            <!-- Filter Tabs + Sort -->
            <div class="filter-row">
                <div class="filter-tabs">
                    <button class="tab-btn active" data-filter="semua"
                        onclick="filterCards('semua',    this)">Semua</button>
                    <button class="tab-btn" data-filter="approved"
                        onclick="filterCards('approved', this)">Terverifikasi</button>
                    <button class="tab-btn" data-filter="pending"
                        onclick="filterCards('pending',  this)">Pending</button>
                    <button class="tab-btn" data-filter="rejected"
                        onclick="filterCards('rejected', this)">Ditolak</button>
                </div>
                <select class="sort-select" id="sortSelect" onchange="sortCards()">
                    <option value="newest">Urutkan: Terbaru</option>
                    <option value="oldest">Urutkan: Terlama</option>
                    <option value="az">Nama A–Z</option>
                </select>
            </div>

            <!-- Achievement Cards Grid -->
            <div class="ach-grid" id="achGrid">

                <?php if (empty($achievements)): ?>
                    <div class="empty-state">
                        <div class="es-icon">🏅</div>
                        <p>Kamu belum menambahkan prestasi apapun.<br>Klik "Upload Prestasi Baru" untuk memulai.</p>
                    </div>
                <?php else: ?>

                    <?php foreach ($achievements as $ach):
                        $status = $ach['verification_status'] ?? 'pending';
                        $dateLabel = $ach['year'] ?? '-';
                        ?>
                        <div class="ach-card <?= cardAccent($status) ?>" data-status="<?= htmlspecialchars($status) ?>"
                            data-title="<?= htmlspecialchars(strtolower($ach['achievement_title'] ?? '')) ?>"
                            data-date="<?= htmlspecialchars($ach['created_at']) ?>">

                            <!-- Colored banner top -->
                            <div class="card-banner">
                                <?= bannerIcon($status) ?>
                            </div>

                            <!-- Status corner badge -->
                            <div class="card-status-badge badge-<?= $status ?>">
                                <?php if ($status === 'approved'): ?>
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="rgba(255,255,255,0.9)"
                                        stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                        <polyline points="20 6 9 17 4 12" />
                                    </svg>
                                <?php elseif ($status === 'pending'): ?>
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="rgba(255,255,255,0.9)"
                                        stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                        <circle cx="12" cy="12" r="10" />
                                        <polyline points="12 6 12 12 16 14" />
                                    </svg>
                                <?php else: ?>
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="rgba(255,255,255,0.9)"
                                        stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                        <line x1="18" y1="6" x2="6" y2="18" />
                                        <line x1="6" y1="6" x2="18" y2="18" />
                                    </svg>
                                <?php endif; ?>
                            </div>

                            <!-- Card body -->
                            <div class="card-body">
                                <div class="card-title">
                                    <?= htmlspecialchars($ach['achievement_title'] ?? 'Prestasi') ?> —
                                    <?= htmlspecialchars($ach['competition_name'] ?? '') ?>
                                </div>

                                <div class="card-meta">
                                    <div class="card-meta-row">
                                        <span class="mi">🏛️</span>
                                        <?= htmlspecialchars($ach['description'] ?? 'Kategori') ?>
                                        · <?= htmlspecialchars(levelLabel($ach['level'] ?? 'nasional')) ?>
                                    </div>
                                    <div class="card-meta-row">
                                        <span class="mi">🏛️</span>
                                        <?= htmlspecialchars($ach['competition_name'] ?? '') ?>
                                    </div>
                                    <div class="card-meta-row">
                                        <span class="mi">📅</span>
                                        <?= htmlspecialchars((string) $dateLabel) ?>
                                    </div>
                                </div>

                                <div class="card-divider"></div>

                                <?php if ($status === 'approved'): ?>
                                    <!-- TERVERIFIKASI -->
                                    <div class="card-status-line status-approved">
                                        ✅ Terverifikasi oleh <?= htmlspecialchars($ach['verified_by_name'] ?? 'Dosen') ?>
                                    </div>
                                    <div class="card-action-row">
                                        <?php if ($ach['certificate_file']): ?>
                                            <a class="link-sertif" href="../<?= htmlspecialchars($ach['certificate_file']) ?>"
                                                target="_blank">
                                                Lihat Sertifikat →
                                            </a>
                                        <?php else: ?>
                                            <span class="link-sertif" style="color:var(--muted);">Tidak ada sertifikat</span>
                                        <?php endif; ?>
                                        <span class="poin-badge">★ +150 Poin</span>
                                    </div>

                                <?php elseif ($status === 'pending'): ?>
                                    <!-- PENDING -->
                                    <div class="card-status-line status-pending">
                                        ⏰ Menunggu Verifikasi Dosen
                                    </div>
                                    <div class="hint-upload">Upload ulang dokumen?</div>

                                <?php else: ?>
                                    <!-- DITOLAK -->
                                    <div class="card-status-line status-rejected">
                                        ⊘ Ditolak — <?php if ($ach['rejection_reason']): ?>
                                            <span style="font-weight:500;"><?= htmlspecialchars($ach['rejection_reason']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <button class="btn-upload-ulang"
                                        onclick="openModalReupload(<?= (int) $ach['id'] ?>, '<?= htmlspecialchars(addslashes($ach['competition_name'] ?? ''), ENT_QUOTES) ?>')">
                                        Upload Ulang
                                    </button>
                                <?php endif; ?>

                            </div><!-- /card-body -->
                        </div><!-- /ach-card -->
                    <?php endforeach; ?>
                <?php endif; ?>

            </div><!-- /ach-grid -->

        </main><!-- /content -->

    </div><!-- /dashboard-shell -->


    <!-- ═══ MODAL: Tambah / Edit Prestasi ═══ -->
    <div class="modal-overlay" id="uploadModal" onclick="closeModalOnOverlay(event)">
        <div class="modal-box modal-box--lg">

            <!-- Header -->
            <div class="modal-header">
                <div class="modal-header-left">
                    <h2 id="modalTitle">Tambah Prestasi Baru</h2>
                    <span class="modal-draft-badge" id="modalDraftBadge">DRAFT</span>
                </div>
                <button class="modal-close" onclick="closeModal()" aria-label="Tutup">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>

            <!-- Form -->
            <form action="../process/achievement_process.php" method="POST"
                  enctype="multipart/form-data" id="achievementForm">
                <input type="hidden" name="action" value="upload">
                <input type="hidden" name="achievement_id" value="">

                <div class="modal-body">

                    <div class="mfg">
                        <label class="mfl">Nama Lomba <span class="req">*</span></label>
                        <input type="text" name="competition_name" class="mfi" placeholder="GEMASTIK XVII" required>
                    </div>

                    <div class="mfg">
                        <label class="mfl">Penyelenggara</label>
                        <input type="text" name="penyelenggara" class="mfi" placeholder="Kemendikbudristek RI">
                    </div>

                    <div class="modal-row-2">
                        <div class="mfg">
                            <label class="mfl">Kategori <span class="req">*</span></label>
                            <div class="mf-select-wrap">
                                <select name="kategori" class="mfi" required>
                                    <option value="">Pilih kategori</option>
                                    <option value="Teknologi Informasi">Teknologi Informasi</option>
                                    <option value="Keamanan Siber">Keamanan Siber</option>
                                    <option value="Kecerdasan Buatan">Kecerdasan Buatan</option>
                                    <option value="Sains Data">Sains Data</option>
                                    <option value="Matematika">Matematika</option>
                                    <option value="Fisika">Fisika</option>
                                    <option value="Kimia">Kimia</option>
                                    <option value="Bisnis &amp; Kewirausahaan">Bisnis &amp; Kewirausahaan</option>
                                    <option value="Desain &amp; Seni">Desain &amp; Seni</option>
                                    <option value="Olahraga">Olahraga</option>
                                    <option value="Lainnya">Lainnya</option>
                                </select>
                                <svg class="mf-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 12 15 18 9"/></svg>
                            </div>
                        </div>
                        <div class="mfg">
                            <label class="mfl">Tingkat <span class="req">*</span></label>
                            <div class="mf-select-wrap">
                                <select name="level" class="mfi" required>
                                    <option value="">Pilih tingkat</option>
                                    <option value="internal">Internal</option>
                                    <option value="regional">Regional</option>
                                    <option value="nasional">Nasional</option>
                                    <option value="internasional">Internasional</option>
                                </select>
                                <svg class="mf-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 12 15 18 9"/></svg>
                            </div>
                        </div>
                    </div>

                    <div class="modal-row-2">
                        <div class="mfg">
                            <label class="mfl">Peringkat / Pencapaian <span class="req">*</span></label>
                            <input type="text" name="achievement_title" class="mfi" placeholder="Juara 2" required>
                        </div>
                        <div class="mfg">
                            <label class="mfl">Tanggal Pelaksanaan <span class="req">*</span></label>
                            <input type="date" name="tanggal_pelaksanaan" class="mfi" required>
                        </div>
                    </div>

                    <div class="mfg">
                        <label class="mfl">Dosen Pembimbing</label>
                        <div class="mf-search-wrap">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" class="mf-search-icon"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                            <input type="text" name="dosen_pembimbing" class="mfi mfi--search" placeholder="Cari nama dosen...">
                        </div>
                    </div>

                    <div class="mfg">
                        <label class="mfl">Deskripsi</label>
                        <textarea name="description" class="mfi mfi--textarea" placeholder="Jelaskan peran dan kontribusi Anda dalam kompetisi ini..."></textarea>
                    </div>

                    <div class="mfg">
                        <label class="mfl">Bukti Sertifikat (PDF) <span class="req">*</span></label>
                        <div class="drop-zone" id="dropZone"
                             ondragover="dzDragOver(event)" ondragleave="dzDragLeave(event)" ondrop="dzDrop(event)">

                            <div class="dz-preview" id="dzPreview" style="display:none">
                                <div class="dz-file-row">
                                    <div class="dz-pdf-icon">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="#ef4444" stroke-width="1.8" stroke-linecap="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6"/><path d="M9 13h6M9 17h4"/></svg>
                                    </div>
                                    <div class="dz-file-info">
                                        <span class="dz-fname" id="dzFname">-</span>
                                        <span class="dz-fsize" id="dzFsize">-</span>
                                    </div>
                                    <span class="dz-ready-badge">&#10003; SIAP DIUPLOAD</span>
                                    <button type="button" class="dz-remove" onclick="dzClear()" aria-label="Hapus file">x</button>
                                </div>
                                <p class="dz-hint-replace">Seret dan lepas file atau <button type="button" class="dz-click-link" onclick="document.getElementById('certFile').click()">klik untuk mengganti</button></p>
                            </div>

                            <div class="dz-placeholder" id="dzPlaceholder">
                                <svg class="dz-upload-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                                <p class="dz-main-text">Seret &amp; lepas file di sini</p>
                                <p class="dz-sub-text">atau <button type="button" class="dz-click-link" onclick="document.getElementById('certFile').click()">klik untuk memilih</button></p>
                                <p class="dz-formats">PDF, JPG, PNG &middot; maks 5 MB</p>
                            </div>

                            <input type="file" id="certFile" name="certificate_file"
                                   accept=".jpg,.jpeg,.png,.pdf"
                                   onchange="dzFileChosen(this)" required style="display:none">
                        </div>
                    </div>

                </div>

                <div class="modal-footer">
                    <button type="button" class="btn-modal-cancel" onclick="closeModal()">Batal</button>
                    <button type="submit" class="btn-modal-submit">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" style="width:15px;height:15px;flex-shrink:0"><polyline points="20 6 9 17 4 12"/></svg>
                        Submit untuk Verifikasi
                    </button>
                </div>
            </form>
        </div>
    </div>


    <script>
        /* ── Tab Filter ─────────────────────────────────────── */
        function filterCards(filter, btn) {
            document.querySelectorAll('.tab-btn').forEach(b =>
                b.classList.remove('active','active-approved','active-pending','active-rejected')
            );
            const map = { semua:'active', approved:'active-approved', pending:'active-pending', rejected:'active-rejected' };
            btn.classList.add(map[filter] || 'active');
            document.querySelectorAll('.ach-card').forEach(card => {
                card.style.display = (filter === 'semua' || card.dataset.status === filter) ? '' : 'none';
            });
        }

        /* ── Sort ───────────────────────────────────────────── */
        function sortCards() {
            const val  = document.getElementById('sortSelect').value;
            const grid = document.getElementById('achGrid');
            const cards = [...grid.querySelectorAll('.ach-card')];
            cards.sort((a, b) => {
                if (val === 'newest') return new Date(b.dataset.date) - new Date(a.dataset.date);
                if (val === 'oldest') return new Date(a.dataset.date) - new Date(b.dataset.date);
                if (val === 'az')     return (a.dataset.title||'').localeCompare(b.dataset.title||'');
                return 0;
            });
            cards.forEach(c => grid.appendChild(c));
        }

        /* ── Modal open/close ───────────────────────────────── */
        function openModal() {
            document.getElementById('uploadModal').classList.add('open');
            document.body.style.overflow = 'hidden';
            // reset form + draft badge setiap kali buka baru
            const form = document.getElementById('achievementForm');
            const modalBody = document.querySelector('#uploadModal .modal-body');
            form.reset();
            form.querySelector('[name="action"]').value   = 'upload';
            form.querySelector('[name="achievement_id"]').value = '';
            document.getElementById('modalTitle').textContent  = 'Tambah Prestasi Baru';
            document.getElementById('modalDraftBadge').textContent = 'DRAFT';
            dzClear();
            if (modalBody) modalBody.scrollTop = 0;
        }
        function closeModal() {
            document.getElementById('uploadModal').classList.remove('open');
            document.body.style.overflow = '';
        }
        function closeModalOnOverlay(e) {
            if (e.target === document.getElementById('uploadModal')) closeModal();
        }
        document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModal(); });

        /* ── Re-upload modal (prestasi ditolak) ─────────────── */
        function openModalReupload(id, name) {
            openModal();
            const form = document.getElementById('achievementForm');
            form.querySelector('[name="competition_name"]').value  = name || '';
            form.querySelector('[name="action"]').value            = 'reupload';
            form.querySelector('[name="achievement_id"]').value    = id;
            document.getElementById('modalTitle').textContent      = 'Upload Ulang Sertifikat';
            document.getElementById('modalDraftBadge').textContent = 'RE-UPLOAD';
        }

        /* ── Drag & Drop Zone ───────────────────────────────── */
        function dzShowPreview(file) {
            document.getElementById('dzPlaceholder').style.display = 'none';
            const prev = document.getElementById('dzPreview');
            prev.style.display = '';
            document.getElementById('dzFname').textContent = file.name;
            const kb = file.size / 1024;
            document.getElementById('dzFsize').textContent =
                kb >= 1024 ? (kb/1024).toFixed(1)+' MB' : Math.round(kb)+' KB';
        }
        function dzClear() {
            document.getElementById('certFile').value = '';
            document.getElementById('dzPreview').style.display   = 'none';
            document.getElementById('dzPlaceholder').style.display = '';
            document.getElementById('dropZone').classList.remove('dz-active');
        }
        function dzFileChosen(input) {
            if (input.files && input.files[0]) dzShowPreview(input.files[0]);
        }
        function dzDragOver(e) {
            e.preventDefault();
            document.getElementById('dropZone').classList.add('dz-active');
        }
        function dzDragLeave(e) {
            document.getElementById('dropZone').classList.remove('dz-active');
        }
        function dzDrop(e) {
            e.preventDefault();
            document.getElementById('dropZone').classList.remove('dz-active');
            const dt    = e.dataTransfer;
            const input = document.getElementById('certFile');
            if (dt.files && dt.files[0]) {
                // Transfer ke file input
                try {
                    const dT = new DataTransfer();
                    dT.items.add(dt.files[0]);
                    input.files = dT.files;
                } catch(_) {}
                dzShowPreview(dt.files[0]);
            }
        }

        /* ── Toast auto-dismiss ─────────────────────────────── */
        (function () {
            const toast = document.getElementById('achToast');
            if (!toast) return;
            requestAnimationFrame(() => toast.classList.add('show'));
            setTimeout(() => {
                toast.classList.remove('show');
                toast.addEventListener('transitionend', () => toast.remove(), { once: true });
            }, 4500);
        })();
        function dismissToast() {
            const toast = document.getElementById('achToast');
            if (!toast) return;
            toast.classList.remove('show');
            toast.addEventListener('transitionend', () => toast.remove(), { once: true });
        }
    </script>

    <!-- ══ TOAST NOTIFICATION ══ -->
    <?php if ($toast_status && $toast_msg): ?>
    <div id="achToast" class="ach-toast ach-toast--<?= $toast_status ?>">
        <div class="ach-toast__icon">
            <?php if ($toast_status === 'success'): ?>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="9 12 11 14 15 10"/></svg>
            <?php else: ?>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            <?php endif; ?>
        </div>
        <div class="ach-toast__body">
            <p class="ach-toast__title">
                <?= $toast_status === 'success' ? 'Berhasil!' : 'Terjadi Kesalahan' ?>
            </p>
            <p class="ach-toast__msg"><?= $toast_msg ?></p>
        </div>
        <button class="ach-toast__close" onclick="dismissToast()" aria-label="Tutup">×</button>
    </div>
    <?php endif; ?>

    <style>
    /* ── Toast Notification ── */
    .ach-toast {
        position: fixed;
        bottom: 28px;
        right: 28px;
        z-index: 9999;
        display: flex;
        align-items: flex-start;
        gap: 14px;
        min-width: 320px;
        max-width: 440px;
        padding: 16px 18px;
        border-radius: 14px;
        background: #fff;
        box-shadow: 0 12px 40px rgba(0,0,0,.14), 0 0 0 1px rgba(0,0,0,.06);
        transform: translateY(20px);
        opacity: 0;
        transition: transform .35s cubic-bezier(.34,1.56,.64,1), opacity .3s ease;
        pointer-events: auto;
    }
    .ach-toast.show {
        transform: translateY(0);
        opacity: 1;
    }
    .ach-toast--success { border-left: 4px solid #22c55e; }
    .ach-toast--error   { border-left: 4px solid #ef4444; }

    .ach-toast__icon {
        flex-shrink: 0;
        width: 36px;
        height: 36px;
        border-radius: 50%;
        display: grid;
        place-items: center;
    }
    .ach-toast__icon svg { width: 20px; height: 20px; }

    .ach-toast--success .ach-toast__icon { background: #dcfce7; color: #16a34a; }
    .ach-toast--error   .ach-toast__icon { background: #fee2e2; color: #dc2626; }

    .ach-toast__body { flex: 1; min-width: 0; }
    .ach-toast__title {
        font-size: 13px;
        font-weight: 700;
        color: #191c21;
        margin-bottom: 3px;
    }
    .ach-toast__msg {
        font-size: 12px;
        color: #64748b;
        line-height: 1.5;
    }
    .ach-toast__close {
        flex-shrink: 0;
        width: 24px;
        height: 24px;
        border: none;
        background: none;
        font-size: 18px;
        color: #94a3b8;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 6px;
        transition: background .15s, color .15s;
        padding: 0;
        line-height: 1;
    }
    .ach-toast__close:hover { background: #f1f5f9; color: #191c21; }
    </style>

</body>

</html>
