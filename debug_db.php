<?php
require_once 'includes/db.php';

echo "Current Database in db.php: " . $db . "\n";

try {
    $stmt = $pdo->query("SELECT email, name FROM users");
    $users = $stmt->fetchAll();
    echo "Users in current database:\n";
    foreach ($users as $u) {
        echo "- " . $u['email'] . " (" . $u['name'] . ")\n";
    }
} catch (Exception $e) {
    echo "Error querying current database: " . $e->getMessage() . "\n";
}

// Check other databases
try {
    $pdo2 = new PDO("mysql:host=localhost;charset=utf8mb4", "root", "");
    $res = $pdo2->query("SHOW DATABASES");
    echo "\nAvailable Databases:\n";
    while ($row = $res->fetch(PDO::FETCH_NUM)) {
        echo "- " . $row[0] . "\n";
    }
    
    // Check db_kms specifically
    echo "\nChecking 'db_kms' specifically:\n";
    $pdo2->query("USE db_kms");
    $stmt = $pdo2->query("SELECT email, name FROM users");
    $users = $stmt->fetchAll();
    foreach ($users as $u) {
        echo "- " . $u['email'] . " (" . $u['name'] . ")\n";
    }
} catch (Exception $e) {
    echo "Error checking other databases: " . $e->getMessage() . "\n";
}
?>
