<?php
if (session_status() === PHP_SESSION_NONE) session_start();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>PrestasiIn &mdash; Temukan Kompetisi &amp; Raih Prestasi Terbaikmu</title>
<meta name="description" content="Platform manajemen prestasi dan pencarian kompetisi terlengkap untuk mahasiswa Indonesia.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/landing.css">
</head>
<body>
<!-- ═══ NAVBAR ═══ -->
<nav>
  <a class="nav-logo" href="index.php">
    <img src="assets/images/logo-header.png" alt="PrestasiIn Logo" style="width: 28px; height: 28px; object-fit: contain; border-radius: 4px;">
    <span class="nav-brand">PrestasiIn</span>
  </a>
  <div class="nav-links">
    <a href="index.php" class="active">Beranda</a>
    <a href="kompetisi.php">Kompetisi</a>
    <a href="fitur.php">Fitur</a>
    <a href="prestasi.php">Prestasi</a>
    <a href="tentang.php">Tentang</a>
  </div>
  <div class="nav-right">
    <a class="btn-ghost" href="login.php">Masuk</a>
    <a class="btn-solid" href="register.php">Daftar</a>
  </div>
</nav>

<!-- ═══ HERO ═══ -->
<section class="hero">
  <div class="hero-blob hb1"></div>
  <div class="hero-blob hb2"></div>
  <div class="hero-blob hb3"></div>

  <div class="hero-left">
    <div class="hero-badge">
      <svg width="13" height="13" viewBox="0 0 13 13" fill="none">
        <path d="M6.5 1L8 5H12.5L9 7.5L10 12L6.5 9.5L3 12L4 7.5L0.5 5H5L6.5 1Z" fill="#1D4ED8"/>
      </svg>
      Platform Lomba Mahasiswa #1
    </div>
    <h1 class="hero-h1">
      Temukan Kompetisi,<br>
      Raih <span class="hl">Prestasi Terbaik</span><br>
      Kamu
    </h1>
    <p class="hero-sub">Akses ribuan kompetisi tingkat nasional hingga internasional. Kelola portofolio prestasi kamu dalam satu platform terintegrasi.</p>
    <div class="hero-ctas">
      <a class="cta-primary" href="kompetisi.php">
        <svg width="15" height="15" viewBox="0 0 15 15" fill="none"><circle cx="7" cy="7" r="6" stroke="white" stroke-width="1.4"/><path d="M5.5 7H9M7 5.5L9 7L7 8.5" stroke="white" stroke-width="1.4" stroke-linecap="round"/></svg>
        Informasi Lomba
      </a>
      <a class="cta-secondary" href="prestasi.php">Lihat Prestasi</a>
    </div>
  </div>

  <!-- Hero right — App mockup screenshot -->
  <div class="hero-right">
    <div class="hero-mockup-wrap">
      <!-- Floating card TOP RIGHT -->
      <div class="float-card fc2">
        <div class="fc-icon">
          <svg width="18" height="18" viewBox="0 0 18 18" fill="none"><circle cx="7" cy="6" r="3" stroke="#16A34A" stroke-width="1.4"/><circle cx="12" cy="6" r="3" stroke="#16A34A" stroke-width="1.4"/><path d="M2 15c0-2.5 2.2-4.5 5-4.5M12 10.5c2.8 0 5 2 5 4.5" stroke="#16A34A" stroke-width="1.4" stroke-linecap="round"/></svg>
        </div>
        <div class="fc-text">
          <div class="lbl">Mahasiswa Terdaftar</div>
          <div class="val">12.000+</div>
        </div>
      </div>

      <!-- Browser mockup -->
      <div class="mockup-browser">
        <div class="mockup-bar">
          <div class="mockup-dots">
            <span class="md1"></span>
            <span class="md2"></span>
            <span class="md3"></span>
          </div>
          <div class="mockup-url-bar">
            <svg width="12" height="12" viewBox="0 0 12 12" fill="none"><rect x="1" y="3" width="10" height="8" rx="1.5" stroke="#94A3B8" stroke-width="1.1"/><path d="M4 3V2.5a2 2 0 0 1 4 0V3" stroke="#94A3B8" stroke-width="1.1"/></svg>
            prestasiin.id
          </div>
        </div>
        <div class="mockup-content">
          <!-- Featured event header -->
          <div class="mock-event-header">
            <div>
              <div class="mock-event-tag">GEMASTIK XVII</div>
              <div class="mock-event-title">Pendaftaran Aktif Terisi</div>
            </div>
            <div class="mock-event-deadline">
              <svg width="11" height="11" viewBox="0 0 11 11" fill="none"><circle cx="5.5" cy="5.5" r="4.5" stroke="#DC2626" stroke-width="1.2"/><path d="M5.5 3v2.5l1.5 1" stroke="#DC2626" stroke-width="1.2" stroke-linecap="round"/></svg>
              12 Hari Lagi
            </div>
          </div>

          <!-- Card 1 -->
          <div class="mock-card">
            <div class="mock-card-icon mci-blue">
              <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M8 2L9.6 6.4H14.4L10.4 9L11.6 13.4L8 11L4.4 13.4L5.6 9L1.6 6.4H6.4L8 2Z" fill="#1A6FE8"/></svg>
            </div>
            <div class="mock-card-title">National Programming Contest 2024</div>
            <div class="mock-card-date">
              <svg width="10" height="10" viewBox="0 0 10 10" fill="none"><rect x="1" y="2" width="8" height="7" rx="1.5" stroke="#94A3B8" stroke-width="1"/><path d="M3 1v2M7 1v2M1 5h8" stroke="#94A3B8" stroke-width="1" stroke-linecap="round"/></svg>
              25 Okt 2024
            </div>
            <span class="mock-card-link">Detail →</span>
          </div>

          <!-- Card 2 -->
          <div class="mock-card">
            <div class="mock-card-icon mci-green">
              <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M8 2L10 6H14L10.5 8.5L11.5 13L8 10.5L4.5 13L5.5 8.5L2 6H6L8 2Z" stroke="#16A34A" stroke-width="1.2" fill="none"/></svg>
            </div>
            <div class="mock-card-title">Pekan Ilmiah Mahasiswa Nasional (PIMNAS)</div>
            <div class="mock-card-date">
              <svg width="10" height="10" viewBox="0 0 10 10" fill="none"><rect x="1" y="2" width="8" height="7" rx="1.5" stroke="#94A3B8" stroke-width="1"/><path d="M3 1v2M7 1v2M1 5h8" stroke="#94A3B8" stroke-width="1" stroke-linecap="round"/></svg>
              12 Nov 2024
            </div>
            <span class="mock-card-link">Detail →</span>
          </div>

          <!-- Card 3 -->
          <div class="mock-card">
            <div class="mock-card-icon mci-amber">
              <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><rect x="2" y="4" width="12" height="9" rx="2" stroke="#D97706" stroke-width="1.2"/><path d="M5 4V3a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v1" stroke="#D97706" stroke-width="1.2"/><path d="M5 8h6M5 11h4" stroke="#D97706" stroke-width="1.2" stroke-linecap="round"/></svg>
            </div>
            <div class="mock-card-title">Global Business Case Competition</div>
            <div class="mock-card-date">
              <svg width="10" height="10" viewBox="0 0 10 10" fill="none"><rect x="1" y="2" width="8" height="7" rx="1.5" stroke="#94A3B8" stroke-width="1"/><path d="M3 1v2M7 1v2M1 5h8" stroke="#94A3B8" stroke-width="1" stroke-linecap="round"/></svg>
              02 Nov 2024
            </div>
            <span class="mock-card-link">Detail →</span>
          </div>

          <!-- Card 4 - stat card -->
          <div class="mock-card" style="display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;gap:6px;">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none"><circle cx="9" cy="7" r="4" stroke="#1A6FE8" stroke-width="1.5"/><circle cx="15" cy="7" r="4" stroke="#1A6FE8" stroke-width="1.5"/><path d="M2 21c0-4 3.1-7 7-7M15 14c3.9 0 7 3 7 7" stroke="#1A6FE8" stroke-width="1.5" stroke-linecap="round"/></svg>
            <div style="font-size:18px;font-weight:800;color:#0F172A;">12.000+</div>
            <div style="font-size:11px;color:#64748B;font-weight:500;">Mahasiswa Terdaftar</div>
          </div>
        </div>
      </div>

      <!-- Floating card BOTTOM LEFT -->
      <div class="float-card fc1">
        <div class="fc-icon">
          <svg width="18" height="18" viewBox="0 0 18 18" fill="none"><path d="M9 1L11 6.5H17L12.2 10L14 15.5L9 12L4 15.5L5.8 10L1 6.5H7L9 1Z" fill="#1A6FE8"/></svg>
        </div>
        <div class="fc-text">
          <div class="lbl">Lomba Tersedia</div>
          <div class="val">500+</div>
          <div class="sub">↑ Baru ditambahkan</div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ═══ STATS BAR ═══ -->
