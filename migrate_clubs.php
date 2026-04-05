<?php
try {
    $pdo = new PDO("mysql:host=localhost;dbname=club_management;charset=utf8", "root", "root");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Check if column exists
    $stmt = $pdo->query("DESCRIBE clubs");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (!in_array('cover_image', $columns)) {
        $pdo->exec("ALTER TABLE clubs ADD COLUMN cover_image VARCHAR(255) DEFAULT NULL AFTER logo");
        echo "Column `cover_image` added successfully.\n";
    } else {
        echo "Column `cover_image` already exists.\n";
    }
    echo "SUCCESS";
} catch (PDOException $e) {
    echo "ERROR: " . $e->getMessage();
}
?>
