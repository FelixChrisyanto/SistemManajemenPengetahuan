<?php
require_once 'includes/db.php';
session_start();

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$message = '';
$messageType = '';
$isEdit = false;
$materialData = null;

// Check if Edit Mode
if (isset($_GET['id'])) {
    $editId = (int)$_GET['id'];
    $stmt = $pdo->prepare("SELECT * FROM materials WHERE id = ? AND user_id = ?");
    $stmt->execute([$editId, $_SESSION['user_id']]);
    $materialData = $stmt->fetch();
    if ($materialData) {
        $isEdit = true;
    }
}

// Auto-migrate: tambah kolom category_note jika belum ada
try { $pdo->exec("ALTER TABLE materials ADD COLUMN category_note VARCHAR(100) DEFAULT NULL;"); } catch (Exception $e) {}

// Pastikan kategori 'Lainnya' permanen ada di DB
$lainnyaCat = $pdo->query("SELECT id FROM categories WHERE name = 'Lainnya' LIMIT 1")->fetchColumn();
if (!$lainnyaCat) {
    $pdo->exec("INSERT INTO categories (name) VALUES ('Lainnya')");
    $lainnyaCat = $pdo->lastInsertId();
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'];
    $description = $_POST['description'];
    $category_note = null;
    $category_id = (int)($_POST['category_id'] ?? 0);
    if (!$category_id) {
        $message     = "Harap pilih kategori.";
        $messageType = "danger";
    }

    $existing_id = isset($_POST['material_id']) ? (int)$_POST['material_id'] : 0;

    // Real File Upload Logic
    $file_name = '';
    $uploaded  = true;
    if (isset($_FILES['material_file']) && $_FILES['material_file']['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath   = $_FILES['material_file']['tmp_name'];
        $fileName      = $_FILES['material_file']['name'];
        $fileNameCmps  = explode(".", $fileName);
        $fileExtension = strtolower(end($fileNameCmps));

        // Sanitize file name
        $newFileName  = md5(time() . $fileName) . '.' . $fileExtension;
        $uploadFileDir = './uploads/';
        $dest_path    = $uploadFileDir . $newFileName;

        if (move_uploaded_file($fileTmpPath, $dest_path)) {
            $file_name = $newFileName;
        } else {
            $message     = "Gagal memindahkan file ke direktori unggah.";
            $messageType = "danger";
            $uploaded    = false;
        }
    }

    if ($uploaded && empty($message)) {
        try {
            if ($existing_id) {
                // Update Existing
                if ($file_name) {
                    $stmt = $pdo->prepare("UPDATE materials SET category_id=?, category_note=?, title=?, description=?, file_path=?, status='pending', admin_feedback=NULL, is_revision=1 WHERE id=? AND user_id=?");
                    $stmt->execute([$category_id, $category_note, $title, $description, $file_name, $existing_id, $_SESSION['user_id']]);
                } else {
                    $stmt = $pdo->prepare("UPDATE materials SET category_id=?, category_note=?, title=?, description=?, status='pending', admin_feedback=NULL, is_revision=1 WHERE id=? AND user_id=?");
                    $stmt->execute([$category_id, $category_note, $title, $description, $existing_id, $_SESSION['user_id']]);
                }
                header("Location: dashboard-teacher.php?msg=updated");
                exit();
            } else {
                // Insert New
                if (!$file_name) {
                    $message     = "Harap unggah file materi!";
                    $messageType = "danger";
                } else {
                    $stmt = $pdo->prepare("INSERT INTO materials (user_id, category_id, category_note, title, description, file_path, status) VALUES (?, ?, ?, ?, ?, ?, 'pending')");
                    $stmt->execute([$_SESSION['user_id'], $category_id, $category_note, $title, $description, $file_name]);
                    $message     = "Materi berhasil diunggah!";
                    $messageType = "success";
                }
            }
        } catch (Exception $e) {
            $message     = "Database Error: " . $e->getMessage();
            $messageType = "danger";
        }
    }
}

// 1. Fetch Categories
$categories = $pdo->query("SELECT * FROM categories")->fetchAll();

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Unggah Materi | KMS Guru Platform</title>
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
                    <h2><?php echo $isEdit ? 'Update Materi' : 'Upload Learning Material'; ?></h2>
                    <p class="text-muted"><?php echo $isEdit ? 'Perbaiki materi Anda berdasarkan catatan dari admin.' : 'Bagikan pengetahuan dan materi terbaik Anda dengan rekan guru lainnya.'; ?></p>
                </div>

                <?php if ($message && $messageType === 'success'): ?>
                    <!-- Success: Awaiting Approval notification -->
                    <div style="background: linear-gradient(135deg, #eef2ff 0%, #f0fdf4 100%); border: 1.5px solid #a5b4fc; border-radius: 16px; padding: 2rem 2.5rem; margin-bottom: 2rem; position: relative; overflow: hidden;">
                        <!-- Decorative circle -->
                        <div style="position:absolute;top:-30px;right:-30px;width:120px;height:120px;background:rgba(99,102,241,0.08);border-radius:50%;"></div>
                        <div style="position:absolute;bottom:-20px;left:40px;width:80px;height:80px;background:rgba(34,197,94,0.07);border-radius:50%;"></div>

                        <div style="display:flex; align-items:flex-start; gap:1.25rem; position:relative;">
                            <!-- Icon -->
                            <div style="width:52px;height:52px;background:linear-gradient(135deg,#6366f1,#8b5cf6);border-radius:14px;display:flex;align-items:center;justify-content:center;flex-shrink:0;box-shadow:0 4px 14px rgba(99,102,241,0.35);">
                                <svg xmlns="http://www.w3.org/2000/svg" width="26" height="26" fill="none" viewBox="0 0 24 24" stroke="white" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            </div>

                            <div style="flex:1;">
                                <div style="font-weight:800;font-size:1.1rem;color:#1e1b4b;margin-bottom:0.25rem;">
                                    Materi Berhasil Diunggah! 🎉
                                </div>
                                <div style="font-size:0.875rem;color:#4b5563;margin-bottom:1.25rem;line-height:1.6;">
                                    Materi Anda sudah masuk ke sistem dan sedang <strong style="color:#6366f1;">menunggu persetujuan admin</strong>. Anda akan bisa melihatnya di repositori setelah disetujui.
                                </div>

                                <!-- Step indicators -->
                                <div style="display:flex;align-items:center;gap:0;margin-bottom:1.5rem;">
                                    <!-- Step 1: Done -->
                                    <div style="display:flex;flex-direction:column;align-items:center;gap:4px;">
                                        <div style="width:32px;height:32px;background:#6366f1;border-radius:50%;display:flex;align-items:center;justify-content:center;">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="white" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                        </div>
                                        <span style="font-size:0.7rem;font-weight:600;color:#6366f1;white-space:nowrap;">Diunggah</span>
                                    </div>
                                    <div style="flex:1;height:2px;background:linear-gradient(90deg,#6366f1,#d1d5db);margin:0 6px;margin-bottom:18px;"></div>
                                    <!-- Step 2: In Progress -->
                                    <div style="display:flex;flex-direction:column;align-items:center;gap:4px;">
                                        <div style="width:32px;height:32px;background:#fef3c7;border:2px solid #f59e0b;border-radius:50%;display:flex;align-items:center;justify-content:center;">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="#f59e0b" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        </div>
                                        <span style="font-size:0.7rem;font-weight:600;color:#d97706;white-space:nowrap;">Review Admin</span>
                                    </div>
                                    <div style="flex:1;height:2px;background:#e5e7eb;margin:0 6px;margin-bottom:18px;"></div>
                                    <!-- Step 3: Pending -->
                                    <div style="display:flex;flex-direction:column;align-items:center;gap:4px;">
                                        <div style="width:32px;height:32px;background:#f3f4f6;border:2px solid #d1d5db;border-radius:50%;display:flex;align-items:center;justify-content:center;">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="#9ca3af" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064"/></svg>
                                        </div>
                                        <span style="font-size:0.7rem;font-weight:600;color:#9ca3af;white-space:nowrap;">Dipublikasi</span>
                                    </div>
                                </div>

                                <div style="display:flex;gap:0.75rem;flex-wrap:wrap;">
                                    <a href="dashboard-teacher.php" style="display:inline-flex;align-items:center;gap:0.4rem;background:#6366f1;color:white;padding:0.55rem 1.25rem;border-radius:8px;text-decoration:none;font-size:0.875rem;font-weight:600;box-shadow:0 2px 8px rgba(99,102,241,0.3);">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                                        Ke Dashboard
                                    </a>
                                    <a href="upload.php" style="display:inline-flex;align-items:center;gap:0.4rem;background:white;color:#374151;padding:0.55rem 1.25rem;border-radius:8px;text-decoration:none;font-size:0.875rem;font-weight:600;border:1.5px solid #d1d5db;">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                                        Unggah Lagi
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php elseif ($message && $messageType === 'danger'): ?>
                    <div style="display:flex;align-items:center;gap:0.75rem;background:#fef2f2;border:1.5px solid #fca5a5;color:#991b1b;padding:1rem 1.5rem;border-radius:10px;margin-bottom:2rem;font-weight:500;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <div class="auth-card" style="max-width: 800px; margin: 0 auto; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); border: 1.5px solid var(--border);">
                    <form action="upload.php" method="POST" enctype="multipart/form-data">
                        <?php if ($isEdit): ?>
                            <input type="hidden" name="material_id" value="<?php echo $materialData['id']; ?>">
                        <?php endif; ?>

                        <div class="form-group">
                            <label class="form-label">Judul Materi</label>
                            <input type="text" name="title" class="form-control" style="padding-left: 1rem;" placeholder="Contoh: Strategi Pembelajaran Inovatif..." value="<?php echo $isEdit ? htmlspecialchars($materialData['title']) : ''; ?>" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Kategori</label>
                            <select name="category_id" id="categorySelect" class="filter-select"
                                    style="width: 100%; border: 1.5px solid var(--border);" required>
                                <option value="">Pilih Kategori</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>"
                                        <?php echo ($isEdit && $materialData['category_id'] == $cat['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($cat['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>

                        </div>

                        <div class="form-group">
                            <label class="form-label">Deskripsi Materi</label>
                            <textarea name="description" class="form-control" style="padding-left: 1rem; min-height: 120px;" placeholder="Berikan deskripsi singkat..." required><?php echo $isEdit ? htmlspecialchars($materialData['description']) : ''; ?></textarea>
                        </div>

                        <div class="form-group">
                            <label class="form-label">File Materi</label>
                            <div class="upload-area" id="dropArea" onclick="document.getElementById('fileInput').click()">
                                <div class="upload-icon">
                                    <i data-lucide="cloud-upload" size="32"></i>
                                </div>
                                <div class="upload-text">
                                    <strong>Klik untuk unggah</strong> atau drag and drop file di sini
                                    <p style="font-size: 0.8rem; margin-top: 5px;">PDF, PPT, atau Video (Maks. 50MB)</p>
                                </div>
                                <input type="file" name="material_file" id="fileInput" hidden onchange="handleFile(this)" required>
                            </div>

                            <!-- Preview -->
                            <div id="filePreview" class="file-preview" style="display: none; align-items: center; gap: 1rem; padding: 1rem; background: #f8fafc; border-radius: 8px; margin-top: 1rem;">
                                <div class="stat-icon" style="width: 40px; height: 40px; border-radius: 8px;">
                                    <i data-lucide="file-text"></i>
                                </div>
                                <div style="flex: 1;">
                                    <div id="fileNameDisplay" style="font-weight: 600; font-size: 0.9rem;"></div>
                                    <div style="font-size: 0.75rem; color: var(--text-muted);">Siap diunggah</div>
                                </div>
                                <button type="button" class="btn-icon delete" onclick="removeFile()">
                                    <i data-lucide="trash-2" size="16"></i>
                                </button>
                            </div>
                        </div>

                        <div class="upload-group" style="margin-top: 2rem; border-top: 1px solid var(--border-light); padding-top: 2rem;">
                            <button type="submit" class="btn-primary" style="width: 100%; justify-content: center; height: 52px; font-size: 1.1rem;">
                                <i data-lucide="<?php echo $isEdit ? 'send' : 'cloud-upload'; ?>" size="20"></i>
                                <?php echo $isEdit ? 'Perbarui & Kirim Ulang' : 'Publikasikan Materi'; ?>
                            </button>
                            <?php if ($isEdit): ?>
                                <a href="dashboard-teacher.php" class="btn-ghost" style="width: 100%; display: flex; align-items: center; justify-content: center; margin-top: 1rem; height: 52px;">Batal</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>

    <!-- Shared Components Logic -->
    <script src="js/components.js?v=2.2"></script>
    <script>
        function handleFile(input) {
            if (input.files && input.files[0]) {
                const fileName = input.files[0].name;
                document.getElementById('fileNameDisplay').innerText = fileName;
                document.getElementById('filePreview').style.display = 'flex';
                document.getElementById('dropArea').style.display = 'none';
            }
        }

        function removeFile() {
            document.getElementById('fileInput').value = '';
            document.getElementById('filePreview').style.display = 'none';
            document.getElementById('dropArea').style.display = 'flex';
        }

        // Drop Area Visual Feedback
        const dropArea = document.getElementById('dropArea');
        ['dragenter', 'dragover'].forEach(eventName => {
            dropArea.addEventListener(eventName, (e) => {
                e.preventDefault();
                dropArea.style.borderColor = 'var(--primary)';
                dropArea.style.background = 'var(--primary-light)';
            });
        });

        ['dragleave', 'drop'].forEach(eventName => {
            dropArea.addEventListener(eventName, (e) => {
                e.preventDefault();
                dropArea.style.borderColor = 'var(--border)';
                dropArea.style.background = 'transparent';
            });
        });
    </script>
</body>
</html>
