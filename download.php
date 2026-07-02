<?php
require_once 'includes/db.php';
session_start();

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    die("Akses ditolak. Silakan login terlebih dahulu.");
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$id) {
    die("ID Materi tidak valid.");
}

// 1. Fetch Material Info
$stmt = $pdo->prepare("SELECT title, file_path FROM materials WHERE id = ?");
$stmt->execute([$id]);
$material = $stmt->fetch();

if (!$material || empty($material['file_path'])) {
    die("File tidak ditemukan.");
}

$filePath = 'uploads/' . $material['file_path'];

// Check if file exists in the filesystem
if (!file_exists($filePath)) {
    // If it doesn't exist, it might be a sample file path we inserted in setup.sql
    // For demo purposes, we will simulate the file if it doesn't exist
    // but in a real system, we'd error out correctly.
    die("File fisik belum diunggah ke server (Path: $filePath).");
}

// 2. Increment Download Count
$pdo->prepare("UPDATE materials SET downloads = downloads + 1 WHERE id = ?")->execute([$id]);

// 3. Serve the File
header('Content-Description: File Transfer');
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . basename($filePath) . '"');
header('Expires: 0');
header('Cache-Control: must-revalidate');
header('Pragma: public');
header('Content-Length: ' . filesize($filePath));
readfile($filePath);
exit;
?>
