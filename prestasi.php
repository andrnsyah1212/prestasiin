<?php
if (session_status() === PHP_SESSION_NONE) session_start();

/* ── DATA PRESTASI (simulasi DB) ── */
$prestasiDB = [
  ['id'=>1,  'nama'=>'Ahmad Fauzi',    'inisial'=>'AF', 'univ'=>'Universitas Gadjah Mada',      'lomba'=>'International Robot Contest',         'badge'=>'GOLD MEDALIST',   'badge_cls'=>'gold',      'kategori'=>'Teknologi', 'tingkat'=>'Internasional', 'tahun'=>2024, 'rank'=>4,  'quote'=>'Robotika adalah tentang bagaimana kita menciptakan solusi masa depan.', 'warna'=>'blue'],
  ['id'=>2,  'nama'=>'Layla Anindita', 'inisial'=>'LA', 'univ'=>'Institut Seni Indonesia',       'lomba'=>'World Traditional Dance Festival',    'badge'=>'BEST PERFORMER',  'badge_cls'=>'green',     'kategori'=>'Seni',      'tingkat'=>'Internasional', 'tahun'=>2024, 'rank'=>7,  'quote'=>'Melestarikan budaya adalah bentuk cinta kita pada tanah air.', 'warna'=>'orange'],
  ['id'=>3,  'nama'=>'Rizky Pratama',  'inisial'=>'RP', 'univ'=>'Institut Teknologi Bandung',    'lomba'=>'National Science Olympiad',           'badge'=>'FIRST PLACE',     'badge_cls'=>'blue',      'kategori'=>'Sains',     'tingkat'=>'Nasional',      'tahun'=>2023, 'rank'=>5,  'quote'=>'Ilmu pengetahuan adalah cahaya yang menerangi jalan menuju kebenaran.', 'warna'=>'slate'],
  ['id'=>4,  'nama'=>'Nadia Kusuma',   'inisial'=>'NK', 'univ'=>'Universitas Indonesia',         'lomba'=>'Debat Mahasiswa Nasional',            'badge'=>'GRAND CHAMPION',  'badge_cls'=>'red',       'kategori'=>'Debat',     'tingkat'=>'Nasional',      'tahun'=>2024, 'rank'=>1,  'quote'=>'Argumen yang lahir dari pemikiran yang kritis dan empati yang dalam.', 'warna'=>'red'],
  ['id'=>5,  'nama'=>'Farhan Maulana', 'inisial'=>'FM', 'univ'=>'IPB University',                'lomba'=>'Agri-Tech Startup Challenge',          'badge'=>'SILVER AWARD',    'badge_cls'=>'silver',    'kategori'=>'Pertanian', 'tingkat'=>'Nasional',      'tahun'=>2024, 'rank'=>8,  'quote'=>'Masa depan pangan dunia ada di tangan inovasi teknologi anak bangsa.', 'warna'=>'green'],
  ['id'=>6,  'nama'=>'Dina Setiawan',  'inisial'=>'DS', 'univ'=>'Universitas Brawijaya',         'lomba'=>'National Essay Competition',          'badge'=>'BEST WRITER',     'badge_cls'=>'orange',    'kategori'=>'Literasi',  'tingkat'=>'Nasional',      'tahun'=>2023, 'rank'=>9,  'quote'=>'Menulis adalah cara kita berbicara kepada dunia tanpa harus bersuara.', 'warna'=>'amber'],
  ['id'=>7,  'nama'=>'Reza Hakim',     'inisial'=>'RH', 'univ'=>'Universitas Diponegoro',        'lomba'=>'Model United Nations',                'badge'=>'FINALIST',        'badge_cls'=>'blue',      'kategori'=>'Diplomasi', 'tingkat'=>'Internasional', 'tahun'=>2024, 'rank'=>10, 'quote'=>'Diplomasi adalah seni mencapai kesepakatan dalam perbedaan.', 'warna'=>'indigo'],
  ['id'=>8,  'nama'=>'Mega Lestari',   'inisial'=>'ML', 'univ'=>'Universitas Padjadjaran',       'lomba'=>'International Math Challenge',         'badge'=>'BRONZE MEDAL',    'badge_cls'=>'bronze',    'kategori'=>'Sains',     'tingkat'=>'Internasional', 'tahun'=>2023, 'rank'=>11, 'quote'=>'Matematika adalah bahasa alam semesta yang penuh dengan keindahan.', 'warna'=>'slate'],
  ['id'=>9,  'nama'=>'Andi Wijaya',    'inisial'=>'AW', 'univ'=>'Universitas Airlangga',         'lomba'=>'Young Entrepreneurs Forum',           'badge'=>'HONORABLE MENTION','badge_cls'=>'bronze',   'kategori'=>'Bisnis',    'tingkat'=>'Internasional', 'tahun'=>2024, 'rank'=>12, 'quote'=>'Kegagalan adalah bahan bakar paling ampuh untuk kesuksesan di masa depan.', 'warna'=>'amber'],
  ['id'=>10, 'nama'=>'Budi Santoso',   'inisial'=>'BS', 'univ'=>'Universitas Airlangga',         'lomba'=>'Olimpiade Fisika Nasional',           'badge'=>'FINALIS OLIMPIADE','badge_cls'=>'silver',   'kategori'=>'Sains',     'tingkat'=>'Nasional',      'tahun'=>2023, 'rank'=>3,  'quote'=>'Fisika mengajarkan saya bahwa setiap aksi memiliki reaksi yang luar biasa.', 'warna'=>'blue'],
  ['id'=>11, 'nama'=>'Sri Rahma',      'inisial'=>'SR', 'univ'=>'Universitas Gadjah Mada',       'lomba'=>'Kompetisi Internasional Sains',       'badge'=>'JUARA 2 INTERNASIONAL','badge_cls'=>'silver','kategori'=>'Sains',    'tingkat'=>'Internasional', 'tahun'=>2024, 'rank'=>2,  'quote'=>'Perjalanan seribu mil dimulai dengan satu langkah kecil.', 'warna'=>'slate'],
  ['id'=>12, 'nama'=>'Citra Dewi',     'inisial'=>'CD', 'univ'=>'Universitas Brawijaya',         'lomba'=>'Olimpiade Kimia Asia',                'badge'=>'GOLD MEDAL',      'badge_cls'=>'gold',      'kategori'=>'Sains',     'tingkat'=>'Internasional', 'tahun'=>2024, 'rank'=>6,  'quote'=>'Kimia adalah seni merangkai atom menjadi sesuatu yang bermakna.', 'warna'=>'green'],
];

