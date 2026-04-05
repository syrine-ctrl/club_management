<?php
try {
    $pdo = new PDO("mysql:host=127.0.0.1", "root", "root");
    $stmt = $pdo->query("SHOW DATABASES");
    $dbs = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "DATABASES: " . implode(", ", $dbs);
} catch (PDOException $e) {
    echo "ERROR: " . $e->getMessage();
}
?>
