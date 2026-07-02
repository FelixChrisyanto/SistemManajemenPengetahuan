<?php
require_once 'includes/db.php';
try {
    // Menambah kolom profil tambahan jika belum ada
    $cols = [
        "phone VARCHAR(20)",
        "address TEXT",
        "bio TEXT",
        "subject VARCHAR(100)",
        "avatar VARCHAR(255) DEFAULT 'default-avatar.png'"
    ];
    
    foreach ($cols as $col) {
        try {
            $pdo->exec("ALTER TABLE users ADD COLUMN $col;");
        } catch (Exception $e) {
            // Kolom mungkin sudah ada, abaikan
        }
    }
    echo "Pembaruan database berhasil!";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
unlink(__FILE__);
?>
