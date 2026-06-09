<?php
// fitur.php — PrestasiIn: Halaman Fitur
// Tim AGRA-Tech | Teknologi Rekayasa Internet | PENS
?>
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Fitur — PrestasiIn</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
    rel="stylesheet">
  <link rel="stylesheet" href="assets/css/landing.css">
  <style>
    /* ── FITUR.PHP SPECIFIC STYLES ── */
    .highlight-row {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 56px;
      align-items: center;
      margin-top: 48px;
    }

    .highlight-row.reverse {
      direction: rtl;
    }

    .highlight-row.reverse>* {
      direction: ltr;
    }

    .hl-visual {
      background: white;
      border: 1px solid var(--gray-200);
      border-radius: 14px;
      padding: 24px;
      box-shadow: 0 4px 16px rgba(0, 0, 0, 0.07);
    }

    .hl-visual-label {
      font-size: 12px;
      font-weight: 600;
      color: var(--gray-500);
      margin-bottom: 16px;
      display: flex;
      align-items: center;
      gap: 6px;
    }

    .mini-row {
      display: flex;
      align-items: center;
      gap: 12px;
      padding: 10px 12px;
      border-radius: 10px;
      border: 1px solid var(--gray-200);
      margin-bottom: 8px;
      background: var(--gray-50);
      transition: 0.18s ease;
    }

    .mini-row:hover {
      border-color: var(--gray-300);
      background: #fff;
    }

    .mini-row-icon {
      font-size: 16px;
      flex-shrink: 0;
    }

    .mini-row-body {
      flex: 1;
      min-width: 0;
    }

    .mini-row-title {
      font-size: 12px;
      font-weight: 600;
      color: var(--gray-900);
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    .mini-row-sub {
      font-size: 11px;
      color: var(--gray-500);
    }

    .mini-badge {
      font-size: 10px;
      font-weight: 600;
      padding: 2px 8px;
      border-radius: 20px;
      flex-shrink: 0;
    }

    .hl-content h3 {
      font-size: 20px;
      font-weight: 700;
      color: var(--gray-900);
      margin-bottom: 12px;
    }

    .hl-content p {
      font-size: 14px;
      color: var(--gray-500);
      line-height: 1.75;
      margin-bottom: 20px;
    }

    .hl-points {
      display: flex;
      flex-direction: column;
      gap: 10px;
    }

    .hl-point {
      display: flex;
      align-items: flex-start;
      gap: 10px;
      font-size: 13px;
      color: var(--gray-500);
    }

    .hl-point-check {
      width: 18px;
      height: 18px;
      border-radius: 50%;
      background: var(--blue-pale);
      color: var(--blue);
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 10px;
      flex-shrink: 0;
      margin-top: 2px;
    }

    .ai-bar {
      border-left: 3px solid;
      border-radius: 0 10px 10px 0;
      padding: 10px 14px;
      margin-bottom: 8px;
      background: var(--gray-50);
      display: flex;
      align-items: center;
      justify-content: space-between;
    }

    .ai-bar:last-child {
      margin-bottom: 0;
    }

    .ai-match {
      font-size: 11px;
      font-weight: 600;
    }

    .compare-wrap {
      overflow-x: auto;
      margin-top: 40px;
    }

    .compare-table {
      width: 100%;
      border-collapse: collapse;
      font-size: 13px;
      white-space: nowrap;
    }

    .compare-table th {
      padding: 12px 20px;
      text-align: left;
      background: var(--gray-50);
      color: var(--gray-500);
      font-weight: 600;
      font-size: 12px;
      border-bottom: 1px solid var(--gray-200);
    }

    .compare-table th:not(:first-child) {
      text-align: center;
    }

    .compare-table td {
      padding: 12px 20px;
      border-bottom: 1px solid var(--gray-200);
      color: var(--gray-900);
    }

    .compare-table td:not(:first-child) {
      text-align: center;
    }

    .compare-table tr:last-child td {
      border-bottom: none;
    }

    .compare-table tr:hover td {
      background: #fafbff;
    }

    .check-yes {
      color: #3B6D11;
      font-size: 16px;
    }

    .check-no {
      color: #A32D2D;
      font-size: 16px;
    }

    .col-highlight th:nth-child(3) {
      background: #EBF4FF;
      color: var(--blue);
      border-bottom: 2px solid var(--blue);
    }

    .col-highlight td:nth-child(3) {
      background: #f7fbff;
    }

    .fitur-hero {
      background: linear-gradient(135deg, #0f2a52 0%, #1a3a6e 45%, #1a6fd4 100%);
      padding: 72px 48px 80px;
      text-align: center;
      color: #fff;
      position: relative;
      overflow: hidden;
    }

    .fitur-hero::before {
      content: '';
      position: absolute;
      inset: 0;
      background: radial-gradient(ellipse 80% 60% at 50% 120%, rgba(122, 184, 255, .15) 0%, transparent 70%);
      pointer-events: none;
    }

    .fitur-hero-badge {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      background: rgba(255, 255, 255, .12);
      border: 1px solid rgba(255, 255, 255, .25);
      border-radius: 20px;
      padding: 5px 16px;
      font-size: 12px;
      font-weight: 500;
      margin-bottom: 24px;
      letter-spacing: .3px;
    }

    .fitur-hero h1 {
      font-size: 38px;
      font-weight: 700;
      line-height: 1.2;
      margin-bottom: 16px;
    }

    .fitur-hero h1 span {
      color: #7ec8f7;
    }

    .fitur-hero p {
      font-size: 15px;
      opacity: .82;
      max-width: 560px;
      margin: 0 auto 32px;
      line-height: 1.8;
    }

    .fitur-hero-btns {
      display: flex;
      justify-content: center;
      gap: 12px;
      flex-wrap: wrap;
    }

    .fitur-hero-stats {
      display: flex;
      justify-content: center;
      gap: 48px;
      flex-wrap: wrap;
      margin-top: 56px;
      padding-top: 32px;
      border-top: 1px solid rgba(255, 255, 255, .15);
    }

    .fitur-hero-stat {
      text-align: center;
    }

    .fitur-hero-stat-num {
      font-size: 26px;
      font-weight: 700;
      color: #fff;
    }

    .fitur-hero-stat-label {
      font-size: 12px;
      opacity: .65;
      margin-top: 2px;
    }

    @media (max-width: 900px) {
      .highlight-row {
        grid-template-columns: 1fr;
        gap: 24px;
      }

      .highlight-row.reverse {
        direction: ltr;
      }

      .fitur-hero {
        padding: 48px 24px 56px;
      }

      .fitur-hero h1 {
        font-size: 26px;
      }
    }

    @media (max-width: 560px) {
      .fitur-hero-stats {
        gap: 24px;
      }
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
      <a href="fitur.php" class="active">Fitur</a>
      <a href="prestasi.php">Prestasi</a>
      <a href="tentang.php">Tentang</a>
    </div>
    <div class="nav-right">
      <a class="btn-ghost" href="login.php">Masuk</a>
      <a class="btn-solid" href="register.php">Daftar</a>
    </div>
  </nav>


  <!-- ════════════════════════════════════════════
     HERO
════════════════════════════════════════════ -->
  <section class="fitur-hero">
    <div class="fitur-hero-badge fade-up">
      <svg width="13" height="13" viewBox="0 0 24 24" fill="#7ec8f7" stroke="none">
        <polygon points="12,2 15.09,8.26 22,9.27 17,14.14 18.18,21.02 12,17.77 5.82,21.02 7,14.14 2,9.27 8.91,8.26" />
      </svg>
      Platform Lomba Mahasiswa #1
    </div>
    <h1 class="fade-up delay-1">
      Semua yang kamu butuhkan<br>untuk <span>raih prestasi terbaik</span>
    </h1>
    <p class="fade-up delay-2">
      PrestasiIn menghadirkan ekosistem lengkap — informasi lomba, manajemen tim,
      pendampingan dosen, hingga dokumentasi prestasi dalam satu platform terintegrasi.
    </p>
    <div class="fitur-hero-btns fade-up delay-3">
      <a href="register.php" class="cta-white">Daftar Gratis</a>
      <a href="kompetisi.php" class="cta-outline-w">Lihat Demo</a>
    </div>
  </section>

  <!-- ═══ STATS BAR ═══ -->
<div class="stats-bar">
  <div class="stat-block reveal">
    <div class="stat-icon">
      <svg width="22" height="22" viewBox="0 0 22 22" fill="none"><path d="M11 2L13.3 8.2H20L14.5 12L16.5 18L11 14.5L5.5 18L7.5 12L2 8.2H8.7L11 2Z" fill="#F59E0B"/></svg>
    </div>
    <div class="stat-row">
      <span class="stat-num" data-target="6" data-suffix="">6</span>
    </div>
    <div class="stat-label">Fitur Utama</div>
  </div>
  <div class="stat-block reveal d1">
    <div class="stat-icon">
      <svg width="22" height="22" viewBox="0 0 22 22" fill="none"><circle cx="8" cy="7" r="3.5" stroke="#1A6FE8" stroke-width="1.4"/><circle cx="14" cy="7" r="3.5" stroke="#1A6FE8" stroke-width="1.4"/><path d="M2 19c0-3 2.7-5 6-5M14 14c3.3 0 6 2 6 5" stroke="#1A6FE8" stroke-width="1.4" stroke-linecap="round"/></svg>
    </div>
    <div class="stat-row">
      <span class="stat-num" data-target="500" data-suffix="+">500+</span>
    </div>
    <div class="stat-label">Lomba Aktif</div>
  </div>
  <div class="stat-block reveal d2">
    <div class="stat-icon">
      <svg width="22" height="22" viewBox="0 0 22 22" fill="none"><path d="M4 13L11 4L18 13H15V19H7V13H4Z" stroke="#22C55E" stroke-width="1.4" stroke-linejoin="round"/><path d="M8 19V15H14V19" stroke="#22C55E" stroke-width="1.4"/></svg>
    </div>
    <div class="stat-row">
      <span class="stat-num" data-target="12000" data-suffix="+">12.000+</span>
    </div>
    <div class="stat-label">Mahasiswa Terdaftar</div>
  </div>
  <div class="stat-block reveal d3">
    <div class="stat-icon">
      <svg width="22" height="22" viewBox="0 0 22 22" fill="none"><circle cx="11" cy="11" r="8.5" stroke="#7C3AED" stroke-width="1.4"/><path d="M11 6.5V11L13.5 13.5" stroke="#7C3AED" stroke-width="1.4" stroke-linecap="round"/></svg>
    </div>
    <div class="stat-row">
      <span class="stat-num" data-target="50" data-suffix="+">50+</span>
    </div>
    <div class="stat-label">Kampus Mitra</div>
  </div>
</div>


  <!-- ════════════════════════════════════════════
     FEATURE CARDS
 ════════════════════════════════════════════ -->
  <section class="section">
    <div class="section-tag">Fitur Unggulan</div>
    <div class="section-title">Dirancang untuk mahasiswa berprestasi</div>
    <p class="section-sub">Setiap fitur dibangun berdasarkan kebutuhan nyata mahasiswa yang aktif mengikuti kompetisi.
    </p>

    <div class="feat-grid">
      <div class="feat-card reveal" onclick="toast('🔍 Info lomba terpusat dari 500+ kompetisi!')">
        <div class="feat-icon fi-blue">
          <svg width="22" height="22" viewBox="0 0 22 22" fill="none">
            <circle cx="9" cy="9" r="6" stroke="#1A6FE8" stroke-width="1.6" />
            <path d="M14 14L19 19" stroke="#1A6FE8" stroke-width="1.6" stroke-linecap="round" />
          </svg>
        </div>
        <div class="feat-title">Info Lomba Terpercaya</div>
        <p class="feat-desc">Database lomba-lomba yang telah dikurasi untuk memastikan kevalidan dan kualitas
          penyelenggara.</p>
      </div>
      <div class="feat-card reveal d1" onclick="toast('✅ Verifikasi sertifikat digital oleh dosen!')">
        <div class="feat-icon fi-green">
          <svg width="22" height="22" viewBox="0 0 22 22" fill="none">
            <rect x="3" y="3" width="16" height="16" rx="4" stroke="#16A34A" stroke-width="1.6" />
            <path d="M7 11L10 14L15 8" stroke="#16A34A" stroke-width="1.6" stroke-linecap="round"
              stroke-linejoin="round" />
          </svg>
        </div>
        <div class="feat-title">Verifikasi Prestasi</div>
        <p class="feat-desc">Sistem verifikasi otomatis untuk setiap sertifikat yang diunggah guna membangun portofolio
          yang kredibel.</p>
      </div>
      <div class="feat-card reveal d2" onclick="toast('👥 Temukan rekan tim ideal kamu!')">
        <div class="feat-icon fi-amber">
          <svg width="22" height="22" viewBox="0 0 22 22" fill="none">
            <circle cx="7" cy="7" r="3" stroke="#D97706" stroke-width="1.6" />
            <circle cx="15" cy="7" r="3" stroke="#D97706" stroke-width="1.6" />
            <path d="M1 18c0-2.8 2.7-5 6-5M15 13c3.3 0 6 2.2 6 5" stroke="#D97706" stroke-width="1.6"
              stroke-linecap="round" />
          </svg>
        </div>
        <div class="feat-title">Cari Tim</div>
        <p class="feat-desc">Temukan rekan satu tim dengan keahlian yang saling melengkapi untuk memenangkan kompetisi
          bersama.</p>
      </div>
      <div class="feat-card reveal" onclick="toast('👨‍🏫 Sistem pendampingan dosen real-time!')">
        <div class="feat-icon fi-purple">
          <svg width="22" height="22" viewBox="0 0 22 22" fill="none">
            <rect x="2" y="4" width="18" height="14" rx="3" stroke="#7C3AED" stroke-width="1.6" />
            <path d="M6 9H16M6 13H11" stroke="#7C3AED" stroke-width="1.6" stroke-linecap="round" />
          </svg>
        </div>
        <div class="feat-title">Pendampingan Dosen</div>
        <p class="feat-desc">Dapatkan bimbingan langsung dari dosen di bidangnya melalui sistem pendampingan
          terintegrasi.</p>
      </div>
      <div class="feat-card reveal d1" onclick="toast('🤖 AI Assistant siap bantu kamu!')">
        <div class="feat-icon fi-teal">
          <svg width="22" height="22" viewBox="0 0 22 22" fill="none">
            <rect x="2" y="2" width="18" height="13" rx="4" stroke="#0F766E" stroke-width="1.6" />
            <path d="M7 21L11 15H16L7 21Z" stroke="#0F766E" stroke-width="1.6" stroke-linejoin="round" />
            <circle cx="8" cy="8.5" r="1.2" fill="#0F766E" />
            <circle cx="11" cy="8.5" r="1.2" fill="#0F766E" />
            <circle cx="14" cy="8.5" r="1.2" fill="#0F766E" />
          </svg>
        </div>
        <div class="feat-title">AI Assistant</div>
        <p class="feat-desc">Dapatkan rekomendasi kompetisi berbasis kecerdasan buatan yang disesuaikan dengan minat dan
          keahlianmu.</p>
      </div>
      <div class="feat-card reveal d2" onclick="toast('🔔 Notifikasi real-time aktif!')">
        <div class="feat-icon fi-pink">
          <svg width="22" height="22" viewBox="0 0 22 22" fill="none">
            <path d="M17 13V8C17 4.7 14.3 2 11 2S5 4.7 5 8v5l-2 2h16l-2-2Z" stroke="#DB2777" stroke-width="1.6"
              stroke-linejoin="round" />
            <path d="M9 19C9 20.1 9.9 21 11 21s2-.9 2-2" stroke="#DB2777" stroke-width="1.6" stroke-linecap="round" />
          </svg>
        </div>
        <div class="feat-title">Notifikasi & Pesan</div>
        <p class="feat-desc">Dapatkan pemberitahuan langsung tentang status pendaftaran dan pesan dari rekan tim atau
          penyelenggara.</p>
      </div>
    </div>

  </section>


  <!-- ════════════════════════════════════════════
     HIGHLIGHT — PORTOFOLIO PRESTASI
 ════════════════════════════════════════════ -->
  <section class="section" style="background: var(--gray-50);">
    <div class="section-tag">Sorotan Fitur</div>
    <div class="section-title">Portofolio prestasi yang terdokumentasi rapi</div>
    <p class="section-sub">Semua pencapaianmu tersimpan dalam satu tempat — dari lomba internal kampus hingga kompetisi
      internasional.</p>

    <div class="highlight-row">
      <!-- Visual Mock -->
      <div class="hl-visual">
        <div class="hl-visual-label">📊 Dashboard Prestasi Mahasiswa</div>

        <?php
        $achievements = [
          ['emoji' => '🥇', 'title' => 'GEMASTIK XVII — Keamanan Siber', 'sub' => 'Juara 1 Nasional · 2024', 'badge' => 'Verified', 'badge_bg' => '#EAF3DE', 'badge_color' => '#3B6D11'],
          ['emoji' => '🥈', 'title' => 'PIMNAS 37 — Riset Eksakta', 'sub' => 'Juara 2 Nasional · 2024', 'badge' => 'Verified', 'badge_bg' => '#EAF3DE', 'badge_color' => '#3B6D11'],
          ['emoji' => '🏆', 'title' => 'Business Case Competition ITS', 'sub' => 'Finalis · 2024', 'badge' => 'Pending', 'badge_bg' => '#FAEEDA', 'badge_color' => '#854F0B'],
        ];
        foreach ($achievements as $a):
          ?>
          <div class="mini-row">
            <span class="mini-row-icon"><?= $a['emoji'] ?></span>
            <div class="mini-row-body">
              <div class="mini-row-title"><?= htmlspecialchars($a['title']) ?></div>
              <div class="mini-row-sub"><?= htmlspecialchars($a['sub']) ?></div>
            </div>
            <span class="mini-badge" style="background:<?= $a['badge_bg'] ?>;color:<?= $a['badge_color'] ?>">
              <?= $a['badge'] ?>
            </span>
          </div>
        <?php endforeach; ?>
      </div>

      <!-- Content -->
      <div class="hl-content">
        <h3>Lebih dari sekadar upload sertifikat</h3>
        <p>Sistem verifikasi bertingkat memastikan setiap prestasi yang ditampilkan adalah data nyata yang telah
          dikonfirmasi oleh pihak kampus. Bangun kredibilitas akademikmu sejak dini.</p>
        <div class="hl-points">
          <?php
          $points = [
            'Verifikasi resmi oleh admin kampus',
            'Upload sertifikat, foto kegiatan, dan laporan',
            'Tampil di halaman Prestasi publik platform',
            'Sistem poin reputasi berbasis aktivitas lomba',
          ];
          foreach ($points as $pt):
            ?>
            <div class="hl-point">
              <span class="hl-point-check">✓</span>
              <span><?= htmlspecialchars($pt) ?></span>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>


    <!-- HIGHLIGHT — AI REKOMENDASI -->
    <div class="highlight-row reverse" style="margin-top:56px">
      <!-- Content -->
      <div class="hl-content">
        <h3>AI yang makin pintar mengenal kamu</h3>
        <p>Sistem rekomendasi kami mempelajari minat, keahlian, dan riwayat lombamu untuk menyajikan peluang kompetisi
          yang paling relevan setiap harinya — tanpa perlu mencari manual.</p>
        <div class="hl-points">
          <?php
          $ai_points = [
            'Rekomendasi berbasis profil dan preferensi aktif',
            'Filter cerdas berdasarkan bidang studi & prodi',
            'Notifikasi proaktif H-7 dan H-3 sebelum deadline',
            'Saran pembentukan tim berdasarkan keahlian anggota',
          ];
          foreach ($ai_points as $pt):
            ?>
            <div class="hl-point">
              <span class="hl-point-check" style="background:#FAEEDA;color:#854F0B">✓</span>
              <span><?= htmlspecialchars($pt) ?></span>
            </div>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Visual Mock -->
      <div class="hl-visual">
        <div class="hl-visual-label">🤖 Rekomendasi untukmu hari ini</div>

        <?php
        $recs = [
          ['title' => 'National AI Challenge 2025', 'sub' => 'Teknologi · Maks 3 orang', 'match' => '98% cocok', 'color' => '#1a6fd4', 'match_color' => '#1a6fd4'],
          ['title' => 'Olimpiade Fisika Nasional', 'sub' => 'Sains · Individu', 'match' => '91% cocok', 'color' => '#534AB7', 'match_color' => '#534AB7'],
          ['title' => 'GEMASTIK XVIII — Siber', 'sub' => 'Teknologi · Tim ≤4 orang', 'match' => '87% cocok', 'color' => '#0F6E56', 'match_color' => '#0F6E56'],
        ];
        foreach ($recs as $r):
          ?>
          <div class="ai-bar" style="border-left-color:<?= $r['color'] ?>">
            <div>
              <div class="mini-row-title"><?= htmlspecialchars($r['title']) ?></div>
              <div class="mini-row-sub"><?= htmlspecialchars($r['sub']) ?></div>
            </div>
            <span class="ai-match" style="color:<?= $r['match_color'] ?>"><?= $r['match'] ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>


<!-- ═══ CARA KERJA ═══ -->
<section class="section howto-bg">
  <div style="text-align:center;margin-bottom:40px;">
    <div class="section-tag" style="display:inline-block;margin-bottom:8px;">Cara Kerja</div>
    <div class="section-title">Mulai dalam 3 Langkah Mudah</div>
    <p class="section-sub" style="max-width:480px;margin:8px auto 0;">Bergabunglah dengan ribuan mahasiswa lainnya dan mulai raih prestasimu sekarang juga.</p>
  </div>

  <div class="steps-row reveal">
    <div class="step-item">
      <div class="step-num sn1">01</div>
      <div class="step-icon-wrap">
        <svg width="22" height="22" viewBox="0 0 22 22" fill="none"><circle cx="11" cy="8" r="4" stroke="#1A6FE8" stroke-width="1.5"/><path d="M3 20c0-4 3.6-7 8-7s8 3 8 7" stroke="#1A6FE8" stroke-width="1.5" stroke-linecap="round"/></svg>
      </div>
      <div class="step-title">Daftar & Lengkapi Profil</div>
      <p class="step-desc">Buat akun dan lengkapi profil akademimu untuk rekomendasi lomba yang relevan.</p>
    </div>
    <div class="step-item">
      <div class="step-num sn2">02</div>
      <div class="step-icon-wrap">
        <svg width="22" height="22" viewBox="0 0 22 22" fill="none"><circle cx="9.5" cy="9.5" r="6.5" stroke="#059669" stroke-width="1.5"/><path d="M14.5 14.5L19 19" stroke="#059669" stroke-width="1.5" stroke-linecap="round"/></svg>
      </div>
      <div class="step-title">Temukan Lomba & Bentuk Tim</div>
      <p class="step-desc">Cari kompetisi impianmu dan gunakan fitur cari tim untuk berkolaborasi.</p>
    </div>
    <div class="step-item">
      <div class="step-num sn3">03</div>
      <div class="step-icon-wrap">
        <svg width="22" height="22" viewBox="0 0 22 22" fill="none"><path d="M11 2L13.3 7.8H19.5L14.6 11.4L16.4 17.2L11 13.7L5.6 17.2L7.4 11.4L2.5 7.8H8.7L11 2Z" stroke="#B45309" stroke-width="1.5" stroke-linejoin="round"/></svg>
      </div>
      <div class="step-title">Ikut Lomba & Unggah Prestasi</div>
      <p class="step-desc">Daftar lomba melalui platform dan simpan sertifikat prestasimu secara digital.</p>
    </div>
  </div>

  <div class="howto-cta">
    <a class="cta-center reveal" href="register.php">
      Daftar Sekarang Gratis →
    </a>
  </div>
</section>

<!-- ═══ KENAPA PRESTASIIN ═══ -->
<section class="section">
  <div class="feat-section-pretag">Fitur Unggulan</div>
  <div class="feat-section-title">Kenapa Pilih PrestasiIn?</div>
  <div class="feat-grid">
    <div class="feat-card reveal" onclick="toast('🔍 Info lomba terpusat dari 500+ kompetisi!')">
      <div class="feat-icon fi-blue">
        <svg width="22" height="22" viewBox="0 0 22 22" fill="none"><circle cx="9" cy="9" r="6" stroke="#1A6FE8" stroke-width="1.6"/><path d="M14 14L19 19" stroke="#1A6FE8" stroke-width="1.6" stroke-linecap="round"/></svg>
      </div>
      <div class="feat-title">Info Lomba Terpercaya</div>
      <p class="feat-desc">Database lomba-lomba yang telah dikurasi untuk memastikan kevalidan dan kualitas penyelenggara.</p>
    </div>
    <div class="feat-card reveal d1" onclick="toast('✅ Verifikasi sertifikat digital oleh dosen!')">
      <div class="feat-icon fi-green">
        <svg width="22" height="22" viewBox="0 0 22 22" fill="none"><rect x="3" y="3" width="16" height="16" rx="4" stroke="#16A34A" stroke-width="1.6"/><path d="M7 11L10 14L15 8" stroke="#16A34A" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
      </div>
      <div class="feat-title">Verifikasi Prestasi</div>
      <p class="feat-desc">Sistem verifikasi otomatis untuk setiap sertifikat yang diunggah guna membangun portofolio yang kredibel.</p>
    </div>
    <div class="feat-card reveal d2" onclick="toast('👥 Temukan rekan tim ideal kamu!')">
      <div class="feat-icon fi-amber">
        <svg width="22" height="22" viewBox="0 0 22 22" fill="none"><circle cx="7" cy="7" r="3" stroke="#D97706" stroke-width="1.6"/><circle cx="15" cy="7" r="3" stroke="#D97706" stroke-width="1.6"/><path d="M1 18c0-2.8 2.7-5 6-5M15 13c3.3 0 6 2.2 6 5" stroke="#D97706" stroke-width="1.6" stroke-linecap="round"/></svg>
      </div>
      <div class="feat-title">Cari Tim</div>
      <p class="feat-desc">Temukan rekan satu tim dengan keahlian yang saling melengkapi untuk memenangkan kompetisi bersama.</p>
    </div>
    <div class="feat-card reveal" onclick="toast('👨‍🏫 Sistem pendampingan dosen real-time!')">
      <div class="feat-icon fi-purple">
        <svg width="22" height="22" viewBox="0 0 22 22" fill="none"><rect x="2" y="4" width="18" height="14" rx="3" stroke="#7C3AED" stroke-width="1.6"/><path d="M6 9H16M6 13H11" stroke="#7C3AED" stroke-width="1.6" stroke-linecap="round"/></svg>
      </div>
      <div class="feat-title">Pendampingan Dosen</div>
      <p class="feat-desc">Dapatkan bimbingan langsung dari dosen di bidangnya melalui sistem pendampingan terintegrasi.</p>
    </div>
    <div class="feat-card reveal d1" onclick="toast('🤖 AI Assistant siap bantu kamu!')">
      <div class="feat-icon fi-teal">
        <svg width="22" height="22" viewBox="0 0 22 22" fill="none"><rect x="2" y="2" width="18" height="13" rx="4" stroke="#0F766E" stroke-width="1.6"/><path d="M7 21L11 15H16L7 21Z" stroke="#0F766E" stroke-width="1.6" stroke-linejoin="round"/><circle cx="8" cy="8.5" r="1.2" fill="#0F766E"/><circle cx="11" cy="8.5" r="1.2" fill="#0F766E"/><circle cx="14" cy="8.5" r="1.2" fill="#0F766E"/></svg>
      </div>
      <div class="feat-title">AI Assistant</div>
      <p class="feat-desc">Dapatkan rekomendasi kompetisi berbasis kecerdasan buatan yang disesuaikan dengan minat dan keahlianmu.</p>
    </div>
    <div class="feat-card reveal d2" onclick="toast('🔔 Notifikasi real-time aktif!')">
      <div class="feat-icon fi-pink">
        <svg width="22" height="22" viewBox="0 0 22 22" fill="none"><path d="M17 13V8C17 4.7 14.3 2 11 2S5 4.7 5 8v5l-2 2h16l-2-2Z" stroke="#DB2777" stroke-width="1.6" stroke-linejoin="round"/><path d="M9 19C9 20.1 9.9 21 11 21s2-.9 2-2" stroke="#DB2777" stroke-width="1.6" stroke-linecap="round"/></svg>
      </div>
      <div class="feat-title">Notifikasi & Pesan</div>
      <p class="feat-desc">Dapatkan pemberitahuan langsung tentang status pendaftaran dan pesan dari rekan tim atau penyelenggara.</p>
    </div>
  </div>
</section>

<!-- ═══ INSPIRASI — PRESTASI UNGGULAN ═══ -->
<section class="section" id="prestasi" style="background: var(--gray-50);">
  <div class="section-head">
    <div>
      <div class="section-tag">Inspirasi</div>
      <div class="section-title">Prestasi Unggulan</div>
      <p class="section-sub">Kisah sukses mahasiswa yang menginspirasi dalam meraih mimpi melalui kompetisi.</p>
    </div>
    <a href="prestasi.php" class="see-all">Lihat semua →</a>
  </div>
  <div class="pres-grid">

    <div class="pres-card reveal" onclick="toast('👤 Membuka profil Ahmad Fauzi…')">
      <div class="pres-card-top">
        <div class="pres-avatar av-blue">AF</div>
        <div>
          <div class="pres-name">Ahmad Fauzi</div>
          <div class="pres-comp">GEMASTIK XVII – Keamanan Siber</div>
        </div>
      </div>
      <p class="pres-quote">"PrestasiIn sangat membantu saya menemukan rekan tim yang solid dan memastikan kevalidan dan kualitas."</p>
      <div class="pres-card-footer">
        <span class="pres-badge pb-gold">Juara 1 Nasional</span>
        <div class="pres-univ">Universitas Indonesia</div>
      </div>
    </div>

    <div class="pres-card reveal d1" onclick="toast('👥 Membuka profil Siti Rahma…')">
      <div class="pres-card-top">
        <div class="pres-avatar av-green">SR</div>
        <div>
          <div class="pres-name">Siti Rahma</div>
          <div class="pres-comp">PIMNAS 37 – Riset Eksakta</div>
        </div>
      </div>
      <p class="pres-quote">"Fitur verifikasi prestasinya memudahkan saya dalam melacak beasiswa dan magang di perusahaan impian."</p>
      <div class="pres-card-footer">
        <span class="pres-badge pb-silver">Juara 2 Nasional</span>
        <div class="pres-univ">Institut Teknologi Bandung</div>
      </div>
    </div>

    <div class="pres-card reveal d2" onclick="toast('👤 Membuka profil Budi Santoso…')">
      <div class="pres-card-top">
        <div class="pres-avatar av-amber">BS</div>
        <div>
          <div class="pres-name">Budi Santoso</div>
          <div class="pres-comp">Business Case Competition</div>
        </div>
      </div>
      <p class="pres-quote">"Manajemen portofolio di PrestasiIn sangat teratur, semua sertifikat saya tersimpan rapi dan tepat waktu."</p>
      <div class="pres-card-footer">
        <span class="pres-badge pb-bronze">Juara 3 Nasional</span>
        <div class="pres-univ">Universitas Gadjah Mada</div>
      </div>
    </div>
  </div>
</section>

<!-- ═══ CTA BANNER ═══ -->
<div class="cta-banner-section">
  <div class="cta-banner reveal">
    <svg class="cta-wave" viewBox="0 0 900 240" preserveAspectRatio="none">
      <path d="M0,120 C150,40 350,200 550,120 C700,40 820,160 900,100 L900,240 L0,240Z" fill="white"/>
      <path d="M0,160 C120,90 320,210 550,140 C720,80 820,180 900,120 L900,240 L0,240Z" fill="white" opacity="0.5"/>
    </svg>
    <div class="cta-text-wrap">
      <h2>Siap Raih Prestasi Terbaikmu?</h2>
      <p>Daftar gratis dan mulai jelajahi ratusan lomba di seluruh Indonesia.</p>
    </div>
    <div class="cta-actions">
      <a class="cta-white" href="register.php">Daftar Gratis</a>
      <a class="cta-outline-w" href="#tentang">Kampus Mitra</a>
    </div>
  </div>
</div>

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

<!-- ═══ MODAL ═══ -->
<div class="modal-backdrop" id="modal-backdrop">
  <div class="modal">
    <div class="modal-img" id="modal-img">
      <button class="modal-close" onclick="closeModal()">✕</button>
    </div>
    <div class="modal-body">
      <span class="comp-badge" id="modal-cat"></span>
      <div class="modal-title" id="modal-title"></div>
      <div class="modal-org" id="modal-org"></div>
      <div class="modal-desc" id="modal-desc"></div>
      <div class="modal-meta">
        <div class="meta-item"><div class="meta-lbl">Deadline</div><div class="meta-val" id="modal-dl"></div></div>
        <div class="meta-item"><div class="meta-lbl">Total Hadiah</div><div class="meta-val" id="modal-prize"></div></div>
        <div class="meta-item"><div class="meta-lbl">Tingkat</div><div class="meta-val" id="modal-level"></div></div>
        <div class="meta-item"><div class="meta-lbl">Maks. Tim</div><div class="meta-val" id="modal-team"></div></div>
      </div>
      <div class="modal-btns">
        <button class="modal-btn-p" onclick="toast('🚀 Mendaftar lomba…');closeModal()">Daftar Sekarang</button>
        <button class="modal-btn-s" onclick="toast('🔖 Lomba disimpan!');closeModal()">Simpan</button>
      </div>
    </div>
  </div>
</div>

<script>
/* ── DATA ── */
const lombaDB = {
  gemastik: {
    cat:'Teknologi', catCls:'badge-tech',
    bg:'linear-gradient(135deg,#EFF6FF,#BFDBFE)',
    title:'GEMASTIK XVII — Keamanan Siber & Data Mining',
    org:'Kemendikbudristek RI',
    desc:'Gelar Mahasiswa Teknologi Terbaik (GEMASTIK) adalah ajang kompetisi bergengsi bidang TIK tingkat nasional. Peserta bersaing dalam 12 bidang termasuk keamanan siber, data mining, dan pengembangan aplikasi.',
    dl:'15 Juni 2025', prize:'Rp 500 Juta', level:'Nasional', team:'Maks. 5 Orang'
  },
  pkm: {
    cat:'PKM / Sains', catCls:'badge-sains',
    bg:'linear-gradient(135deg,#F0FDF4,#BBF7D0)',
    title:'PKM 2025 — Semua Bidang (PIMNAS 38)',
    org:'Belmawa Dikti · Kemendikbud',
    desc:'Program Kreativitas Mahasiswa (PKM) merupakan upaya Ditjen Dikti meningkatkan kualitas peserta didik. PKM-K, PKM-T, PKM-M, PKM-R, dan PKM-AI tersedia untuk seluruh mahasiswa aktif.',
    dl:'30 Juni 2025', prize:'Rp 1 Miliar', level:'Nasional / PIMNAS', team:'Maks. 5 Orang'
  },
  wmm: {
    cat:'Bisnis', catCls:'badge-bisnis',
    bg:'linear-gradient(135deg,#FFFBEB,#FDE68A)',
    title:'Global Business Case Competition 2025',
    org:'Bank Mandiri',
    desc:'Kompetisi wirausaha bergengsi dari Bank Mandiri untuk mendorong semangat kewirausahaan di kalangan mahasiswa. Peserta mempresentasikan rencana bisnis inovatif kepada panel juri expert.',
    dl:'1 Juli 2025', prize:'Rp 150 Juta', level:'Nasional', team:'1–3 Orang'
  }
};

function openModal(key) {
  const d = lombaDB[key];
  document.getElementById('modal-img').style.background = d.bg;
  document.getElementById('modal-img').innerHTML = `<button class="modal-close" onclick="closeModal()">✕</button>`;
  document.getElementById('modal-cat').textContent = d.cat;
  document.getElementById('modal-cat').className = 'comp-badge ' + d.catCls;
  document.getElementById('modal-title').textContent = d.title;
  document.getElementById('modal-org').textContent = d.org;
  document.getElementById('modal-desc').textContent = d.desc;
  document.getElementById('modal-dl').textContent = d.dl;
  document.getElementById('modal-prize').textContent = d.prize;
  document.getElementById('modal-level').textContent = d.level;
  document.getElementById('modal-team').textContent = d.team;
  document.getElementById('modal-backdrop').classList.add('open');
}
function closeModal() {
  document.getElementById('modal-backdrop').classList.remove('open');
}
document.getElementById('modal-backdrop').addEventListener('click', function(e) {
  if (e.target === this) closeModal();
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

/* ── SCROLL REVEAL ── */
const revealObs = new IntersectionObserver(entries => {
  entries.forEach(e => { if (e.isIntersecting) e.target.classList.add('visible'); });
}, { threshold: 0.1 });
document.querySelectorAll('.reveal').forEach(el => revealObs.observe(el));

/* ── COUNT-UP ── */
let counted = false;
const statsObs = new IntersectionObserver(entries => {
  entries.forEach(e => {
    if (e.isIntersecting && !counted) {
      counted = true;
      document.querySelectorAll('.stat-num[data-target]').forEach((el, i) => {
        const target = +el.dataset.target;
        const suffix = el.dataset.suffix || '';
        const dur = 1200 + i * 100;
        let start = 0;
        const step = target / 60;
        const interval = setInterval(() => {
          start = Math.min(start + step, target);
          const val = start >= 1000
            ? Math.round(start / 1000) * 1000
            : Math.round(start);
          el.textContent = val.toLocaleString('id') + suffix;
          if (start >= target) {
            el.textContent = target.toLocaleString('id') + suffix;
            clearInterval(interval);
          }
        }, dur / 60);
      });
    }
  });
}, { threshold: 0.3 });
document.querySelectorAll('.stats-bar').forEach(el => statsObs.observe(el));

/* ── NAV shadow on scroll ── */
window.addEventListener('scroll', () => {
  const nav = document.querySelector('nav');
  nav.style.boxShadow = window.scrollY > 20
    ? '0 2px 16px rgba(0,0,0,0.07)'
    : '';
});
</script>
</body>
</html>
