<?php
// tentang.php — PrestasiIn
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
<style>
/* ══════════════════════════════════════════════
   TENTANG PAGE — ENHANCED STYLES v2
   PrestasiIn by AGRA-Tech
══════════════════════════════════════════════ */

/* ── HERO ENHANCEMENTS ── */
.hero-tentang { position: relative; overflow: hidden; }
.hero-tentang::after {
  content: '';
  position: absolute;
  top: -80px; right: -100px;
  width: 400px; height: 400px;
  background: radial-gradient(circle, rgba(29,78,216,0.07) 0%, transparent 65%);
  pointer-events: none;
}

/* Animated badge */
.hero-floating-badge {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  background: rgba(29, 78, 216, 0.08);
  border: 1px solid rgba(29, 78, 216, 0.18);
  color: #1e40af;
  font-size: 13px;
  font-weight: 600;
  padding: 7px 18px;
  border-radius: 100px;
  margin-bottom: 24px;
  letter-spacing: 0.2px;
}
.badge-dot {
  width: 7px; height: 7px;
  border-radius: 50%;
  background: var(--blue);
  animation: badgePulse 2s ease-in-out infinite;
}
@keyframes badgePulse {
  0%, 100% { opacity: 1; transform: scale(1); }
  50%       { opacity: 0.45; transform: scale(1.5); }
}

/* Hero stats row */
.hero-stats-row {
  display: flex;
  justify-content: center;
  align-items: center;
  gap: 0;
  margin-top: 40px;
  border-top: 1px solid rgba(29,78,216,0.1);
  padding-top: 32px;
}
.hero-stat-item {
  text-align: center;
  padding: 0 32px;
  border-right: 1px solid var(--gray-200);
}
.hero-stat-item:last-child { border-right: none; }
.hero-stat-num {
  font-size: 32px;
  font-weight: 800;
  color: var(--blue);
  line-height: 1;
  margin-bottom: 4px;
}
.hero-stat-lbl {
  font-size: 12px;
  color: var(--gray-500);
  font-weight: 500;
}

/* ── MISSION / VISION SECTION ── */
.misi-section {
  padding: 80px 5%;
  background: #FAFBFF;
}
.misi-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
  gap: 24px;
  max-width: 1100px;
  margin: 48px auto 0;
}
.misi-card {
  background: #fff;
  border: 1px solid var(--gray-200);
  border-radius: 20px;
  padding: 32px 24px;
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
  gap: 16px;
  transition: transform 0.2s, box-shadow 0.2s;
  height: 100%;
}
.misi-card:hover {
  transform: translateY(-4px);
  box-shadow: 0 12px 30px rgba(0,0,0,0.06);
}
.misi-icon {
  width: 48px; height: 48px;
  border-radius: 14px;
  display: flex; align-items: center; justify-content: center;
  font-size: 22px;
  flex-shrink: 0;
}
.misi-card h4 { font-size: 15px; font-weight: 700; color: var(--gray-900); margin-bottom: 6px; }
.misi-card p  { font-size: 13px; color: var(--gray-500); line-height: 1.65; }

/* ── TEAM SECTION ── */
.team-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
  gap: 24px;
  max-width: 780px;
  margin: 48px auto 0;
}
.team-card {
  background: #F8FAFF;
  border-radius: 24px;
  padding: 32px 20px;
  text-align: center;
  border: 1px solid var(--gray-200);
  transition: transform 0.22s cubic-bezier(.34,1.56,.64,1), box-shadow 0.22s;
}
.team-card:hover {
  transform: translateY(-6px) scale(1.01);
  box-shadow: 0 16px 36px rgba(29,78,216,0.1);
}
.team-avatar-wrap {
  width: 180px; height: 180px;
  margin: 0 auto 24px;
  border-radius: 50%;
  border: 6px solid #fff;
  box-shadow: 0 12px 28px rgba(29, 78, 216, 0.15);
  position: relative;
  overflow: hidden;
}
.team-avatar {
  width: 100%; height: 100%;
  border-radius: 0;
  background: transparent;
  object-fit: contain;
  object-position: bottom;
  display: block;
  transform: scale(1.15);
  transform-origin: center bottom;
}
.team-avatar-initials {
  width: 100%; height: 100%;
  border-radius: 50%;
  background: #fff;
  display: flex; align-items: center; justify-content: center;
  font-size: 28px; font-weight: 800; color: var(--blue);
}
.team-name  { font-size: 22px; font-weight: 800; color: var(--gray-900); margin-bottom: 6px; }
.team-role  { font-size: 15px; font-weight: 700; color: var(--blue); margin-bottom: 8px; }
.team-detail{ font-size: 14px; color: var(--gray-500); line-height: 1.5; }

