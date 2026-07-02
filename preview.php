<?php
require_once 'includes/db.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    showError('403', 'Akses Ditolak', 'Silakan login terlebih dahulu untuk melihat file ini.');
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$id) {
    showError('400', 'ID Tidak Valid', 'Parameter materi tidak ditemukan.');
    exit;
}

$stmt = $pdo->prepare("SELECT title, file_path FROM materials WHERE id = ?");
$stmt->execute([$id]);
$material = $stmt->fetch();

if (!$material || empty($material['file_path'])) {
    showError('404', 'Materi Tidak Ditemukan', 'Data materi tidak ada di database.');
    exit;
}

$filePath = __DIR__ . '/uploads/' . $material['file_path'];

if (!file_exists($filePath)) {
    // File doesn't physically exist (e.g. sample/demo data)
    $ext = strtolower(pathinfo($material['file_path'], PATHINFO_EXTENSION));
    showFileNotFound($material['title'], $material['file_path'], $ext, $id);
    exit;
}

$ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));

$mimeTypes = [
    'pdf'  => 'application/pdf',
    'jpg'  => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png'  => 'image/png',
    'gif'  => 'image/gif',
    'webp' => 'image/webp',
    'mp4'  => 'video/mp4',
    'webm' => 'video/webm',
    'ogg'  => 'video/ogg',
    'mp3'  => 'audio/mpeg',
    'wav'  => 'audio/wav',
    'txt'  => 'text/plain; charset=utf-8',
];

$mime = $mimeTypes[$ext] ?? 'application/octet-stream';

header('Content-Type: ' . $mime);
header('Content-Disposition: inline; filename="' . basename($filePath) . '"');
header('Content-Length: ' . filesize($filePath));
header('Cache-Control: private, max-age=3600');
readfile($filePath);
exit;

// ─── Helper functions ────────────────────────────────────────────────────────

function showError($code, $title, $message) {
    http_response_code((int)$code);
    echo renderPage($code, $title, $message, '📄', '#ef4444');
}

function showFileNotFound($title, $filePath, $ext, $id) {
    $iconMap = [
        'pdf' => '📄', 'pptx' => '📊', 'ppt' => '📊',
        'doc' => '📝', 'docx' => '📝', 'xls' => '📊', 'xlsx' => '📊',
        'mp4' => '🎬', 'jpg' => '🖼️', 'png' => '🖼️', 'zip' => '🗜️',
    ];
    $icon = $iconMap[$ext] ?? '📁';
    $downloadUrl = "download.php?id=$id";
    echo <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>File Tidak Tersedia</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: #0f0f1a;
            color: rgba(255,255,255,0.8);
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 2rem;
        }
        .card {
            text-align: center;
            max-width: 420px;
        }
        .icon-wrap {
            font-size: 4rem;
            margin-bottom: 1.5rem;
            display: block;
            filter: grayscale(0.3);
        }
        h2 {
            font-size: 1.25rem;
            font-weight: 700;
            color: white;
            margin-bottom: 0.75rem;
        }
        p {
            font-size: 0.875rem;
            color: rgba(255,255,255,0.5);
            line-height: 1.7;
            margin-bottom: 0.5rem;
        }
        .badge {
            display: inline-block;
            background: rgba(255,255,255,0.08);
            border: 1px solid rgba(255,255,255,0.12);
            border-radius: 6px;
            padding: 0.25rem 0.75rem;
            font-size: 0.78rem;
            font-family: monospace;
            color: rgba(255,255,255,0.5);
            margin: 0.75rem 0 1.5rem;
            word-break: break-all;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: rgba(99,102,241,0.8);
            color: white;
            padding: 0.65rem 1.5rem;
            border-radius: 8px;
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 600;
            transition: background 0.2s;
        }
        .btn:hover { background: rgba(99,102,241,1); }
    </style>
</head>
<body>
    <div class="card">
        <span class="icon-wrap">{$icon}</span>
        <h2>File Belum Diunggah ke Server</h2>
        <p>Materi <strong style="color:white;">"{$title}"</strong> sudah terdaftar di database, namun file fisiknya belum tersedia di server.</p>
        <div class="badge">{$filePath}</div>
        <p>Kemungkinan ini adalah data contoh (demo). Penulis perlu mengunggah ulang file aslinya.</p>
    </div>
</body>
</html>
HTML;
}

function renderPage($code, $title, $message, $emoji, $color) {
    return <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Error {$code}</title>
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        body { font-family: sans-serif; background: #0f0f1a; color: rgba(255,255,255,0.7);
               display:flex; align-items:center; justify-content:center; min-height:100vh; }
        .wrap { text-align:center; padding: 2rem; }
        .code { font-size:4rem; font-weight:900; color:{$color}; line-height:1; }
        h2 { font-size:1.2rem; color:white; margin: 0.75rem 0 0.5rem; }
        p { font-size:0.875rem; opacity:0.6; }
    </style>
</head>
<body>
    <div class="wrap">
        <div class="code">{$emoji}</div>
        <h2>{$title}</h2>
        <p>{$message}</p>
    </div>
</body>
</html>
HTML;
}
?>