/* Top 3 podium */
$podium = array_filter($prestasiDB, fn($p) => in_array($p['rank'], [1,2,3]));
usort($podium, fn($a,$b) => $a['rank'] <=> $b['rank']);

/* Filter & search */
$search   = trim($_GET['q'] ?? '');
$kategori = $_GET['kategori'] ?? 'Semua';
$tingkat  = $_GET['tingkat'] ?? '';
$tahun    = $_GET['tahun'] ?? '';
$sort     = $_GET['sort'] ?? 'Terbaru';

$filtered = $prestasiDB;
if ($search) {
  $filtered = array_filter($filtered, fn($p) =>
    stripos($p['nama'], $search) !== false || stripos($p['lomba'], $search) !== false
  );
}
if ($kategori && $kategori !== 'Semua') {
  $filtered = array_filter($filtered, fn($p) => $p['kategori'] === $kategori);
}
if ($tingkat) {
  $filtered = array_filter($filtered, fn($p) => $p['tingkat'] === $tingkat);
}
if ($tahun) {
  $filtered = array_filter($filtered, fn($p) => $p['tahun'] == $tahun);
}
$filtered = array_values($filtered);

$totalAll  = count($prestasiDB);
$totalShow = count($filtered);

/* Pagination */
$perPage = 5;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$totalPages = max(1, ceil($totalShow / $perPage));
if ($page > $totalPages) $page = $totalPages;

$pagedData = array_slice($filtered, ($page - 1) * $perPage, $perPage);