/* ── TIMELINE SECTION ── */
.timeline-section {
  padding: 80px 5%;
  background: linear-gradient(160deg, #F8FAFF 0%, #EEF2FF 100%);
}
.timeline-wrap {
  display: flex;
  align-items: flex-start;
  justify-content: center;
  gap: 0;
  max-width: 820px;
  margin: 48px auto 0;
}
.tl-step {
  flex: 1; text-align: center;
  position: relative; padding: 0 12px;
}
.tl-step:not(:last-child)::after {
  content: '';
  position: absolute;
  top: 23px;
  left: calc(50% + 24px);
  width: calc(100% - 48px);
  height: 2px;
  background: linear-gradient(90deg, var(--blue), rgba(29,78,216,0.2));
  z-index: 1;
}
.tl-dot {
  width: 46px; height: 46px;
  border-radius: 50%;
  background: var(--blue); color: #fff;
  font-size: 16px; font-weight: 800;
  display: flex; align-items: center; justify-content: center;
  margin: 0 auto 16px;
  position: relative; z-index: 2;
  box-shadow: 0 4px 12px rgba(29,78,216,0.3);
  transition: transform 0.2s;
}
.tl-step:hover .tl-dot { transform: scale(1.12); }
.tl-dot.done { background: #10B981; box-shadow: 0 4px 12px rgba(16,185,129,0.3); }
.tl-title { font-size: 13px; font-weight: 700; color: var(--gray-900); margin-bottom: 6px; }
.tl-desc  { font-size: 12px; color: var(--gray-500); line-height: 1.55; }

/* ── CONTACT SECTION ── */
.contact-section {
  padding: 80px 5%;
  background: #fff;
}
.contact-card {
  max-width: 800px;
  margin: 0 auto;
  background: linear-gradient(135deg, #0F172A 0%, #1e3a8a 100%);
  border-radius: 24px;
  padding: 56px 48px;
  text-align: center;
  color: #fff;
  box-shadow: 0 24px 48px rgba(29, 78, 216, 0.18);
  position: relative;
  overflow: hidden;
}
.contact-card::before {
  content: '';
  position: absolute;
  top: -50%; left: -50%; width: 200%; height: 200%;
  background: radial-gradient(circle, rgba(255,255,255,0.05) 0%, transparent 60%);
  pointer-events: none;
}
.contact-card::after {
  content: '';
  position: absolute;
  bottom: -60px; right: -60px;
  width: 200px; height: 200px;
  background: radial-gradient(circle, rgba(59,130,246,0.15) 0%, transparent 65%);
  pointer-events: none;
}
.contact-icon {
  width: 64px; height: 64px;
  background: rgba(255,255,255,0.1);
  border-radius: 18px;
  display: flex; align-items: center; justify-content: center;
  margin: 0 auto 24px;
  border: 1px solid rgba(255,255,255,0.18);
  position: relative; z-index: 1;
}
.contact-title { font-size: 30px; font-weight: 800; margin-bottom: 12px; position: relative; z-index: 1; }
.contact-desc  { font-size: 15px; color: #94A3B8; max-width: 500px; margin: 0 auto 36px; line-height: 1.7; position: relative; z-index: 1; }
.contact-actions {
  display: flex; align-items: center; justify-content: center;
  gap: 14px; flex-wrap: wrap;
  position: relative; z-index: 1;
}
.contact-email-btn {
  display: inline-flex; align-items: center; gap: 10px;
  background: #fff; color: var(--blue);
  padding: 16px 32px; border-radius: 12px;
  font-size: 15px; font-weight: 700; text-decoration: none;
  transition: transform 0.2s, box-shadow 0.2s;
  box-shadow: 0 4px 16px rgba(0,0,0,0.12);
}
.contact-email-btn:hover {
  transform: translateY(-2px);
  box-shadow: 0 10px 28px rgba(0,0,0,0.18);
}
.contact-secondary-btn {
  display: inline-flex; align-items: center; gap: 8px;
  background: rgba(255,255,255,0.1);
  border: 1px solid rgba(255,255,255,0.2);
  color: #fff;
  padding: 16px 28px; border-radius: 12px;
  font-size: 15px; font-weight: 600; text-decoration: none;
  transition: background 0.2s;
}
.contact-secondary-btn:hover { background: rgba(255,255,255,0.15); }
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
    <a href="prestasi.php">Prestasi</a>
    <a href="tentang.php" class="active">Tentang</a>
  </div>
  <div class="nav-right">
    <a class="btn-ghost" href="login.php">Masuk</a>
    <a class="btn-solid" href="register.php">Daftar</a>
  </div>
</nav>


<!-- ════════════════════════════════════════════
     HERO TENTANG — ENHANCED
════════════════════════════════════════════ -->
<section class="hero-tentang" style="display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 120px 5% 80px; text-align: center; background: linear-gradient(160deg, #F0F7FF 0%, #E8F2FF 45%, #EEF2FF 100%); position: relative; min-height: 60vh;">
  <div class="hero-floating-badge reveal">
    <span class="badge-dot"></span>
    AGRA-Tech &middot; PENS Teknologi Rekayasa Internet
  </div>
  <h1 style="font-size: 44px; font-weight: 800; color: var(--gray-900); margin-bottom: 24px; line-height: 1.2;">Membangun Ekosistem<br><span style="color: var(--blue);">Prestasi Mahasiswa Indonesia</span></h1>
  <p style="font-size: 16px; color: var(--gray-500); max-width: 580px; margin: 0 auto; line-height: 1.8;">PrestasiIn lahir dari kepedulian kami terhadap kurangnya wadah terpusat untuk mencari informasi lomba, manajemen tim, dan dokumentasi prestasi bagi mahasiswa di Indonesia.</p>
  
  <div class="hero-stats-row reveal">
    <div class="hero-stat-item">
      <div class="hero-stat-num">3</div>
      <div class="hero-stat-lbl">Pendiri</div>
    </div>
    <div class="hero-stat-item">
      <div class="hero-stat-num">1</div>
      <div class="hero-stat-lbl">Platform</div>
    </div>
    <div class="hero-stat-item">
      <div class="hero-stat-num">50+</div>
      <div class="hero-stat-lbl">Kampus Mitra</div>
    </div>
    <div class="hero-stat-item">
      <div class="hero-stat-num">2K+</div>
      <div class="hero-stat-lbl">Mahasiswa Aktif</div>
    </div>
  </div>
</section>

<!-- ════════════════════════════════════════════
     MISI & VISI
════════════════════════════════════════════ -->
<section class="misi-section">
  <div style="text-align: center;">
    <div class="section-tag">Mengapa Kami Ada</div>
    <div class="section-title" style="text-align: center;">Visi &amp; Misi Kami</div>
    <p class="section-sub" style="text-align: center; margin: 8px auto 0; max-width: 480px;">Kami percaya setiap mahasiswa berhak mendapat akses yang sama untuk berkembang dan berprestasi.</p>
  </div>
  <div class="misi-grid">
    <div class="misi-card reveal">
      <div class="misi-icon" style="background: #EFF6FF;">🎯</div>
      <div>
        <h4>Visi</h4>
        <p>Menjadi platform ekosistem prestasi mahasiswa terlengkap dan terpercaya di Indonesia pada tahun 2027.</p>
      </div>
    </div>
    <div class="misi-card reveal d1">
      <div class="misi-icon" style="background: #F0FDF4;">🚀</div>
      <div>
        <h4>Misi</h4>
        <p>Menghubungkan mahasiswa dengan informasi lomba, mentor, dan tim secara efisien dan terstruktur.</p>
      </div>
    </div>
    <div class="misi-card reveal d2">
      <div class="misi-icon" style="background: #FFFBEB;">⚡</div>
      <div>
        <h4>Inovasi</h4>
        <p>Membangun fitur berbasis data untuk membantu mahasiswa membuat keputusan karier yang lebih baik.</p>
      </div>
    </div>
    <div class="misi-card reveal d3">
      <div class="misi-icon" style="background: #FDF4FF;">🤝</div>
      <div>
        <h4>Komunitas</h4>
        <p>Membangun ekosistem kolaboratif antara mahasiswa, dosen pembimbing, dan institusi pendidikan.</p>
      </div>
    </div>
  </div>
</section>

<!-- ════════════════════════════════════════════
     TIM KAMI
════════════════════════════════════════════ -->
<section class="section" style="background: #fff; padding: 80px 5%; text-align: center;">
  <div class="section-tag">Tim Kami</div>
  <div class="section-title">Dikembangkan oleh AGRA-Tech</div>
  <p class="section-sub" style="text-align: center; max-width: 500px; margin: 8px auto 0;">Mahasiswa PENS yang berdedikasi membangun solusi teknologi inovatif untuk pendidikan Indonesia.</p>
  
  <div class="team-grid" style="grid-template-columns: repeat(3, 1fr);">
    <!-- Kiri: Developer Gilang -->
    <div class="team-card reveal">
      <div class="team-avatar-wrap" style="background: linear-gradient(135deg, #BFDBFE, #3B82F6);">
        <img src="figma/Gilang-removebg.png" alt="Gilang" class="team-avatar"
             onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
        <div class="team-avatar-initials" style="display:none;">G</div>
      </div>
      <h3 class="team-name">Gilang</h3>
      <p class="team-role">Developer (Dev)</p>
      <p class="team-detail">Teknologi Rekayasa Internet &middot; PENS</p>
    </div>
    
    <!-- Tengah: Project Owner Rafif -->
    <div class="team-card reveal d1">
      <div class="team-avatar-wrap" style="background: linear-gradient(135deg, #86EFAC, #22C55E);">
        <img src="figma/Rapep-removebg.png" alt="Rafif" class="team-avatar"
             onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
        <div class="team-avatar-initials" style="display:none;">R</div>
      </div>
      <h3 class="team-name">Rafif</h3>
      <p class="team-role">Project Owner (PO)</p>
      <p class="team-detail">Teknologi Rekayasa Internet &middot; PENS</p>
    </div>
    
    <!-- Kanan: Developer Abdi -->
    <div class="team-card reveal d2">
      <div class="team-avatar-wrap" style="background: linear-gradient(135deg, #FDE047, #EAB308);">
        <img src="figma/Abdi-removebg.png" alt="Abdi" class="team-avatar"
             onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
        <div class="team-avatar-initials" style="display:none;">A</div>
      </div>
      <h3 class="team-name">Abdi</h3>
      <p class="team-role">Developer (Dev)</p>
      <p class="team-detail">Teknologi Rekayasa Internet &middot; PENS</p>
    </div>
  </div>
</section>

<!-- ════════════════════════════════════════════
     TIMELINE — PERJALANAN KAMI
════════════════════════════════════════════ -->
<section class="timeline-section">
  <div style="text-align: center;">
    <div class="section-tag">Perjalanan Kami</div>
    <div class="section-title">Dari Ide Hingga Platform</div>
    <p class="section-sub" style="text-align: center; margin: 8px auto 0; max-width: 440px;">Perjalanan panjang yang dimulai dari satu pertanyaan: <em>"Kenapa susah banget cari info lomba?"</em></p>
  </div>
  <div class="timeline-wrap">
    <div class="tl-step reveal">
      <div class="tl-dot">1</div>
      <div class="tl-title">Riset &amp; Ide</div>
      <div class="tl-desc">Identifikasi masalah mahasiswa dalam mencari informasi lomba yang tersebar</div>
    </div>
    <div class="tl-step reveal d1">
      <div class="tl-dot">2</div>
      <div class="tl-title">Prototyping</div>
      <div class="tl-desc">Desain UI/UX dan perancangan arsitektur sistem PrestasiIn</div>
    </div>
    <div class="tl-step reveal d2">
      <div class="tl-dot">3</div>
      <div class="tl-title">Development</div>
      <div class="tl-desc">Pengembangan full-stack dengan PHP, MySQL, dan integrasi fitur lengkap</div>
    </div>
    <div class="tl-step reveal d3">
      <div class="tl-dot done">✓</div>
      <div class="tl-title">Launch 🎉</div>
      <div class="tl-desc">Platform live dan siap membantu mahasiswa Indonesia berprestasi</div>
    </div>
  </div>
</section>

<!-- ════════════════════════════════════════════
     CONTACT US
════════════════════════════════════════════ -->
<section class="contact-section">
  <div class="contact-card reveal">
    <div class="contact-icon">
      <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/>
        <polyline points="22,6 12,13 2,6"/>
      </svg>
    </div>
    <h2 class="contact-title">Mari Berkolaborasi!</h2>
    <p class="contact-desc">Ada pertanyaan, saran, atau ingin menjadikan kampusmu sebagai mitra PrestasiIn? Tim AGRA-Tech siap mendengar dan berdiskusi bersama.</p>
    <div class="contact-actions">
      <a href="mailto:agratech24@gmail.com" class="contact-email-btn">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
        agratech24@gmail.com
      </a>
      <a href="register.php" class="contact-secondary-btn">
        Daftar sebagai Kampus Mitra
      </a>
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
      <a href="#">Tentang Kami</a>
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
