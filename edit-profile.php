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

// Auto-Migration: Menambah kolom profil jika belum ada
try {
    $pdo->exec("ALTER TABLE users ADD COLUMN phone VARCHAR(20)");
    $pdo->exec("ALTER TABLE users ADD COLUMN address TEXT");
    $pdo->exec("ALTER TABLE users ADD COLUMN bio TEXT");
    $pdo->exec("ALTER TABLE users ADD COLUMN subject VARCHAR(100)");
    $pdo->exec("ALTER TABLE users ADD COLUMN avatar VARCHAR(255) DEFAULT 'default-avatar.png'");
} catch (Exception $e) {}

// Ambil data profil terbaru
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $name = $_POST['name'];
        $email = $_POST['email'];
        $phone = $_POST['phone'];
        $address = $_POST['address'];
        $subject = $_POST['subject'];
        $bio = $_POST['bio'];
        
        $avatar_name = $user['avatar'];

        // Handle Avatar Upload
        if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
            $fileTmpPath = $_FILES['avatar']['tmp_name'];
            $fileName = $_FILES['avatar']['name'];
            $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];

            if (in_array($fileExtension, $allowedExtensions)) {
                $newFileName = 'avatar_' . $user_id . '_' . time() . '.' . $fileExtension;
                $uploadPath = './uploads/avatars/' . $newFileName;

                if (move_uploaded_file($fileTmpPath, $uploadPath)) {
                    $avatar_name = $newFileName;
                    $_SESSION['user_avatar'] = $newFileName;
                }
            }
        }

        try {
            $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, phone = ?, address = ?, subject = ?, bio = ?, avatar = ? WHERE id = ?");
            $stmt->execute([$name, $email, $phone, $address, $subject, $bio, $avatar_name, $user_id]);
            
            // Update session
            $_SESSION['user_name'] = $name;
            
            $message = "Profil berhasil diperbarui secara lengkap!";
            $messageType = "success";
            
            // Refresh data user
            $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch();
        } catch (Exception $e) {
            $message = "Gagal memperbarui profil: " . $e->getMessage();
            $messageType = "danger";
        }
    }
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profil | KMS Guru Platform</title>
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@700&display=swap" rel="stylesheet">
    <!-- Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
    <link rel="stylesheet" href="css/style.css?v=1.0">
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
                <div style="margin-bottom: 2rem;">
                    <a href="profile.php" style="display: flex; align-items: center; gap: 0.5rem; color: var(--text-muted); text-decoration: none; font-size: 0.9rem; margin-bottom: 1rem;">
                        <i data-lucide="arrow-left" size="16"></i> Kembali ke Profil
                    </a>
                    <h2 style="font-family: 'Outfit', sans-serif;">Edit Profil Saya</h2>
                    <p class="text-muted">Perbarui informasi identitas diri Anda di platform.</p>
                </div>

                <?php if ($message): ?>
                    <div style="background: <?php echo $messageType === 'success' ? '#f0fdf4' : '#fef2f2'; ?>; color: <?php echo $messageType === 'success' ? '#16a34a' : '#b91c1c'; ?>; padding: 1rem; border-radius: 8px; margin-bottom: 2rem; border: 1px solid <?php echo $messageType === 'success' ? '#dcfce7' : '#fee2e2'; ?>; text-align: center; max-width: 600px;">
                        <?php echo $message; ?>
                    </div>
                <?php endif; ?>

                <div class="auth-card" style="max-width: 800px; margin: 0 auto; box-shadow: var(--shadow-soft); border: 1.5px solid var(--border);">
                    <form action="edit-profile.php" method="POST" enctype="multipart/form-data">
                        <!-- Avatar Section -->
                        <div style="display: flex; flex-direction: column; align-items: center; margin-bottom: 2.5rem; padding-bottom: 2rem; border-bottom: 1px solid var(--border-light);">
                            <div style="position: relative; margin-bottom: 1rem;">
                                <div id="avatarPreview" style="width: 120px; height: 120px; border-radius: 50%; border: 3px solid var(--primary-light); background: #eee; overflow: hidden; display: flex; align-items: center; justify-content: center; position: relative;">
                                    <?php if ($user['avatar'] && $user['avatar'] !== 'default-avatar.png'): ?>
                                        <img src="uploads/avatars/<?php echo $user['avatar']; ?>" style="width: 100%; height: 100%; object-fit: cover;">
                                    <?php else: ?>
                                        <div style="font-size: 2.5rem; font-weight: 700; color: var(--primary);">
                                            <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <label for="avatarInput" style="position: absolute; bottom: 0; right: 0; background: var(--primary); color: white; width: 32px; height: 32px; border-radius: 50%; display: flex; align-items: center; justify-content: center; cursor: pointer; border: 2px solid white; box-shadow: var(--shadow-soft);">
                                    <i data-lucide="camera" size="14"></i>
                                </label>
                                <input type="file" name="avatar" id="avatarInput" hidden accept="image/*" onchange="previewImage(this)">
                            </div>
                            <h4 style="margin-bottom: 0.25rem;">Foto Profil</h4>
                            <p class="text-muted" style="font-size: 0.8rem;">Upload foto JPG, PNG, atau WebP (Maks. 2MB)</p>
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                            <div class="form-group">
                                <label class="form-label">Nama Lengkap & Gelar</label>
                                <input type="text" name="name" class="form-control" style="padding-left: 1rem;" value="<?php echo htmlspecialchars($user['name']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Email Institusi / Pribadi</label>
                                <input type="email" name="email" class="form-control" style="padding-left: 1rem;" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">No. Telepon / WhatsApp</label>
                                <input type="text" name="phone" class="form-control" style="padding-left: 1rem;" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" placeholder="Contoh: 0812xxxxxx">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Mata Pelajaran yang Diampu</label>
                                <input type="text" name="subject" class="form-control" style="padding-left: 1rem;" value="<?php echo htmlspecialchars($user['subject'] ?? ''); ?>" placeholder="Contoh: Matematika / Bahasa Indonesia">
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Alamat Lengkap</label>
                            <textarea name="address" class="form-control" style="padding-left: 1rem; min-height: 80px;" placeholder="Tuliskan alamat lengkap tempat tinggal Anda..."><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Bio / Tentang Saya</label>
                            <textarea name="bio" class="form-control" style="padding-left: 1rem; min-height: 100px;" placeholder="Ceritakan singkat tentang pengalaman mengajar atau visi misi Anda..."><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
                        </div>
                        
                        <div style="margin-top: 2.5rem; padding-top: 1.5rem; border-top: 1px solid var(--border); display: flex; gap: 1rem;">
                            <button type="submit" name="update_profile" class="btn-primary" style="width: auto; padding: 0.75rem 2rem;">Simpan Semua Perubahan</button>
                            <a href="profile.php" class="btn-ghost" style="width: auto; padding: 0.75rem 2rem; text-decoration: none; text-align: center;">Batal</a>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>
    <script src="js/components.js"></script>
    <script>
        function previewImage(input) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const preview = document.getElementById('avatarPreview');
                    preview.innerHTML = `<img src="${e.target.result}" style="width: 100%; height: 100%; object-fit: cover;">`;
                }
                reader.readAsDataURL(input.files[0]);
            }
        }
    </script>
</body>
</html>
