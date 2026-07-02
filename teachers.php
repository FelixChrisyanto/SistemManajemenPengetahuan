<?php
require_once 'includes/db.php';
session_start();

// Principal access only
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'principal') {
    header("Location: index.php");
    exit();
}

// Fetch all teachers and their material counts
$stmt = $pdo->prepare("
    SELECT u.id, u.name, u.email, u.avatar,
           (SELECT COUNT(*) FROM materials WHERE user_id = u.id AND status = 'approved') as approved_count,
           (SELECT COUNT(*) FROM materials WHERE user_id = u.id AND status = 'pending') as pending_count
    FROM users u 
    WHERE u.role = 'teacher'
    ORDER BY approved_count DESC
");
$stmt->execute();
$teachers = $stmt->fetchAll();

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Guru | Monitoring Dashboard</title>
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
                            <h2>Daftar Tenaga Pengajar</h2>
                            <p class="text-muted">Pantau data guru dan riwayat kontribusi mereka.</p>
                        </div>
                    </div>
                </div>

                <div class="dashboard-section card-container" style="background: white; padding: 2.5rem; border-radius: var(--radius-lg); border: 1px solid var(--border-light); box-shadow: var(--shadow-soft);">
                    <div class="data-table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Info Guru</th>
                                    <th>Email</th>
                                    <th>Materi Disetujui</th>
                                    <th>Status Pending</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($teachers as $teacher): ?>
                                <tr>
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 1rem;">
                                            <img src="uploads/avatars/<?php echo $teacher['avatar'] ?: 'default-avatar.png'; ?>" 
                                                 style="width: 40px; height: 40px; border-radius: 10px; object-fit: cover;">
                                            <strong><?php echo htmlspecialchars($teacher['name']); ?></strong>
                                        </div>
                                    </td>
                                    <td><?php echo htmlspecialchars($teacher['email']); ?></td>
                                    <td>
                                        <span class="badge badge-success"><?php echo $teacher['approved_count']; ?> Materi</span>
                                    </td>
                                    <td>
                                        <span class="badge" style="background: #fff7ed; color: #ea580c;"><?php echo $teacher['pending_count']; ?> Menunggu</span>
                                    </td>
                                    <td>
                                        <button class="btn-primary" style="padding: 0.5rem 1rem; font-size: 0.8rem;">Lihat Detail</button>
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