<div class="stats-bar">
  <div class="stat-block reveal">
    <div class="stat-icon">
      <svg width="22" height="22" viewBox="0 0 22 22" fill="none"><path d="M11 2L13.3 8.2H20L14.5 12L16.5 18L11 14.5L5.5 18L7.5 12L2 8.2H8.7L11 2Z" fill="#F59E0B"/></svg>
    </div>
    <div class="stat-row">
      <span class="stat-num" data-target="500" data-suffix="+">500+</span>
    </div>
    <div class="stat-label">Lomba Aktif</div>
  </div>
  <div class="stat-block reveal d1">
    <div class="stat-icon">
      <svg width="22" height="22" viewBox="0 0 22 22" fill="none"><circle cx="8" cy="7" r="3.5" stroke="#1A6FE8" stroke-width="1.4"/><circle cx="14" cy="7" r="3.5" stroke="#1A6FE8" stroke-width="1.4"/><path d="M2 19c0-3 2.7-5 6-5M14 14c3.3 0 6 2 6 5" stroke="#1A6FE8" stroke-width="1.4" stroke-linecap="round"/></svg>
    </div>
    <div class="stat-row">
      <span class="stat-num" data-target="12000" data-suffix="+">12.000+</span>
    </div>
    <div class="stat-label">Mahasiswa Terdaftar</div>
  </div>
  <div class="stat-block reveal d2">
    <div class="stat-icon">
      <svg width="22" height="22" viewBox="0 0 22 22" fill="none"><path d="M4 13L11 4L18 13H15V19H7V13H4Z" stroke="#22C55E" stroke-width="1.4" stroke-linejoin="round"/><path d="M8 19V15H14V19" stroke="#22C55E" stroke-width="1.4"/></svg>
    </div>
    <div class="stat-row">
      <span class="stat-num" data-target="50" data-suffix="+">50+</span>
    </div>
    <div class="stat-label">Kampus Mitra</div>
  </div>
  <div class="stat-block reveal d3">
    <div class="stat-icon">
      <svg width="22" height="22" viewBox="0 0 22 22" fill="none"><circle cx="11" cy="11" r="8.5" stroke="#7C3AED" stroke-width="1.4"/><path d="M11 6.5V11L13.5 13.5" stroke="#7C3AED" stroke-width="1.4" stroke-linecap="round"/></svg>
    </div>
    <div class="stat-row">
      <span class="stat-num" data-target="98" data-suffix="%">98%</span>
    </div>
    <div class="stat-label">Tingkat Kepuasan</div>
  </div>