function qStr($merge = []) {
  return '?' . http_build_query(array_merge($_GET, $merge)) . '#filter-form';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Prestasi Mahasiswa — PrestasiIn</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/landing.css">
<style>
/* ═══════════════════════════════════════
   PRESTASI PAGE — SCOPED STYLES
═══════════════════════════════════════ */
:root {
  --blue:   #1D4ED8;
  --blue-l: #EFF6FF;
  --gold:   #D97706;
  --gold-l: #FFFBEB;
  --green:  #15803D;
  --green-l:#F0FDF4;
  --red:    #DC2626;
  --slate:  #475569;
  --text:   #0F172A;
  --sub:    #64748B;
  --border: #E2E8F0;
  --radius: 16px;
  --card-shadow: 0 2px 16px rgba(0,0,0,0.07);
}

/* ── HERO PRESTASI ── */
.prs-hero {
  background: linear-gradient(135deg, #1D4ED8 0%, #1e3a8a 60%, #0f172a 100%);
  padding: 100px 5% 64px;
  position: relative;
  overflow: hidden;
  display: flex;
  align-items: center;
  gap: 60px;
  min-height: 420px;
}
.prs-hero::before {
  content: '';
  position: absolute;
  inset: 0;
  background: radial-gradient(ellipse 60% 80% at 70% 50%, rgba(99,102,241,0.3) 0%, transparent 70%);
}
.prs-hero-blob {
  position: absolute;
  border-radius: 50%;
  filter: blur(80px);
  opacity: 0.18;
  pointer-events: none;
}
.phb1 { width: 500px; height: 500px; background: #60A5FA; top: -120px; right: -80px; }
.phb2 { width: 300px; height: 300px; background: #818CF8; bottom: -60px; left: 30%; }

.prs-hero-left { position: relative; z-index: 1; max-width: 500px; }
.prs-hero-badge {
  display: inline-flex; align-items: center; gap: 6px;
  background: rgba(255,255,255,0.15); color: #fff;
  border: 1px solid rgba(255,255,255,0.25);
  border-radius: 20px; padding: 5px 14px;
  font-size: 12px; font-weight: 600; letter-spacing: .5px;
  margin-bottom: 20px;
}
.prs-hero-badge svg { opacity: .9; }
.prs-hero h1 {
  font-size: clamp(2rem, 4vw, 3rem); font-weight: 800;
  color: #fff; line-height: 1.15; margin: 0 0 16px;
}
.prs-hero p { color: rgba(255,255,255,0.75); font-size: 15px; line-height: 1.7; margin: 0 0 28px; }
.prs-hero-stats { display: flex; gap: 28px; flex-wrap: wrap; }
.prs-stat { display: flex; align-items: center; gap: 8px; color: #fff; }
.prs-stat-icon {
  width: 34px; height: 34px; border-radius: 10px;
  background: rgba(255,255,255,0.15); border: 1px solid rgba(255,255,255,0.2);
  display: flex; align-items: center; justify-content: center;
}
.prs-stat-num { font-size: 18px; font-weight: 800; }
.prs-stat-lbl { font-size: 11px; opacity: .7; }

/* Cards stack (hero right) */
.prs-hero-right {
  position: relative; z-index: 1;
  display: flex; flex-direction: column; gap: 10px;
  margin-left: auto; flex-shrink: 0;
}
.prs-float-card {
  background: rgba(255,255,255,0.97);
  border-radius: 14px; padding: 12px 16px;
  display: flex; align-items: flex-start; gap: 10px;
  box-shadow: 0 8px 32px rgba(0,0,0,0.18);
  width: 260px; animation: floatUp .5s both;
}
.prs-float-card:nth-child(1) { animation-delay: .1s; transform: rotate(-1.5deg); }
.prs-float-card:nth-child(2) { animation-delay: .2s; }
.prs-float-card:nth-child(3) { animation-delay: .3s; transform: rotate(1.5deg); }
@keyframes floatUp {
  from { opacity: 0; transform: translateY(20px) rotate(var(--r,0deg)); }
  to   { opacity: 1; }
}
.pfc-avatar {
  width: 36px; height: 36px; border-radius: 50%;
  background: var(--blue); color: #fff;
  display: flex; align-items: center; justify-content: center;
  font-size: 12px; font-weight: 700; flex-shrink: 0;
}
.pfc-body { flex: 1; min-width: 0; }
.pfc-name { font-size: 13px; font-weight: 700; color: var(--text); }
.pfc-univ { font-size: 10px; color: var(--sub); margin-bottom: 4px; }
.pfc-badge {
  display: inline-block; border-radius: 4px;
  padding: 2px 7px; font-size: 9px; font-weight: 700; letter-spacing: .5px;
  margin-bottom: 5px;
}
.pfc-quote { font-size: 10px; color: var(--sub); line-height: 1.4; font-style: italic; }

/* Badge colors */
.badge-gold   { background:#FEF3C7; color:#B45309; }
.badge-silver { background:#F1F5F9; color:#475569; }
.badge-bronze { background:#FEF3C7; color:#92400E; }
.badge-red    { background:#FEF2F2; color:#DC2626; }
.badge-blue   { background:#EFF6FF; color:#1D4ED8; }
.badge-green  { background:#F0FDF4; color:#15803D; }
.badge-orange { background:#FFF7ED; color:#C2410C; }

/* ── PODIUM SECTION ── */
.prs-podium-section {
  background: #fff; padding: 72px 5% 60px;
  text-align: center;
}
.section-tag {
  display: inline-block; background: var(--blue-l);
  color: var(--blue); border-radius: 20px;
  padding: 4px 14px; font-size: 11px; font-weight: 700;
  letter-spacing: .5px; margin-bottom: 14px;
}
.section-title { font-size: clamp(1.5rem,3vw,2rem); font-weight: 800; color: var(--text); margin: 0 0 8px; }
.section-sub   { color: var(--sub); font-size: 14px; margin: 0 auto 48px; text-align: center; max-width: 600px; }
.podium-wrap {
  display: flex; align-items: flex-end; justify-content: center;
  gap: 20px; max-width: 820px; margin: 0 auto;
}
.podium-card {
  background: #fff; border: 1.5px solid var(--border);
  border-radius: 20px; padding: 24px 20px 20px;
  box-shadow: var(--card-shadow); transition: transform .2s;
  position: relative; cursor: pointer;
}
.podium-card:hover { transform: translateY(-4px); }
/* Urutan visual: #2 kiri, #1 tengah, #3 kanan */
.podium-card.rank-1 {
  order: 2;
  flex: 1; max-width: 290px;
  background: linear-gradient(160deg, #EFF6FF 0%, #fff 100%);
  border-color: #93C5FD;
  box-shadow: 0 8px 32px rgba(29,78,216,0.13);
  z-index: 1;
}
.podium-card.rank-2 { order: 1; flex: 0 0 215px; }
.podium-card.rank-3 { order: 3; flex: 0 0 215px; }

.podium-crown {
  position: absolute; top: -18px; left: 50%; transform: translateX(-50%);
  font-size: 28px; line-height: 1;
}
.podium-rank-badge {
  display: inline-flex; align-items: center; gap: 5px;
  padding: 4px 12px; border-radius: 20px;
  font-size: 13px; font-weight: 800; margin-bottom: 14px;
}
.rank-1 .podium-rank-badge { background: #EFF6FF; color: #1D4ED8; }
.rank-2 .podium-rank-badge { background: #F8FAFC; color: #475569; }
.rank-3 .podium-rank-badge { background: #FFF7ED; color: #C2410C; }

.podium-avatar {
  width: 64px; height: 64px; border-radius: 50%;
  display: flex; align-items: center; justify-content: center;
  font-size: 20px; font-weight: 800; color: #fff;
  margin: 0 auto 12px; position: relative;
}
.rank-1 .podium-avatar { width: 72px; height: 72px; background: linear-gradient(135deg,#1D4ED8,#3B82F6); }
.rank-2 .podium-avatar { background: linear-gradient(135deg,#64748B,#94A3B8); }
.rank-3 .podium-avatar { background: linear-gradient(135deg,#C2410C,#F97316); }
.podium-avatar .av-ring {
  position: absolute; inset: -3px; border-radius: 50%;
  border: 2px solid transparent;
}
.rank-1 .av-ring { border-color: #93C5FD; }
.rank-2 .av-ring { border-color: #CBD5E1; }
.rank-3 .av-ring { border-color: #FDBA74; }

.podium-verified {
  position: absolute; bottom: -2px; right: -2px;
  width: 20px; height: 20px; border-radius: 50%;
  background: #fff; display: flex; align-items: center; justify-content: center;
}
.podium-verified svg { width: 14px; height: 14px; }

.podium-name  { font-size: 15px; font-weight: 700; color: var(--text); margin-bottom: 4px; }
.podium-univ  { font-size: 11px; color: var(--sub); margin-bottom: 10px; }
.podium-badge {
  display: inline-block; border-radius: 20px;
  padding: 4px 12px; font-size: 10px; font-weight: 800; letter-spacing: .5px;
  margin-bottom: 16px;
}
.rank-1 .podium-badge { background: #FFF7ED; color: #C2410C; }
.rank-2 .podium-badge { background: #F1F5F9; color: #475569; }
.rank-3 .podium-badge { background: #F1F5F9; color: #475569; }

.podium-stars { color: #1D4ED8; font-size: 24px; font-weight: 800; line-height: 1; margin-bottom: 10px; }
.podium-quote {
  font-size: 11px; color: var(--sub); line-height: 1.6;
  font-style: italic; border-top: 1px solid var(--border);
  padding-top: 16px; text-align: center;
}
.podium-quote::before { content: '"'; }
.podium-quote::after  { content: '"'; }

/* ── FILTER BAR ── */
.prs-filter-section { background: #fff; padding: 36px 5% 0; }
.filter-search-row {
  display: flex; align-items: center; justify-content: space-between;
  margin-bottom: 20px;
}
.filter-search {
  width: 320px; display: flex; align-items: center;
  background: #fff; border: 1.5px solid var(--border);
  border-radius: 12px; padding: 0 14px; gap: 8px;
  transition: border-color .2s;
}
.filter-search:focus-within { border-color: var(--blue); }
.filter-search input {
  flex: 1; border: none; outline: none; padding: 12px 0;
  font-family: inherit; font-size: 14px; color: var(--text);
  background: transparent;
}
.filter-search input::placeholder { color: #94A3B8; }

.filter-right {
  display: flex; align-items: center; gap: 12px;
}
.filter-sort {
  background: #fff; border: 1.5px solid var(--border);
  border-radius: 12px; padding: 11px 14px;
  font-family: inherit; font-size: 13px; font-weight: 500;
  color: var(--text); cursor: pointer; outline: none;
}

.filter-chips-row {
  display: flex; align-items: center; gap: 8px;
  flex-wrap: wrap; padding-bottom: 20px;
  border-bottom: 1px solid var(--border);
}
.filter-chips-left {
  display: flex; align-items: center; gap: 8px; flex-wrap: wrap; flex: 1;
}
.filter-label { font-size: 12px; font-weight: 800; color: var(--sub); margin-right: 4px; }
.chip {
  padding: 6px 14px; border-radius: 20px; font-size: 12px; font-weight: 600;
  border: 1.5px solid var(--border); background: #F8FAFC; color: var(--sub);
  cursor: pointer; text-decoration: none; transition: all .15s;
}
.chip:hover  { border-color: var(--blue); color: var(--blue); }
.chip.active { background: var(--blue); border-color: var(--blue); color: #fff; }
.chip-reset  { color: var(--blue); border-color: transparent; background: transparent; font-weight: 700; margin-left: auto; }
.chip-reset:hover { background: var(--blue-l); border-color: var(--blue-l); }

/* ── GRID ── */
.prs-grid-section { background: #F8FAFC; padding: 0 5% 60px; }
.prs-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
  gap: 20px;
}

/* ── CARD BASE ── */
.prs-card {
  background: #fff; border-radius: 18px;
  border: 1.5px solid var(--border);
  box-shadow: var(--card-shadow);
  overflow: hidden; transition: transform .2s, box-shadow .2s;
  cursor: pointer; position: relative;
}
.prs-card:hover {
  transform: translateY(-4px);
  box-shadow: 0 16px 48px rgba(0,0,0,0.13);
}

/* ── CARD HEADER: colored gradient section ── */
.prs-card-banner {
  height: 70px;
  display: flex; align-items: flex-start; justify-content: space-between;
  padding: 12px;
  position: relative;
}

/* Color variants per card accent */
.prs-card.accent-blue   .prs-card-banner { background: linear-gradient(135deg,#1D4ED8,#60A5FA); }
.prs-card.accent-orange .prs-card-banner { background: linear-gradient(135deg,#B45309,#F97316); }
.prs-card.accent-slate  .prs-card-banner { background: linear-gradient(135deg,#334155,#64748B); }
.prs-card.accent-red    .prs-card-banner { background: linear-gradient(135deg,#991B1B,#EF4444); }
.prs-card.accent-green  .prs-card-banner { background: linear-gradient(135deg,#14532D,#22C55E); }
.prs-card.accent-amber  .prs-card-banner { background: linear-gradient(135deg,#92400E,#F59E0B); }
.prs-card.accent-indigo .prs-card-banner { background: linear-gradient(135deg,#312E81,#6366F1); }

/* Avatar wrapper to center it */
.card-avatar-wrapper {
  display: flex; justify-content: center;
  margin-top: -26px; margin-bottom: 8px;
  position: relative; z-index: 2;
}

/* Avatar — solid color matching banner */
.card-avatar {
  width: 52px; height: 52px; border-radius: 50%;
  display: flex; align-items: center; justify-content: center;
  font-size: 16px; font-weight: 800; color: #fff; flex-shrink: 0;
  border: 3px solid #fff;
}
.av-blue   { background: #1D4ED8; }
.av-orange { background: #C2410C; }
.av-slate  { background: #475569; }
.av-red    { background: #DC2626; }
.av-green  { background: #15803D; }
.av-amber  { background: #D97706; }
.av-indigo { background: #4338CA; }

/* Rank dot on colored bg */
.card-rank-dot {
  min-width: 24px; height: 24px; border-radius: 50%;
  background: rgba(255,255,255,0.25);
  color: #fff;
  font-size: 11px; font-weight: 800;
  display: flex; align-items: center; justify-content: center;
  flex-shrink: 0;
}

.card-verified {
  width: 24px; height: 24px; border-radius: 50%;
  background: rgba(255,255,255,0.25);
  display: flex; align-items: center; justify-content: center;
}
.card-verified svg { width: 14px; height: 14px; }

/* ── CARD BODY (white area) ── */
.prs-card-body { padding: 0 18px 20px; text-align: center; }
.prs-card-body .card-name { font-size: 15px; font-weight: 800; color: var(--text); margin-bottom: 2px; }
.prs-card-body .card-univ { font-size: 11px; color: var(--sub); margin-bottom: 12px; }

.card-lomba { font-size: 13px; font-weight: 600; color: var(--text); margin-bottom: 12px; line-height: 1.4; }
.card-badge {
  display: inline-block; border-radius: 20px;
  padding: 4px 10px; font-size: 10px; font-weight: 800;
  letter-spacing: .5px; margin-bottom: 12px;
}
.card-meta { display: flex; gap: 6px; justify-content: center; flex-wrap: wrap; margin-bottom: 20px; }
.card-tag {
  font-size: 10px; color: var(--sub); background: #F1F5F9;
  border-radius: 6px; padding: 4px 8px; font-weight: 600;
}

/* ── CARD QUOTE ── */
.card-quote-wrapper {
  text-align: left;
  border-left: 3px solid var(--blue);
  padding-left: 12px;
  margin-top: 16px;
}
.card-quote {
  font-size: 12px; color: var(--sub); line-height: 1.6;
  font-style: italic;
}
.card-quote::before { content: '"'; }
.card-quote::after  { content: '"'; }

/* ── PAGINATION ── */
/* ── PAGINATION ── */
.pagination-wrapper {
  display: flex; flex-direction: column; align-items: center; gap: 16px;
  padding: 32px 5% 0; background: #F8FAFC; margin-bottom: 4px;
}
.pag-btns { display: flex; gap: 6px; align-items: center; justify-content: center; }
.pag-btn  {
  padding: 8px 14px; border-radius: 8px; font-size: 13px; font-weight: 600;
  border: 1.5px solid var(--border); background: #fff; color: var(--text);
  cursor: pointer; text-decoration: none; transition: all .15s;
}
.pag-btn:hover   { border-color: var(--blue); color: var(--blue); }
.pag-btn.active  { background: var(--blue); border-color: var(--blue); color: #fff; }
.pag-btn.pag-nav { color: var(--blue); display: flex; align-items: center; gap: 6px; }
.pag-info { font-size: 13px; color: var(--sub); text-align: center; }

/* ── CTA BOTTOM ── */
.prs-cta {
  background: linear-gradient(135deg, #1D4ED8 0%, #1e3a8a 100%);
  text-align: center; padding: 72px 5%;
}
.prs-cta h2 { font-size: clamp(1.4rem,3vw,2rem); font-weight: 800; color: #fff; margin: 0 0 10px; }
.prs-cta p  { color: rgba(255,255,255,0.75); font-size: 15px; margin: 0 0 32px; }
.prs-cta-btns { display: flex; gap: 12px; justify-content: center; flex-wrap: wrap; }
.cta-white {
  background: #fff; color: var(--blue);
  padding: 13px 28px; border-radius: 12px;
  font-size: 14px; font-weight: 700; text-decoration: none;
  transition: transform .15s;
}
.cta-white:hover { transform: translateY(-2px); }
.cta-outline-w {
  border: 2px solid rgba(255,255,255,0.5); color: #fff;
  padding: 13px 28px; border-radius: 12px;
  font-size: 14px; font-weight: 700; text-decoration: none;
  transition: all .15s;
}
.cta-outline-w:hover { background: rgba(255,255,255,0.1); border-color: #fff; }

/* ── DETAIL MODAL ── */
.detail-backdrop {
  position: fixed; inset: 0;
  background: rgba(15,23,42,0.5); z-index: 9999;
  display: none; align-items: center; justify-content: center;
  padding: 20px;
}
.detail-backdrop.open { display: flex; }
.detail-modal {
  background: #fff; border-radius: 24px;
  max-width: 480px; width: 100%;
  overflow: hidden;
  box-shadow: 0 24px 80px rgba(0,0,0,0.22);
  animation: modalIn .25s cubic-bezier(0.34,1.56,0.64,1);
}
@keyframes modalIn {
  from { opacity: 0; transform: scale(.92) translateY(20px); }
  to   { opacity: 1; transform: scale(1) translateY(0); }
}
.dm-header {
  padding: 28px 28px 20px;
  background: linear-gradient(135deg,#EFF6FF,#fff);
  border-bottom: 1px solid var(--border);
  display: flex; align-items: center; gap: 14px; position: relative;
}
.dm-close {
  position: absolute; top: 16px; right: 16px;
  width: 28px; height: 28px; border-radius: 50%;
  border: none; background: #F1F5F9; color: var(--sub);
  cursor: pointer; font-size: 14px; display: flex;
  align-items: center; justify-content: center;
  transition: background .15s;
}
.dm-close:hover { background: var(--border); }
.dm-avatar {
  width: 64px; height: 64px; border-radius: 50%;
  display: flex; align-items: center; justify-content: center;
  font-size: 20px; font-weight: 800; color: #fff; flex-shrink: 0;
}
.dm-info .dm-name  { font-size: 18px; font-weight: 800; color: var(--text); }
.dm-info .dm-univ  { font-size: 12px; color: var(--sub); }
.dm-body { padding: 24px 28px; }
.dm-row  {
  display: flex; align-items: flex-start; gap: 10px;
  padding: 10px 0; border-bottom: 1px solid var(--border);
}
.dm-row:last-child { border-bottom: none; }
.dm-key  { font-size: 12px; color: var(--sub); font-weight: 500; width: 90px; flex-shrink: 0; }
.dm-val  { font-size: 13px; color: var(--text); font-weight: 600; }
.dm-quote {
  background: var(--blue-l); border-left: 3px solid var(--blue);
  border-radius: 0 10px 10px 0; padding: 12px 14px;
  font-size: 13px; color: var(--slate); font-style: italic;
  margin: 16px 0 0; line-height: 1.7;
}
.dm-footer {
  padding: 16px 28px 24px;
  display: flex; gap: 10px;
}
.dm-btn-p {
  flex: 1; background: var(--blue); color: #fff;
  border: none; border-radius: 12px;
  padding: 12px; font-family: inherit; font-size: 13px; font-weight: 700;
  cursor: pointer; transition: background .15s;
}
.dm-btn-p:hover { background: #1e3a8a; }
.dm-btn-s {
  flex: 1; background: var(--blue-l); color: var(--blue);
  border: none; border-radius: 12px;
  padding: 12px; font-family: inherit; font-size: 13px; font-weight: 700;
  cursor: pointer; transition: background .15s;
}
.dm-btn-s:hover { background: #DBEAFE; }

/* ── EMPTY STATE ── */
.empty-state {
  text-align: center; padding: 80px 20px; color: var(--sub);
  grid-column: 1 / -1;
}
.empty-state svg { margin-bottom: 16px; opacity: .4; }
.empty-state h3  { font-size: 16px; font-weight: 700; color: var(--text); margin: 0 0 6px; }
.empty-state p   { font-size: 13px; }

/* ── TOAST ── (inherits from landing.css if exists, else fallback) ── */
.toast {
  position: fixed; bottom: 28px; left: 50%; transform: translateX(-50%) translateY(16px);
  background: #0F172A; color: #fff; border-radius: 12px;
  padding: 12px 20px; font-size: 13px; font-weight: 500;
  display: flex; align-items: center; gap: 8px;
  opacity: 0; pointer-events: none;
  transition: opacity .25s, transform .25s; z-index: 10000;
  white-space: nowrap;
}
.toast.show { opacity: 1; transform: translateX(-50%) translateY(0); }
.toast-dot  { width: 7px; height: 7px; border-radius: 50%; background: #4ADE80; }

/* ── FOOTER ── */
footer {
  background: #0F172A; color: #CBD5E1;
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
  background: var(--blue); display: flex; align-items: center; justify-content: center;
}
.footer-brand span { font-weight: 800; font-size: 17px; color: #fff; }
.footer-brand-desc { font-size: 14px; color: #94A3B8; line-height: 1.6; margin-bottom: 20px; }
.footer-socials { display: flex; gap: 10px; }
.footer-socials a {
  width: 36px; height: 36px; border-radius: 8px;
  background: rgba(255,255,255,0.07); border: 1px solid rgba(255,255,255,0.1);
  display: flex; align-items: center; justify-content: center;
  color: #94A3B8; text-decoration: none;
  transition: background .15s, color .15s;
}
.footer-socials a:hover { background: var(--blue); color: #fff; }
.footer-col h4 { font-size: 12px; font-weight: 700; color: #fff; text-transform: uppercase; letter-spacing: 0.8px; margin-bottom: 16px; }
.footer-col a {
  display: block; font-size: 14px; color: #94A3B8; text-decoration: none; margin-bottom: 10px;
  transition: color .15s;
}
.footer-col a:hover { color: #fff; }
.footer-col a.accent { color: var(--blue); }
.footer-bar {
  display: flex; align-items: center; justify-content: space-between;
  padding: 20px 0; flex-wrap: wrap; gap: 10px;
}
.footer-copy { font-size: 12.5px; color: #475569; }
.footer-links { display: flex; gap: 20px; }
.footer-links a { font-size: 12.5px; color: #475569; text-decoration: none; }
.footer-links a:hover { color: #94A3B8; }

/* ── RESPONSIVE ── */
@media (max-width: 768px) {
  .prs-hero { flex-direction: column; padding: 90px 5% 48px; min-height: auto; }
  .prs-hero-right { margin-left: 0; width: 100%; }
  .prs-float-card { width: 100%; max-width: 320px; }
  .podium-wrap { flex-direction: column; align-items: center; }
  .podium-card.rank-2, .podium-card.rank-3 { flex: none; width: 100%; max-width: 280px; }
  .pagination { flex-direction: column; gap: 12px; }
  .filter-search-row { flex-direction: column; }
  .filter-sort { width: 100%; }
}
</style>
</head>
<body>

<!-- ═══ NAVBAR ═══ -->
<nav>
  <a class="nav-logo" href="index.php">
    <img src="assets/images/logo-header.png" alt="PrestasiIn Logo" style="width: 28px; height: 28px; object-fit: contain; border-radius: 4px;">
    <span class="nav-brand">PrestasiIn</span>
  </a>
  <div class="nav-links">
    <a href="index.php">Beranda</a>
    <a href="kompetisi.php">Kompetisi</a>
    <a href="fitur.php">Fitur</a>
    <a href="prestasi.php" class="active">Prestasi</a>
    <a href="tentang.php">Tentang</a>
  </div>
  <div class="nav-right">
    <a class="btn-ghost" href="login.php">Masuk</a>
    <a class="btn-solid" href="register.php">Daftar</a>
  </div>
</nav>

<!-- ═══ HERO PRESTASI ═══ -->
<section class="prs-hero">
  <div class="prs-hero-blob phb1"></div>
  <div class="prs-hero-blob phb2"></div>

  <div class="prs-hero-left">
    <div class="prs-hero-badge">
      <svg width="12" height="12" viewBox="0 0 12 12" fill="none">
        <path d="M6 1L7.5 4.5H11.5L8.5 6.8L9.5 10.5L6 8.5L2.5 10.5L3.5 6.8L0.5 4.5H4.5L6 1Z" fill="#FBBF24"/>
      </svg>
      INSPIRASI
    </div>
    <h1>Prestasi Unggulan<br>Mahasiswa<br>Indonesia</h1>
    <p>Rayakan setiap langkah menuju keunggulan. Temukan kisah inspiratif dari para pemenang yang telah mengharumkan nama almamater di kancah nasional dan internasional.</p>
    <div class="prs-hero-stats">
      <div class="prs-stat">
        <div class="prs-stat-icon">
          <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M8 1L9.5 5H14L10.5 7.5L11.5 11.5L8 9L4.5 11.5L5.5 7.5L2 5H6.5L8 1Z" fill="#FBBF24"/></svg>
        </div>
        <div><div class="prs-stat-num">1.2k+</div><div class="prs-stat-lbl">Piala Nasional</div></div>
      </div>
      <div class="prs-stat">
        <div class="prs-stat-icon">
          <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M8 1L9.5 5H14L10.5 7.5L11.5 11.5L8 9L4.5 11.5L5.5 7.5L2 5H6.5L8 1Z" stroke="#FBBF24" stroke-width="1.2" fill="none"/></svg>
        </div>
        <div><div class="prs-stat-num">450+</div><div class="prs-stat-lbl">Bintang Kampus</div></div>
      </div>
      <div class="prs-stat">
        <div class="prs-stat-icon">
          <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><circle cx="8" cy="8" r="6" stroke="#60A5FA" stroke-width="1.3"/><path d="M5 8h6M8 5v6" stroke="#60A5FA" stroke-width="1.3" stroke-linecap="round"/></svg>
        </div>
        <div><div class="prs-stat-num">85+</div><div class="prs-stat-lbl">Negara Terlibat</div></div>
      </div>
    </div>
  </div>

  <!-- Float cards -->
  <div class="prs-hero-right">
    <?php
    $heroCards = [
      ['AF','Ahmad Fauzi','Informatika • UGM','NATIONAL CHAMPION','gold','"Bermimpilah setinggi langit, tapi kaki tetap membumi."'],
      ['SR','Sri Rahma','Teknik • UGM','GLOBAL INNOVATOR','blue','"Inovasi dimulai dari kepedulian terhadap sekitar."'],
      ['BS','Budi Santoso','Fisika • Unair','GOLD MEDALIST','gold','"Ketekunan adalah kunci segala pintu kesuksesan."'],
    ];
    foreach ($heroCards as $hc): ?>
    <div class="prs-float-card">
      <div class="pfc-avatar" style="background:linear-gradient(135deg,#1D4ED8,#60A5FA)"><?= $hc[0] ?></div>
      <div class="pfc-body">
        <div class="pfc-name"><?= $hc[1] ?></div>
        <div class="pfc-univ"><?= $hc[2] ?></div>
        <span class="pfc-badge badge-<?= $hc[4] ?>"><?= $hc[3] ?></span>
        <div class="pfc-quote"><?= $hc[5] ?></div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</section>

<!-- ═══ PODIUM ═══ -->
<section class="prs-podium-section">
  <div class="section-tag">🏆 TOP BULAN INI</div>
  <h2 class="section-title">Prestasi Tertinggi Bulan Ini</h2>
  <p class="section-sub">Inilah wajah-wajah inspiratif yang memimpin papan peringkat melalui<br>kontribusi dan pencapaian kompetisi mereka.</p>

  <div class="podium-wrap">
    <?php foreach ($podium as $p):
      $rankLabel = ['1'=>'🥇 #1','2'=>'🥈 #2','3'=>'🥉 #3'][$p['rank']];
      $rankCls   = 'rank-'.$p['rank'];
    ?>
    <div class="podium-card <?= $rankCls ?>" onclick="openDetail(<?= $p['id'] ?>)">
      <?php if ($p['rank'] == 1): ?>
      <div class="podium-crown">👑</div>
      <?php endif; ?>
      <div class="podium-rank-badge"><?= $rankLabel ?></div>
      <div class="podium-avatar">
        <div class="av-ring"></div>
        <?= $p['inisial'] ?>
        <?php if ($p['rank'] == 1): ?>
        <div class="podium-verified">
          <svg viewBox="0 0 24 24" fill="none">
            <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1.25 15L6 12.25l1.41-1.41L10.75 14.17 16.59 8.34 18 9.75 10.75 17z" fill="#1D4ED8"/>
          </svg>
        </div>
        <?php endif; ?>
      </div>
      <div class="podium-name"><?= htmlspecialchars($p['nama']) ?></div>
      <span class="podium-badge"><?= $p['badge'] ?></span>
      <div class="podium-stars">❞</div>
      <div class="podium-quote"><?= htmlspecialchars($p['quote']) ?></div>
    </div>
    <?php endforeach; ?>
  </div>
</section>

<!-- ═══ FILTER ═══ -->
<section class="prs-filter-section">
  <form method="GET" action="prestasi.php#filter-form" id="filter-form">
    <div class="filter-search-row">
      <div class="filter-search">
        <svg width="16" height="16" viewBox="0 0 16 16" fill="none">
          <circle cx="7" cy="7" r="5" stroke="#94A3B8" stroke-width="1.4"/>
          <path d="M11 11L14 14" stroke="#94A3B8" stroke-width="1.4" stroke-linecap="round"/>
        </svg>
        <input type="text" name="q" placeholder="Cari nama mahasiswa atau prestasi…"
               value="<?= htmlspecialchars($search) ?>" autocomplete="off">
      </div>
      <div class="filter-right">
        <span style="font-size:13px;color:#94A3B8;white-space:nowrap">
          Menampilkan <strong><?= $totalAll ?> prestasi</strong>
        </span>
        <select name="sort" class="filter-sort" onchange="this.form.submit()">
          <option <?= $sort==='Terbaru'?'selected':'' ?>>Terbaru</option>
          <option <?= $sort==='Terlama'?'selected':'' ?>>Terlama</option>
          <option <?= $sort==='Ranking'?'selected':'' ?>>Ranking</option>
        </select>
      </div>
    </div>

    <div class="filter-chips-row">
      <div class="filter-chips-left">
        <span class="filter-label">KATEGORI:</span>
        <?php foreach (['Semua','Sains','Teknologi','Seni','Debat','Bisnis','Pertanian','Literasi','Diplomasi'] as $kat): ?>
        <a href="<?= qStr(['kategori'=>$kat, 'page'=>1]) ?>"
           class="chip <?= $kategori===$kat?'active':'' ?>"><?= $kat ?></a>
        <?php endforeach; ?>

        <span class="filter-label" style="margin-left:12px">TINGKAT:</span>
        <?php foreach (['Internasional','Nasional'] as $tk): ?>
        <a href="<?= qStr(['tingkat'=>$tingkat===$tk?'':$tk, 'page'=>1]) ?>"
           class="chip <?= $tingkat===$tk?'active':'' ?>"><?= $tk ?></a>
        <?php endforeach; ?>

        <span class="filter-label" style="margin-left:12px">TAHUN:</span>
        <?php foreach (['2024','2023'] as $ty): ?>
        <a href="<?= qStr(['tahun'=>$tahun===$ty?'':$ty, 'page'=>1]) ?>"
           class="chip <?= $tahun===$ty?'active':'' ?>"><?= $ty ?></a>
        <?php endforeach; ?>
      </div>

      <?php if ($search || $kategori!=='Semua' || $tingkat || $tahun): ?>
      <a href="prestasi.php#filter-form" class="chip-reset">↺ Reset Filter</a>
      <?php endif; ?>
    </div>
  </form>
</section>

<!-- ═══ GRID ═══ -->
<section class="prs-grid-section">
  <div class="prs-grid">
    <?php if (empty($filtered)): ?>
    <div class="empty-state">
      <svg width="48" height="48" viewBox="0 0 48 48" fill="none">
        <circle cx="24" cy="24" r="20" stroke="#CBD5E1" stroke-width="2"/>
        <path d="M16 24h16M24 16v16" stroke="#CBD5E1" stroke-width="2" stroke-linecap="round"/>
      </svg>
      <h3>Tidak Ada Hasil</h3>
      <p>Coba ubah kata kunci pencarian atau filter yang digunakan.</p>
    </div>
    <?php else: ?>
    <?php foreach ($pagedData as $i => $p):
      $accentCls = 'accent-' . $p['warna'];
      $avCls     = 'av-' . $p['warna'];
    ?>
    <div class="prs-card <?= $accentCls ?>" onclick="openDetail(<?= $p['id'] ?>)" style="animation:fadeInUp .4s <?= $i*.05 ?>s both">
      <div class="prs-card-banner">
        <div class="card-rank-dot">#<?= $p['rank'] ?></div>
        <div class="card-verified">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
            <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1.25 15L6 12.25l1.41-1.41L10.75 14.17 16.59 8.34 18 9.75 10.75 17z" fill="#1D4ED8" stroke="#fff" stroke-width="0.5"/>
          </svg>
        </div>
      </div>
      <div class="card-avatar-wrapper">
        <div class="card-avatar <?= $avCls ?>"><?= $p['inisial'] ?></div>
      </div>
      <div class="prs-card-body">
        <div class="card-name"><?= htmlspecialchars($p['nama']) ?></div>
        <div class="card-univ"><?= htmlspecialchars($p['univ']) ?></div>
        <span class="card-badge badge-<?= $p['badge_cls'] ?>"><?= $p['badge'] ?></span>
        <div class="card-lomba"><?= htmlspecialchars($p['lomba']) ?></div>
        <div class="card-meta">
          <span class="card-tag"><?= $p['kategori'] ?></span>
          <span class="card-tag"><?= $p['tahun'] ?></span>
        </div>
        <div class="card-quote-wrapper">
            <div class="card-quote"><?= htmlspecialchars($p['quote']) ?></div>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
  </div>
</section>

<!-- ═══ PAGINATION ═══ -->
<?php if ($totalPages > 1): ?>
<div class="pagination-wrapper">
  <div class="pag-btns">
    <a href="<?= $page > 1 ? qStr(['page' => $page - 1]) : '#' ?>" class="pag-btn pag-nav <?= $page <= 1 ? 'disabled' : '' ?>" <?= $page <= 1 ? 'style="opacity:0.5;pointer-events:none"' : '' ?>>
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 18l-6-6 6-6"/></svg> Previous
    </a>
    
    <?php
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
          <span style="color:#94A3B8;font-size:13px;margin:0 4px">…</span>
        <?php endif; ?>
        <a href="<?= qStr(['page' => $p]) ?>" class="pag-btn <?= $p === $page ? 'active' : '' ?>"><?= $p ?></a>
    <?php $prev = $p; endforeach; ?>

    <a href="<?= $page < $totalPages ? qStr(['page' => $page + 1]) : '#' ?>" class="pag-btn pag-nav <?= $page >= $totalPages ? 'disabled' : '' ?>" <?= $page >= $totalPages ? 'style="opacity:0.5;pointer-events:none"' : '' ?>>
      Next <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18l6-6-6-6"/></svg>
    </a>
  </div>
  <div class="pag-info">Menampilkan <?= (($page-1)*$perPage)+1 ?>–<?= min($page*$perPage, $totalShow) ?> dari <?= $totalShow ?> prestasi</div>
</div>
<div style="height:48px;background:#F8FAFC"></div>
<?php endif; ?>

<!-- ═══ CTA BOTTOM ═══ -->
<section class="prs-cta">
  <h2>Kisahmu Bisa Jadi Inspirasi Berikutnya</h2>
  <p>Mulai ikuti kompetisi, raih prestasi, dan bagikan pencapaianmu ke seluruh Indonesia</p>
  <div class="prs-cta-btns">
    <a href="kompetisi.php" class="cta-white">Jelajahi Lomba Sekarang</a>
    <a href="register.php"  class="cta-outline-w">Daftar Gratis</a>
  </div>
</section>

<!-- ═══ FOOTER ═══ -->
<footer>
  <div class="footer-grid">
    <div>
      <div class="footer-logo-row">
        <img src="assets/images/logo-footer.png" alt="PrestasiIn Logo" style="width: 24px; height: 24px; object-fit: contain; border-radius: 4px;">
        <span class="footer-brand">PrestasiIn</span>
      </div>
      <p class="footer-tagline">Platform manajemen prestasi dan pencarian kompetisi terlengkap untuk mahasiswa Indonesia.</p>
      <div class="footer-socials">
        <div class="soc-btn" onclick="toast('📸 Instagram PrestasiIn')">
          <svg width="14" height="14" viewBox="0 0 14 14" fill="none"><rect x="2" y="2" width="10" height="10" rx="3" stroke="rgba(255,255,255,0.65)" stroke-width="1.2"/><circle cx="7" cy="7" r="2.5" stroke="rgba(255,255,255,0.65)" stroke-width="1.2"/><circle cx="10" cy="4" r="0.7" fill="rgba(255,255,255,0.65)"/></svg>
        </div>
        <div class="soc-btn" onclick="toast('🐦 Twitter PrestasiIn')">
          <svg width="14" height="14" viewBox="0 0 14 14" fill="none"><path d="M2 2h3.5l2 3.5L10 2H12L9 6.5 12 12H8.5L7 8.5 4.5 12H2l3.5-5.5L2 2Z" fill="rgba(255,255,255,0.65)"/></svg>
        </div>
        <div class="soc-btn" onclick="toast('💼 LinkedIn PrestasiIn')">
          <svg width="14" height="14" viewBox="0 0 14 14" fill="none"><rect x="1" y="1" width="12" height="12" rx="2" stroke="rgba(255,255,255,0.65)" stroke-width="1.2"/><path d="M4.5 6.5V10M4.5 4.5V5M7 10V7.5C7 6.7 8 6 9 6.5V10M7 8.5H9" stroke="rgba(255,255,255,0.65)" stroke-width="1.1" stroke-linecap="round"/></svg>
        </div>
      </div>
    </div>
    <div class="footer-col">
      <h4>Platform</h4>
      <a href="index.php">Beranda</a>
      <a href="kompetisi.php">Jelajahi Lomba</a>
      <a href="prestasi.php">Prestasi</a>
      <a href="tentang.php">Tentang Kami</a>
    </div>
    <div class="footer-col">
      <h4>Akun</h4>
      <a href="login.php">Masuk</a>
      <a href="register.php">Daftar</a>
      <a href="#">Bantuan</a>
      <a href="#">Kontak Admin</a>
    </div>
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

<!-- ═══ DETAIL MODAL ═══ -->
<div class="detail-backdrop" id="detail-backdrop">
  <div class="detail-modal">
    <div class="dm-header">
      <button class="dm-close" onclick="closeDetail()">✕</button>
      <div class="dm-avatar av-blue" id="dm-avatar"></div>
      <div class="dm-info">
        <div class="dm-name" id="dm-name"></div>
        <div class="dm-univ" id="dm-univ"></div>
      </div>
    </div>
    <div class="dm-body">
      <div class="dm-row">
        <div class="dm-key">Lomba</div>
        <div class="dm-val" id="dm-lomba"></div>
      </div>
      <div class="dm-row">
        <div class="dm-key">Prestasi</div>
        <div class="dm-val" id="dm-badge"></div>
      </div>
      <div class="dm-row">
        <div class="dm-key">Kategori</div>
        <div class="dm-val" id="dm-kat"></div>
      </div>
      <div class="dm-row">
        <div class="dm-key">Tingkat</div>
        <div class="dm-val" id="dm-tingkat"></div>
      </div>
      <div class="dm-row">
        <div class="dm-key">Tahun</div>
        <div class="dm-val" id="dm-tahun"></div>
      </div>
      <div class="dm-quote" id="dm-quote"></div>
    </div>
    <div class="dm-footer">
      <button class="dm-btn-p" onclick="toast('👤 Membuka profil…');closeDetail()">Lihat Profil</button>
      <button class="dm-btn-s" onclick="toast('🔖 Disimpan ke favorit!');closeDetail()">Simpan</button>
    </div>
  </div>
</div>

<!-- ═══ DATA + SCRIPT ═══ -->
<script>
const prestasiData = <?= json_encode(array_column($prestasiDB, null, 'id'), JSON_UNESCAPED_UNICODE) ?>;

const avColors = {
  blue:   'linear-gradient(135deg,#1D4ED8,#60A5FA)',
  orange: 'linear-gradient(135deg,#EA580C,#FB923C)',
  slate:  'linear-gradient(135deg,#475569,#94A3B8)',
  red:    'linear-gradient(135deg,#DC2626,#F87171)',
  green:  'linear-gradient(135deg,#15803D,#4ADE80)',
  amber:  'linear-gradient(135deg,#D97706,#FCD34D)',
  indigo: 'linear-gradient(135deg,#4338CA,#818CF8)',
};

function openDetail(id) {
  const p = prestasiData[id];
  if (!p) return;
  document.getElementById('dm-avatar').textContent     = p.inisial;
  document.getElementById('dm-avatar').style.background = avColors[p.warna] || avColors.blue;
  document.getElementById('dm-name').textContent    = p.nama;
  document.getElementById('dm-univ').textContent    = p.univ;
  document.getElementById('dm-lomba').textContent   = p.lomba;
  document.getElementById('dm-badge').textContent   = p.badge;
  document.getElementById('dm-kat').textContent     = p.kategori;
  document.getElementById('dm-tingkat').textContent = p.tingkat;
  document.getElementById('dm-tahun').textContent   = p.tahun;
  document.getElementById('dm-quote').textContent   = p.quote;
  document.getElementById('detail-backdrop').classList.add('open');
}
function closeDetail() {
  document.getElementById('detail-backdrop').classList.remove('open');
}
document.getElementById('detail-backdrop').addEventListener('click', function(e) {
  if (e.target === this) closeDetail();
});

/* ── TOAST ── */
let tTimer;
function toast(msg) {
  const el = document.getElementById('toast-el');
  document.getElementById('toast-msg').textContent = msg;
  el.classList.add('show');
  clearTimeout(tTimer);
  tTimer = setTimeout(() => el.classList.remove('show'), 2600);
}

/* ── CARD FADE ── */
@keyframes fadeInUp {
  from { opacity: 0; transform: translateY(18px); }
  to   { opacity: 1; transform: translateY(0); }
}

/* ── NAV shadow ── */
window.addEventListener('scroll', () => {
  document.querySelector('nav').style.boxShadow =
    window.scrollY > 20 ? '0 2px 16px rgba(0,0,0,0.07)' : '';
});

/* ── LIVE SEARCH (submit on enter, or debounce) ── */
let sTimer;
document.querySelector('input[name="q"]').addEventListener('input', function() {
  clearTimeout(sTimer);
  sTimer = setTimeout(() => document.getElementById('filter-form').submit(), 500);
});
</script>
</body>
</html>
