<?php
require_once 'includes/db.php';
session_start();

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$search = isset($_GET['q']) ? $_GET['q'] : '';
$cat_id = isset($_GET['cat']) ? $_GET['cat'] : 0;

// 1. Fetch Categories for Tabs
$categories = $pdo->query("SELECT * FROM categories")->fetchAll();

// 2. Fetch Materials with Filters
$sql = "SELECT m.*, u.name as author_name, c.name as category_name 
        FROM materials m 
        JOIN users u ON m.user_id = u.id 
        JOIN categories c ON m.category_id = c.id 
        WHERE m.status = 'approved'";

$params = [];
if ($search) {
    $sql .= " AND (m.title LIKE ? OR m.description LIKE ? OR u.name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($cat_id) {
    $sql .= " AND m.category_id = ?";
    $params[] = $cat_id;
}

$sql .= " ORDER BY m.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$materials = $stmt->fetchAll();

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Repositori Pengetahuan | KMS Guru Platform</title>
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
                <div class="welcome-header">
                    <h2>Repositori Pengetahuan</h2>
                    <p class="text-muted">Telusuri ribuan materi ajar dan pengalaman praktik terbaik dari guru seluruh Indonesia.</p>
                </div>

                <!-- Search & Filters -->
                <div class="repo-filters" style="margin-bottom: 3rem;">
                    <form action="repository.php" method="GET" class="search-input" style="max-width: 800px; margin: 0 auto 2.5rem; position: relative;">
                        <i data-lucide="search" style="position: absolute; left: 1.25rem; top: 50%; transform: translateY(-50%); color: var(--text-light);" size="22"></i>
                        <input type="text" name="q" class="form-control" placeholder="Cari materi, topik, atau penulis..." value="<?php echo htmlspecialchars($search); ?>" style="padding-left: 3.5rem; padding-top: 1.1rem; padding-bottom: 1.1rem; font-size: 1.1rem; border-radius: 16px; box-shadow: var(--shadow-md);">
                        <?php if ($cat_id): ?>
                            <input type="hidden" name="cat" value="<?php echo $cat_id; ?>">
                        <?php endif; ?>
                    </form>
                    
                    <div class="category-tabs" style="display: flex; justify-content: center; gap: 0.75rem; flex-wrap: wrap;">
                        <a href="repository.php<?php echo $search ? '?q='.urlencode($search) : ''; ?>" 
                           style="padding: 0.6rem 1.25rem; border-radius: 50px; font-weight: 600; font-size: 0.9rem; transition: var(--transition); border: 1.5px solid <?php echo !$cat_id ? 'var(--primary)' : 'var(--border-light)'; ?>; background: <?php echo !$cat_id ? 'var(--primary-light)' : 'white'; ?>; color: <?php echo !$cat_id ? 'var(--primary)' : 'var(--text-muted)'; ?>;">
                           Semua Materi
                        </a>
                        <?php foreach ($categories as $cat): ?>
                            <a href="repository.php?cat=<?php echo $cat['id']; ?><?php echo $search ? '&q='.urlencode($search) : ''; ?>" 
                               style="padding: 0.6rem 1.25rem; border-radius: 50px; font-weight: 600; font-size: 0.9rem; transition: var(--transition); border: 1.5px solid <?php echo $cat_id == $cat['id'] ? 'var(--primary)' : 'var(--border-light)'; ?>; background: <?php echo $cat_id == $cat['id'] ? 'var(--primary-light)' : 'white'; ?>; color: <?php echo $cat_id == $cat['id'] ? 'var(--primary)' : 'var(--text-muted)'; ?>;">
                               <?php echo htmlspecialchars($cat['name']); ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Material Grid -->
                <div class="materials-grid">
                    <?php foreach ($materials as $m): ?>
                    <div class="material-card">
                        <div class="material-thumb">
                            <div style="position: absolute; top: 1rem; right: 1rem; z-index: 10;">
                                <span class="badge badge-info" style="font-size: 0.6rem; opacity: 0.9;"><?php echo htmlspecialchars($m['category_name']); ?></span>
                            </div>
                            <?php 
                                $ext = strtolower(pathinfo($m['file_path'], PATHINFO_EXTENSION) ?: 'doc');
                                $icon = 'file-text';
                                if ($ext === 'mp4') $icon = 'video';
                                if (in_array($ext, ['pptx', 'ppt', 'pdf'])) $icon = 'presentation';
                                if ($ext === 'pdf') $icon = 'file-text';
                            ?>
                            <i data-lucide="<?php echo $icon; ?>" size="48" stroke-width="1.5"></i>
                        </div>
                        <div class="material-content">
                            <span class="material-badge"><?php echo strtoupper($ext); ?></span>
                            <div class="material-title"><?php echo htmlspecialchars($m['title']); ?></div>
                            
                            <div class="material-author" style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 1rem;">
                                <div class="user-avatar" style="width: 24px; height: 24px; font-size: 0.7rem; border: none; background: #f1f5f9;"><?php echo substr($m['author_name'], 0, 1); ?></div>
                                <span style="font-size: 0.8rem; color: var(--text-muted); font-weight: 500;"><?php echo htmlspecialchars($m['author_name']); ?></span>
                            </div>
                            
                            <div class="material-meta">
                                <div class="rating-stars" style="color: #fbbf24; display: flex; align-items: center; gap: 4px;">
                                    <i data-lucide="star" size="14" fill="currentColor"></i>
                                    <span style="font-size: 0.85rem; font-weight: 700; color: var(--text-main);">4.5</span>
                                </div>
                                <a href="material-detail.php?id=<?php echo $m['id']; ?>" class="btn-primary" style="padding: 0.5rem 1rem; font-size: 0.8rem; margin-left: auto;">Detail</a>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>

                    <?php if (empty($materials)): ?>
                        <div style="grid-column: 1 / -1; text-align: center; padding: 4rem 2rem;">
                            <i data-lucide="search-x" size="48" class="text-muted" style="margin-bottom: 1rem; display: block; margin-left: auto; margin-right: auto;"></i>
                            <h3>Materi tidak ditemukan</h3>
                            <p class="text-muted">Coba gunakan kata kunci lain atau pilih kategori yang berbeda.</p>
                            <a href="repository.php" class="btn-ghost" style="margin-top: 1rem; display: inline-block;">Reset Filter</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <!-- Shared Components Logic -->
    <script src="js/components.js"></script>
</body>
</html>
