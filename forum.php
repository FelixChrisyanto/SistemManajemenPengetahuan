<?php
require_once 'includes/db.php';
session_start();

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$search = isset($_GET['q']) ? $_GET['q'] : '';

// 1. Fetch Threads with Author and Reply Count
$sql = "SELECT t.*, u.name as author_name, 
        (SELECT COUNT(*) FROM forum_replies r WHERE r.thread_id = t.id) as reply_count
        FROM forum_threads t
        JOIN users u ON t.user_id = u.id";

$params = [];
if ($search) {
    $sql .= " WHERE t.title LIKE ? OR t.content LIKE ? OR u.name LIKE ?";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$sql .= " ORDER BY t.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$threads = $stmt->fetchAll();

// 2. Fetch Categories for Filter and Modal
$stmt_cats = $pdo->query("SELECT * FROM categories ORDER BY name ASC");
$categories = $stmt_cats->fetchAll();

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forum Diskusi | KMS Guru Platform</title>
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@700&display=swap" rel="stylesheet">
    <!-- Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
    <link rel="stylesheet" href="css/style.css?v=1.0">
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
                <?php
                $msg = $_GET['msg'] ?? '';
                $detail = $_GET['detail'] ?? '';
                if ($msg === 'success'): ?>
                <div style="display:flex; align-items:center; gap:0.75rem; background:#dcfce7; border:1px solid #86efac; color:#166534; padding:1rem 1.5rem; border-radius:var(--radius-md); margin-bottom:1.5rem; font-weight:500;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    Diskusi berhasil dipublikasikan!
                </div>
                <?php elseif ($msg === 'error'): ?>
                <div style="display:flex; align-items:center; gap:0.75rem; background:#fee2e2; border:1px solid #fca5a5; color:#991b1b; padding:1rem 1.5rem; border-radius:var(--radius-md); margin-bottom:1.5rem; font-weight:500;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    Gagal: <?php echo htmlspecialchars($detail ?: 'Terjadi kesalahan saat menyimpan diskusi.'); ?>
                </div>
                <?php endif; ?>

                <div class="forum-header-actions" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2.5rem; background: white; padding: 2.5rem; border-radius: var(--radius-lg); border: 1px solid var(--border-light); box-shadow: var(--shadow-soft);">
                    <div class="welcome-header" style="margin-bottom: 0;">
                        <h2 style="font-size: 2rem;">Forum Diskusi Guru</h2>
                        <p class="text-muted">Ruang kolaborasi, tanya jawab, dan berbagi pengalaman antar pendidik.</p>
                    </div>
                    <button class="btn-primary" style="padding: 0.85rem 1.75rem;" onclick="openModal()">
                        <i data-lucide="plus-circle" size="20"></i>
                        <span>Mulai Diskusi Baru</span>
                    </button>
                </div>

                <!-- Filters -->
                <div class="filter-bar" style="display: flex; gap: 1rem; margin-bottom: 2.5rem; background: var(--border-light); padding: 1rem; border-radius: var(--radius-md);">
                    <form action="forum.php" method="GET" class="search-input" style="flex: 1; position: relative;">
                        <i data-lucide="search" style="position: absolute; left: 1.25rem; top: 50%; transform: translateY(-50%); color: var(--text-light);" size="18"></i>
                        <input type="text" name="q" class="form-control" placeholder="Cari topik diskusi..." value="<?php echo htmlspecialchars($search); ?>" style="padding-left: 3rem;">
                    </form>
                    <select class="form-control" style="width: 220px; padding: 0.85rem 1rem;">
                        <option value="">Semua Kategori</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Thread List -->
                <div class="thread-list" style="display: flex; flex-direction: column; gap: 1.25rem;">
                    <?php foreach ($threads as $t): ?>
                    <a href="forum-detail.php?id=<?php echo $t['id']; ?>" class="thread-card" style="display: flex; align-items: center; gap: 1.5rem; padding: 1.75rem; background: white; border: 1px solid var(--border-light); border-radius: var(--radius-lg); text-decoration: none; color: inherit; transition: var(--transition); box-shadow: var(--shadow-soft);">
                        <div class="user-avatar" style="width: 56px; height: 56px; flex-shrink: 0; background: var(--primary-light); color: var(--primary); font-size: 1.25rem; font-weight: 700;">
                            <?php echo substr($t['author_name'], 0, 1); ?>
                        </div>
                        <div class="thread-main" style="flex: 1;">
                            <h3 class="thread-title" style="font-size: 1.25rem; font-weight: 700; margin-bottom: 0.5rem; color: var(--text-main); line-height: 1.4;"><?php echo htmlspecialchars($t['title']); ?></h3>
                            <div class="thread-meta" style="display: flex; align-items: center; gap: 1rem; font-size: 0.9rem; color: var(--text-muted);">
                                <span style="display: flex; align-items: center; gap: 0.4rem;"><i data-lucide="user" size="14"></i> <?php echo htmlspecialchars($t['author_name']); ?></span>
                                <span>•</span>
                                <span style="display: flex; align-items: center; gap: 0.4rem;"><i data-lucide="calendar" size="14"></i> <?php echo date('d M, H:i', strtotime($t['created_at'])); ?></span>
                                <span class="badge badge-info" style="font-size: 0.7rem;">Diskusi</span>
                            </div>
                        </div>
                        <div class="thread-stats" style="text-align: center; min-width: 80px; padding-left: 1.5rem; border-left: 1.5px solid var(--border-light);">
                            <div class="stat-item">
                                <span class="count" style="display: block; font-size: 1.5rem; font-weight: 800; color: var(--primary); font-family: 'Outfit', sans-serif;"><?php echo $t['reply_count']; ?></span>
                                <span class="label" style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: var(--text-light); letter-spacing: 0.05em;">Balasan</span>
                            </div>
                        </div>
                    </a>
                    <?php endforeach; ?>

                    <?php if (empty($threads)): ?>
                        <div style="text-align: center; padding: 4rem 2rem;">
                            <i data-lucide="message-square-off" size="48" class="text-muted" style="margin-bottom: 1rem; display: block; margin-left: auto; margin-right: auto;"></i>
                            <h3>Belum ada diskusi</h3>
                            <p class="text-muted">Jadilah yang pertama untuk memulai diskusi baru!</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <!-- Create Thread Modal -->
    <div id="threadModal" class="modal-overlay" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
        <div class="auth-card" style="width: 100%; max-width: 600px; margin: 2rem; position: relative; animation: slideUp 0.3s ease-out;">
            <button onclick="closeModal()" style="position: absolute; top: 1.5rem; right: 1.5rem; border: none; background: none; cursor: pointer; color: var(--text-muted);">
                <i data-lucide="x"></i>
            </button>
            <h3 style="margin-bottom: 1.5rem; font-family: 'Outfit', sans-serif;">Buat Diskusi Baru</h3>
            <form action="create-thread.php" method="POST">
                <div class="form-group">
                    <label class="form-label">Subjek Diskusi</label>
                    <input type="text" name="title" class="form-control" placeholder="Apa yang ingin Anda tanyakan atau bagikan?" required style="padding-left: 1rem;">
                </div>
                <div class="form-group">
                    <label class="form-label">Kategori</label>
                    <select name="category_id" class="form-control" required style="padding-left: 1rem;">
                        <option value="" disabled selected>Pilih Kategori...</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Deskripsi / Detail</label>
                    <textarea name="content" class="form-control" rows="5" placeholder="Berikan konteks lebih lengkap di sini..." required style="padding-left: 1rem;"></textarea>
                </div>
                <div style="margin-top: 2rem; display: flex; gap: 1rem;">
                    <button type="submit" class="btn-primary">Publikasikan Diskusi</button>
                    <button type="button" class="btn-ghost" onclick="closeModal()">Batal</button>
                </div>
            </form>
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
        function openModal() {
            document.getElementById('threadModal').style.display = 'flex';
        }
        function closeModal() {
            document.getElementById('threadModal').style.display = 'none';
        }
        // Close modal on click outside
        window.onclick = function(event) {
            const modal = document.getElementById('threadModal');
            if (event.target == modal) {
                closeModal();
            }
        }
        // Auto-open modal if there was an error posting
        <?php if ($msg === 'error'): ?>
        document.addEventListener('DOMContentLoaded', function() { openModal(); });
        <?php endif; ?>
    </script>
    <!-- Shared Components Logic -->
    <script src="js/components.js"></script>
</body>
</html>
