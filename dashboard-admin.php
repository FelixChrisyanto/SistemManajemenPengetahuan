<?php
require_once 'includes/db.php';
session_start();

// Redirect if not logged in or not an admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

// Auto-Migration: Menambah kolom yang diperlukan
try {
    $pdo->exec("ALTER TABLE materials ADD COLUMN admin_feedback TEXT;");
} catch (Exception $e) {}
try {
    $pdo->exec("ALTER TABLE materials ADD COLUMN is_revision TINYINT(1) DEFAULT 0;");
} catch (Exception $e) {}

// ── Handle Category CRUD ─────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_category'])) {
    $catName = trim($_POST['cat_name']);
    if ($catName) {
        try {
            $pdo->prepare("INSERT INTO categories (name) VALUES (?)")->execute([$catName]);
            header("Location: dashboard-admin.php?msg=cat_added"); exit();
        } catch (Exception $e) {}
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_category'])) {
    $catId   = (int)$_POST['cat_id'];
    $catName = trim($_POST['cat_name']);
    if ($catId && $catName) {
        $pdo->prepare("UPDATE categories SET name = ? WHERE id = ?")->execute([$catName, $catId]);
        header("Location: dashboard-admin.php?msg=cat_updated"); exit();
    }
}
if (isset($_GET['action']) && $_GET['action'] === 'delete_category' && isset($_GET['id'])) {
    $catId = (int)$_GET['id'];
    // Only delete if no materials use it
    $count = $pdo->prepare("SELECT COUNT(*) FROM materials WHERE category_id = ?");
    $count->execute([$catId]);
    if ($count->fetchColumn() == 0) {
        $pdo->prepare("DELETE FROM categories WHERE id = ?")->execute([$catId]);
    }
    header("Location: dashboard-admin.php?msg=cat_deleted"); exit();
}

// Handle Moderation Actions
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = $_GET['id'];
    if ($_GET['action'] === 'approve') {
        $stmt = $pdo->prepare("UPDATE materials SET status = 'approved', admin_feedback = NULL, is_revision = 0 WHERE id = ?");
        $stmt->execute([$id]);
    } elseif ($_GET['action'] === 'delete_user') {
        // Prevent deleting self
        if ($id != $_SESSION['user_id']) {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$id]);
        }
    }
    header("Location: dashboard-admin.php");
    exit();
}

// Handle Direct Post Rejection
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reject_material'])) {
    $id = $_POST['material_id'];
    $reason = $_POST['reason'];
    $stmt = $pdo->prepare("UPDATE materials SET status = 'rejected', admin_feedback = ? WHERE id = ?");
    $stmt->execute([$reason, $id]);
    header("Location: dashboard-admin.php?msg=rejected");
    exit();
}

// Handle Add/Edit User
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_user'])) {
        $name = $_POST['name'];
        $email = $_POST['email'];
        $password = password_hash($_POST['password'], PASSWORD_BCRYPT);
        $role = $_POST['role'];
        try {
            $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, $email, $password, $role]);
            header("Location: dashboard-admin.php?msg=user_added");
            exit();
        } catch (Exception $e) { $error = "Gagal menambah user: " . $e->getMessage(); }
    } elseif (isset($_POST['edit_user'])) {
        $id = $_POST['user_id'];
        $name = $_POST['name'];
        $email = $_POST['email'];
        $role = $_POST['role'];
        try {
            if (!empty($_POST['password'])) {
                $password = password_hash($_POST['password'], PASSWORD_BCRYPT);
                $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, password = ?, role = ? WHERE id = ?");
                $stmt->execute([$name, $email, $password, $role, $id]);
            } else {
                $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, role = ? WHERE id = ?");
                $stmt->execute([$name, $email, $role, $id]);
            }
            header("Location: dashboard-admin.php?msg=user_updated");
            exit();
        } catch (Exception $e) { $error = "Gagal memperbarui user: " . $e->getMessage(); }
    }
}

// 1. Fetch Users with Search & Filter
$search = isset($_GET['search']) ? $_GET['search'] : '';
$role_filter = isset($_GET['role']) ? $_GET['role'] : '';

