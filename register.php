<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - PrestasiIn</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<main class="auth-page auth-wave-page">
    <section class="auth-card register modern-auth-card">
        <div class="logo auth-logo">
            <span class="logo-icon" aria-hidden="true"></span>
            PrestasiIn
        </div>

        <h1 class="auth-title">Daftar / Minta Akses Akun</h1>
        <p class="auth-subtitle">Pilih peran dan lengkapi data diri Anda.</p>

        <?php if (isset($_GET['error'])): ?>
            <div class="form-alert">
                <?php
                $messages = [
                    'empty' => 'Semua field wajib diisi.',
                    'email' => 'Format email tidak valid.',
                    'password_length' => 'Password minimal 8 karakter.',
                    'password_match' => 'Konfirmasi password tidak sama.',
                    'email_exists' => 'Email sudah terdaftar.'
                ];
                echo htmlspecialchars($messages[$_GET['error']] ?? 'Terjadi kesalahan. Silakan coba lagi.');
                ?>
            </div>
        <?php endif; ?>

        <div class="step-indicator compact-step">
            <div class="step-dot">1</div>
            <span class="step-text">Informasi Dasar</span>
            <div class="step-line"></div>
            <div class="step-dot muted-step">2</div>
            <span class="step-muted">Detail Profil</span>
        </div>

        <form action="process/register_process.php" method="POST">
            <div class="form-group">
                <label>Pilih Peran</label>
                <div class="role-grid">
                    <label class="role-card active">
                        <input type="radio" name="role" value="student" checked>
                        <span class="role-icon student-icon" aria-hidden="true"></span>
                        <span class="role-copy">
                            <strong>Mahasiswa</strong>
                            <small>Pemilik Prestasi</small>
                        </span>
                        <span class="role-check"></span>
                    </label>

                    <label class="role-card">
                        <input type="radio" name="role" value="lecturer">
                        <span class="role-icon verifier-icon" aria-hidden="true"></span>
                        <span class="role-copy">
                            <strong>Dosen</strong>
                            <small>Verifikator</small>
                        </span>
                        <span class="role-check"></span>
                    </label>
                </div>
            </div>

            <div class="form-row tight-row">
                <div class="form-group">
                    <label>Nama Lengkap</label>
                    <input type="text" name="name" class="form-control" placeholder="Masukkan nama lengkap" required>
                </div>
                <div class="form-group">
                    <label>Email Institusi</label>
                    <input type="email" name="email" class="form-control" placeholder="contoh@kampus.ac.id" required>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" class="form-control" placeholder="Minimal 8 karakter" required>
                </div>
                <div class="form-group">
                    <label>Konfirmasi Password</label>
                    <input type="password" name="confirm_password" class="form-control" placeholder="Ulangi password" required>
                </div>
            </div>

            <button type="submit" class="btn-full">Langkah Berikutnya -></button>
        </form>

        <div class="auth-footer">
            <p>Sudah punya akun? <a href="login.php">Masuk</a></p>
            <a href="index.php">Beranda</a>
        </div>
    </section>
</main>

<script>
document.querySelectorAll('.role-card').forEach(function(card) {
    card.addEventListener('click', function() {
        document.querySelectorAll('.role-card').forEach(function(item) {
            item.classList.remove('active');
        });
        card.classList.add('active');
    });
});
</script>
</body>
</html>
