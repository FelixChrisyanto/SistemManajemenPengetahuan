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
    header("Location: forum.php");
    exit();
}

$message = '';

// Handle Reply Posting
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reply_content'])) {
    $content = trim($_POST['reply_content']);
    if (!empty($content)) {
        $stmt = $pdo->prepare("INSERT INTO forum_replies (thread_id, user_id, content) VALUES (?, ?, ?)");
        $stmt->execute([$id, $_SESSION['user_id'], $content]);
        $message = "Balasan berhasil dikirim!";
    }
}

// 1. Fetch Thread Detail
$stmt = $pdo->prepare("SELECT t.*, u.name as author_name FROM forum_threads t JOIN users u ON t.user_id = u.id WHERE t.id = ?");
$stmt->execute([$id]);
$thread = $stmt->fetch();

if (!$thread) {
    die("Diskusi tidak ditemukan.");
}

// 2. Fetch Replies
$stmt = $pdo->prepare("SELECT r.*, u.name as author_name FROM forum_replies r JOIN users u ON r.user_id = u.id WHERE r.thread_id = ? ORDER BY r.created_at ASC");
$stmt->execute([$id]);
$replies = $stmt->fetchAll();

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Diskusi | KMS Guru Platform</title>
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
                <!-- Breadcrumbs -->
                <div style="margin-bottom: 1.5rem; font-size: 0.85rem; color: var(--text-muted);">
                    <a href="forum.php" style="color: var(--text-muted); text-decoration: none;">Forum</a> / 
                    <span style="color: var(--text-main);"><?php echo htmlspecialchars($thread['title']); ?></span>
                </div>

                <!-- Main Thread -->
                <div class="detail-section" style="padding: 2rem; margin-bottom: 2rem;">
                    <div class="comment-item" style="margin-bottom: 2rem; border-bottom: 1.5px solid var(--border); padding-bottom: 2rem; border-left: none; padding-left: 0;">
                        <div class="user-avatar" style="width: 50px; height: 50px; font-size: 1.25rem; flex-shrink: 0;">
                            <?php echo substr($thread['author_name'], 0, 1); ?>
                        </div>
                        <div class="comment-content" style="flex: 1;">
                            <div class="comment-header">
                                <span class="comment-author" style="font-size: 1.1rem; font-weight: 700;"><?php echo htmlspecialchars($thread['author_name']); ?></span>
                                <span class="badge badge-info"><?php echo date('d M Y, H:i', strtotime($thread['created_at'])); ?></span>
                            </div>
                            <h1 style="font-size: 1.75rem; margin: 1rem 0;"><?php echo htmlspecialchars($thread['title']); ?></h1>
                            <p class="comment-text" style="font-size: 1.1rem; line-height: 1.7;">
                                <?php echo nl2br(htmlspecialchars($thread['content'] ?? '')); ?>
                            </p>
                        </div>
                    </div>

                    <!-- Replies -->
                    <h3 style="margin-bottom: 2rem;">Balasan Diskusi (<?php echo count($replies); ?>)</h3>

                    <div class="comment-list">
                        <?php foreach ($replies as $r): ?>
                        <div class="comment-item">
                            <div class="user-avatar" style="background: var(--primary-light); color: var(--primary);">
                                <?php echo substr($r['author_name'], 0, 1); ?>
                            </div>
                            <div class="comment-content">
                                <div class="comment-header">
                                    <span class="comment-author"><?php echo htmlspecialchars($r['author_name']); ?></span>
                                    <span class="comment-date"><?php echo date('d M, H:i', strtotime($r['created_at'])); ?></span>
                                </div>
                                <p class="comment-text"><?php echo nl2br(htmlspecialchars($r['content'])); ?></p>
                            </div>
                        </div>
                        <?php endforeach; ?>

                        <?php if (empty($replies)): ?>
                            <p class="text-muted" style="text-align: center; padding: 2rem;">Belum ada balasan. Jadilah yang pertama menjawab!</p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Input Balasan -->
                <div class="detail-section" style="padding: 1.5rem; margin-top: 2rem; border-top: 3px solid var(--primary);">
                    <h4>Balas Diskusi</h4>
                    <form action="forum-detail.php?id=<?php echo $id; ?>" method="POST">
                        <div class="comment-input-area" style="border-bottom: none; margin-bottom: 0; padding-bottom: 0; padding-left: 0; border-left: none;">
                            <textarea name="reply_content" class="form-control" style="min-height: 100px; margin-bottom: 1rem; padding: 1rem;" placeholder="Tulis balasan Anda di sini..." required></textarea>
                        </div>
                        <div style="display: flex; justify-content: flex-end;">
                            <button type="submit" class="btn-primary" style="width: auto; padding: 0.6rem 2rem;">Kirim Balasan</button>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>

    <!-- Shared Components Logic -->
    <script src="js/components.js"></script>
</body>
</html>