</div>

<!-- ═══ LOMBA TERBARU ═══ -->
<section class="section" id="lomba">
  <div class="section-head">
    <div>
      <div class="section-tag">Kompetisi</div>
      <div class="section-title">Lomba Terbaru</div>
      <p class="section-sub">Temukan tantangan baru yang sesuai dengan minat dan bakatmu.</p>
    </div>
    <a href="kompetisi.php" class="see-all">Lihat semua →</a>
  </div>
  <div class="comp-grid">

    <div class="comp-card reveal" onclick="openModal('gemastik')">
      <div class="comp-img comp-img-blue">
        <svg width="64" height="64" viewBox="0 0 64 64" fill="none">
          <circle cx="32" cy="32" r="24" fill="#BFDBFE" opacity="0.7"/>
          <!-- Monitor icon -->
          <rect x="14" y="18" width="36" height="24" rx="4" fill="#1A6FE8" opacity="0.15" stroke="#1A6FE8" stroke-width="1.5"/>
          <rect x="17" y="21" width="30" height="17" rx="2" fill="#DBEAFE"/>
          <rect x="26" y="43" width="12" height="2" rx="1" fill="#93C5FD"/>
          <rect x="22" y="45" width="20" height="2" rx="1" fill="#93C5FD"/>
          <!-- Code lines -->
          <rect x="20" y="25" width="14" height="2" rx="1" fill="#1A6FE8" opacity="0.5"/>
          <rect x="20" y="29" width="10" height="2" rx="1" fill="#1A6FE8" opacity="0.3"/>
          <rect x="20" y="33" width="16" height="2" rx="1" fill="#1A6FE8" opacity="0.4"/>
          <path d="M38 27l3 2.5-3 2.5" stroke="#1A6FE8" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        <div class="card-overlay"><div class="overlay-btn">Lihat Detail</div></div>
      </div>
      <div class="comp-body">
        <span class="comp-badge badge-tech">Teknologi</span>
        <div class="comp-title">National Programming Contest 2024</div>
        <div class="comp-org">Kemendikbudristek</div>
        <div class="comp-footer">
          <div class="comp-date">
            <svg width="12" height="12" viewBox="0 0 12 12" fill="none"><rect x="1" y="2" width="10" height="9" rx="2" stroke="#94A3B8" stroke-width="1"/><path d="M4 1v2M8 1v2M1 6h10" stroke="#94A3B8" stroke-width="1" stroke-linecap="round"/></svg>
            25 Okt 2024
          </div>
          <span class="comp-link">Detail →</span>
        </div>
      </div>
    </div>

    <div class="comp-card reveal d1" onclick="openModal('pkm')">
      <div class="comp-img comp-img-green">
        <svg width="64" height="64" viewBox="0 0 64 64" fill="none">
          <circle cx="32" cy="32" r="24" fill="#BBF7D0" opacity="0.7"/>
          <!-- Graduation cap -->
          <path d="M32 18L48 26L32 34L16 26L32 18Z" fill="#16A34A" opacity="0.2" stroke="#16A34A" stroke-width="1.5" stroke-linejoin="round"/>
          <path d="M22 30v8c0 3.3 4.5 6 10 6s10-2.7 10-6v-8" stroke="#16A34A" stroke-width="1.5" stroke-linecap="round"/>
          <path d="M48 26v8" stroke="#16A34A" stroke-width="1.5" stroke-linecap="round"/>
          <circle cx="48" cy="35" r="2" fill="#16A34A"/>
          <path d="M32 34v4" stroke="#16A34A" stroke-width="1.5" stroke-linecap="round"/>
        </svg>
        <div class="card-overlay"><div class="overlay-btn">Lihat Detail</div></div>
      </div>
      <div class="comp-body">
        <span class="comp-badge badge-sains">PKM</span>
        <div class="comp-title">Pekan Ilmiah Mahasiswa Nasional (PIMNAS)</div>
        <div class="comp-org">Belmawa Dikti</div>
        <div class="comp-footer">
          <div class="comp-date">
            <svg width="12" height="12" viewBox="0 0 12 12" fill="none"><rect x="1" y="2" width="10" height="9" rx="2" stroke="#94A3B8" stroke-width="1"/><path d="M4 1v2M8 1v2M1 6h10" stroke="#94A3B8" stroke-width="1" stroke-linecap="round"/></svg>
            12 Nov 2024
          </div>
          <span class="comp-link">Detail →</span>
        </div>
      </div>
    </div>

    <div class="comp-card reveal d2" onclick="openModal('wmm')">
      <div class="comp-img comp-img-amber">
        <svg width="64" height="64" viewBox="0 0 64 64" fill="none">
          <circle cx="32" cy="32" r="24" fill="#FDE68A" opacity="0.6"/>
          <!-- Briefcase/Business icon -->
          <rect x="14" y="26" width="36" height="24" rx="4" fill="#F59E0B" opacity="0.15" stroke="#F59E0B" stroke-width="1.5"/>
          <path d="M24 26v-3a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v3" stroke="#F59E0B" stroke-width="1.5" stroke-linecap="round"/>
          <path d="M14 36h36" stroke="#F59E0B" stroke-width="1.5"/>
          <rect x="28" y="33" width="8" height="4" rx="1" fill="#F59E0B" opacity="0.5"/>
          <!-- Chart bars -->
          <rect x="20" y="30" width="4" height="14" rx="1" fill="#FCD34D" opacity="0.4"/>
          <rect x="26" y="28" width="4" height="16" rx="1" fill="#FCD34D" opacity="0.4"/>
        </svg>
        <div class="card-overlay"><div class="overlay-btn">Lihat Detail</div></div>
      </div>
      <div class="comp-body">
        <span class="comp-badge badge-bisnis">Bisnis</span>
        <div class="comp-title">Global Business Case Competition</div>
        <div class="comp-org">Bank Mandiri</div>
        <div class="comp-footer">
          <div class="comp-date">
            <svg width="12" height="12" viewBox="0 0 12 12" fill="none"><rect x="1" y="2" width="10" height="9" rx="2" stroke="#94A3B8" stroke-width="1"/><path d="M4 1v2M8 1v2M1 6h10" stroke="#94A3B8" stroke-width="1" stroke-linecap="round"/></svg>
            02 Nov 2024
          </div>
          <span class="comp-link">Detail →</span>
        </div>
      </div>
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
