<?php
require_once 'includes/db.php';
session_start();

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$id) {
    header("Location: repository.php");
    exit();
}

// 1. Fetch Material Detail
$stmt = $pdo->prepare("SELECT m.*, u.name as author_name, c.name as category_name 
                       FROM materials m 
                       JOIN users u ON m.user_id = u.id 
                       JOIN categories c ON m.category_id = c.id 
                       WHERE m.id = ?");
$stmt->execute([$id]);
$material = $stmt->fetch();

if (!$material) {
    die("Materi tidak ditemukan.");
}

// 2. Increment Views
$pdo->prepare("UPDATE materials SET views = views + 1 WHERE id = ?")->execute([$id]);

// 3. Handle New Comment
$comment_success = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_comment'])) {
    $content = trim($_POST['comment_content']);
    if (!empty($content)) {
        $stmt = $pdo->prepare("INSERT INTO material_comments (material_id, user_id, content) VALUES (?, ?, ?)");
        $stmt->execute([$id, $_SESSION['user_id'], $content]);
        $comment_success = true;
    }
}

// 4. Handle New Rating
$rating_success = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_rating'])) {
    $rating = (int)$_POST['rating_value'];
    if ($rating >= 1 && $rating <= 5) {
        $stmt = $pdo->prepare("INSERT INTO material_ratings (material_id, user_id, rating) VALUES (?, ?, ?) 
                               ON DUPLICATE KEY UPDATE rating = VALUES(rating)");
        $stmt->execute([$id, $_SESSION['user_id'], $rating]);
        $rating_success = true;
    }
}

// 5. Fetch Real Comments
$stmt = $pdo->prepare("SELECT mc.*, u.name as author_name FROM material_comments mc JOIN users u ON mc.user_id = u.id WHERE mc.material_id = ? ORDER BY mc.created_at DESC");
$stmt->execute([$id]);
$comments = $stmt->fetchAll();

// 6. Calculate Real Rating Average
$stmt = $pdo->prepare("SELECT AVG(rating) as avg_rating, COUNT(*) as total_ratings FROM material_ratings WHERE material_id = ?");
$stmt->execute([$id]);
$rating_stats = $stmt->fetch();
$avg_rating = round($rating_stats['avg_rating'] ?: 0, 1);
$total_ratings = $rating_stats['total_ratings'];

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Materi | KMS Guru Platform</title>
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@700&display=swap" rel="stylesheet">
    <!-- Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
    <link rel="stylesheet" href="css/style.css?v=1.0">
    <style>
        .preview-modal {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.88);
            z-index: 9999;
            align-items: center;
            justify-content: center;
            flex-direction: column;
        }
        .preview-modal.open { display: flex; }
        .preview-modal-header {
            width: 100%;
            max-width: 1200px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 1.5rem;
            color: white;
        }
        .preview-modal-body {
            width: 100%;
            max-width: 1200px;
            flex: 1;
            background: #1e1e2e;
            border-radius: 12px;
            overflow: hidden;
            margin: 0 1.5rem 1.5rem;
        }
        .preview-modal-body iframe,
        .preview-modal-body video,
        .preview-modal-body img {
            width: 100%;
            height: 100%;
            border: none;
            display: block;
        }
        .preview-close-btn {
            background: rgba(255,255,255,0.15);
            border: none;
            color: white;
            padding: 0.5rem 1.25rem;
            border-radius: 8px;
            cursor: pointer;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: background 0.2s;
        }
        .preview-close-btn:hover { background: rgba(255,255,255,0.25); }
    </style>
