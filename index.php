<?php
session_start();
if(!isset($_SESSION['user'])){
    header("Location: login.php");
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Dashboard</title>
</head>
<body>
<h2>Bienvenue, <?php echo $_SESSION['user']; ?></h2>
<p>Ceci est la première interface de votre projet de gestion de club.</p>
<a href="logout.php">Se déconnecter</a>
</body>
</html>