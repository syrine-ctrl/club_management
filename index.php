<?php
session_start();
if(!isset($_SESSION['user'])){
    header("Location: login.php");
    exit;
}
require 'config.php';

$stmt = $pdo->query("SELECT * FROM clubs");
$clubs = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Dashboard</title>
</head>
<body>
    <h1>Bienvenue, <?php echo $_SESSION['user']; ?> !</h1>
    <a href="clubs.php">Gérer les clubs</a>
    <h2>Liste des clubs</h2>
    <ul>
        <?php foreach($clubs as $club): ?>
            <li><?php echo $club['name']; ?> - <?php echo $club['description']; ?></li>
        <?php endforeach; ?>
    </ul>
</body>
</html>