</head>
<body data-user-name="<?php echo htmlspecialchars($_SESSION['user_name']); ?>" 
      data-user-role="<?php echo ucfirst($_SESSION['user_role'] === 'principal' ? 'Kepala Sekolah' : ($_SESSION['user_role'] === 'admin' ? 'Administrator' : 'Guru')); ?>" 
      data-user-role-slug="<?php echo $_SESSION['user_role']; ?>"
      data-user-avatar="<?php echo $_SESSION['user_avatar'] ?? 'default-avatar.png'; ?>">
    <div class="dashboard-container">
        <aside class="sidebar"></aside>
        <main class="main-content">
            <header class="navbar"></header>
            <div class="content-area">
                <!-- Breadcrumbs -->
                <div style="margin-bottom: 1.5rem; font-size: 0.85rem; color: var(--text-muted);">
                    <a href="repository.php" style="color: var(--text-muted); text-decoration: none;">Repositori</a> / 
                    <a href="repository.php?cat=<?php echo $material['category_id']; ?>" style="color: var(--text-muted); text-decoration: none;"><?php echo htmlspecialchars($material['category_name']); ?></a> /
                    <span style="color: var(--text-main);"><?php echo htmlspecialchars($material['title']); ?></span>
                </div>

                <div class="detail-grid">
                    <!-- Main Content -->
                    <div class="main-detail">
                        <h1 style="font-size: 2rem; margin-bottom: 1.5rem;"><?php echo htmlspecialchars($material['title']); ?></h1>
                        
                        <?php
                            $ext = strtolower(pathinfo($material['file_path'], PATHINFO_EXTENSION) ?: 'doc');
                            $previewUrl = 'preview.php?id=' . $id;
                            $isPreviewable = in_array($ext, ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'webp', 'mp4', 'webm', 'ogg']);
                        ?>

                        <!-- Preview Box -->
                        <div class="preview-box" style="position: relative; background: #0f0f1a; border-radius: var(--radius-lg); overflow: hidden; margin-bottom: 2.5rem; border: 1px solid var(--border);">
                            <?php if (in_array($ext, ['pdf'])): ?>
                                <div style="height: 520px;">
                                    <iframe src="<?php echo $previewUrl; ?>" style="width:100%; height:100%; border:none;"
                                            loading="lazy" title="Preview <?php echo htmlspecialchars($material['title']); ?>"></iframe>
                                </div>

                            <?php elseif (in_array($ext, ['jpg','jpeg','png','gif','webp'])): ?>
                                <div style="min-height: 320px; display:flex; align-items:center; justify-content:center; padding: 1.5rem;">
                                    <img src="<?php echo $previewUrl; ?>" 
                                         alt="<?php echo htmlspecialchars($material['title']); ?>"
                                         style="max-width:100%; max-height: 480px; border-radius: 8px; object-fit: contain; box-shadow: 0 8px 32px rgba(0,0,0,0.4);">
                                </div>

                            <?php elseif (in_array($ext, ['mp4','webm','ogg'])): ?>
                                <div style="background:#000;">
                                    <video controls style="width:100%; max-height: 480px; display:block;" preload="metadata">
                                        <source src="<?php echo $previewUrl; ?>" type="video/<?php echo $ext; ?>">
                                        Browser Anda tidak mendukung pemutaran video.
                                    </video>
                                </div>

                            <?php else:
                                $iconMap = ['pptx'=>'presentation','ppt'=>'presentation','doc'=>'file-text','docx'=>'file-text','xls'=>'table','xlsx'=>'table','zip'=>'archive','rar'=>'archive'];
                                $icon = $iconMap[$ext] ?? 'file';
                            ?>
                                <div style="height: 260px; display:flex; flex-direction:column; align-items:center; justify-content:center; gap:1.25rem; color: rgba(255,255,255,0.7);">
                                    <div style="width: 80px; height: 80px; background: rgba(255,255,255,0.07); border-radius: 20px; display:flex; align-items:center; justify-content:center; color: var(--primary);">
                                        <i data-lucide="<?php echo $icon; ?>" style="width:40px;height:40px;"></i>
                                    </div>
                                    <div style="text-align:center;">
                                        <div style="font-weight:700; font-size:1rem; margin-bottom:0.35rem;"><?php echo strtoupper($ext); ?> — Tidak dapat dipratinjau</div>
                                        <div style="font-size:0.82rem; opacity:0.6;">Format ini belum didukung browser untuk pratinjau langsung.<br>Silakan unduh untuk membuka.</div>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <!-- Preview toolbar -->
                            <div style="display:flex; align-items:center; justify-content:space-between; padding: 0.75rem 1.25rem; background: rgba(0,0,0,0.45); border-top: 1px solid rgba(255,255,255,0.08);">
                                <span style="color:rgba(255,255,255,0.6); font-size:0.82rem; display:flex; align-items:center; gap:0.4rem;">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    Pratinjau langsung
                                </span>
                                <?php if ($isPreviewable): ?>
                                <button onclick="openPreviewModal('<?php echo $previewUrl; ?>', '<?php echo $ext; ?>', '<?php echo addslashes(htmlspecialchars($material['title'])); ?>')"
                                        style="background:rgba(255,255,255,0.1); border:none; color:white; padding:0.4rem 0.9rem; border-radius:6px; cursor:pointer; font-size:0.8rem; display:flex; align-items:center; gap:0.4rem; transition: background 0.2s;"
                                        onmouseover="this.style.background='rgba(255,255,255,0.2)'" onmouseout="this.style.background='rgba(255,255,255,0.1)'">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"/></svg>
                                    Layar Penuh
                                </button>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Description -->
                        <div class="detail-section">
                            <h4>Deskripsi Materi</h4>
                            <p style="color: var(--text-main); line-height: 1.8;">
                                <?php echo nl2br(htmlspecialchars($material['description'])); ?>
                            </p>
                        </div>

                        <!-- Comments section -->
                        <div class="detail-section">
                            <h4>Komentar & Diskusi (<?php echo count($comments); ?>)</h4>
                            
                            <!-- Comment Input -->
                            <div class="comment-input-area">
                                <div class="user-avatar" style="background: var(--primary-light); color: var(--primary); display: flex; align-items: center; justify-content: center; font-weight: 700;">
                                    <?php echo substr($_SESSION['user_name'], 0, 1); ?>
                                </div>
                                <div style="flex: 1;">
                                    <form action="material-detail.php?id=<?php echo $id; ?>" method="POST">
                                        <textarea name="comment_content" class="form-control" style="min-height: 80px; margin-bottom: 1rem;" placeholder="Berikan masukan atau pertanyaan tentang materi ini..." required></textarea>
                                        <button type="submit" name="submit_comment" class="btn-primary" style="width: auto; padding: 0.5rem 1.5rem;">Kirim Komentar</button>
                                    </form>
                                </div>
                            </div>

                            <!-- Comment List -->
                            <div class="comment-list">
                                <?php foreach ($comments as $comment): ?>
                                <div class="comment-item">
                                    <div class="user-avatar" style="background: #f1f5f9; color: var(--text-main); display: flex; align-items: center; justify-content: center; font-weight: 700;">
                                        <?php echo substr($comment['author_name'], 0, 1); ?>
                                    </div>
                                    <div class="comment-content">
                                        <div class="comment-header">
                                            <span class="comment-author"><?php echo htmlspecialchars($comment['author_name']); ?></span>
                                            <span class="comment-date"><?php echo date('d M Y, H:i', strtotime($comment['created_at'])); ?></span>
                                        </div>
                                        <p class="comment-text"><?php echo nl2br(htmlspecialchars($comment['content'])); ?></p>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                                <?php if (empty($comments)): ?>
                                    <p class="text-muted" style="text-align: center; padding: 1rem;">Belum ada komentar. Berikan masukan pertama Anda!</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Sidebar Meta -->
                    <div class="sidebar-meta-content">
                        <!-- Info Card -->
                        <div class="detail-section" style="padding: 1.5rem;">
                            <div class="material-author" style="margin-bottom: 1.5rem;">
                                <div class="author-avatar" style="width: 48px; height: 48px; font-size: 1.25rem;"><?php echo substr($material['author_name'], 0, 1); ?></div>
                                <div>
                                    <div style="font-weight: 700; font-size: 1rem;"><?php echo htmlspecialchars($material['author_name']); ?></div>
                                    <div class="user-role">Penulis Materi</div>
                                </div>
                            </div>

                            <div style="border-top: 1px solid var(--border); padding-top: 1.5rem;">
                                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 0.75rem;">
                                    <span class="text-muted" style="font-size: 0.9rem;">Kategori</span>
                                    <div style="text-align:right;">
                                        <span class="badge badge-info"><?php echo htmlspecialchars($material['category_name']); ?></span>
                                        <?php if (!empty($material['category_note'])): ?>
                                            <div style="font-size:0.75rem; color:var(--text-muted); margin-top:0.25rem;">
                                                <?php echo htmlspecialchars($material['category_note']); ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div style="display: flex; justify-content: space-between; margin-bottom: 0.75rem;">
                                    <span class="text-muted" style="font-size: 0.9rem;">Jenis File</span>
                                    <span style="font-weight: 600; text-transform: uppercase;"><?php echo $ext; ?></span>
                                </div>
                                <div style="display: flex; justify-content: space-between; margin-bottom: 0.75rem;">
                                    <span class="text-muted" style="font-size: 0.9rem;">Dilihat</span>
                                    <span style="font-weight: 600;"><?php echo $material['views']; ?> kali</span>
                                </div>
                                 <div style="display: flex; justify-content: space-between; margin-bottom: 1.5rem;">
                                    <span class="text-muted" style="font-size: 0.9rem;">Unduhan</span>
                                    <span style="font-weight: 600;"><?php echo $material['downloads'] ?? 0; ?> kali</span>
                                </div>
                                <a href="download.php?id=<?php echo $id; ?>" class="btn-primary" style="display: flex; align-items: center; justify-content: center; gap: 0.5rem; width: 100%; text-decoration: none;">
                                    <i data-lucide="download" size="18"></i> Unduh Materi
                                </a>
                            </div>
                        </div>

                        <!-- Rating Card -->
                        <div class="detail-section" style="padding: 1.5rem;">
                            <h4>Penilaian Rekan Guru</h4>
                            <div style="text-align: center; margin-bottom: 1.5rem;">
                                <div style="font-size: 2.5rem; font-weight: 700;"><?php echo $avg_rating; ?></div>
                                <div class="rating-stars" style="justify-content: center; font-size: 1.25rem;">
                                    <?php 
                                        for ($i = 1; $i <= 5; $i++) {
                                            $fill = $i <= round($avg_rating) ? 'currentColor' : 'none';
                                            $opacity = $i <= round($avg_rating) ? '1' : '0.2';
                                            echo "<i data-lucide='star' fill='$fill' style='opacity: $opacity;'></i>";
                                        }
                                    ?>
                                </div>
                                <span class="text-muted" style="font-size: 0.85rem;">Dari <?php echo $total_ratings; ?> penilaian materi ini</span>
                            </div>
                            
                            <!-- Rating Form -->
                            <form action="material-detail.php?id=<?php echo $id; ?>" method="POST" id="ratingForm" style="border-top: 1px solid var(--border); padding-top: 1rem;">
                                <p style="font-size: 0.85rem; margin-bottom: 0.75rem; font-weight: 600;">Berikan Rating Anda:</p>
                                <div class="rating-input" style="display: flex; justify-content: center; gap: 0.5rem; margin-bottom: 1rem;">
                                    <?php for($i=1; $i<=5; $i++): ?>
                                        <button type="button" onclick="setRating(<?php echo $i; ?>)" class="rating-btn" id="star-<?php echo $i; ?>" style="background: none; border: none; cursor: pointer; color: #fbbf24; padding: 0;">
                                            <i data-lucide="star" style="width: 24px; height: 24px;"></i>
                                        </button>
                                    <?php endfor; ?>
                                </div>
                                <input type="hidden" name="rating_value" id="ratingValue">
                                <button type="submit" name="submit_rating" class="btn-ghost" style="width: 100%; border: 1.5px solid var(--border); padding: 0.5rem; text-align: center; border-radius: 8px;">Kirim Rating</button>
                            </form>
                        </div>

                        <script>
                            function setRating(val) {
                                document.getElementById('ratingValue').value = val;
                                for(let i=1; i<=5; i++) {
                                    const star = document.getElementById('star-'+i);
                                    if(i <= val) {
                                        star.querySelector('svg').setAttribute('fill', 'currentColor');
                                    } else {
                                        star.querySelector('svg').setAttribute('fill', 'none');
                                    }
                                }
                            }
                        </script>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Fullscreen Preview Modal -->
    <div id="previewModal" class="preview-modal" onclick="if(event.target===this)closePreviewModal()">
        <div class="preview-modal-header">
            <span id="previewModalTitle" style="font-weight:600; font-size:1rem;"></span>
            <div style="display:flex; gap:0.75rem;">
                <a id="previewDownloadBtn" href="#" class="preview-close-btn" style="background:rgba(99,102,241,0.5);" download>
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                    Unduh
                </a>
                <button class="preview-close-btn" onclick="closePreviewModal()">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    Tutup
                </button>
            </div>
        </div>
        <div class="preview-modal-body" id="previewModalBody" style="height: calc(100vh - 120px);"></div>
    </div>

    <script>
        function openPreviewModal(url, ext, title) {
            const modal = document.getElementById('previewModal');
            const body  = document.getElementById('previewModalBody');
            document.getElementById('previewModalTitle').textContent = title;
            document.getElementById('previewDownloadBtn').href = 'download.php?id=<?php echo $id; ?>';

            body.innerHTML = '';
            const imgExts = ['jpg','jpeg','png','gif','webp'];
            const vidExts = ['mp4','webm','ogg'];

            if (imgExts.includes(ext)) {
                body.innerHTML = `<div style="height:100%;display:flex;align-items:center;justify-content:center;padding:1.5rem;">
                    <img src="${url}" style="max-width:100%;max-height:100%;object-fit:contain;border-radius:8px;">
                </div>`;
            } else if (vidExts.includes(ext)) {
                body.innerHTML = `<video controls autoplay style="width:100%;height:100%;display:block;background:#000;">
                    <source src="${url}" type="video/${ext}">
                </video>`;
            } else {
                body.innerHTML = `<iframe src="${url}" style="width:100%;height:100%;border:none;"></iframe>`;
            }
            modal.classList.add('open');
            document.body.style.overflow = 'hidden';
        }
        function closePreviewModal() {
            const modal = document.getElementById('previewModal');
            modal.classList.remove('open');
            document.getElementById('previewModalBody').innerHTML = '';
            document.body.style.overflow = '';
        }
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') closePreviewModal();
        });
    </script>

    <!-- Shared Components Logic -->
    <script src="js/components.js"></script>
</body>
</html>
