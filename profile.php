<?php
require_once 'includes/db.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Fetch some stats for the profile
$stmt = $pdo->prepare("SELECT COUNT(*) FROM materials WHERE user_id = ?");
$stmt->execute([$user_id]);
$uploaded_count = $stmt->fetchColumn();

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya | KMS Guru Platform</title>
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@700&display=swap" rel="stylesheet">
    <!-- Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
    <link rel="stylesheet" href="css/style.css?v=1.0">
    <style>
        .profile-container {
            max-width: 900px;
            margin: 0 auto;
        }
        .profile-header-card {
            background: white;
            border-radius: var(--radius-lg);
            overflow: hidden;
            border: 1px solid var(--border-light);
            box-shadow: var(--shadow-soft);
            margin-bottom: 2rem;
        }
        .profile-banner {
            height: 160px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            position: relative;
        }
        .profile-header-content {
            padding: 0 3rem 2.5rem;
            margin-top: -60px;
            display: flex;
            align-items: flex-end;
            gap: 2rem;
            position: relative;
        }
        .profile-avatar-wrapper {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            background: white;
            padding: 5px;
            box-shadow: var(--shadow-md);
        }
        .profile-avatar-large {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            background: var(--primary-light);
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            font-size: 3.5rem;
            font-weight: 800;
            color: var(--primary);
            border: 2px solid var(--border-light);
        }
        .profile-main-info {
            flex: 1;
            padding-bottom: 0.5rem;
        }
        .profile-main-info h2 {
            font-size: 1.85rem;
            margin-bottom: 0.35rem;
        }
        .subject-tag {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.4rem 1rem;
            background: #f1f5f9;
            color: var(--text-muted);
            border-radius: 50px;
            font-size: 0.85rem;
            font-weight: 600;
            margin-bottom: 1rem;
        }
        
        .profile-grid {
            display: grid;
            grid-template-columns: 1.5fr 1fr;
            gap: 2rem;
        }
        .info-section {
            background: white;
            padding: 2rem;
            border-radius: var(--radius-md);
            border: 1px solid var(--border-light);
            box-shadow: var(--shadow-soft);
            margin-bottom: 2rem;
        }
        .section-h {
            font-size: 1.1rem;
            font-weight: 700;
            margin-bottom: 1.25rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            color: var(--text-main);
        }
        .info-item {
            display: flex;
            gap: 1rem;
            margin-bottom: 1.25rem;
        }
        .info-item:last-child { margin-bottom: 0; }
        .info-icon {
            width: 36px;
            height: 36px;
            background: var(--bg-main);
            color: var(--primary);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .info-text .label {
            font-size: 0.75rem;
            color: var(--text-light);
            text-transform: uppercase;
            font-weight: 700;
            margin-bottom: 2px;
        }
        .info-text .value {
            font-size: 0.95rem;
            font-weight: 500;
            color: var(--text-main);
        }
        
        @media (max-width: 768px) {
            .profile-header-content { flex-direction: column; align-items: center; text-align: center; }
            .profile-grid { grid-template-columns: 1fr; }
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
                    <h2>Profil Pengguna</h2>
                    <p class="text-muted">Kelola informasi publik dan pantau pencapaian Anda.</p>
                </div>

                <div class="profile-container">
                    <!-- Header Card -->
                    <div class="profile-header-card">
                        <div class="profile-banner"></div>
                        <div class="profile-header-content">
                            <div class="profile-avatar-wrapper">
                                <div class="profile-avatar-large">
                                    <?php if ($user['avatar'] && $user['avatar'] !== 'default-avatar.png'): ?>
                                        <img src="uploads/avatars/<?php echo $user['avatar']; ?>" style="width: 100%; height: 100%; object-fit: cover;">
                                    <?php else: ?>
                                        <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="profile-main-info">
                                <h2><?php echo htmlspecialchars($user['name']); ?></h2>
                                <?php if ($user['subject']): ?>
                                    <div class="subject-tag">
                                        <i data-lucide="book-open" size="16"></i>
                                        <?php echo htmlspecialchars($user['subject']); ?>
                                    </div>
                                <?php endif; ?>
                                <div style="display: flex; gap: 0.75rem;">
                                    <span class="badge badge-<?php echo $user['role']; ?>">
                                        <?php echo strtoupper($user['role'] === 'principal' ? 'Kepala Sekolah' : $user['role']); ?>
                                    </span>
                                </div>
                            </div>
                            <div style="padding-bottom: 0.5rem;">
                                <a href="edit-profile.php" class="btn-primary" style="padding: 0.65rem 1.25rem; font-size: 0.9rem;">
                                    <i data-lucide="edit-3" size="18"></i>
                                    Edit Profil
                                </a>
                            </div>
                        </div>
                    </div>

                    <div class="profile-grid">
                        <!-- Left Column: Bio & Achievements -->
                        <div class="left-col">
                            <div class="info-section">
                                <h3 class="section-h"><i data-lucide="user" size="20"></i> Tentang Saya</h3>
                                <p style="color: var(--text-muted); line-height: 1.7;">
                                    <?php echo !empty($user['bio']) ? nl2br(htmlspecialchars($user['bio'])) : 'Belum ada deskripsi diri. Ceritakan singkat tentang pengalaman mengajar Anda di halaman Edit Profil.'; ?>
                                </p>
                            </div>

                            <div class="info-section">
                                <h3 class="section-h"><i data-lucide="award" size="20"></i> Statistik Pengajar</h3>
                                <div class="stats-grid" style="margin-bottom: 0; grid-template-columns: 1fr 1fr;">
                                    <div class="stat-card" style="padding: 1.5rem; gap: 1rem;">
                                        <div class="stat-icon" style="width: 44px; height: 44px; font-size: 1.1rem;"><i data-lucide="file-text"></i></div>
                                        <div class="stat-details">
                                            <h4>Materi</h4>
                                            <div class="value" style="font-size: 1.5rem;"><?php echo $uploaded_count; ?></div>
                                        </div>
                                    </div>
                                    <div class="stat-card" style="padding: 1.5rem; gap: 1rem;">
                                        <div class="stat-icon" style="width: 44px; height: 44px; font-size: 1.1rem; background: #fff7ed; color: #ea580c;"><i data-lucide="history"></i></div>
                                        <div class="stat-details">
                                            <h4>Bergabung</h4>
                                            <div class="value" style="font-size: 1.25rem;"><?php echo date('M Y', strtotime($user['created_at'])); ?></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Right Column: Contacts & Details -->
                        <div class="right-col">
                            <div class="info-section">
                                <h3 class="section-h"><i data-lucide="at-sign" size="20"></i> Informasi Kontak</h3>
                                
                                <div class="info-item">
                                    <div class="info-icon"><i data-lucide="mail" size="18"></i></div>
                                    <div class="info-text">
                                        <div class="label">Email Resmi</div>
                                        <div class="value"><?php echo htmlspecialchars($user['email']); ?></div>
                                    </div>
                                </div>

                                <div class="info-item">
                                    <div class="info-icon"><i data-lucide="phone" size="18"></i></div>
                                    <div class="info-text">
                                        <div class="label">No. Telepon</div>
                                        <div class="value"><?php echo !empty($user['phone']) ? htmlspecialchars($user['phone']) : '-'; ?></div>
                                    </div>
                                </div>
                            </div>

                            <div class="info-section">
                                <h3 class="section-h"><i data-lucide="map-pin" size="20"></i> Lokasi</h3>
                                <div class="info-item">
                                    <div class="info-icon"><i data-lucide="home" size="18"></i></div>
                                    <div class="info-text">
                                        <div class="label">Alamat Lengkap</div>
                                        <div class="value"><?php echo !empty($user['address']) ? nl2br(htmlspecialchars($user['address'])) : '-'; ?></div>
                                    </div>
                                </div>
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
