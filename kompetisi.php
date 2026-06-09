<?php
/* ═══════════════════════════════════════════════════════════════
   kompetisi.php — PrestasiIn | Jelajahi Lomba
   Integrated with index.php session system & design language
   ═══════════════════════════════════════════════════════════════ */
if (session_status() === PHP_SESSION_NONE) session_start();

/* ── DB CONFIG ──────────────────────────────────────────────── */
// Sesuaikan dengan konfigurasi database Anda
define('DB_HOST', 'localhost');
define('DB_NAME', 'prestasiin');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

/* ── DB CONNECTION ──────────────────────────────────────────── */
function getDB(): ?PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    try {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e) {
        // Jika DB belum tersedia, gunakan data mock
        $pdo = null;
    }
    return $pdo;
}

/* ── SANITIZE ───────────────────────────────────────────────── */
function clean(string $val): string {
    return htmlspecialchars(trim($val), ENT_QUOTES, 'UTF-8');
}

/* ── QUERY PARAMETERS ───────────────────────────────────────── */
$search    = clean($_GET['q']       ?? '');
$kategori  = clean($_GET['kategori'] ?? 'semua');
$tingkat   = clean($_GET['tingkat']  ?? 'semua');
$status    = clean($_GET['status']   ?? 'buka');
$sort      = clean($_GET['sort']     ?? 'deadline');
$page      = max(1, (int)($_GET['page'] ?? 1));
$perPage   = 9;
$offset    = ($page - 1) * $perPage;

/* ── VALID OPTIONS ──────────────────────────────────────────── */
$validKategori = ['semua','teknologi','sains','seni','olahraga','bisnis','pkm','lainnya'];
$validTingkat  = ['semua','nasional','internasional'];
$validStatus   = ['semua','buka','segera_tutup','akan_datang','ditutup'];
$validSort     = ['deadline','terbaru','hadiah','nama'];

if (!in_array($kategori, $validKategori)) $kategori = 'semua';
if (!in_array($tingkat,  $validTingkat))  $tingkat  = 'semua';
if (!in_array($status,   $validStatus))   $status   = 'buka';
if (!in_array($sort,     $validSort))     $sort     = 'deadline';

/* ── MOCK DATA (fallback jika DB belum siap) ────────────────── */
$mockLomba = [
    ['id'=>1,'nama'=>'GEMASTIK XVII','penyelenggara'=>'Kemendikbudristek RI','kategori'=>'teknologi','tingkat'=>'nasional','status'=>'segera_tutup','hadiah'=>'Rp 150M','deadline'=>'2024-10-15','deskripsi'=>'Gelar Mahasiswa Teknologi Terbaik (GEMASTIK) adalah ajang kompetisi bergengsi bidang TIK tingkat nasional. Peserta bersaing dalam 12 bidang termasuk keamanan siber, data mining, dan pengembangan aplikasi.','max_tim'=>5,'created_at'=>'2024-08-01'],
    ['id'=>2,'nama'=>'PKM 2025','penyelenggara'=>'Kemendikbudristek RI','kategori'=>'pkm','tingkat'=>'nasional','status'=>'buka','hadiah'=>'Pendanaan','deadline'=>'2025-01-20','deskripsi'=>'Program Kreativitas Mahasiswa (PKM) merupakan upaya Ditjen Dikti meningkatkan kualitas peserta didik. PKM-K, PKM-T, PKM-M, PKM-R, dan PKM-AI tersedia.','max_tim'=>5,'created_at'=>'2024-09-01'],
    ['id'=>3,'nama'=>'Global Business Case','penyelenggara'=>'Harvard','kategori'=>'bisnis','tingkat'=>'internasional','status'=>'buka','hadiah'=>'USD 10k','deadline'=>'2024-11-12','deskripsi'=>'Kompetisi studi kasus bisnis bergengsi tingkat internasional diselenggarakan oleh Harvard Business School. Peserta mempresentasikan solusi inovatif untuk tantangan bisnis nyata.','max_tim'=>3,'created_at'=>'2024-07-15'],
    ['id'=>4,'nama'=>'National Science Olympiad','penyelenggara'=>'Kemdikbud','kategori'=>'sains','tingkat'=>'nasional','status'=>'segera_tutup','hadiah'=>'Rp 75M','deadline'=>'2024-10-20','deskripsi'=>'Olimpiade Sains Nasional untuk mahasiswa mencakup bidang matematika, fisika, kimia, biologi, dan ilmu komputer. Kompetisi bergengsi yang menjadi tolok ukur kemampuan akademik.','max_tim'=>1,'created_at'=>'2024-08-20'],
    ['id'=>5,'nama'=>'IEEExtreme 19.0','penyelenggara'=>'IEEE','kategori'=>'teknologi','tingkat'=>'internasional','status'=>'akan_datang','hadiah'=>'Sertifikat','deadline'=>'2024-12-01','deskripsi'=>'IEEEXtreme adalah kompetisi pemrograman 24-jam global yang diselenggarakan IEEE. Tim mahasiswa dari seluruh dunia bersaing menyelesaikan tantangan algoritma dan pemrograman.','max_tim'=>3,'created_at'=>'2024-09-10'],
    ['id'=>6,'nama'=>'Wirausaha Muda Mandiri','penyelenggara'=>'Bank Mandiri','kategori'=>'bisnis','tingkat'=>'nasional','status'=>'buka','hadiah'=>'Rp 200M','deadline'=>'2024-11-15','deskripsi'=>'Program Wirausaha Muda Mandiri mendorong mahasiswa berwirausaha. Peserta mengembangkan ide bisnis inovatif dan mempresentasikannya kepada juri dari kalangan pebisnis dan akademisi.','max_tim'=>3,'created_at'=>'2024-08-05'],
    ['id'=>7,'nama'=>'LKTI Nasional','penyelenggara'=>'UGM','kategori'=>'pkm','tingkat'=>'nasional','status'=>'buka','hadiah'=>'Rp 25M','deadline'=>'2024-12-05','deskripsi'=>'Lomba Karya Tulis Ilmiah Nasional yang diselenggarakan Universitas Gadjah Mada. Peserta menulis karya ilmiah orisinal yang berkontribusi pada pengembangan ilmu pengetahuan.','max_tim'=>4,'created_at'=>'2024-09-25'],
    ['id'=>8,'nama'=>'UI/UX Hackathon','penyelenggara'=>'ADI','kategori'=>'teknologi','tingkat'=>'nasional','status'=>'buka','hadiah'=>'Rp 30M','deadline'=>'2024-10-30','deskripsi'=>'Hackathon desain UI/UX terbesar Indonesia. Peserta merancang solusi digital inovatif dalam 48 jam. Dinilai dari kreativitas, kegunaan, dan implementasi teknis desain.','max_tim'=>4,'created_at'=>'2024-09-15'],
    ['id'=>9,'nama'=>'Model United Nations','penyelenggara'=>'UNA','kategori'=>'lainnya','tingkat'=>'internasional','status'=>'akan_datang','hadiah'=>'Sertifikat','deadline'=>'2024-11-01','deskripsi'=>'Simulasi sidang PBB yang mengasah kemampuan diplomasi, negosiasi, dan public speaking. Delegasi mewakili negara-negara dalam membahas isu global yang aktual.','max_tim'=>2,'created_at'=>'2024-10-01'],
    ['id'=>10,'nama'=>'Kompetisi Robotika Nasional','penyelenggara'=>'BRIN','kategori'=>'teknologi','tingkat'=>'nasional','status'=>'buka','hadiah'=>'Rp 100M','deadline'=>'2025-02-15','deskripsi'=>'Kompetisi robotika bergengsi tingkat nasional. Tim mahasiswa merancang, membangun, dan memprogram robot untuk menyelesaikan tantangan yang ditentukan panitia.','max_tim'=>5,'created_at'=>'2024-10-05'],
    ['id'=>11,'nama'=>'Pekan Seni Mahasiswa Nasional','penyelenggara'=>'Kemendikbud','kategori'=>'seni','tingkat'=>'nasional','status'=>'akan_datang','hadiah'=>'Rp 50M','deadline'=>'2025-03-01','deskripsi'=>'Pekan Seni Mahasiswa Nasional (Peksiminas) adalah ajang kompetisi seni budaya mahasiswa tingkat nasional yang mencakup berbagai cabang seni pertunjukan dan seni rupa.','max_tim'=>10,'created_at'=>'2024-10-10'],
    ['id'=>12,'nama'=>'Olimpiade Olahraga Mahasiswa','penyelenggara'=>'KORMI','kategori'=>'olahraga','tingkat'=>'nasional','status'=>'buka','hadiah'=>'Rp 80M','deadline'=>'2025-01-10','deskripsi'=>'Kompetisi olahraga antar mahasiswa tingkat nasional mencakup berbagai cabang olahraga mulai dari atletik, renang, bulu tangkis, hingga esports. Ajang pembinaan atlet muda.','max_tim'=>20,'created_at'=>'2024-10-12'],
];

