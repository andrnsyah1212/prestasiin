<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Login - PrestasiIn</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div class="auth-page">
    <div class="auth-card">
        <a href="index.php" class="back-btn">Kembali</a>

        <div class="logo auth-logo">
            <span class="logo-icon" aria-hidden="true"></span>
            PrestasiIn
        </div>

        <p class="auth-subtitle">
            Selamat datang kembali! Silakan masukkan email kampus Anda.
        </p>

        <form action="process/login_process.php" method="POST">
            <div class="form-group">
                <label>Email Kampus</label>
                <input type="email" name="email" class="form-control" placeholder="nama@kampus.ac.id" required>
            </div>

            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" class="form-control" placeholder="••••••••" required>
            </div>

            <div class="form-options">
                <label>
                    <input type="checkbox" name="remember">
                    Ingat saya
                </label>
                <a href="#">Lupa Password?</a>
            </div>

            <button type="submit" class="btn-full">Masuk</button>
        </form>

        <div class="auth-footer">
            <p>Belum punya akun?</p>
            <a href="register.php">Permintaan Akun</a>
        </div>
    </div>
</div>

</body>
</html>
