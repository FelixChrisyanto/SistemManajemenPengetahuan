<?php
require_once 'includes/db.php';
session_start();

// Principal access only
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'principal') {
    header("Location: index.php");
    exit();
}

// Fetch all approved materials
$stmt = $pdo->prepare("
    SELECT m.*, u.name as author_name, u.avatar as author_avatar, c.name as category_name
    FROM materials m 
    JOIN users u ON m.user_id = u.id
    LEFT JOIN categories c ON m.category_id = c.id
    WHERE m.status = 'approved'
    ORDER BY m.created_at DESC
");
$stmt->execute();
$materials = $stmt->fetchAll();

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Materi Disetujui | Monitoring Dashboard</title>
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@700&display=swap" rel="stylesheet">
    <!-- Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
    <link rel="stylesheet" href="css/style.css?v=1.0">
</head>
<body data-user-name="<?php echo htmlspecialchars($_SESSION['user_name']); ?>" 
      data-user-role="Kepala Sekolah" 
      data-user-role-slug="principal"
      data-user-avatar="<?php echo $_SESSION['user_avatar'] ?? 'default-avatar.png'; ?>">

    <div class="dashboard-container">
        <aside class="sidebar"></aside>
        <main class="main-content">
            <header class="navbar"></header>

            <div class="content-area">
                <div class="welcome-header">
                    <div style="display: flex; align-items: center; gap: 1rem;">
                        <a href="dashboard-principal.php" class="btn-icon">
                            <i data-lucide="arrow-left"></i>
                        </a>
                        <div>
                            <h2>Koleksi Materi Disetujui</h2>
                            <p class="text-muted">Daftar seluruh pengetahuan terverifikasi dalam sistem.</p>
                        </div>
                    </div>
                </div>

                <div class="dashboard-section card-container" style="background: white; padding: 2.5rem; border-radius: var(--radius-lg); border: 1px solid var(--border-light); box-shadow: var(--shadow-soft);">
                    <div class="data-table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Materi</th>
                                    <th>Penulis</th>
                                    <th>Kategori</th>
                                    <th>Tanggal Approval</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($materials as $material): ?>
                                <tr>
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 1rem;">
                                            <div style="width: 40px; height: 40px; border-radius: 8px; background: var(--primary-light); color: var(--primary); display: flex; align-items:center; justify-content:center;">
                                                <i data-lucide="file-text" size="20"></i>
                                            </div>
                                            <strong><?php echo htmlspecialchars($material['title']); ?></strong>
                                        </div>
                                    </td>
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 0.5rem;">
                                            <img src="uploads/avatars/<?php echo $material['author_avatar'] ?: 'default-avatar.png'; ?>" 
                                                 style="width: 24px; height: 24px; border-radius: 50%;">
                                            <span style="font-size: 0.85rem;"><?php echo htmlspecialchars($material['author_name']); ?></span>
                                        </div>
                                    </td>
                                    <td><span class="badge badge-info"><?php echo ucfirst($material['category_name'] ?? 'Umum'); ?></span></td>
                                    <td><?php echo date('d M Y', strtotime($material['created_at'])); ?></td>
                                    <td>
                                        <a href="material-detail.php?id=<?php echo $material['id']; ?>" class="btn-icon" style="color: var(--primary);">
                                            <i data-lucide="external-link"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Shared Components Logic -->
    <script src="js/components.js"></script>
</body>
</html>