/* ── FILTER MOCK DATA ───────────────────────────────────────── */
function filterMock(array $data, string $search, string $kategori, string $tingkat, string $status, string $sort): array {
    $filtered = array_filter($data, function($row) use ($search, $kategori, $tingkat, $status) {
        if ($search && stripos($row['nama'] . $row['penyelenggara'], $search) === false) return false;
        if ($kategori !== 'semua' && $row['kategori'] !== $kategori) return false;
        if ($tingkat  !== 'semua' && $row['tingkat']  !== $tingkat)  return false;
        if ($status   !== 'semua' && $row['status']   !== $status)   return false;
        return true;
    });
    $filtered = array_values($filtered);
    usort($filtered, function($a, $b) use ($sort) {
        return match($sort) {
            'deadline' => strcmp($a['deadline'], $b['deadline']),
            'terbaru'  => strcmp($b['created_at'], $a['created_at']),
            'hadiah'   => strcmp($b['hadiah'], $a['hadiah']),
            'nama'     => strcmp($a['nama'], $b['nama']),
            default    => 0,
        };
    });
    return $filtered;
}

/* ── FETCH DATA ─────────────────────────────────────────────── */
$pdo       = getDB();
$lombaList = [];
$totalRows = 0;

if ($pdo) {
    /* ── DB QUERY ── */
    try {
        $where  = ['1=1'];
        $params = [];

        if ($search) {
            $where[]  = "(nama LIKE :search OR penyelenggara LIKE :search)";
            $params[':search'] = '%' . $search . '%';
        }
        if ($kategori !== 'semua') {
            $where[]  = "kategori = :kat";
            $params[':kat'] = $kategori;
        }
        if ($tingkat !== 'semua') {
            $where[]  = "tingkat = :tkt";
            $params[':tkt'] = $tingkat;
        }
        if ($status !== 'semua') {
            $where[]  = "status = :sts";
            $params[':sts'] = $status;
        }

        $orderBy = match($sort) {
            'deadline' => 'deadline ASC',
            'terbaru'  => 'created_at DESC',
            'hadiah'   => 'hadiah DESC',
            'nama'     => 'nama ASC',
            default    => 'deadline ASC',
        };

        $whereStr  = implode(' AND ', $where);
        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM kompetisi WHERE $whereStr");
        $countStmt->execute($params);
        $totalRows = (int)$countStmt->fetchColumn();

        $stmt = $pdo->prepare("SELECT * FROM kompetisi WHERE $whereStr ORDER BY $orderBy LIMIT :limit OFFSET :offset");
        foreach ($params as $k => $v) $stmt->bindValue($k, $v);
        $stmt->bindValue(':limit',  $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset,  PDO::PARAM_INT);
        $stmt->execute();
        $lombaList = $stmt->fetchAll();
    } catch (PDOException $e) {
        // fallback ke mock
        $pdo = null;
    }
}

if (!$pdo) {
    /* ── MOCK FALLBACK ── */
    $allFiltered = filterMock($mockLomba, $search, $kategori, $tingkat, $status, $sort);
    $totalRows   = count($allFiltered);
    $lombaList   = array_slice($allFiltered, $offset, $perPage);
}

$totalPages = (int)ceil($totalRows / $perPage);

/* ── STAT COUNTS ────────────────────────────────────────────── */
$activeLomba = $pdo
    ? (int)$pdo->query("SELECT COUNT(*) FROM kompetisi WHERE status IN ('buka','segera_tutup')")->fetchColumn()
    : count(array_filter($mockLomba, fn($r) => in_array($r['status'], ['buka','segera_tutup'])));

/* ── HELPER: category color & icon ─────────────────────────── */
function cardBg(string $kat): string {
    return match($kat) {
        'teknologi'      => '#2563EB',
        'sains'          => '#16A34A',
        'bisnis'         => '#D97706',
        'seni'           => '#9333EA',
        'olahraga'       => '#DC2626',
        'pkm'            => '#059669',
        'lainnya'        => '#7C3AED',
        default          => '#475569',
    };
}

function statusLabel(string $s): array {
    return match($s) {
        'buka'         => ['PENDAFTARAN BUKA', '#16A34A'],
        'segera_tutup' => ['SEGERA TUTUP',     '#DC2626'],
        'akan_datang'  => ['AKAN DATANG',      '#2563EB'],
        'ditutup'      => ['DITUTUP',          '#64748B'],
        default        => ['—',                '#94A3B8'],
    };
}

function katLabel(string $k): string {
    return match($k) {
        'teknologi' => 'TEKNOLOGI','sains' => 'SAINS','bisnis' => 'BISNIS',
        'seni' => 'SENI','olahraga' => 'OLAHRAGA','pkm' => 'PKM','lainnya' => 'LAINNYA',
        default => strtoupper($k),
    };
}

function katBadgeCls(string $k): string {
    return match($k) {
        'teknologi' => 'badge-tech','sains' => 'badge-sains','bisnis' => 'badge-bisnis',
        'seni' => 'badge-seni','olahraga' => 'badge-sport','pkm' => 'badge-pkm','lainnya' => 'badge-other',
        default => 'badge-other',
    };
}

function tktLabel(string $t): string {
    return $t === 'internasional' ? 'INTERNASIONAL' : 'NASIONAL';
}

function formatDeadline(string $d): string {
    if (!$d) return '—';
    $ts = strtotime($d);
    if (!$ts) return $d;
    $months = ['','Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agt','Sep','Okt','Nov','Des'];
    return date('j', $ts) . ' ' . $months[(int)date('n', $ts)] . ' ' . date('Y', $ts);
}

/* ── BUILD QUERY STRING HELPER ──────────────────────────────── */
function qStr(array $override = []): string {
    global $search, $kategori, $tingkat, $status, $sort, $page;
    $base = ['q' => $search,'kategori' => $kategori,'tingkat' => $tingkat,'status' => $status,'sort' => $sort,'page' => $page];
    $merged = array_merge($base, $override);
    $merged = array_filter($merged, fn($v) => $v !== '' && $v !== 'semua' && $v !== null);
    return $merged ? '?' . http_build_query($merged) : '?';
}

