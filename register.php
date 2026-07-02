<?php
require_once 'includes/db.php';
session_start();

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Validation
    if ($password !== $confirm_password) {
        $error = 'Konfirmasi password tidak cocok!';
    } elseif (strlen($password) < 8) {
        $error = 'Password minimal 8 karakter!';
    } else {
        // Check if email exists
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetchColumn() > 0) {
            $error = 'Email sudah terdaftar!';
        } else {
            // Success - Insert User
            $hashed_password = password_hash($password, PASSWORD_BCRYPT);
            try {
                $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'teacher')");
                $stmt->execute([$name, $email, $hashed_password]);
                $success = 'Pendaftaran berhasil! Silakan login.';
            } catch (Exception $e) {
                $error = 'Gagal mendaftar: ' . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun | KMS Guru Platform</title>
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@700&display=swap" rel="stylesheet">
    <!-- Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="auth-wrapper">
        <div class="auth-card" style="box-shadow: 0 10px 25px -5px rgba(0,0,0,0.1), 0 8px 10px -6px rgba(0,0,0,0.05); border: 1px solid var(--border-light); width: 100%; max-width: 450px;">
            <header class="auth-header" style="text-align: center; margin-bottom: 2rem;">
                <div class="auth-logo" style="margin: 0 auto 1.25rem; width: 56px; height: 56px; background: linear-gradient(135deg, var(--primary), var(--secondary)); color: white; border-radius: 16px; display: flex; align-items: center; justify-content: center; font-size: 1.75rem;">
                    <i data-lucide="user-plus"></i>
                </div>
                <h1 class="auth-title" style="font-size: 1.5rem; font-weight: 800; margin-bottom: 0.25rem; font-family: 'Outfit', sans-serif;">Daftar Akun Baru</h1>
                <p class="auth-subtitle" style="color: var(--text-muted); font-size: 0.9rem;">Bergabunglah dengan komunitas profesional guru.</p>
            </header>

            <?php if ($error): ?>
                <div style="background: #fef2f2; color: #b91c1c; padding: 0.75rem; border-radius: 8px; margin-bottom: 1.5rem; font-size: 0.85rem; text-align: center; border: 1px solid #fee2e2;">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div style="background: #f0fdf4; color: #166534; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem; font-size: 0.85rem; text-align: center; border: 1px solid #dcfce7;">
                    <?php echo $success; ?>
                    <div style="margin-top: 0.5rem;"><a href="index.php" style="color: #15803d; font-weight: 700; text-decoration: underline;">Ke Halaman Login</a></div>
                </div>
            <?php endif; ?>

            <?php if (!$success): ?>
            <form action="register.php" method="POST">
                <div class="form-group">
                    <label class="form-label">Nama Lengkap & Gelar</label>
                    <div class="input-container">
                        <i data-lucide="user" class="input-icon"></i>
                        <input type="text" name="name" class="form-control" placeholder="Contoh: Budi Santoso, S.Pd." value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Email Institusi</label>
                    <div class="input-container">
                        <i data-lucide="mail" class="input-icon"></i>
                        <input type="email" name="email" class="form-control" placeholder="nama@sekolah.id" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Password</label>
                    <div class="input-container">
                        <i data-lucide="lock" class="input-icon"></i>
                        <input type="password" name="password" class="form-control" placeholder="Minimal 8 karakter" required>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Konfirmasi Password</label>
                    <div class="input-container">
                        <i data-lucide="shield-check" class="input-icon"></i>
                        <input type="password" name="confirm_password" class="form-control" placeholder="Ulangi password" required>
                    </div>
                </div>

                <button type="submit" class="btn-primary" style="width: 100%; justify-content: center; padding: 0.9rem; font-size: 1.05rem; margin-top: 1rem;">
                    <span>Daftar Akun</span>
                </button>
            </form>
            <?php endif; ?>

            <div class="auth-footer" style="margin-top: 2rem; text-align: center; font-size: 0.9rem;">
                <p style="color: var(--text-muted);">Sudah punya akun? <a href="index.php" style="color: var(--primary); font-weight: 600;">Masuk Sekarang</a></p>
            </div>
        </div>
    </div>

    <script>
        lucide.createIcons();
    </script>
</body>
</html>
