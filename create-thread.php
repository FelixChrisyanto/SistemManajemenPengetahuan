<?php
require_once 'includes/db.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: forum.php");
    exit();
}

$user_id     = (int) $_SESSION['user_id'];
$title       = trim($_POST['title'] ?? '');
$category_id = isset($_POST['category_id']) ? (int) $_POST['category_id'] : 0;
$content     = trim($_POST['content'] ?? '');

// Validate required fields
if (empty($title) || $category_id <= 0 || empty($content)) {
    $error = urlencode("Semua field harus diisi dan kategori harus dipilih.");
    header("Location: forum.php?msg=error&detail=$error");
    exit();
}

// Verify category exists
try {
    $check = $pdo->prepare("SELECT id FROM categories WHERE id = ?");
    $check->execute([$category_id]);
    if (!$check->fetch()) {
        header("Location: forum.php?msg=error&detail=" . urlencode("Kategori tidak valid."));
        exit();
    }

    $stmt = $pdo->prepare("INSERT INTO forum_threads (user_id, category_id, title, content) VALUES (?, ?, ?, ?)");
    $stmt->execute([$user_id, $category_id, $title, $content]);
    header("Location: forum.php?msg=success");
} catch (Exception $e) {
    header("Location: forum.php?msg=error&detail=" . urlencode($e->getMessage()));
}
exit();
?>
