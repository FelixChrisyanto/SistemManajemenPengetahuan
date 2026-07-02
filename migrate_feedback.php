<?php
require_once 'includes/db.php';
try {
    $pdo->exec("ALTER TABLE materials ADD COLUMN admin_feedback TEXT;");
    echo "Sukses menambahkan kolom admin_feedback!";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
unlink(__FILE__); // Hapus file ini setelah dijalankan
?>
