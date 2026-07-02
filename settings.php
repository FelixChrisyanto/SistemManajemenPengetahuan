<?php
require_once 'includes/db.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = '';
$messageType = '';

// Auto-Migration: Menambah kolom last_login jika belum ada
try {
    $pdo->exec("ALTER TABLE users ADD COLUMN last_login DATETIME");
} catch (Exception $e) {}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_password'])) {
        $old_password = $_POST['old_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];

        // Ambil data user saat ini untuk verifikasi password lama
        $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $current_user = $stmt->fetch();

        if (!password_verify($old_password, $current_user['password'])) {
            $message = "Password lama yang Anda masukkan salah!";
            $messageType = "danger";
        } elseif (strlen($new_password) < 8) {
            $message = "Password baru minimal 8 karakter!";
            $messageType = "danger";
        } elseif ($new_password !== $confirm_password) {
            $message = "Konfirmasi password baru tidak cocok!";
            $messageType = "danger";
        } else {
            $hash = password_hash($new_password, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$hash, $user_id]);
            $message = "Password berhasil diperbarui secara aman!";
            $messageType = "success";
        }
    }
}

// Ambil data user untuk body data attributes
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan Keamanan | KMS Guru Platform</title>
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@700&display=swap" rel="stylesheet">
    <!-- Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
    <link rel="stylesheet" href="css/style.css?v=1.0">
    <style>
        .settings-grid {
            display: grid;
            grid-template-columns: 1.5fr 1fr;
            gap: 2rem;
            max-width: 1000px;
            margin: 0 auto;
        }
        .security-card {
            background: white;
            padding: 2.5rem;
            border-radius: var(--radius-lg);
            border: 1px solid var(--border-light);
            box-shadow: var(--shadow-soft);
        }
        .activity-card {
            background: white;
            padding: 2rem;
            border-radius: var(--radius-lg);
            border: 1px solid var(--border-light);
            box-shadow: var(--shadow-soft);
            height: fit-content;
        }
        .activity-item {
            display: flex;
            gap: 1rem;
            padding: 1.25rem 0;
            border-bottom: 1px solid var(--border-light);
        }
        .activity-item:last-child { border-bottom: none; }
        .activity-icon {
            width: 40px;
            height: 40px;
            background: var(--bg-main);
            color: var(--primary);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .activity-info .label {
            font-size: 0.75rem;
            color: var(--text-light);
            font-weight: 700;
            text-transform: uppercase;
            margin-bottom: 2px;
        }
        .activity-info .value {
            font-size: 0.9rem;
            font-weight: 600;
            color: var(--text-main);
        }
        .input-container {
            position: relative;
            display: flex;
            align-items: center;
        }
        .input-icon {
            position: absolute;
            left: 1.25rem;
            color: var(--text-light);
            pointer-events: none;
            z-index: 10;
        }
        .security-card .form-control {
            padding-left: 3.25rem !important;
        }
        @media (max-width: 992px) {
            .settings-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body data-user-name="<?php echo htmlspecialchars($user['name']); ?>" 
      data-user-role="<?php echo ucfirst($user['role'] === 'principal' ? 'Kepala Sekolah' : ($user['role'] === 'admin' ? 'Administrator' : 'Guru')); ?>" 
      data-user-role-slug="<?php echo $user['role']; ?>" 
      data-user-avatar="<?php echo $user['avatar'] ?? 'default-avatar.png'; ?>">
    <div class="dashboard-container">
        <aside class="sidebar"></aside>
        <main class="main-content">
            <header class="navbar"></header>
            <div class="content-area">
                <div class="welcome-header">
                    <h2>Pengaturan Keamanan</h2>
                    <p class="text-muted">Kelola keamanan akun dan kata sandi Anda.</p>
                </div>

                <?php if ($message): ?>
                    <div style="background: <?php echo $messageType === 'success' ? '#f0fdf4' : '#fef2f2'; ?>; color: <?php echo $messageType === 'success' ? '#16a34a' : '#b91c1c'; ?>; padding: 1rem; border-radius: 8px; margin-bottom: 2rem; border: 1px solid <?php echo $messageType === 'success' ? '#dcfce7' : '#fee2e2'; ?>; text-align: center; max-width: 600px; margin: 0 auto 2rem;">
                        <?php echo $message; ?>
                    </div>
                <?php endif; ?>

                 <div class="settings-grid">
                    <!-- Form Section -->
                    <div class="security-card">
                        <h3 style="margin-bottom: 2rem; display: flex; align-items: center; gap: 0.75rem; font-family: 'Outfit', sans-serif;">
                            <i data-lucide="shield-lock" size="24" style="color: var(--primary);"></i> Ubah Password Akun
                        </h3>
                        
                        <form action="settings.php" method="POST">
                            <div class="form-group">
                                <label class="form-label">Password Saat Ini</label>
                                <div class="input-container">
                                    <i data-lucide="key-round" class="input-icon"></i>
                                    <input type="password" name="old_password" class="form-control" placeholder="Masukkan password lama" required>
                                </div>
                            </div>
                            
                            <hr style="margin: 2rem 0; border: none; border-top: 1px dashed var(--border);">

                            <div class="form-group">
                                <label class="form-label">Password Baru</label>
                                <div class="input-container">
                                    <i data-lucide="lock" class="input-icon"></i>
                                    <input type="password" name="new_password" class="form-control" placeholder="Minimal 8 karakter" required>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Konfirmasi Password Baru</label>
                                <div class="input-container">
                                    <i data-lucide="shield-check" class="input-icon"></i>
                                    <input type="password" name="confirm_password" class="form-control" placeholder="Ulangi password baru" required>
                                </div>
                            </div>

                            <div style="margin-top: 2.5rem;">
                                <button type="submit" name="update_password" class="btn-primary" style="width: 100%; justify-content: center;">
                                    Perbarui Keamanan
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Activity Section -->
                    <div class="activity-col">
                        <div class="activity-card">
                            <h3 style="margin-bottom: 1.5rem; font-size: 1.1rem;"><i data-lucide="activity" size="20" style="vertical-align: middle; margin-right: 0.5rem; color: var(--primary);"></i> Aktivitas Akun</h3>
                            
                            <div class="activity-item">
                                <div class="activity-icon"><i data-lucide="clock" size="18"></i></div>
                                <div class="activity-info">
                                    <div class="label">Login Terakhir</div>
                                    <div class="value"><?php echo $user['last_login'] ? date('d M Y, H:i', strtotime($user['last_login'])) : 'Data belum tersedia'; ?></div>
                                </div>
                            </div>

                            <div class="activity-item">
                                <div class="activity-icon" style="color: var(--success);"><i data-lucide="user-check" size="18"></i></div>
                                <div class="activity-info">
                                    <div class="label">Tanggal Bergabung</div>
                                    <div class="value"><?php echo date('d F Y', strtotime($user['created_at'])); ?></div>
                                </div>
                            </div>

                            <div class="activity-item" style="background: var(--bg-main); margin-top: 1rem; padding: 1rem; border-radius: 12px; border: 1px solid var(--border-light);">
                               <p style="font-size: 0.8rem; color: var(--text-muted); display: flex; gap: 0.5rem;">
                                   <i data-lucide="info" size="16" style="flex-shrink: 0;"></i>
                                   Ganti password secara berkala untuk menjaga keamanan data Anda di platform KMS Guru.
                               </p>
                            </div>
                        </div>
                    </div>
                 </div>
            </div>
        </main>
    </div>
    <script src="js/components.js"></script>
</body>
</html>
