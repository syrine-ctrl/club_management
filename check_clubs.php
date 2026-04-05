<?php
require 'config.php';
try {
    $stmt = $pdo->query("DESCRIBE clubs");
    print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
} catch (Exception $e) {
    echo $e.getMessage();
}
?>
