<?php
require_once 'includes/db.php';
session_start();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['user_avatar'] = $user['avatar'];

        // Redirect based on role
        if ($user['role'] === 'admin') {
            header("Location: dashboard-admin.php");
        } elseif ($user['role'] === 'principal') {
            header("Location: dashboard-principal.php");
        } else {
            header("Location: dashboard-teacher.php");
        }
        exit();
    } else {
        $error = 'Email atau password salah!';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | KMS Guru Platform</title>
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
        <div class="auth-card" style="box-shadow: 0 10px 25px -5px rgba(0,0,0,0.1), 0 8px 10px -6px rgba(0,0,0,0.05); border: 1px solid var(--border-light);">
            <header class="auth-header" style="text-align: center; margin-bottom: 2.5rem;">
                <div class="auth-logo" style="margin: 0 auto 1.5rem; width: 64px; height: 64px; background: linear-gradient(135deg, var(--primary), var(--secondary)); color: white; border-radius: 18px; display: flex; align-items: center; justify-content: center; font-size: 2rem; box-shadow: 0 8px 16px rgba(79, 70, 229, 0.25);">
                    <i data-lucide="graduation-cap"></i>
                </div>
                <h1 class="auth-title" style="font-size: 1.75rem; font-weight: 800; margin-bottom: 0.5rem; font-family: 'Outfit', sans-serif;">KMS Guru Platform</h1>
                <p class="auth-subtitle" style="color: var(--text-muted); font-size: 0.95rem; font-weight: 500;">Knowledge Sharing for teacher Professional Excellence</p>
            </header>

            <?php if ($error): ?>
                <div style="background: #fef2f2; color: #b91c1c; padding: 0.75rem; border-radius: 8px; margin-bottom: 1.5rem; font-size: 0.9rem; text-align: center; border: 1px solid #fee2e2;">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <form action="index.php" method="POST">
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
                        <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                    </div>
                </div>

                <div class="form-utils">
                    <label class="checkbox-group">
                        <input type="checkbox"> Ingat Saya
                    </label>
                    <a href="#" class="forgot-password">Lupa Password?</a>
                </div>

                <button type="submit" class="btn-primary" style="width: 100%; justify-content: center; padding: 0.9rem; font-size: 1.05rem; margin-top: 1rem;">
                    <span>Masuk ke Sistem</span>
                    <i data-lucide="arrow-right" size="20"></i>
                </button>
            </form>

            <div class="auth-footer" style="margin-top: 2rem; text-align: center; font-size: 0.9rem;">
                <p style="color: var(--text-muted);">Belum memiliki akun? <a href="register.php" style="color: var(--primary); font-weight: 600;">Daftar Sekarang</a></p>
            </div>
        </div>
    </div>

    <script>
        // Initialize Lucide icons
        lucide.createIcons();
    </script>
</body>
</html>