/* ── CATEGORY SVG ICONS ─────────────────────────────────────── */
function katIcon(string $k): string {
    return match($k) {
        'teknologi' => '<svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="rgba(255,255,255,0.9)" stroke-width="1.5" stroke-linecap="round"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg>',
        'sains'     => '<svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="rgba(255,255,255,0.9)" stroke-width="1.5" stroke-linecap="round"><path d="M9 3H5v14l7-7 7 7V3h-4"/><line x1="9" y1="3" x2="15" y2="3"/></svg>',
        'bisnis'    => '<svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="rgba(255,255,255,0.9)" stroke-width="1.5" stroke-linecap="round"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 7V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2"/></svg>',
        'seni'      => '<svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="rgba(255,255,255,0.9)" stroke-width="1.5" stroke-linecap="round"><circle cx="12" cy="12" r="10"/><path d="M8 14s1.5 2 4 2 4-2 4-2"/><line x1="9" y1="9" x2="9.01" y2="9"/><line x1="15" y1="9" x2="15.01" y2="9"/></svg>',
        'olahraga'  => '<svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="rgba(255,255,255,0.9)" stroke-width="1.5" stroke-linecap="round"><circle cx="12" cy="12" r="10"/><path d="M4.93 4.93l4.24 4.24M14.83 9.17l4.24-4.24M14.83 14.83l4.24 4.24M9.17 14.83l-4.24 4.24"/></svg>',
        'pkm'       => '<svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="rgba(255,255,255,0.9)" stroke-width="1.5" stroke-linecap="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>',
        default     => '<svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="rgba(255,255,255,0.9)" stroke-width="1.5" stroke-linecap="round"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>',
    };
}

