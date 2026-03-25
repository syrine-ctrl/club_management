<?php
session_start();
if(!isset($_SESSION['user'])){
    header("Location: login.php");
    exit;
}
require 'config.php';

// Ajouter un club
if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $stmt = $pdo->prepare("INSERT INTO clubs (name, description) VALUES (?, ?)");
    $stmt->execute([$_POST['name'], $_POST['description']]);
    header("Location: clubs.php");
    exit;
}

// Récupérer tous les clubs
$stmt = $pdo->query("SELECT * FROM clubs");
$clubs = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Gestion des Clubs</title>
</head>
<body>
    <h1>Gestion des clubs</h1>
    <a href="index.php">Retour Dashboard</a>

    <h2>Ajouter un club</h2>
    <form method="POST">
        <input type="text" name="name" placeholder="Nom du club" required>
        <input type="text" name="description" placeholder="Description" required>
        <button type="submit">Ajouter</button>
    </form>

    <h2>Liste des clubs</h2>
    <ul>
        <?php foreach($clubs as $club): ?>
            <li><?php echo $club['name']; ?> - <?php echo $club['description']; ?></li>
        <?php endforeach; ?>
    </ul>
</body>
</html>