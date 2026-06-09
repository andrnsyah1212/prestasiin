<?php
session_start();

$hasRegisterSession = isset($_SESSION['register']);
$showSuccess = isset($_GET['success']);

if (!$hasRegisterSession && !$showSuccess) {
    header('Location: register.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lengkapi Identitas - PrestasiIn</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<main class="auth-page auth-wave-page">
    <section class="auth-card step2-card modern-auth-card">
        <div class="logo auth-logo">
            <span class="logo-icon" aria-hidden="true"></span>
            PrestasiIn
        </div>

        <h1 class="auth-title">Lengkapi Identitas Akademik</h1>
        <p class="auth-subtitle">Lengkapi data akademik Anda untuk proses verifikasi.</p>

        <?php if (isset($_GET['error'])): ?>
            <div class="form-alert">
                <?php
                $messages = [
                    'empty' => 'NRP/NIP dan program studi wajib diisi.',
                    'file' => 'Dokumen identitas wajib diupload.',
                    'file_type' => 'Format dokumen harus JPG, PNG, atau PDF dengan ukuran maksimal 2MB.',
                    'upload' => 'Upload dokumen gagal. Silakan coba lagi.',
                    'database' => 'Data belum dapat disimpan. Silakan coba lagi.'
                ];
                echo htmlspecialchars($messages[$_GET['error']] ?? 'Terjadi kesalahan. Silakan coba lagi.');
                ?>
            </div>
        <?php endif; ?>

        <div class="step-indicator compact-step">
            <div class="step-dot muted-step">1</div>
            <span class="step-muted">Informasi Dasar</span>
            <div class="step-line"></div>
            <div class="step-dot">2</div>
            <span class="step-text">Detail Profil</span>
        </div>

        <?php if ($hasRegisterSession): ?>
        <form action="process/process_register_step2.php" method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label>NRP / NIM</label>
                <input type="text" name="nim" class="form-control" placeholder="Masukkan Nomor Induk Mahasiswa" required>
            </div>

            <div class="form-group">
                <label>Program Studi</label>
                <select name="major" class="form-control" required>
                    <option value="">Pilih Program Studi</option>
                    <option value="Teknologi Rekayasa Internet">Teknologi Rekayasa Internet</option>
                    <option value="Teknik Informatika">Teknik Informatika</option>
                    <option value="Sistem Informasi">Sistem Informasi</option>
                    <option value="Teknik Elektro Industri">Teknik Elektro Industri</option>
                    <option value="Teknik Telekomunikasi">Teknik Telekomunikasi</option>
                    <option value="Multimedia Broadcasting">Multimedia Broadcasting</option>
                </select>
            </div>

            <div class="form-group">
                <label>Dokumen Identitas</label>
                <label class="upload-box">
                    <input type="file" name="identity_document" accept=".jpg,.jpeg,.png,.pdf" required>
                    <span class="upload-icon" aria-hidden="true"></span>
                    <strong>Upload KTM atau KTP</strong>
                    <small>Format JPG/PNG/PDF, maks 2MB</small>
                </label>
            </div>

            <div class="step-actions">
                <a href="register.php" class="btn-muted">Kembali</a>
                <button type="submit" class="btn-full">Kirim Permintaan</button>
            </div>
        </form>
        <?php endif; ?>
    </section>
</main>

<?php if ($showSuccess): ?>
<div class="success-modal show">
    <div class="success-card">
        <div class="success-icon">
            <span></span>
            <i></i>
        </div>
        <h2>Permintaan Akses Terkirim!</h2>
        <p>Terima kasih. Tim admin kampus sedang memverifikasi data identitas akademik Anda. Kami akan mengirimkan notifikasi persetujuan melalui email dalam 1-2 hari kerja.</p>
        <div class="status-pill">Menunggu Verifikasi Admin</div>
        <a href="index.php" class="btn-return">Kembali ke Beranda</a>
    </div>
</div>
<?php endif; ?>

</body>
</html>