$isLoggedIn = isset($_SESSION['user']);
$userRole   = $_SESSION['user']['role'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Jelajahi Lomba — PrestasiIn</title>
<meta name="description" content="Temukan 500+ kompetisi tervalidasi dari tingkat nasional hingga internasional untuk kembangkan potensimu.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>
/* ════════════════════════════════════════════════════
   DESIGN TOKENS — selaras dengan landing.css
   ════════════════════════════════════════════════════ */
:root {
  --brand-blue:   #1A6FE8;
  --brand-dark:   #0D1B2A;
  --brand-mid:    #1E2D40;
  --text-primary: #0F172A;
  --text-muted:   #64748B;
  --text-light:   #94A3B8;
  --border:       #E2E8F0;
  --bg-page:      #F8FAFC;
  --bg-card:      #FFFFFF;
  --radius-card:  16px;
  --radius-btn:   10px;
  --shadow-card:  0 2px 12px rgba(0,0,0,0.07);
  --shadow-hover: 0 8px 32px rgba(26,111,232,0.14);
  --font:         'Plus Jakarta Sans', sans-serif;
  --transition:   0.22s cubic-bezier(.4,0,.2,1);
}

*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

html { scroll-behavior: smooth; }

body {
  font-family: var(--font);
  background: var(--bg-page);
  color: var(--text-primary);
  line-height: 1.6;
  min-height: 100vh;
}

/* ── NAVBAR ── identical to index.php ──────────────── */
nav {
  position: sticky; top: 0; z-index: 100;
  width: 100%; height: 64px;
  background: rgba(255,255,255,0.97);
  backdrop-filter: blur(12px);
  border-bottom: 1px solid var(--border);
  display: flex; align-items: center;
  padding: 0 64px; gap: 0;
  transition: box-shadow 200ms;
}
.nav-logo {
  display: flex; align-items: center; gap: 8px;
  text-decoration: none; flex-shrink: 0;
}
.nav-logo-icon {
  width: 32px; height: 32px; border-radius: 9px;
  background: var(--brand-blue);
  display: flex; align-items: center; justify-content: center;
  flex-shrink: 0;
}
.nav-brand { font-size: 18px; font-weight: 800; color: var(--brand-blue); }
.nav-links {
  display: flex; gap: 32px; flex: 1;
  justify-content: center;
}
.nav-links a {
  font-size: 14px; font-weight: 500; color: var(--text-muted);
  text-decoration: none; transition: color 200ms;
  position: relative; padding-bottom: 4px;
  background: transparent !important;
}
.nav-links a::after {
  content: ''; position: absolute; bottom: 0; left: 0;
  width: 0; height: 2px; background: var(--brand-blue);
  border-radius: 2px; transition: width 200ms;
}
.nav-links a:hover { color: var(--brand-blue); }
.nav-links a:hover::after { width: 100%; }
.nav-links a.active { color: var(--brand-blue); font-weight: 600; }
.nav-links a.active::after { width: 100%; }
.nav-right { display: flex; align-items: center; gap: 10px; flex-shrink: 0; }
.btn-ghost {
  height: 36px; padding: 0 16px; border-radius: 8px;
  border: 1.5px solid var(--border); color: var(--text-primary);
  background: transparent; font-size: 14px; font-weight: 600;
  cursor: pointer; font-family: inherit; transition: all 200ms;
  text-decoration: none; display: inline-flex; align-items: center; justify-content: center;
}
.btn-ghost:hover { border-color: var(--brand-blue); color: var(--brand-blue); background: #EFF6FF; }
.btn-solid {
  height: 36px; padding: 0 20px; border-radius: 8px;
  border: none; background: var(--brand-blue); color: white;
  font-size: 14px; font-weight: 600; cursor: pointer;
  font-family: inherit; transition: all 200ms;
  box-shadow: 0 2px 8px rgba(26,111,232,0.3);
  text-decoration: none; display: inline-flex; align-items: center; justify-content: center;
}
.btn-solid:hover { background: #1558C0; transform: translateY(-1px); box-shadow: 0 4px 14px rgba(26,111,232,0.4); }

/* ── BREADCRUMB ─────────────────────────────────────── */
.breadcrumb {
  padding: 14px 40px 0;
  display: flex; align-items: center; gap: 6px;
  font-size: 13px; color: var(--text-muted);
}
.breadcrumb a { color: var(--text-muted); text-decoration: none; }
.breadcrumb a:hover { color: var(--brand-blue); }
.breadcrumb span { color: var(--text-light); }

/* ── PAGE HEADER ─────────────────────────────────────── */
.page-header {
  padding: 28px 40px 0;
  display: flex; align-items: flex-start; justify-content: space-between;
  flex-wrap: wrap; gap: 16px;
}
.page-header-left h1 {
  font-size: 30px; font-weight: 800; color: var(--text-primary); letter-spacing: -0.5px;
}
.page-header-left p { margin-top: 6px; color: var(--text-muted); font-size: 15px; max-width: 500px; }
.stat-pill {
  background: var(--bg-card); border: 1.5px solid var(--border);
  border-radius: 14px; padding: 14px 22px;
  display: flex; align-items: center; gap: 12px;
  box-shadow: var(--shadow-card);
}
.stat-pill-icon {
  width: 40px; height: 40px; border-radius: 10px;
  background: #EFF6FF; display: flex; align-items: center; justify-content: center;
}
.stat-pill-num { font-size: 22px; font-weight: 800; color: var(--brand-blue); line-height: 1; }
.stat-pill-lbl { font-size: 11.5px; color: var(--text-muted); font-weight: 500; margin-top: 2px; }

/* ── SEARCH & FILTER BAR ─────────────────────────────── */
.filter-bar {
  margin: 28px 40px 0;
  background: var(--bg-card);
  border: 1.5px solid var(--border);
  border-radius: var(--radius-card);
  padding: 20px 24px;
  box-shadow: var(--shadow-card);
}
.filter-row-top {
  display: flex; align-items: center; gap: 12px; flex-wrap: wrap;
}
.search-wrap {
  flex: 1; min-width: 220px; position: relative;
}
.search-wrap svg {
  position: absolute; left: 14px; top: 50%; transform: translateY(-50%);
  pointer-events: none;
}
.search-input {
  width: 100%; padding: 11px 14px 11px 42px;
  border: 1.5px solid var(--border); border-radius: var(--radius-btn);
  font-family: var(--font); font-size: 14px; color: var(--text-primary);
  background: #F8FAFC; outline: none;
  transition: border-color var(--transition), box-shadow var(--transition);
}
.search-input::placeholder { color: var(--text-light); }
.search-input:focus { border-color: var(--brand-blue); box-shadow: 0 0 0 3px rgba(26,111,232,0.08); background: #fff; }

.sort-select {
  padding: 10px 36px 10px 14px; border: 1.5px solid var(--border);
  border-radius: var(--radius-btn); font-family: var(--font); font-size: 14px;
  color: var(--text-primary); background: #F8FAFC url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath d='M2 4l4 4 4-4' stroke='%2394A3B8' stroke-width='1.5' fill='none' stroke-linecap='round'/%3E%3C/svg%3E") no-repeat right 12px center;
  appearance: none; cursor: pointer; outline: none;
  transition: border-color var(--transition);
}
.sort-select:focus { border-color: var(--brand-blue); }

.count-label { font-size: 13.5px; color: var(--text-muted); white-space: nowrap; margin-left: auto; }

.filter-divider { border: none; border-top: 1.5px solid var(--border); margin: 16px 0 14px; }

.filter-row-bottom {
  display: flex; align-items: center; gap: 20px; flex-wrap: wrap;
}
.filter-group { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
.filter-label {
  font-size: 11.5px; font-weight: 700; color: var(--text-muted);
  text-transform: uppercase; letter-spacing: 0.8px;
}
.chip {
  display: inline-flex; align-items: center;
  padding: 5px 14px; border-radius: 20px;
  font-size: 13px; font-weight: 600; cursor: pointer;
  text-decoration: none; border: 1.5px solid transparent;
  background: #F1F5F9; color: var(--text-muted);
  transition: all var(--transition);
}
.chip:hover { background: #E2E8F0; color: var(--text-primary); }
.chip.active {
  background: var(--brand-blue); color: #fff;
  border-color: var(--brand-blue);
  box-shadow: 0 2px 8px rgba(26,111,232,0.22);
}
.chip.active-green  { background: #16A34A; color: #fff; border-color: #16A34A; }
.reset-link {
  margin-left: auto; display: flex; align-items: center; gap: 5px;
  font-size: 13px; color: var(--text-muted); text-decoration: none;
  font-weight: 600; padding: 5px 10px; border-radius: 8px;
  transition: color var(--transition), background var(--transition);
}
.reset-link:hover { color: var(--brand-blue); background: #EFF6FF; }

/* ── GRID ───────────────────────────────────────────── */
.grid-wrap {
  padding: 28px 40px;
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 20px;
}
@media (max-width: 1100px) { .grid-wrap { grid-template-columns: repeat(2,1fr); } }
@media (max-width: 680px)  { .grid-wrap { grid-template-columns: 1fr; padding: 20px 16px; } }

/* ── CARD ───────────────────────────────────────────── */
.lomba-card {
  background: var(--bg-card); border-radius: var(--radius-card);
  border: 1.5px solid var(--border); overflow: hidden;
  box-shadow: var(--shadow-card);
  transition: box-shadow var(--transition), transform var(--transition), border-color var(--transition);
  display: flex; flex-direction: column;
  animation: fadeUp 0.4s ease both;
}
.lomba-card:hover {
  box-shadow: var(--shadow-hover); transform: translateY(-4px);
  border-color: rgba(26,111,232,0.18);
}
@keyframes fadeUp { from { opacity:0; transform:translateY(16px); } to { opacity:1; transform:translateY(0); } }

.card-thumb {
  height: 120px; position: relative;
  display: flex; align-items: center; justify-content: center;
  overflow: hidden;
}
.card-thumb-bg {
  position: absolute; inset: 0; opacity: 0.18;
  background: repeating-linear-gradient(45deg, rgba(255,255,255,0.12) 0px, rgba(255,255,255,0.12) 10px, transparent 10px, transparent 20px);
}
.card-thumb-icon { position: relative; z-index: 1; }

.wishlist-btn {
  position: absolute; top: 10px; right: 10px; z-index: 2;
  width: 32px; height: 32px; border-radius: 50%;
  background: rgba(255,255,255,0.22); backdrop-filter: blur(8px);
  border: 1.5px solid rgba(255,255,255,0.3);
  display: flex; align-items: center; justify-content: center;
  cursor: pointer; transition: background var(--transition), transform var(--transition);
  color: rgba(255,255,255,0.8);
}
.wishlist-btn:hover { background: rgba(255,255,255,0.35); transform: scale(1.1); }
.wishlist-btn.active { background: #FEF2F2; color: #DC2626; border-color: #FCA5A5; }

/* ── CARD BODY ── */
.card-body { padding: 18px; flex: 1; display: flex; flex-direction: column; }

.card-tags { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; margin-bottom: 10px; }
.comp-badge {
  font-size: 10.5px; font-weight: 700; letter-spacing: 0.6px;
  padding: 3px 9px; border-radius: 20px; text-transform: uppercase;
}
.badge-tech   { background: #DBEAFE; color: #1D4ED8; }
.badge-sains  { background: #D1FAE5; color: #065F46; }
.badge-bisnis { background: #FEF3C7; color: #92400E; }
.badge-seni   { background: #F3E8FF; color: #6B21A8; }
.badge-sport  { background: #FEE2E2; color: #991B1B; }
.badge-pkm    { background: #D1FAE5; color: #065F46; }
.badge-other  { background: #F1F5F9; color: #475569; }
.badge-tkt    { background: #F1F5F9; color: #475569; font-size: 10.5px; font-weight: 700; letter-spacing: 0.6px; padding: 3px 9px; border-radius: 20px; text-transform: uppercase; }

.status-tag {
  font-size: 10.5px; font-weight: 700; letter-spacing: 0.5px;
  margin-left: auto;
}

.card-title {
  font-size: 15.5px; font-weight: 700; color: var(--text-primary);
  line-height: 1.35; margin-bottom: 8px;
  display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;
}

.card-meta { display: flex; flex-direction: column; gap: 5px; margin-bottom: 14px; }
.card-meta-row {
  display: flex; align-items: center; gap: 6px;
  font-size: 12.5px; color: var(--text-muted);
}
.card-meta-row svg { flex-shrink: 0; opacity: 0.6; }

.card-footer {
  display: flex; align-items: center; justify-content: space-between;
  padding-top: 14px; margin-top: auto;
  border-top: 1.5px solid var(--border);
}
.card-date { display: flex; align-items: center; gap: 5px; font-size: 12px; color: var(--text-muted); }
.detail-link {
  font-size: 13px; font-weight: 700; color: var(--brand-blue);
  text-decoration: none; display: flex; align-items: center; gap: 4px;
  transition: gap var(--transition);
}
.detail-link:hover { gap: 8px; }

/* ── EMPTY STATE ─────────────────────────────────────── */
.empty-state {
  grid-column: 1/-1;
  display: flex; flex-direction: column; align-items: center;
  padding: 80px 20px; text-align: center;
}
.empty-state svg { opacity: 0.35; margin-bottom: 20px; }
.empty-state h3 { font-size: 18px; font-weight: 700; color: var(--text-muted); margin-bottom: 8px; }
.empty-state p { font-size: 14px; color: var(--text-light); }
.empty-state a {
  margin-top: 20px; padding: 9px 22px; background: var(--brand-blue);
  color: #fff; border-radius: var(--radius-btn); text-decoration: none;
  font-weight: 700; font-size: 14px;
}

/* ── PAGINATION ──────────────────────────────────────── */
.pagination {
  padding: 0 40px 48px;
  display: flex; align-items: center; justify-content: center;
  flex-direction: column; gap: 10px;
}
.pagination-nums { display: flex; align-items: center; gap: 4px; }
.page-btn {
  width: 38px; height: 38px; border-radius: 10px;
  display: flex; align-items: center; justify-content: center;
  font-size: 14px; font-weight: 600; text-decoration: none;
  color: var(--text-muted); background: var(--bg-card);
  border: 1.5px solid var(--border);
  transition: all var(--transition);
}
.page-btn:hover { border-color: var(--brand-blue); color: var(--brand-blue); }
.page-btn.active {
  background: var(--brand-blue); color: #fff;
  border-color: var(--brand-blue);
  box-shadow: 0 2px 8px rgba(26,111,232,0.28);
}
.page-btn.disabled { opacity: 0.35; pointer-events: none; }
.page-ellipsis { padding: 0 4px; color: var(--text-light); }
.page-info { font-size: 12.5px; color: var(--text-muted); }

/* ── MODAL ───────────────────────────────────────────── */
.modal-backdrop {
  position: fixed; inset: 0; z-index: 999;
  background: rgba(10,18,32,0.55); backdrop-filter: blur(4px);
  display: none; align-items: center; justify-content: center;
  padding: 20px;
}
.modal-backdrop.open { display: flex; }

.modal {
  background: var(--bg-card); border-radius: 20px;
  max-width: 540px; width: 100%;
  box-shadow: 0 24px 80px rgba(0,0,0,0.25);
  overflow: hidden; animation: modalPop 0.28s cubic-bezier(.2,1.4,.4,1) both;
}
@keyframes modalPop { from { opacity:0; transform:scale(0.92) translateY(20px); } to { opacity:1; transform:none; } }

.modal-img {
  height: 160px; display: flex; align-items: center; justify-content: center;
  position: relative;
}
.modal-close {
  position: absolute; top: 12px; right: 12px;
  background: rgba(255,255,255,0.25); backdrop-filter: blur(8px);
  border: 1.5px solid rgba(255,255,255,0.3); border-radius: 50%;
  width: 32px; height: 32px; font-size: 14px; cursor: pointer;
  display: flex; align-items: center; justify-content: center;
  color: #fff; transition: background var(--transition);
}
.modal-close:hover { background: rgba(255,255,255,0.4); }

.modal-body { padding: 24px; }
.modal-title { font-size: 19px; font-weight: 800; line-height: 1.3; margin: 10px 0 6px; }
.modal-org { font-size: 13px; color: var(--text-muted); display: flex; align-items: center; gap: 6px; margin-bottom: 14px; }
.modal-desc { font-size: 14px; color: var(--text-muted); line-height: 1.6; margin-bottom: 18px; }

.modal-meta {
  display: grid; grid-template-columns: 1fr 1fr;
  gap: 12px; padding: 16px; background: #F8FAFC;
  border-radius: 12px; margin-bottom: 20px;
}
.meta-item {}
.meta-lbl { font-size: 11px; text-transform: uppercase; letter-spacing: 0.8px; color: var(--text-light); font-weight: 700; margin-bottom: 3px; }
.meta-val { font-size: 14px; font-weight: 700; color: var(--text-primary); }

.modal-btns { display: flex; gap: 10px; }
.modal-btn-p {
  flex: 1; padding: 11px; border-radius: var(--radius-btn);
  background: var(--brand-blue); color: #fff; font-family: var(--font);
  font-weight: 700; font-size: 14px; border: none; cursor: pointer;
  transition: opacity var(--transition);
}
.modal-btn-p:hover { opacity: 0.88; }
.modal-btn-s {
  padding: 11px 20px; border-radius: var(--radius-btn);
  background: #F1F5F9; color: var(--text-primary); font-family: var(--font);
  font-weight: 700; font-size: 14px; border: 1.5px solid var(--border); cursor: pointer;
  transition: background var(--transition), border-color var(--transition);
}
.modal-btn-s:hover { background: #E2E8F0; border-color: #CBD5E1; }

/* ── TOAST ───────────────────────────────────────────── */
.toast {
  position: fixed; bottom: 28px; left: 50%; transform: translateX(-50%) translateY(20px);
  background: #0F172A; color: #fff; padding: 12px 22px;
  border-radius: 50px; font-size: 14px; font-weight: 500;
  display: flex; align-items: center; gap: 8px;
  box-shadow: 0 8px 32px rgba(0,0,0,0.2);
  opacity: 0; pointer-events: none;
  transition: opacity 0.22s ease, transform 0.22s ease;
  z-index: 9999; white-space: nowrap;
}
.toast.show { opacity: 1; transform: translateX(-50%) translateY(0); }
.toast-dot { width: 7px; height: 7px; border-radius: 50%; background: #22C55E; flex-shrink: 0; }

/* ── CHATBOT ─────────────────────────────────────────── */
.chatbot-btn {
  position: fixed; bottom: 28px; right: 28px; z-index: 900;
  display: flex; align-items: center; gap: 10px;
  padding: 12px 20px; border-radius: 50px;
  background: var(--brand-blue); color: #fff;
  border: none; font-family: var(--font); font-size: 14px; font-weight: 700;
  cursor: pointer; box-shadow: 0 4px 20px rgba(26,111,232,0.35);
  transition: transform var(--transition), box-shadow var(--transition);
}
.chatbot-btn:hover { transform: translateY(-2px); box-shadow: 0 8px 28px rgba(26,111,232,0.4); }
.chat-icon-wrap { position: relative; }
.chat-dot {
  position: absolute; top: -3px; right: -3px;
  width: 8px; height: 8px; border-radius: 50%;
  background: #22C55E; border: 1.5px solid var(--brand-blue);
  animation: pulse 2s infinite;
}
@keyframes pulse { 0%,100%{transform:scale(1)}50%{transform:scale(1.3)} }

/* ── FOOTER ──────────────────────────────────────────── */
footer {
  background: var(--brand-dark); color: #CBD5E1;
  padding: 60px 40px 0;
}
.footer-grid {
  display: grid; grid-template-columns: 1.8fr 1fr 1fr 1fr;
  gap: 40px; padding-bottom: 50px;
  border-bottom: 1px solid rgba(255,255,255,0.08);
}
@media (max-width: 900px) { .footer-grid { grid-template-columns: 1fr 1fr; } }
.footer-brand { display: flex; align-items: center; gap: 10px; margin-bottom: 14px; }
.footer-brand-icon {
  width: 34px; height: 34px; border-radius: 10px;
  background: var(--brand-blue); display: flex; align-items: center; justify-content: center;
  flex-shrink: 0;
}
.footer-brand span { font-weight: 800; font-size: 17px; color: #fff; }
.footer-brand-desc { font-size: 14px; color: #94A3B8; line-height: 1.7; margin-bottom: 20px; }
.footer-socials { display: flex; gap: 10px; }
.footer-socials a {
  width: 36px; height: 36px; border-radius: 8px;
  background: rgba(255,255,255,0.07); border: 1px solid rgba(255,255,255,0.1);
  display: flex; align-items: center; justify-content: center;
  color: #94A3B8; text-decoration: none;
  transition: background var(--transition), color var(--transition);
}
.footer-socials a:hover { background: var(--brand-blue); color: #fff; }
.footer-col h4 { font-size: 12px; font-weight: 700; color: #fff; text-transform: uppercase; letter-spacing: 0.8px; margin-bottom: 16px; }
.footer-col a {
  display: block; font-size: 14px; color: #94A3B8; text-decoration: none; margin-bottom: 10px;
  transition: color var(--transition);
}
.footer-col a:hover { color: #fff; }
.footer-col a.accent { color: var(--brand-blue); }
.footer-bar {
  display: flex; align-items: center; justify-content: space-between;
  padding: 20px 0; flex-wrap: wrap; gap: 10px;
}
.footer-copy { font-size: 12.5px; color: #475569; }
.footer-links { display: flex; gap: 20px; }
.footer-links a { font-size: 12.5px; color: #475569; text-decoration: none; }
.footer-links a:hover { color: #94A3B8; }

/* ── RESPONSIVE NAV ──────────────────────────────────── */
@media (max-width: 768px) {
  nav { padding: 0 16px; }
  .nav-links { display: none; }
  .page-header { padding: 20px 16px 0; }
  .breadcrumb { padding: 14px 16px 0; }
  .filter-bar { margin: 20px 16px 0; }
  .pagination { padding: 0 16px 40px; }
  footer { padding: 40px 16px 0; }
}
</style>
</head>
<body>

<!-- ═══ NAVBAR ═══ -->
<nav id="navbar">
  <a class="nav-logo" href="index.php">
    <img src="assets/images/logo-header.png" alt="PrestasiIn Logo" style="width: 28px; height: 28px; object-fit: contain; border-radius: 4px;">
    <span class="nav-brand">PrestasiIn</span>
  </a>
  <div class="nav-links">
    <a href="index.php">Beranda</a>
    <a href="kompetisi.php" class="active">Kompetisi</a>
    <a href="fitur.php">Fitur</a>
    <a href="prestasi.php">Prestasi</a>
    <a href="tentang.php">Tentang</a>
  </div>
  <div class="nav-right">
    <?php if ($isLoggedIn): ?>
      <a class="btn-ghost" href="<?= $userRole ?>/dashboard_<?= $userRole ?>.php">Dashboard</a>
    <?php else: ?>
      <a class="btn-ghost" href="login.php">Masuk</a>
      <a class="btn-solid" href="register.php">Daftar</a>
    <?php endif; ?>
  </div>
</nav>


<!-- ═══ PAGE HEADER ═══ -->
<div class="page-header">
  <div class="page-header-left">
    <h1>Jelajahi Lomba</h1>
    <p>Temukan 500+ kompetisi tervalidasi dari tingkat nasional hingga internasional untuk kembangkan potensimu.</p>
  </div>
  <div class="stat-pill">
    <div class="stat-pill-icon">
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#1A6FE8" stroke-width="2" stroke-linecap="round">
        <path d="M8 21h8"/><path d="M12 17v4"/>
        <path d="M7 4h10v5a5 5 0 0 1-10 0V4Z"/>
        <path d="M5 5H3v2a4 4 0 0 0 4 4"/>
        <path d="M19 5h2v2a4 4 0 0 1-4 4"/>
      </svg>
    </div>
    <div>
      <div class="stat-pill-num"><?= number_format($activeLomba) ?>+</div>
      <div class="stat-pill-lbl">Lomba Aktif</div>
    </div>
  </div>
</div>

<!-- ═══ FILTER BAR ═══ -->
<form method="GET" action="kompetisi.php" class="filter-bar" id="filterForm">

  <!-- Row 1: Search + Sort + Count -->
  <div class="filter-row-top">
    <div class="search-wrap">
      <svg width="16" height="16" viewBox="0 0 16 16" fill="none">
        <circle cx="7" cy="7" r="5.5" stroke="#94A3B8" stroke-width="1.4"/>
        <path d="M11 11L14 14" stroke="#94A3B8" stroke-width="1.4" stroke-linecap="round"/>
      </svg>
      <input class="search-input" type="text" name="q" value="<?= $search ?>" placeholder="Cari kompetisi, instansi, atau bidang...">
    </div>
    <select class="sort-select" name="sort" onchange="this.form.submit()">
      <option value="deadline" <?= $sort==='deadline'?'selected':'' ?>>Deadline Terdekat</option>
      <option value="terbaru"  <?= $sort==='terbaru' ?'selected':'' ?>>Terbaru</option>
      <option value="hadiah"   <?= $sort==='hadiah'  ?'selected':'' ?>>Hadiah Terbesar</option>
      <option value="nama"     <?= $sort==='nama'    ?'selected':'' ?>>Nama A–Z</option>
    </select>
    <span class="count-label">Menampilkan <?= number_format($totalRows) ?> lomba</span>
  </div>

  <hr class="filter-divider">

  <!-- Row 2: Category + Level + Status + Reset -->
  <div class="filter-row-bottom">

    <!-- Kategori -->
    <div class="filter-group">
      <span class="filter-label">Kategori:</span>
      <?php
      $cats = ['semua'=>'Semua','teknologi'=>'Sains','sains'=>'Sains','seni'=>'Seni','olahraga'=>'Olahraga','bisnis'=>'Bisnis','pkm'=>'PKM','lainnya'=>'Lainnya'];
      $catDisplay = ['semua'=>'Semua','teknologi'=>'Teknologi','sains'=>'Sains','seni'=>'Seni','olahraga'=>'Olahraga','bisnis'=>'Bisnis','pkm'=>'PKM','lainnya'=>'Lainnya'];
      foreach ($catDisplay as $val => $lbl):
        $isActive = $kategori === $val;
        $href = qStr(['kategori' => $val, 'page' => 1]);
      ?>
      <a href="<?= $href ?>" class="chip <?= $isActive ? 'active' : '' ?>"><?= $lbl ?></a>
      <?php endforeach; ?>
    </div>

    <!-- Tingkat -->
    <div class="filter-group">
      <span class="filter-label">Tingkat:</span>
      <?php
      $tkts = ['semua'=>'Semua','nasional'=>'Nasional','internasional'=>'Internasional'];
      foreach ($tkts as $val => $lbl):
        $isActive = $tingkat === $val;
        $href = qStr(['tingkat' => $val, 'page' => 1]);
      ?>
      <a href="<?= $href ?>" class="chip <?= $isActive ? 'active' : '' ?>"><?= $lbl ?></a>
      <?php endforeach; ?>
    </div>

    <!-- Status -->
    <div class="filter-group">
      <span class="filter-label">Status:</span>
      <?php
      $statuses = ['semua'=>'Semua','buka'=>'Buka','segera_tutup'=>'Segera Tutup','akan_datang'=>'Akan Datang'];
      foreach ($statuses as $val => $lbl):
        $isActive = $status === $val;
        $href = qStr(['status' => $val, 'page' => 1]);
        $cls = $isActive ? ($val === 'semua' ? 'active' : 'active-green') : '';
      ?>
      <a href="<?= $href ?>" class="chip <?= $cls ?>"><?= $lbl ?></a>
      <?php endforeach; ?>
    </div>

    <!-- Reset -->
    <a href="kompetisi.php" class="reset-link">
      <svg width="13" height="13" viewBox="0 0 13 13" fill="none"><path d="M11 2L2 11M2 2l9 9" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/></svg>
      Reset Filter
    </a>
  </div>

</form>

<!-- ═══ CARD GRID ═══ -->
<div class="grid-wrap">
<?php if (empty($lombaList)): ?>

  <div class="empty-state">
    <svg width="64" height="64" viewBox="0 0 64 64" fill="none">
      <circle cx="32" cy="32" r="30" stroke="#94A3B8" stroke-width="2"/>
      <path d="M20 32h24M32 20v24" stroke="#94A3B8" stroke-width="2" stroke-linecap="round"/>
    </svg>
    <h3>Lomba tidak ditemukan</h3>
    <p>Coba ubah filter atau kata kunci pencarian Anda.</p>
    <a href="kompetisi.php">Lihat Semua Lomba</a>
  </div>

<?php else: ?>
<?php foreach ($lombaList as $i => $lomba):
  $bg        = cardBg($lomba['kategori']);
  [$stLabel, $stColor] = statusLabel($lomba['status']);
  $katCls    = katBadgeCls($lomba['kategori']);
  $katLbl    = katLabel($lomba['kategori']);
  $tktLbl    = tktLabel($lomba['tingkat']);
  $dlFmt     = formatDeadline($lomba['deadline']);
  $animDelay = ($i % $perPage) * 0.05;
  $descEsc   = htmlspecialchars($lomba['deskripsi'] ?? '', ENT_QUOTES, 'UTF-8');
  $titleEsc  = htmlspecialchars($lomba['nama'], ENT_QUOTES, 'UTF-8');
  $orgEsc    = htmlspecialchars($lomba['penyelenggara'], ENT_QUOTES, 'UTF-8');
  $hadiahEsc = htmlspecialchars($lomba['hadiah'], ENT_QUOTES, 'UTF-8');
  $maxTim    = (int)($lomba['max_tim'] ?? 0);
  $id        = (int)$lomba['id'];
?>
  <div class="lomba-card" style="animation-delay:<?= $animDelay ?>s">

    <!-- Thumb -->
    <div class="card-thumb" style="background:<?= $bg ?>">
      <div class="card-thumb-bg"></div>
      <div class="card-thumb-icon"><?= katIcon($lomba['kategori']) ?></div>
      <button class="wishlist-btn" onclick="toggleWishlist(this, <?= $id ?>)" title="Simpan ke wishlist" type="button">
        <svg width="14" height="14" viewBox="0 0 14 14" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round">
          <path d="M7 12S1.5 8 1.5 4.5a3.5 3.5 0 0 1 5.5-2.9A3.5 3.5 0 0 1 12.5 4.5C12.5 8 7 12 7 12z"/>
        </svg>
      </button>
    </div>

    <!-- Body -->
    <div class="card-body">
      <div class="card-tags">
        <span class="comp-badge <?= $katCls ?>"><?= $katLbl ?></span>
        <span class="badge-tkt"><?= $tktLbl ?></span>
        <span class="status-tag" style="color:<?= $stColor ?>"><?= $stLabel ?></span>
      </div>

      <div class="card-title"><?= $titleEsc ?></div>

      <div class="card-meta">
        <div class="card-meta-row">
          <svg width="13" height="13" viewBox="0 0 13 13" fill="none"><rect x="1" y="2" width="11" height="10" rx="2" stroke="currentColor" stroke-width="1.2"/><path d="M4 1v2M9 1v2M1 6h11" stroke="currentColor" stroke-width="1.2" stroke-linecap="round"/></svg>
          <?= $orgEsc ?>
        </div>
        <div class="card-meta-row">
          <svg width="13" height="13" viewBox="0 0 13 13" fill="none"><path d="M6.5 1L8 5H12.5L9 7.5L10 12L6.5 9.5L3 12L4 7.5L0.5 5H5L6.5 1Z" stroke="currentColor" stroke-width="1.2" fill="none"/></svg>
          <?= $hadiahEsc ?>
        </div>
      </div>

      <div class="card-footer">
        <div class="card-date">
          <svg width="12" height="12" viewBox="0 0 12 12" fill="none"><rect x="1" y="2" width="10" height="9" rx="1.5" stroke="#94A3B8" stroke-width="1"/><path d="M3 1v2M9 1v2M1 5h10" stroke="#94A3B8" stroke-width="1" stroke-linecap="round"/></svg>
          <?= $dlFmt ?>
        </div>
        <a href="#" class="detail-link"
           onclick="openModal(<?= $id ?>, '<?= addslashes($titleEsc) ?>', '<?= addslashes($orgEsc) ?>', '<?= addslashes($descEsc) ?>', '<?= $hadiahEsc ?>', '<?= $dlFmt ?>', '<?= ucfirst($lomba['tingkat']) ?>', <?= $maxTim ?>, '<?= $bg ?>'); return false;">
          Lihat Detail →
        </a>
      </div>
    </div>
  </div>
<?php endforeach; ?>
<?php endif; ?>
</div>

<!-- ═══ PAGINATION ═══ -->
<?php if ($totalPages > 1): ?>
<div class="pagination">
  <div class="pagination-nums">

    <!-- Prev -->
    <a href="<?= qStr(['page' => $page - 1]) ?>" class="page-btn <?= $page <= 1 ? 'disabled' : '' ?>">
      <svg width="14" height="14" viewBox="0 0 14 14" fill="none"><path d="M9 3L5 7l4 4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
    </a>

    <?php
    /* Smart pagination: show 1, ..., current-1, current, current+1, ..., last */
    $window = 1;
    $shown  = [];
    for ($p = 1; $p <= $totalPages; $p++) {
        if ($p === 1 || $p === $totalPages || abs($p - $page) <= $window) {
            $shown[] = $p;
        }
    }
    $prev = null;
    foreach ($shown as $p):
        if ($prev !== null && $p - $prev > 1): ?>
          <span class="page-ellipsis">…</span>
        <?php endif; ?>
        <a href="<?= qStr(['page' => $p]) ?>" class="page-btn <?= $p === $page ? 'active' : '' ?>"><?= $p ?></a>
    <?php $prev = $p; endforeach; ?>

    <!-- Next -->
    <a href="<?= qStr(['page' => $page + 1]) ?>" class="page-btn <?= $page >= $totalPages ? 'disabled' : '' ?>">
      <svg width="14" height="14" viewBox="0 0 14 14" fill="none"><path d="M5 3l4 4-4 4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
    </a>
  </div>
  <div class="page-info">Menampilkan <?= (($page-1)*$perPage)+1 ?>–<?= min($page*$perPage, $totalRows) ?> dari <?= number_format($totalRows) ?> lomba</div>
</div>
<?php endif; ?>

<!-- ═══ FOOTER ═══ -->
<footer>
  <div class="footer-grid">
    <!-- Col 1: Brand -->
    <div>
      <div class="footer-brand">
        <div class="footer-brand-icon">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2" stroke-linecap="round"><path d="M8 21h8"/><path d="M12 17v4"/><path d="M7 4h10v5a5 5 0 0 1-10 0V4Z"/><path d="M5 5H3v2a4 4 0 0 0 4 4"/><path d="M19 5h2v2a4 4 0 0 1-4 4"/></svg>
        </div>
        <span>PrestasiIn</span>
      </div>
      <p class="footer-brand-desc">Platform manajemen prestasi dan<br>pencarian kompetisi terlengkap untuk<br>mahasiswa Indonesia.</p>
      <div class="footer-socials">
        <a href="#" onclick="toast('📸 Instagram PrestasiIn'); return false;" aria-label="Instagram">
          <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><rect x="2" y="2" width="12" height="12" rx="3.5" stroke="currentColor" stroke-width="1.4"/><circle cx="8" cy="8" r="2.8" stroke="currentColor" stroke-width="1.4"/><circle cx="11.2" cy="4.8" r="0.8" fill="currentColor"/></svg>
        </a>
        <a href="#" onclick="toast('𝕏 Twitter/X PrestasiIn'); return false;" aria-label="X / Twitter">
          <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M2.5 2.5h4L8 6l2.5-3.5H13L9.5 7.5 13 13.5H9L8 10l-3 3.5H2.5l4-5.5L2.5 2.5Z" fill="currentColor"/></svg>
        </a>
        <a href="#" onclick="toast('💼 LinkedIn PrestasiIn'); return false;" aria-label="LinkedIn">
          <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><rect x="1" y="1" width="14" height="14" rx="2.5" stroke="currentColor" stroke-width="1.4"/><path d="M5 7.5V11M5 5.5V6M8 11V8.5C8 7.4 9.5 7 10.5 7.5V11M8 9.5H10.5" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"/></svg>
        </a>
      </div>
    </div>

    <!-- Col 2: Platform -->
    <div class="footer-col">
      <h4>Platform</h4>
      <a href="index.php">Beranda</a>
      <a href="kompetisi.php">Jelajahi Lomba</a>
      <a href="prestasi.php">Prestasi</a>
      <a href="tentang.php">Tentang Kami</a>
    </div>

    <!-- Col 3: Akun -->
    <div class="footer-col">
      <h4>Akun</h4>
      <a href="login.php">Masuk</a>
      <a href="register.php">Daftar</a>
      <a href="#">Bantuan</a>
      <a href="#">Kontak Admin</a>
    </div>

    <!-- Col 4: Kampus Mitra -->
    <div class="footer-col">
      <h4>Kampus Mitra</h4>
      <a href="#">PENS Surabaya</a>
      <a href="#">ITS Surabaya</a>
      <a href="#">Unair Surabaya</a>
      <a href="#" class="accent">+47 Kampus Lainnya</a>
    </div>
  </div>

  <div class="footer-bar">
    <span class="footer-copy">© 2025 PrestasiIn — AGRA-Tech · PENS Teknologi Rekayasa Internet</span>
    <div class="footer-links">
      <a href="#">Privasi</a>
      <a href="#">Syarat</a>
    </div>
  </div>
</footer>

<!-- ═══ CHATBOT BTN ═══ -->
<button class="chatbot-btn" onclick="toast('🤖 Membuka AI Assistant PrestasiIn…')">
  <span class="chat-icon-wrap">
    <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><rect x="2" y="2" width="12" height="9" rx="3" stroke="white" stroke-width="1.3"/><path d="M5 15L9 11H13L5 15Z" fill="white"/><circle cx="5.5" cy="6.5" r="1" fill="white"/><circle cx="8" cy="6.5" r="1" fill="white"/><circle cx="10.5" cy="6.5" r="1" fill="white"/></svg>
    <span class="chat-dot"></span>
  </span>
  Tanya AI
</button>

<!-- ═══ TOAST ═══ -->
<div class="toast" id="toast-el">
  <div class="toast-dot"></div>
  <span id="toast-msg"></span>
</div>

<!-- ═══ MODAL ═══ -->
<div class="modal-backdrop" id="modal-backdrop">
  <div class="modal">
    <div class="modal-img" id="modal-img">
      <button class="modal-close" onclick="closeModal()" type="button">✕</button>
      <div id="modal-icon"></div>
    </div>
    <div class="modal-body">
      <span class="comp-badge" id="modal-cat"></span>
      <div class="modal-title" id="modal-title"></div>
      <div class="modal-org" id="modal-org"></div>
      <div class="modal-desc" id="modal-desc"></div>
      <div class="modal-meta">
        <div class="meta-item">
          <div class="meta-lbl">Deadline</div>
          <div class="meta-val" id="modal-dl"></div>
        </div>
        <div class="meta-item">
          <div class="meta-lbl">Total Hadiah</div>
          <div class="meta-val" id="modal-prize"></div>
        </div>
        <div class="meta-item">
          <div class="meta-lbl">Tingkat</div>
          <div class="meta-val" id="modal-level"></div>
        </div>
        <div class="meta-item">
          <div class="meta-lbl">Maks. Tim</div>
          <div class="meta-val" id="modal-team"></div>
        </div>
      </div>
      <div class="modal-btns">
        <button class="modal-btn-p" onclick="handleDaftar()" type="button">Daftar Sekarang</button>
        <button class="modal-btn-s" onclick="handleSimpan()" type="button">Simpan</button>
      </div>
    </div>
  </div>
</div>

<script>
/* ════ MODAL ════ */
let currentLombaId = null;

function openModal(id, title, org, desc, hadiah, deadline, tingkat, maxTim, bg) {
  currentLombaId = id;
  document.getElementById('modal-img').style.background = bg;
  document.getElementById('modal-title').textContent    = title;
  document.getElementById('modal-org').textContent      = org;
  document.getElementById('modal-desc').textContent     = desc;
  document.getElementById('modal-dl').textContent       = deadline;
  document.getElementById('modal-prize').textContent    = hadiah;
  document.getElementById('modal-level').textContent    = tingkat;
  document.getElementById('modal-team').textContent     = maxTim ? 'Maks. ' + maxTim + ' Orang' : '—';
  document.getElementById('modal-backdrop').classList.add('open');
  document.body.style.overflow = 'hidden';
}

function closeModal() {
  document.getElementById('modal-backdrop').classList.remove('open');
  document.body.style.overflow = '';
}

document.getElementById('modal-backdrop').addEventListener('click', function(e) {
  if (e.target === this) closeModal();
});

document.addEventListener('keydown', function(e) {
  if (e.key === 'Escape') closeModal();
});

function handleDaftar() {
  <?php if ($isLoggedIn): ?>
    window.location.href = 'mahasiswa/daftar_lomba.php?id=' + currentLombaId;
  <?php else: ?>
    toast('🔒 Silakan masuk terlebih dahulu untuk mendaftar!');
    setTimeout(() => window.location.href = 'login.php', 1500);
  <?php endif; ?>
}

function handleSimpan() {
  <?php if ($isLoggedIn): ?>
    toast('🔖 Lomba berhasil disimpan ke wishlist!');
    closeModal();
  <?php else: ?>
    toast('🔒 Silakan masuk untuk menyimpan lomba!');
    setTimeout(() => window.location.href = 'login.php', 1500);
  <?php endif; ?>
}

/* ════ WISHLIST TOGGLE ════ */
const wishlistKey = 'prestasiin_wishlist';

function getWishlist() {
  try { return JSON.parse(localStorage.getItem(wishlistKey) || '[]'); } catch(e) { return []; }
}

function toggleWishlist(btn, id) {
  let list = getWishlist();
  const idx = list.indexOf(id);
  if (idx === -1) {
    list.push(id);
    btn.classList.add('active');
    toast('🔖 Disimpan ke wishlist!');
  } else {
    list.splice(idx, 1);
    btn.classList.remove('active');
    toast('🗑️ Dihapus dari wishlist.');
  }
  try { localStorage.setItem(wishlistKey, JSON.stringify(list)); } catch(e) {}
}

/* Init wishlist state on page load */
document.addEventListener('DOMContentLoaded', function() {
  const list = getWishlist();
  document.querySelectorAll('.wishlist-btn[data-id]').forEach(btn => {
    if (list.includes(+btn.dataset.id)) btn.classList.add('active');
  });
});

/* ════ TOAST ════ */
let toastTimer;
function toast(msg) {
  const el = document.getElementById('toast-el');
  document.getElementById('toast-msg').textContent = msg;
  el.classList.add('show');
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => el.classList.remove('show'), 2800);
}

/* ════ NAV SHADOW ON SCROLL ════ */
window.addEventListener('scroll', () => {
  const nav = document.getElementById('navbar');
  nav.style.boxShadow = window.scrollY > 20
    ? '0 2px 16px rgba(0,0,0,0.07)'
    : '';
});

/* ════ SEARCH — submit on Enter ════ */
document.querySelector('.search-input').addEventListener('keydown', function(e) {
  if (e.key === 'Enter') {
    e.preventDefault();
    this.closest('form').submit();
  }
});
</script>
</body>
</html>
