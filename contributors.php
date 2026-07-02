<?php
require_once 'includes/db.php';
session_start();

// Principal access only
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'principal') {
    header("Location: index.php");
    exit();
}

// Fetch top contributors (most approved materials)
$stmt = $pdo->prepare("
    SELECT u.name, u.email, u.avatar,
           COUNT(m.id) as total_contribution,
           MAX(m.created_at) as last_activity
    FROM users u 
    JOIN materials m ON u.id = m.user_id 
    WHERE m.status = 'approved' AND u.role = 'teacher'
    GROUP BY u.id
    ORDER BY total_contribution DESC
");
$stmt->execute();
$contributors = $stmt->fetchAll();

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kontributor Aktif | Monitoring Dashboard</title>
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
                            <h2>Peringkat Kontributor Aktif</h2>
                            <p class="text-muted">Daftar guru dengan kontribusi pengetahuan terbanyak.</p>
                        </div>
                    </div>
                </div>

                <div class="stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));">
                    <?php foreach (array_slice($contributors, 0, 3) as $index => $top): ?>
                    <div class="stat-card" style="border-top: 4px solid <?php echo ['#f59e0b', '#94a3b8', '#b45309'][$index] ?? '#4f46e5'; ?>;">
                        <div class="stat-icon" style="background: var(--primary-light); color: var(--primary);">
                            <span style="font-weight: 800; font-size: 1.2rem;">#<?php echo $index + 1; ?></span>
                        </div>
                        <div class="stat-details">
                            <h4><?php echo htmlspecialchars($top['name']); ?></h4>
                            <div class="value" style="font-size: 1.5rem;"><?php echo $top['total_contribution']; ?> <span style="font-size: 0.9rem; font-weight: 400; color: var(--text-muted);">Materi</span></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <div class="dashboard-section card-container" style="background: white; padding: 2.5rem; border-radius: var(--radius-lg); border: 1px solid var(--border-light); box-shadow: var(--shadow-soft); margin-top: 2rem;">
                    <div class="data-table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Peringkat</th>
                                    <th>Kontributor</th>
                                    <th>Total Materi</th>
                                    <th>Aktivitas Terakhir</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($contributors as $index => $contributor): ?>
                                <tr>
                                    <td><strong>#<?php echo $index + 1; ?></strong></td>
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 0.8rem;">
                                            <img src="uploads/avatars/<?php echo $contributor['avatar'] ?: 'default-avatar.png'; ?>" 
                                                 style="width: 32px; height: 32px; border-radius: 50%;">
                                            <span><?php echo htmlspecialchars($contributor['name']); ?></span>
                                        </div>
                                    </td>
                                    <td><span class="badge badge-success"><?php echo $contributor['total_contribution']; ?></span></td>
                                    <td><?php echo date('d M Y', strtotime($contributor['last_activity'])); ?></td>
                                    <td><span class="badge badge-info">Sangat Aktif</span></td>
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
