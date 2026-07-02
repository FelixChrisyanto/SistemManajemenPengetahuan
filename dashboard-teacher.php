<?php
require_once 'includes/db.php';
session_start();

// Redirect if not logged in or not a teacher/admin
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['teacher', 'admin'])) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// 1. Fetch Stats
// Total Materials
$stmt = $pdo->prepare("SELECT COUNT(*) FROM materials WHERE user_id = ?");
$stmt->execute([$user_id]);
$total_materials = $stmt->fetchColumn();

// Total Views
$stmt = $pdo->prepare("SELECT SUM(views) FROM materials WHERE user_id = ?");
$stmt->execute([$user_id]);
$total_views = $stmt->fetchColumn() ?: 0;

// Total Discussions (Threads created by user)
$stmt = $pdo->prepare("SELECT COUNT(*) FROM forum_threads WHERE user_id = ?");
$stmt->execute([$user_id]);
$total_discussions = $stmt->fetchColumn();

// 2. Fetch Recent Materials
$stmt = $pdo->prepare("SELECT m.*, c.name as category_name FROM materials m 
                       JOIN categories c ON m.category_id = c.id 
                       WHERE m.user_id = ? ORDER BY m.created_at DESC");
$stmt->execute([$user_id]);
$recent_materials = $stmt->fetchAll();

// 3. Fetch Recent Discussions (All threads for context)
$stmt = $pdo->query("SELECT t.*, u.name as author_name, (SELECT COUNT(*) FROM forum_replies r WHERE r.thread_id = t.id) as reply_count 
                     FROM forum_threads t 
                     JOIN users u ON t.user_id = u.id 
                     ORDER BY t.created_at DESC LIMIT 2");
$recent_threads = $stmt->fetchAll();

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Guru | KMS Guru Platform</title>
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@700&display=swap" rel="stylesheet">
    <!-- Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
    <link rel="stylesheet" href="css/style.css?v=2.2">
</head>
<body data-user-name="<?php echo htmlspecialchars($_SESSION['user_name']); ?>" 
      data-user-role="<?php echo ucfirst($_SESSION['user_role'] === 'principal' ? 'Kepala Sekolah' : ($_SESSION['user_role'] === 'admin' ? 'Administrator' : 'Guru')); ?>" 
      data-user-role-slug="<?php echo $_SESSION['user_role']; ?>"
      data-user-avatar="<?php echo $_SESSION['user_avatar'] ?? 'default-avatar.png'; ?>">
    <div class="dashboard-container">
        <!-- Sidebar and Navbar will be injected by js/components.js -->
        <aside class="sidebar"></aside>

        <main class="main-content">
            <header class="navbar"></header>

            <div class="content-area">
                <!-- Welcome Section -->
                <div class="welcome-header">
                    <h2>Dashboard Guru</h2>
                    <p class="text-muted">Selamat datang kembali, <?php echo explode(' ', $_SESSION['user_name'])[0]; ?>! Pantau perkembangan materi dan diskusi Anda hari ini.</p>
                </div>

                <!-- Stats Grid -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i data-lucide="file-text"></i>
                        </div>
                        <div class="stat-details">
                            <h4>Materi Diunggah</h4>
                            <div class="value"><?php echo $total_materials; ?></div>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i data-lucide="eye"></i>
                        </div>
                        <div class="stat-details">
                            <h4>Total Dilihat</h4>
                            <div class="value"><?php echo number_format($total_views); ?></div>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i data-lucide="message-circle"></i>
                        </div>
                        <div class="stat-details">
                            <h4>Diskusi Anda</h4>
                            <div class="value"><?php echo $total_discussions; ?></div>
                        </div>
                    </div>
                </div>

                <!-- Recent Materials -->
                <section class="dashboard-section" style="background: white; padding: 2.5rem; border-radius: var(--radius-lg); border: 1px solid var(--border-light); box-shadow: var(--shadow-soft); margin-bottom: 2.5rem;">
                    <div class="section-title" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                        <h3 style="margin-bottom: 0;">Materi Terbaru Anda</h3>
                        <a href="repository.php" class="btn-ghost">Lihat Semua</a>
                    </div>
                    <div class="materials-grid">
                        <?php foreach ($recent_materials as $material): ?>
                        <div class="material-card">
                            <div class="material-thumb">
                                <!-- Status Badge -->
                                <div style="position: absolute; top: 1rem; right: 1rem; z-index: 10;">
                                    <?php if ($material['status'] === 'pending'): ?>
                                        <span class="badge badge-warning">Pending</span>
                                    <?php elseif ($material['status'] === 'approved'): ?>
                                        <span class="badge badge-success">Approved</span>
                                    <?php elseif ($material['status'] === 'rejected'): ?>
                                        <span class="badge badge-danger">Rejected</span>
                                    <?php endif; ?>
                                </div>
                                
                                <?php 
                                    $ext = strtolower(pathinfo($material['file_path'], PATHINFO_EXTENSION) ?: 'doc');
                                    $icon = 'file-text';
                                    if($ext === 'mp4') $icon = 'video';
                                    if(in_array($ext, ['pptx', 'ppt'])) $icon = 'presentation';
                                ?>
                                <i data-lucide="<?php echo $icon; ?>" size="48" stroke-width="1.5"></i>
                            </div>

                            <div class="material-content">
                                <span class="material-badge"><?php echo strtoupper($ext); ?></span>
                                <div class="material-title"><?php echo htmlspecialchars($material['title']); ?></div>
                                
                                <div class="material-meta">
                                    <span><i data-lucide="calendar" size="16"></i> <?php echo date('d M Y', strtotime($material['created_at'])); ?></span>
                                    <span><i data-lucide="eye" size="16"></i> <?php echo number_format($material['views']); ?></span>
                                </div>
                                
                                <?php if ($material['status'] === 'rejected'): ?>
                                    <div style="margin-top: 1.25rem;">
                                        <button onclick="openRevisionModal(<?php echo htmlspecialchars(json_encode($material)); ?>)" class="btn-primary" style="width: 100%; font-size: 0.85rem; padding: 0.6rem; justify-content: center; background: white; color: #ef4444; border: 1.5px solid #fecaca;">
                                            <i data-lucide="message-square" size="16"></i> Lihat Revisi & Edit
                                        </button>
                                    </div>
                                <?php elseif ($material['status'] === 'approved'): ?>
                                    <a href="material-detail.php?id=<?php echo $material['id']; ?>" class="btn-ghost" style="margin-top: 1.25rem; font-size: 0.8rem; padding: 0.5rem; justify-content: center; display: flex; align-items: center; gap: 4px;">
                                        <i data-lucide="external-link" size="14"></i> Lihat Detail
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php if (empty($recent_materials)): ?>
                            <p class="text-muted">Belum ada materi yang diunggah.</p>
                        <?php endif; ?>
                    </div>
                </section>

                <!-- Recent Discussions -->
                <section class="dashboard-section" style="background: white; padding: 2.5rem; border-radius: var(--radius-lg); border: 1px solid var(--border-light); box-shadow: var(--shadow-soft);">
                    <div class="section-title" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                        <h3 style="margin-bottom: 0;">Diskusi Terbaru</h3>
                        <a href="forum.php" class="btn-ghost">Buka Forum</a>
                    </div>
                    <div class="discussion-list">
                        <?php foreach ($recent_threads as $thread): ?>
                        <a href="forum-detail.php?id=<?php echo $thread['id']; ?>" class="discussion-item" style="display: flex; align-items: center; gap: 1.5rem; padding: 1.25rem; border: 1px solid var(--border-light); border-radius: var(--radius-md); margin-bottom: 1rem; text-decoration: none; color: inherit; transition: var(--transition);">
                            <div class="stat-icon" style="width: 48px; height: 48px; min-width: 48px; background: var(--primary-light); color: var(--primary);">
                                <i data-lucide="message-square"></i>
                            </div>
                            <div class="discussion-info" style="flex: 1;">
                                <div class="discussion-subject" style="font-weight: 600; font-size: 1.05rem; margin-bottom: 0.25rem; color: var(--text-main);"><?php echo htmlspecialchars($thread['title']); ?></div>
                                <div class="discussion-meta" style="font-size: 0.85rem; color: var(--text-muted);">Ditanyakan oleh <?php echo htmlspecialchars($thread['author_name']); ?> • <?php echo $thread['reply_count']; ?> Balasan • <?php echo date('d M Y', strtotime($thread['created_at'])); ?></div>
                            </div>
                            <i data-lucide="chevron-right" class="text-muted"></i>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </section>
            </div>
        </main>
    </div>

    <!-- Revision Modal -->
    <div id="revisionModal" class="modal-overlay" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
        <div class="auth-card" style="width: 100%; max-width: 500px; margin: 2rem; position: relative; animation: slideUp 0.3s ease-out;">
            <button onclick="closeRevisionModal()" style="position: absolute; top: 1.5rem; right: 1.5rem; border: none; background: none; cursor: pointer; color: var(--text-muted);">
                <i data-lucide="x"></i>
            </button>
            <h3 style="margin-bottom: 1rem; color: #b91c1c; font-family: 'Outfit', sans-serif;">Detail Revisi Materi</h3>
            <p class="text-muted" style="font-size: 0.9rem; margin-bottom: 1.5rem;">Admin memberikan catatan berikut untuk perbaikan materi Anda.</p>
            
            <div id="rejectionFeedback" class="feedback-box" style="margin-bottom: 2rem; border-left: 4px solid #ef4444;">
                <!-- Feedback will be injected here -->
            </div>

            <div style="display: flex; gap: 1rem;">
                <a id="editBtn" href="#" class="btn-primary" style="flex: 1; justify-content: center; background: #ef4444;">
                    <i data-lucide="edit-3" size="18"></i> Perbaiki & Kirim Ulang
                </a>
                <button onclick="closeRevisionModal()" class="btn-ghost" style="border-color: var(--border);">Tutup</button>
            </div>
        </div>
    </div>

    <style>
        @keyframes slideUp {
            from { transform: translateY(20px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        .modal-overlay { display: flex !important; }
        .modal-overlay[style*="display: none"] { display: none !important; }
    </style>

    <script>
        function openRevisionModal(material) {
            const feedbackArea = document.getElementById('rejectionFeedback');
            feedbackArea.innerHTML = `<strong>Pesan dari Admin:</strong> ${material.admin_feedback || 'Tidak ada catatan spesifik.'}`;
            document.getElementById('editBtn').href = `upload.php?id=${material.id}`;
            document.getElementById('revisionModal').style.display = 'flex';
        }
        function closeRevisionModal() {
            document.getElementById('revisionModal').style.display = 'none';
        }
        window.onclick = function(event) {
            const modal = document.getElementById('revisionModal');
            if (event.target == modal) closeRevisionModal();
        }
    </script>

    <!-- Shared Components Logic -->
    <script src="js/components.js?v=2.2"></script>
</body>
</html>
