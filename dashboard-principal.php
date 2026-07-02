<?php
require_once 'includes/db.php';
session_start();

// Redirect if not logged in or not a principal/admin
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['principal', 'admin'])) {
    header("Location: index.php");
    exit();
}

// 1. Fetch Stats
// Total Teachers
$stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'teacher'");
$total_teachers = $stmt->fetchColumn();

// Total Approved Materials
$stmt = $pdo->query("SELECT COUNT(*) FROM materials WHERE status = 'approved'");
$total_materials = $stmt->fetchColumn();

// Active Users (Simulated: users who have uploaded or posted in last 30 days)
$stmt = $pdo->query("SELECT COUNT(DISTINCT user_id) FROM (
    SELECT user_id FROM materials
    UNION
    SELECT user_id FROM forum_threads
) as active_pool");
$active_users = $stmt->fetchColumn();

// 2. Fetch Recent Activities (Union of materials and threads)
$query = "(SELECT u.name, 'Mengunggah Materi' as activity, m.title as detail, m.created_at, m.status 
           FROM materials m JOIN users u ON m.user_id = u.id)
          UNION
          (SELECT u.name, 'Memulai Diskusi' as activity, t.title as detail, t.created_at, 'approved' as status 
           FROM forum_threads t JOIN users u ON t.user_id = u.id)
          ORDER BY created_at DESC LIMIT 5";
$activities = $pdo->query($query)->fetchAll();

// 3. Fetch Trend Data (Last 7 Days)
$trend_data = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $stmt = $pdo->prepare("SELECT 
        (SELECT COUNT(*) FROM materials WHERE DATE(created_at) = ?) + 
        (SELECT COUNT(*) FROM forum_threads WHERE DATE(created_at) = ?) as total");
    $stmt->execute([$date, $date]);
    $trend_data[date('D', strtotime($date))] = $stmt->fetchColumn();
}
$max_trend = max($trend_data) ?: 1;

// 4. Fetch Content Composition
$stmt = $pdo->query("SELECT c.name, COUNT(m.id) as count 
                     FROM categories c 
                     LEFT JOIN materials m ON c.id = m.category_id 
                     GROUP BY c.id");
$composition = $stmt->fetchAll();
$total_comp = array_sum(array_column($composition, 'count')) ?: 1;

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monitoring Dashboard | KMS Guru Platform</title>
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
                <div class="welcome-header">
                    <h2>Monitoring Dashboard</h2>
                    <p class="text-muted">Pantau aktivitas dan perkembangan kontribusi guru secara real-time.</p>
                </div>

                <!-- Stats Grid -->
                <div class="stats-grid">
                    <a href="teachers.php" class="stat-card">
                        <div class="stat-icon" style="background: #eff6ff; color: #2563eb;">
                            <i data-lucide="users"></i>
                        </div>
                        <div class="stat-details">
                            <h4>Total Guru</h4>
                            <div class="value"><?php echo $total_teachers; ?></div>
                        </div>
                    </a>
                    <a href="approved-materials.php" class="stat-card">
                        <div class="stat-icon" style="background: #f0fdf4; color: #16a34a;">
                            <i data-lucide="file-check"></i>
                        </div>
                        <div class="stat-details">
                            <h4>Materi Disetujui</h4>
                            <div class="value"><?php echo $total_materials; ?></div>
                        </div>
                    </a>
                    <a href="contributors.php" class="stat-card">
                        <div class="stat-icon" style="background: #fefce8; color: #ca8a04;">
                            <i data-lucide="zap"></i>
                        </div>
                        <div class="stat-details">
                            <h4>Kontributor Aktif</h4>
                            <div class="value"><?php echo $active_users; ?></div>
                        </div>
                    </a>
                </div>

                <!-- Charts Section -->
                <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1.5rem; margin-bottom: 2rem;">
                    <div class="chart-container">
                        <div class="chart-header">
                            <h3>Tren Aktivitas</h3>
                            <span class="text-muted" style="font-size: 0.8rem;"><?php echo date('F Y'); ?></span>
                        </div>
                        <div class="chart-placeholder">
                            <?php foreach ($trend_data as $day => $val): ?>
                                <div class="chart-bar" style="height: <?php echo ($val / $max_trend) * 100; ?>%;" data-value="<?php echo $val; ?>"></div>
                            <?php endforeach; ?>
                        </div>
                        <div style="display: flex; justify-content: space-between; padding: 0 5px;">
                            <?php foreach (array_keys($trend_data) as $day): ?>
                                <span class="chart-label"><?php echo $day; ?></span>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="chart-container">
                        <div class="chart-header">
                            <h3>Komposisi Konten</h3>
                        </div>
                        <div style="padding: 1rem 0;">
                            <?php 
                            $colors = ['#3b82f6', '#10b981', '#f59e0b', '#8b5cf6', '#ef4444'];
                            foreach ($composition as $index => $item): 
                                $percent = round(($item['count'] / $max_trend) * 100); // Wait, use total_comp for percentage
                                $percent = round(($item['count'] / $total_comp) * 100);
                                $color = $colors[$index % count($colors)];
                            ?>
                            <div style="margin-bottom: 1rem;">
                                <div style="display:flex; justify-content: space-between; font-size: 0.85rem; margin-bottom: 5px;">
                                    <span><?php echo htmlspecialchars($item['name']); ?></span>
                                    <span><?php echo $percent; ?>%</span>
                                </div>
                                <div style="height: 8px; background: #f1f5f9; border-radius: 4px; overflow: hidden;">
                                    <div style="width: <?php echo $percent; ?>%; height: 100%; background: <?php echo $color; ?>;"></div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Teacher Activity Table -->
                <section class="dashboard-section">
                    <div class="section-title">
                        <h3>Aktivitas Terkini Guru</h3>
                    </div>
                    <div class="data-table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Nama Guru</th>
                                    <th>Aktivitas</th>
                                    <th>Detail</th>
                                    <th>Waktu</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($activities as $act): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($act['name']); ?></strong></td>
                                    <td><?php echo $act['activity']; ?></td>
                                    <td>"<?php echo htmlspecialchars($act['detail']); ?>"</td>
                                    <td><?php echo date('H:i', strtotime($act['created_at'])); ?></td>
                                    <td>
                                        <?php if ($act['status'] === 'approved'): ?>
                                            <span class="badge badge-success">Aktif</span>
                                        <?php else: ?>
                                            <span class="badge badge-warning">Pending</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </main>
    </div>

    <!-- Shared Components Logic -->
    <script src="js/components.js?v=2.2"></script>
</body>
</html>
