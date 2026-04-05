<?php
try {
    $pdo = new PDO("mysql:host=127.0.0.1;dbname=club_management;charset=utf8", "root", "root");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec("ALTER TABLE categories 
                ADD COLUMN description TEXT DEFAULT NULL, 
                ADD COLUMN color_theme VARCHAR(50) DEFAULT '#4f46e5', 
                ADD COLUMN cover_image VARCHAR(255) DEFAULT ''");
    $pdo->exec("UPDATE categories 
                SET color_theme = '#4f46e5' 
                WHERE color_theme IS NULL");
    echo "SUCCESS";
} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
        echo "SUCCESS";
    } else {
        echo "ERROR: " . $e->getMessage();
    }
}
?>