$user_sql = "SELECT * FROM users WHERE 1=1";
$user_params = [];

if ($search) {
    $user_sql .= " AND (name LIKE ? OR email LIKE ?)";
    $user_params[] = "%$search%";
    $user_params[] = "%$search%";
}
if ($role_filter) {
    $user_sql .= " AND role = ?";
    $user_params[] = $role_filter;
}

$user_sql .= " ORDER BY role DESC";
$stmt = $pdo->prepare($user_sql);
$stmt->execute($user_params);
$users = $stmt->fetchAll();

// 2. Fetch Pending Materials
$pending_materials = $pdo->query("SELECT m.*, u.name as author_name FROM materials m JOIN users u ON m.user_id = u.id WHERE m.status = 'pending' ORDER BY m.is_revision DESC, m.created_at DESC")->fetchAll();

// 3. Fetch Categories with material count
$categories_all = $pdo->query("
    SELECT c.*, COUNT(m.id) as material_count 
    FROM categories c 
    LEFT JOIN materials m ON m.category_id = c.id 
    GROUP BY c.id 
    ORDER BY c.name ASC
")->fetchAll();

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | KMS Guru Platform</title>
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
        <aside class="sidebar"></aside>
        <main class="main-content">
            <header class="navbar"></header>
            <div class="content-area">
                <div class="welcome-header">
                    <h2>Control Panel & Manajemen</h2>
                    <p class="text-muted">Kelola pengguna sistem dan moderasi konten untuk menjaga kualitas platform.</p>
                </div>

                <!-- User Management Section -->
                <section class="dashboard-section card-container" style="background: white; padding: 2.5rem; border-radius: var(--radius-lg); border: 1px solid var(--border-light); box-shadow: var(--shadow-soft);">
                    <div class="section-title" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                        <h3 style="margin-bottom: 0;">Manajemen Pengguna</h3>
                        <button class="btn-primary" onclick="openUserModal()">
                            <i data-lucide="plus" size="18"></i>
                            <span>Tambah User</span>
                        </button>
                    </div>

                    <form action="dashboard-admin.php" method="GET" class="filter-bar" style="display: flex; gap: 1rem; margin-bottom: 2rem; background: var(--bg-main); padding: 1rem; border-radius: var(--radius-md);">
                        <div class="search-input" style="flex: 1; position: relative;">
                            <i data-lucide="search" style="position: absolute; left: 1rem; top: 50%; transform: translateY(-50%); color: var(--text-light);" size="18"></i>
                            <input type="text" name="search" class="form-control" placeholder="Cari nama atau email..." style="padding-left: 3rem;" value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                        <select name="role" class="form-control" style="width: 200px; padding: 0.85rem 1rem;" onchange="this.form.submit()">
                            <option value="">Semua Peran</option>
                            <option value="admin" <?php echo $role_filter === 'admin' ? 'selected' : ''; ?>>Admin</option>
                            <option value="principal" <?php echo $role_filter === 'principal' ? 'selected' : ''; ?>>Kepala Sekolah</option>
                            <option value="teacher" <?php echo $role_filter === 'teacher' ? 'selected' : ''; ?>>Guru</option>
                        </select>
                        <button type="submit" class="btn-ghost" style="padding: 0 1.5rem; border: 1.5px solid var(--border);">Cari</button>
                    </form>

                    <div class="data-table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Nama Pengguna</th>
                                    <th>Peran</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $user): ?>
                                <tr>
                                    <td>
                                        <div style="font-weight: 600;"><?php echo htmlspecialchars($user['name']); ?></div>
                                        <div style="font-size: 0.8rem; color: var(--text-muted);"><?php echo htmlspecialchars($user['email']); ?></div>
                                    </td>
                                    <td>
                                        <span class="badge badge-<?php echo $user['role']; ?>">
                                            <?php echo ucfirst($user['role'] === 'principal' ? 'Kepala Sekolah' : $user['role']); ?>
                                        </span>
                                    </td>
                                    <td><span class="badge badge-success">Aktif</span></td>
                                    <td>
                                        <div style="display: flex; gap: 0.5rem;">
                                            <button class="btn-icon" title="Edit" onclick='openEditModal(<?php echo json_encode($user); ?>)'>
                                                <i data-lucide="edit-3" size="16"></i>
                                            </button>
                                            <a href="dashboard-admin.php?action=delete_user&id=<?php echo $user['id']; ?>" 
                                               class="btn-icon delete" title="Hapus" 
                                               onclick="return confirm('Apakah Anda yakin ingin menghapus user ini?')">
                                                <i data-lucide="trash-2" size="16"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                <!-- Content Moderation Section -->
                <section class="dashboard-section card-container" style="background: white; padding: 2.5rem; border-radius: var(--radius-lg); border: 1px solid var(--border-light); box-shadow: var(--shadow-soft); margin-top: 2.5rem;">
                    <div class="section-title" style="margin-bottom: 2rem;">
                        <h3>Moderasi Konten (Pending)</h3>
                    </div>
                    <div class="data-table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Judul Materi</th>
                                    <th>Penulis</th>
                                    <th>Tanggal</th>
                                    <th>File</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pending_materials as $pm): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($pm['title']); ?></strong>
                                        <?php if ($pm['is_revision']): ?>
                                            <span class="badge badge-info" style="margin-left: 8px; font-size: 0.6rem; vertical-align: middle;">REVISI</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($pm['author_name']); ?></td>
                                    <td><?php echo date('d M, H:i', strtotime($pm['created_at'])); ?></td>
                                    <td>
                                        <button onclick="openFilePreview('preview.php?id=<?php echo $pm['id']; ?>', '<?php echo strtolower(pathinfo($pm['file_path'], PATHINFO_EXTENSION)); ?>', '<?php echo addslashes(htmlspecialchars($pm['title'])); ?>', <?php echo $pm['id']; ?>)" 
                                                class="btn-ghost" style="padding: 4px 10px; font-size: 0.8rem; border: 1px solid var(--border); cursor:pointer; display: inline-flex; align-items: center; gap: 4px;">
                                            <i data-lucide="eye" size="14"></i> Pratinjau
                                        </button>
                                    </td>
                                    <td>
                                        <div style="display: flex; gap: 0.5rem;">
                                            <a href="dashboard-admin.php?action=approve&id=<?php echo $pm['id']; ?>" class="btn-icon approve" title="Setujui" style="text-decoration: none; padding: 4px 10px; display: flex; align-items: center; gap: 4px;">
                                                <i data-lucide="check" size="16"></i> Setuju
                                            </a>
                                            <button onclick="openRejectModal(<?php echo $pm['id']; ?>)" class="btn-icon delete" title="Tolak" style="padding: 4px 10px; display: flex; align-items: center; gap: 4px; border: none; cursor: pointer;">
                                                <i data-lucide="x" size="16"></i> Tolak
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($pending_materials)): ?>
                                    <tr><td colspan="5" class="text-muted" style="text-align: center; padding: 2rem;">Tidak ada konten pending.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                <!-- ── Master Kategori Section ── -->
                <section class="dashboard-section card-container" style="background: white; padding: 2.5rem; border-radius: var(--radius-lg); border: 1px solid var(--border-light); box-shadow: var(--shadow-soft); margin-top: 2.5rem;">
                    <div class="section-title" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                        <div>
                            <h3 style="margin-bottom: 0.25rem;">Master Kategori</h3>
                            <p class="text-muted" style="font-size:0.85rem; margin:0;">Kelola kategori untuk materi dan repositori pengetahuan.</p>
                        </div>
                        <button class="btn-primary" onclick="openCatModal('add')" style="padding: 0.65rem 1.25rem;">
                            <i data-lucide="plus" size="18"></i>
                            <span>Tambah Kategori</span>
                        </button>
                    </div>

                    <?php
                    $cat_msg = $_GET['msg'] ?? '';
                    if ($cat_msg === 'cat_added'): ?>
                        <div style="display:flex;align-items:center;gap:0.6rem;background:#dcfce7;border:1px solid #86efac;color:#166534;padding:0.75rem 1.25rem;border-radius:8px;margin-bottom:1.5rem;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            Kategori baru berhasil ditambahkan.
                        </div>
                    <?php elseif ($cat_msg === 'cat_updated'): ?>
                        <div style="display:flex;align-items:center;gap:0.6rem;background:#dbeafe;border:1px solid #93c5fd;color:#1d4ed8;padding:0.75rem 1.25rem;border-radius:8px;margin-bottom:1.5rem;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            Kategori berhasil diperbarui.
                        </div>
                    <?php elseif ($cat_msg === 'cat_deleted'): ?>
                        <div style="display:flex;align-items:center;gap:0.6rem;background:#fef9c3;border:1px solid #fde047;color:#854d0e;padding:0.75rem 1.25rem;border-radius:8px;margin-bottom:1.5rem;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            Kategori berhasil dihapus.
                        </div>
                    <?php endif; ?>

                    <div class="data-table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th style="width:50px;">#</th>
                                    <th>Nama Kategori</th>
                                    <th style="text-align:center;">Jumlah Materi</th>
                                    <th style="text-align:right;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($categories_all as $i => $cat): ?>
                                <tr>
                                    <td style="color:var(--text-muted); font-size:0.85rem;"><?php echo $i + 1; ?></td>
                                    <td>
                                        <div style="display:flex; align-items:center; gap:0.75rem;">
                                            <div style="width:36px;height:36px;background:var(--primary-light);color:var(--primary);border-radius:10px;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:1rem;flex-shrink:0;">
                                                <?php echo mb_substr($cat['name'], 0, 1); ?>
                                            </div>
                                            <span style="font-weight:600;"><?php echo htmlspecialchars($cat['name']); ?></span>
                                        </div>
                                    </td>
                                    <td style="text-align:center;">
                                        <span class="badge <?php echo $cat['material_count'] > 0 ? 'badge-info' : 'badge-success'; ?>">
                                            <?php echo $cat['material_count']; ?> materi
                                        </span>
                                    </td>
                                    <td style="text-align:right;">
                                        <div style="display:flex;justify-content:flex-end;gap:0.5rem;">
                                            <button class="btn-icon" title="Edit"
                                                onclick='openCatModal("edit", <?php echo $cat["id"]; ?>, <?php echo json_encode($cat["name"]); ?>)'>
                                                <i data-lucide="edit-3" size="16"></i>
                                            </button>
                                            <?php if ($cat['material_count'] == 0): ?>
                                                <a href="dashboard-admin.php?action=delete_category&id=<?php echo $cat['id']; ?>"
                                                   class="btn-icon delete" title="Hapus"
                                                   onclick="return confirm('Hapus kategori \"<?php echo addslashes($cat['name']); ?>\"?')">
                                                    <i data-lucide="trash-2" size="16"></i>
                                                </a>
                                            <?php else: ?>
                                                <button class="btn-icon" title="Tidak bisa dihapus — sedang digunakan" disabled style="opacity:0.3;cursor:not-allowed;">
                                                    <i data-lucide="trash-2" size="16"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($categories_all)): ?>
                                    <tr><td colspan="4" class="text-muted" style="text-align:center;padding:2rem;">Belum ada kategori.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </main>
    </div>

    <!-- Add / Edit Category Modal -->
    <div id="catModal" class="modal-overlay" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
        <div class="auth-card" style="width: 100%; max-width: 420px; margin: 2rem; position: relative; animation: slideUp 0.3s ease-out;">
            <button onclick="closeCatModal()" style="position: absolute; top: 1.5rem; right: 1.5rem; border: none; background: none; cursor: pointer; color: var(--text-muted);">
                <i data-lucide="x"></i>
            </button>
            <h3 id="catModalTitle" style="margin-bottom: 1.5rem; font-family: 'Outfit', sans-serif;">Tambah Kategori</h3>
            <form action="dashboard-admin.php" method="POST">
                <input type="hidden" name="add_category" id="catFormMode" value="1">
                <input type="hidden" name="cat_id" id="catFormId" value="">
                <input type="hidden" name="edit_category" id="catEditFlag" value="">
                <div class="form-group">
                    <label class="form-label">Nama Kategori</label>
                    <input type="text" name="cat_name" id="catNameInput" class="form-control" placeholder="Contoh: Modul Ajar, Media Pembelajaran..." required style="padding-left: 1rem;">
                </div>
                <div style="margin-top: 2rem; display: flex; gap: 1rem;">
                    <button type="submit" class="btn-primary" id="catSubmitBtn">Simpan Kategori</button>
                    <button type="button" class="btn-ghost" onclick="closeCatModal()">Batal</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Add User Modal -->
    <div id="userModal" class="modal-overlay" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
        <div class="auth-card" style="width: 100%; max-width: 500px; margin: 2rem; position: relative; animation: slideUp 0.3s ease-out;">
            <button onclick="closeUserModal()" style="position: absolute; top: 1.5rem; right: 1.5rem; border: none; background: none; cursor: pointer; color: var(--text-muted);">
                <i data-lucide="x"></i>
            </button>
            <h3 style="margin-bottom: 1.5rem; font-family: 'Outfit', sans-serif;">Tambah User Baru</h3>
            <form action="dashboard-admin.php" method="POST">
                <input type="hidden" name="add_user" value="1">
                <div class="form-group">
                    <label class="form-label">Nama Lengkap</label>
                    <input type="text" name="name" class="form-control" placeholder="Nama Lengkap & Gelar" required style="padding-left: 1rem;">
                </div>
                <div class="form-group">
                    <label class="form-label">Email Institusi</label>
                    <input type="email" name="email" class="form-control" placeholder="email@sekolah.id" required style="padding-left: 1rem;">
                </div>
                <div class="form-group">
                    <label class="form-label">Password Awal</label>
                    <input type="password" name="password" class="form-control" placeholder="Minimal 8 karakter" required style="padding-left: 1rem;">
                </div>
                <div class="form-group">
                    <label class="form-label">Peran (Role)</label>
                    <select name="role" class="filter-select" style="width: 100%;" required>
                        <option value="teacher">Guru</option>
                        <option value="principal">Kepala Sekolah</option>
                        <option value="admin">Administrator</option>
                    </select>
                </div>
                <div style="margin-top: 2rem; display: flex; gap: 1rem;">
                    <button type="submit" class="btn-primary">Simpan User</button>
                    <button type="button" class="btn-ghost" onclick="closeUserModal()">Batal</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit User Modal -->
    <div id="editModal" class="modal-overlay" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
        <div class="auth-card" style="width: 100%; max-width: 500px; margin: 2rem; position: relative; animation: slideUp 0.3s ease-out;">
            <button onclick="closeEditModal()" style="position: absolute; top: 1.5rem; right: 1.5rem; border: none; background: none; cursor: pointer; color: var(--text-muted);">
                <i data-lucide="x"></i>
            </button>
            <h3 style="margin-bottom: 1.5rem; font-family: 'Outfit', sans-serif;">Edit Pengguna</h3>
            <form action="dashboard-admin.php" method="POST">
                <input type="hidden" name="edit_user" value="1">
                <input type="hidden" name="user_id" id="edit_user_id">
                <div class="form-group">
                    <label class="form-label">Nama Lengkap</label>
                    <input type="text" name="name" id="edit_name" class="form-control" required style="padding-left: 1rem;">
                </div>
                <div class="form-group">
                    <label class="form-label">Email Institusi</label>
                    <input type="email" name="email" id="edit_email" class="form-control" required style="padding-left: 1rem;">
                </div>
                <div class="form-group">
                    <label class="form-label">Ganti Password (Kosongkan jika tidak diubah)</label>
                    <input type="password" name="password" class="form-control" placeholder="Password baru..." style="padding-left: 1rem;">
                </div>
                <div class="form-group">
                    <label class="form-label">Peran (Role)</label>
                    <select name="role" id="edit_role" class="filter-select" style="width: 100%;" required>
                        <option value="teacher">Guru</option>
                        <option value="principal">Kepala Sekolah</option>
                        <option value="admin">Administrator</option>
                    </select>
                </div>
                <div style="margin-top: 2rem; display: flex; gap: 1rem;">
                    <button type="submit" class="btn-primary">Perbarui User</button>
                    <button type="button" class="btn-ghost" onclick="closeEditModal()">Batal</button>
                </div>
            </form>
        </div>
    </div>

    <!-- File Preview Modal -->
    <div id="filePreviewModal" onclick="if(event.target===this)closeFilePreview()" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.88); z-index:9999; align-items:center; justify-content:center; flex-direction:column;">
        <div style="width:100%; max-width:1100px; display:flex; justify-content:space-between; align-items:center; padding:1rem 1.5rem; color:white;">
            <span id="previewFileName" style="font-weight:600; font-size:1rem;"></span>
            <div style="display:flex; gap:0.75rem;">
                <a id="previewDlBtn" href="#" style="background:rgba(99,102,241,0.5); border:none; color:white; padding:0.5rem 1.25rem; border-radius:8px; cursor:pointer; font-size:0.9rem; display:flex; align-items:center; gap:0.5rem; text-decoration:none;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg> Unduh
                </a>
                <button onclick="closeFilePreview()" style="background:rgba(255,255,255,0.15); border:none; color:white; padding:0.5rem 1.25rem; border-radius:8px; cursor:pointer; font-size:0.9rem; display:flex; align-items:center; gap:0.5rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg> Tutup
                </button>
            </div>
        </div>
        <div id="filePreviewBody" style="width:100%; max-width:1100px; flex:1; background:#1e1e2e; border-radius:12px; overflow:hidden; margin:0 1.5rem 1.5rem; height:calc(100vh - 120px);"></div>
    </div>

    <!-- Reject Modal -->
    <div id="rejectModal" class="modal-overlay" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
        <div class="auth-card" style="width: 100%; max-width: 500px; margin: 2rem; position: relative;">
            <button onclick="closeRejectModal()" style="position: absolute; top: 1.5rem; right: 1.5rem; border: none; background: none; cursor: pointer; color: var(--text-muted);">
                <i data-lucide="x"></i>
            </button>
            <h3 style="margin-bottom: 1rem; color: #b91c1c; font-family: 'Outfit', sans-serif;">Tolak Materi</h3>
            <p class="text-muted" style="font-size: 0.9rem; margin-bottom: 1.5rem;">Berikan alasan penolakan agar guru dapat memperbaiki materinya.</p>
            <form action="dashboard-admin.php" method="POST">
                <input type="hidden" name="reject_material" value="1">
                <input type="hidden" name="material_id" id="reject_material_id">
                <div class="form-group">
                    <label class="form-label">Alasan Penolakan / Feedback</label>
                    <textarea name="reason" class="form-control" placeholder="Contoh: File tidak bisa dibuka atau kategori tidak sesuai..." required style="padding: 1rem; min-height: 120px;"></textarea>
                </div>
                <div style="margin-top: 2rem; display: flex; gap: 1rem;">
                    <button type="submit" class="btn-primary" style="background: #ef4444;">Tolak Materi</button>
                    <button type="button" class="btn-ghost" onclick="closeRejectModal()">Batal</button>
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
        function openFilePreview(path, ext, title, materialId) {
            const modal = document.getElementById('filePreviewModal');
            const body  = document.getElementById('filePreviewBody');
            document.getElementById('previewFileName').textContent = title;
            document.getElementById('previewDlBtn').href = 'download.php?id=' + materialId;

            body.innerHTML = '';
            const imgExts = ['jpg','jpeg','png','gif','webp'];
            const vidExts = ['mp4','webm','ogg'];

            if (ext === 'pdf') {
                body.innerHTML = `<iframe src="${path}" style="width:100%;height:100%;border:none;"></iframe>`;
            } else if (imgExts.includes(ext)) {
                body.innerHTML = `<div style="height:100%;display:flex;align-items:center;justify-content:center;padding:1.5rem;"><img src="${path}" style="max-width:100%;max-height:100%;object-fit:contain;border-radius:8px;"></div>`;
            } else if (vidExts.includes(ext)) {
                body.innerHTML = `<video controls autoplay style="width:100%;height:100%;display:block;background:#000;"><source src="${path}" type="video/${ext}"></video>`;
            } else {
                body.innerHTML = `<div style="height:100%;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:1.5rem;color:rgba(255,255,255,0.7);">
                    <svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" fill="none" viewBox="0 0 24 24" stroke="rgba(255,255,255,0.3)" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <div style="text-align:center;">
                        <div style="font-weight:700;font-size:1rem;margin-bottom:0.5rem;">${ext.toUpperCase()} — Tidak dapat dipratinjau</div>
                        <div style="font-size:0.85rem;opacity:0.6;">Format ini tidak didukung browser untuk pratinjau langsung.</div>
                    </div>
                    <a href="download.php?id=${materialId}" style="background:rgba(99,102,241,0.7);color:white;padding:0.6rem 1.5rem;border-radius:8px;text-decoration:none;font-size:0.9rem;">⬇ Unduh untuk Membuka</a>
                </div>`;
            }
            modal.style.display = 'flex';
            document.body.style.overflow = 'hidden';
        }
        function closeFilePreview() {
            document.getElementById('filePreviewModal').style.display = 'none';
            document.getElementById('filePreviewBody').innerHTML = '';
            document.body.style.overflow = '';
        }
        function openCatModal(mode, id, name) {
            const modal = document.getElementById('catModal');
            const title = document.getElementById('catModalTitle');
            const nameInput = document.getElementById('catNameInput');
            const addFlag  = document.getElementById('catFormMode');
            const editFlag = document.getElementById('catEditFlag');
            const idField  = document.getElementById('catFormId');

            nameInput.value = '';
            if (mode === 'edit') {
                title.textContent = 'Edit Kategori';
                nameInput.value = name;
                idField.value = id;
                addFlag.name  = '';
                editFlag.name = 'edit_category';
                editFlag.value = '1';
            } else {
                title.textContent = 'Tambah Kategori Baru';
                idField.value = '';
                addFlag.name  = 'add_category';
                editFlag.name = '';
            }
            modal.style.display = 'flex';
            setTimeout(() => nameInput.focus(), 100);
        }
        function closeCatModal() {
            document.getElementById('catModal').style.display = 'none';
        }
        function openUserModal() {
            document.getElementById('userModal').style.display = 'flex';
        }
        function closeUserModal() {
            document.getElementById('userModal').style.display = 'none';
        }
        function openEditModal(user) {
            document.getElementById('edit_user_id').value = user.id;
            document.getElementById('edit_name').value = user.name;
            document.getElementById('edit_email').value = user.email;
            document.getElementById('edit_role').value = user.role;
            document.getElementById('editModal').style.display = 'flex';
        }
        function closeEditModal() {
            document.getElementById('editModal').style.display = 'none';
        }
        function openRejectModal(id) {
            document.getElementById('reject_material_id').value = id;
            document.getElementById('rejectModal').style.display = 'flex';
        }
        function closeRejectModal() {
            document.getElementById('rejectModal').style.display = 'none';
        }
        window.onclick = function(event) {
            const catModal    = document.getElementById('catModal');
            const userModal   = document.getElementById('userModal');
            const editModal   = document.getElementById('editModal');
            const rejectModal = document.getElementById('rejectModal');
            if (event.target == catModal)    closeCatModal();
            if (event.target == userModal)   closeUserModal();
            if (event.target == editModal)   closeEditModal();
            if (event.target == rejectModal) closeRejectModal();
        }
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') { closeFilePreview(); closeCatModal(); }
        });
    </script>
    <!-- Shared Components Logic -->
    <script src="js/components.js?v=2.2"></script>
</body>
</html>
